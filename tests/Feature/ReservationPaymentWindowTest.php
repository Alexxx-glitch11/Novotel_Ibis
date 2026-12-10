<?php

namespace Tests\Feature;

use App\Mail\PaymentProofReceivedMail;
use App\Mail\ReservationConfirmedMail;
use App\Mail\ReservationCreatedMail;
use App\Mail\ReservationExpiredMail;
use App\Models\Area;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Outlet;
use App\Models\OutletContent;
use App\Models\Reservation;
use App\Models\Table;
use App\Models\User;
use App\Services\ReservationAvailability;
use App\Services\ReservationNotifier;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReservationPaymentWindowTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;

    private Table $table;

    private string $tomorrow;

    protected function setUp(): void
    {
        parent::setUp();

        $this->outlet = Outlet::create(['name' => 'Novotel Food Exchange', 'code' => 'novotel', 'is_active' => true]);
        $area = Area::create(['outlets_id' => $this->outlet->outlets_id, 'name' => 'Indoor', 'is_active' => true]);
        $this->table = Table::create([
            'outlets_id' => $this->outlet->outlets_id,
            'areas_id' => $area->areas_id,
            'table_code' => '01',
            'capacity' => 4,
            'min_capacity' => 1,
            'is_active' => true,
        ]);
        $this->tomorrow = Carbon::now(config('reservation.timezone'))->addDay()->toDateString();
    }

    private function makeReservation(string $status, ?Carbon $dueAt, string $paymentStatus = 'unpaid', string $code = 'RSV-WIN-001'): Reservation
    {
        $reservation = Reservation::create([
            'reservation_code' => $code,
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'customer_email' => 'budi@test.local',
            'guest_count' => 2,
            'reservation_date' => $this->tomorrow,
            'start_time' => '19:00:00',
            'end_time' => '21:00:00',
            'reservation_status' => $status,
            'payment_due_at' => $dueAt,
            'grand_total' => 150000,
        ]);
        $reservation->tables()->attach($this->table->tables_id, ['booked_seats' => 0]);
        $reservation->payments()->create([
            'payment_method' => 'bank_transfer',
            'bank_destination' => '123',
            'amount' => 150000,
            'payment_status' => $paymentStatus,
        ]);

        return $reservation;
    }

    private function tableAvailable(): bool
    {
        return app(ReservationAvailability::class)->availableTables(
            (int) $this->outlet->outlets_id,
            (int) $this->table->areas_id,
            $this->tomorrow,
            '19:00:00',
            '21:00:00',
            2,
        )->contains('tables_id', $this->table->tables_id);
    }

    public function test_customer_flow_sends_three_stage_emails_and_sets_deadlines(): void
    {
        Mail::fake();
        Storage::fake('local');

        $category = MenuCategory::create([
            'outlets_id' => $this->outlet->outlets_id,
            'name' => 'Makanan',
            'is_active' => true,
        ]);
        $menuItem = MenuItem::create([
            'outlets_id' => $this->outlet->outlets_id,
            'menu_categories_id' => $category->menu_categories_id,
            'name' => 'Nasi Goreng',
            'price' => 85000,
            'is_available' => true,
        ]);

        // Hold terikat ke ID sesi; harness test tidak membawa cookie, jadi kita pin sendiri.
        $this->startSession();
        $this->withCookie(config('session.cookie'), session()->getId());

        $this->post(route('reservasi.hold', $this->outlet->code), [
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'customer_email' => 'budi@test.local',
            'adult_count' => 2,
            'children_count' => 0,
            'reservation_date' => $this->tomorrow,
            'start_time' => '19:00',
            'tables_id' => $this->table->tables_id,
        ])->assertRedirect();

        // Kebijakan B: reservasi reguler wajib memilih minimal 1 menu.
        $this->post(route('reservasi.menu', $this->outlet->code), ['items' => []])
            ->assertSessionHasErrors('items');

        $this->post(route('reservasi.menu', $this->outlet->code), [
            'items' => [$menuItem->menu_items_id => 1],
        ])->assertRedirect();

        // "Lanjutkan konfirmasi" TANPA bukti: reservasi dibuat, meja ditahan asli 2 hari (tampilan 3 jam), email 1 terkirim.
        $this->post(route('reservasi.confirm', $this->outlet->code))->assertSessionHasNoErrors();
        $reservation = Reservation::firstOrFail();

        $this->assertSame('pending_payment', $reservation->reservation_status);
        $this->assertEqualsWithDelta(48 * 60, now()->diffInMinutes($reservation->payment_due_at, false), 2);
        Mail::assertSent(ReservationCreatedMail::class, 1);
        Mail::assertNotSent(PaymentProofReceivedMail::class);
        $this->assertFalse($this->tableAvailable(), 'meja harus ditahan selama masa pembayaran');

        // Simulasi pindah perangkat (mis. buka link di HP saat di ATM) via Signed URL dari email.
        $signedUrl = URL::signedRoute('reservasi.confirmation', [
            'outlet' => $this->outlet->code,
            'code' => $reservation->reservation_code,
        ]);
        $this->flushSession();
        $this->get($signedUrl)->assertOk();

        // Kirim bukti: email 2, masa tahan 2 hari menunggu verifikasi finance.
        $this->post(route('reservasi.payment-proof', [$this->outlet->code, $reservation->reservation_code]), [
            'payment_proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasNoErrors();

        $reservation->refresh();
        $this->assertSame('pending_verification', $reservation->latestPayment->payment_status);
        $this->assertEqualsWithDelta(48 * 60, now()->diffInMinutes($reservation->payment_due_at, false), 2);
        Mail::assertSent(PaymentProofReceivedMail::class, 1);
    }

    public function test_free_zero_total_event_auto_confirms_without_payment_proof(): void
    {
        Mail::fake();
        $freeEvent = OutletContent::create([
            'outlets_id' => $this->outlet->outlets_id,
            'content_type' => 'event',
            'title' => 'Open House Gratis',
            'description' => 'Acara gratis tanpa biaya.',
            'starts_on' => $this->tomorrow,
            'ends_on' => $this->tomorrow,
            'status' => 'published',
            'requires_table' => false,
            'requires_menu' => false,
            'price_per_pax' => 0,
        ]);

        $this->startSession();
        $this->withCookie(config('session.cookie'), session()->getId());

        $this->post(route('reservasi.hold', $this->outlet->code), [
            'event_id' => $freeEvent->outlet_contents_id,
            'customer_name' => 'Dina',
            'customer_phone' => '081234567892',
            'customer_email' => 'dina@test.local',
            'adult_count' => 2,
            'children_count' => 0,
            'reservation_date' => $this->tomorrow,
            'start_time' => '19:00',
        ])->assertRedirect();

        $this->post(route('reservasi.confirm', $this->outlet->code))->assertSessionHasNoErrors();
        $reservation = Reservation::where('customer_email', 'dina@test.local')->firstOrFail();

        $this->assertSame('confirmed', $reservation->reservation_status);
        $this->assertNull($reservation->payment_due_at);
        $this->assertSame('paid', $reservation->latestPayment->payment_status);
        $this->assertTrue((bool) $reservation->qrToken->is_active);
        Mail::assertSent(ReservationConfirmedMail::class, 1);
        Mail::assertNotSent(ReservationCreatedMail::class);
    }

    public function test_unpaid_reservation_expires_after_deadline_sends_expired_email_and_releases_table(): void
    {
        Mail::fake();
        $overdue = $this->makeReservation('pending_payment', now()->subMinute());

        // Meja langsung tersedia walau scheduler belum jalan.
        $this->assertTrue($this->tableAvailable());

        Artisan::call('reservations:expire-unpaid');

        $this->assertSame('expired', $overdue->refresh()->reservation_status);
        $this->assertTrue($this->tableAvailable());
        $this->assertDatabaseHas('audit_logs', ['action' => 'reservation_expired', 'entity_id' => $overdue->reservations_id]);
        Mail::assertSent(ReservationExpiredMail::class, fn ($m) => $m->hasTo('budi@test.local'));
    }

    public function test_reservation_within_window_keeps_table_and_is_not_expired(): void
    {
        $active = $this->makeReservation('pending_payment', now()->addHour());

        Artisan::call('reservations:expire-unpaid');

        $this->assertSame('pending_payment', $active->refresh()->reservation_status);
        $this->assertFalse($this->tableAvailable());
    }

    public function test_unverified_proof_expires_after_two_days_and_moves_to_history(): void
    {
        $reservation = $this->makeReservation('pending_payment', now()->subMinute(), 'pending_verification', 'RSV-WIN-002');

        Artisan::call('reservations:expire-unpaid');

        $this->assertSame('expired', $reservation->refresh()->reservation_status);
        $this->assertSame('rejected', $reservation->latestPayment->payment_status);
        $this->assertTrue($this->tableAvailable());
    }

    public function test_confirmed_reservation_is_never_expired(): void
    {
        $confirmed = $this->makeReservation('confirmed', null, 'paid', 'RSV-WIN-003');

        Artisan::call('reservations:expire-unpaid');

        $this->assertSame('confirmed', $confirmed->refresh()->reservation_status);
        $this->assertFalse($this->tableAvailable());
    }

    public function test_overdue_reservation_rejects_late_proof_upload(): void
    {
        Storage::fake('local');
        $late = $this->makeReservation('pending_payment', now()->subMinute(), 'unpaid', 'RSV-WIN-004');
        $this->withSession(['reservation_confirmation.novotel' => $late->reservation_code]);

        $this->post(route('reservasi.payment-proof', [$this->outlet->code, $late->reservation_code]), [
            'payment_proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertStatus(409);
    }

    public function test_all_three_emails_render_with_reservation_details(): void
    {
        $reservation = $this->makeReservation('pending_payment', now()->addHours(3), 'unpaid', 'RSV-MAIL-001');

        foreach ([ReservationCreatedMail::class, PaymentProofReceivedMail::class, ReservationConfirmedMail::class, ReservationExpiredMail::class] as $mailable) {
            $html = (new $mailable($reservation))->render();
            $this->assertStringContainsString('RSV-MAIL-001', $html);
            $this->assertStringContainsString('Budi', $html);
        }

        Mail::fake();
        app(ReservationNotifier::class)->confirmed($reservation);
        Mail::assertSent(ReservationConfirmedMail::class, fn ($m) => $m->hasTo('budi@test.local'));
    }

    private function financeUser(): User
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $user = User::factory()->create([
            'email' => 'finance.window@test.local',
            'outlets_id' => $this->outlet->outlets_id,
            'is_active' => true,
        ]);
        $user->assignRole(Role::firstOrCreate(['name' => 'finance', 'guard_name' => 'web']));

        return $user;
    }

    public function test_finance_approval_confirms_reservation_clears_deadline_and_sends_third_email(): void
    {
        Mail::fake();
        $reservation = $this->makeReservation('pending_payment', now()->addDay(), 'pending_verification', 'RSV-FIN-001');

        $this->actingAs($this->financeUser(), 'finance')
            ->post(route('finance.payments.approve', $reservation->latestPayment))
            ->assertSessionHasNoErrors();

        $reservation->refresh();
        $this->assertSame('confirmed', $reservation->reservation_status);
        $this->assertNull($reservation->payment_due_at);
        $this->assertSame('paid', $reservation->latestPayment->payment_status);
        Mail::assertSent(ReservationConfirmedMail::class, 1);

        // Reservasi terkonfirmasi tidak pernah dilepas oleh scheduler.
        Artisan::call('reservations:expire-unpaid');
        $this->assertSame('confirmed', $reservation->refresh()->reservation_status);
    }

    public function test_finance_rejection_gives_a_fresh_three_hour_window_instead_of_holding_forever(): void
    {
        $reservation = $this->makeReservation('pending_payment', now()->addDay(), 'pending_verification', 'RSV-FIN-002');

        $this->actingAs($this->financeUser(), 'finance')
            ->post(route('finance.payments.reject', $reservation->latestPayment), ['rejection_reason' => 'Nominal tidak sesuai'])
            ->assertSessionHasNoErrors();

        $reservation->refresh();
        $this->assertSame('pending_payment', $reservation->reservation_status);
        $this->assertSame('rejected', $reservation->latestPayment->payment_status);
        $this->assertEqualsWithDelta(180, now()->diffInMinutes($reservation->payment_due_at, false), 2);
    }
}