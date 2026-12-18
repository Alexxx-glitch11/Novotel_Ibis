<?php

namespace Tests\Feature;

use App\Http\Controllers\GuestReservationController;
use App\Models\Area;
use App\Models\CancellationRequest;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Outlet;
use App\Models\OutletContent;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationQrToken;
use App\Models\Table;
use App\Models\TaxServiceRate;
use App\Models\User;
use App\Services\ReservationAvailability;
use Carbon\Carbon;
use Database\Seeders\AdminRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class ComprehensiveAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private Area $area;
    private Table $table;
    private User $admin;
    private User $manager;
    private User $finance;
    private User $cashier;
    private string $tomorrow;

    protected function setUp(): void
    {
        parent::setUp();
        config(['broadcasting.default' => 'null']);
        $this->seed(AdminRolePermissionSeeder::class);

        $this->outlet = Outlet::create(['name' => 'Novotel Food Exchange', 'code' => 'novotel', 'is_active' => true]);
        $this->area = Area::create(['outlets_id' => $this->outlet->outlets_id, 'name' => 'Indoor', 'is_active' => true]);
        $this->table = Table::create([
            'outlets_id' => $this->outlet->outlets_id,
            'areas_id' => $this->area->areas_id,
            'table_code' => 'T01',
            'capacity' => 6,
            'min_capacity' => 1,
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create(['is_active' => true]);
        $this->admin->assignRole('admin');

        $this->manager = User::factory()->create(['is_active' => true, 'outlets_id' => $this->outlet->outlets_id]);
        $this->manager->assignRole('manager');
        $this->manager->outlets()->sync([$this->outlet->outlets_id]);

        $this->finance = User::factory()->create(['is_active' => true, 'outlets_id' => $this->outlet->outlets_id]);
        $this->finance->assignRole('finance');
        $this->finance->outlets()->sync([$this->outlet->outlets_id]);

        $this->cashier = User::factory()->create(['is_active' => true, 'outlets_id' => $this->outlet->outlets_id]);
        $this->cashier->assignRole('cashier');
        $this->cashier->outlets()->sync([$this->outlet->outlets_id]);

        $this->tomorrow = Carbon::now(config('reservation.timezone'))->addDay()->toDateString();
    }

    public function test_h1_regular_dining_cannot_bypass_mandatory_menu_via_review_or_confirm(): void
    {
        $this->startSession();
        $this->withCookie(config('session.cookie'), session()->getId());

        $this->post(route('reservasi.hold', $this->outlet->code), [
            'customer_name' => 'Budi Bypass',
            'customer_phone' => '081234567890',
            'customer_email' => 'Budi.Bypass@Test.Local',
            'adult_count' => 2,
            'children_count' => 0,
            'reservation_date' => $this->tomorrow,
            'start_time' => '19:00',
            'tables_id' => $this->table->tables_id,
        ])->assertRedirect(route('reservasi.outlet', ['outlet' => $this->outlet->code, 'step' => 'menu']));

        // Direct GET ?step=review must bounce back to ?step=menu
        $this->get(route('reservasi.outlet', ['outlet' => $this->outlet->code, 'step' => 'review']))
            ->assertRedirect(route('reservasi.outlet', ['outlet' => $this->outlet->code, 'step' => 'menu']))
            ->assertSessionHasErrors('items');

        // Direct POST confirm must also bounce back without creating a Rp 0 reservation
        $this->post(route('reservasi.confirm', $this->outlet->code))
            ->assertRedirect(route('reservasi.outlet', ['outlet' => $this->outlet->code, 'step' => 'menu']))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_h2_partially_arrived_reservation_keeps_qr_download_and_status_ui(): void
    {
        $res = Reservation::create([
            'reservation_code' => 'RRMS-PARTIAL-01',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Rombongan Kloter',
            'customer_phone' => '081234567890',
            'customer_email' => 'kloter@test.local',
            'guest_count' => 6,
            'reservation_date' => now(config('reservation.timezone'))->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '21:00:00',
            'reservation_status' => 'partially_arrived',
            'grand_total' => 500000,
        ]);
        Payment::create([
            'reservations_id' => $res->reservations_id,
            'payment_method' => 'bank_transfer',
            'bank_destination' => 'BCA 123',
            'amount' => 500000,
            'payment_status' => 'paid',
            'verified_at' => now(),
        ]);
        ReservationQrToken::create([
            'reservations_id' => $res->reservations_id,
            'token' => Str::random(64),
            'valid_from' => now()->subHour(),
            'valid_until' => now()->addHours(3),
            'is_active' => true,
        ]);

        $this->withSession(['reservation_confirmation.novotel' => $res->reservation_code])
            ->get(route('reservasi.confirmation', [$this->outlet->code, $res->reservation_code]))
            ->assertOk()
            ->assertSee('Sebagian hadir')
            ->assertDontSee('id="submit-proof"', false);

        $this->withSession(['reservation_confirmation.novotel' => $res->reservation_code])
            ->get(route('reservasi.qr-download', [$this->outlet->code, $res->reservation_code]))
            ->assertOk();
    }

    public function test_h3_seat_booking_blocks_seat_count_mismatch_and_whole_table_overlap(): void
    {
        $event = OutletContent::create([
            'outlets_id' => $this->outlet->outlets_id,
            'content_type' => 'event',
            'title' => 'Gala Seat Guard',
            'description' => 'Event kursi',
            'starts_on' => $this->tomorrow,
            'ends_on' => $this->tomorrow,
            'status' => 'published',
            'requires_table' => true,
            'requires_menu' => false,
            'uses_custom_layout' => true,
            'allows_seat_booking' => true,
            'price_per_pax' => 500000,
        ]);
        $seatTable = Table::create([
            'outlets_id' => $this->outlet->outlets_id,
            'outlet_contents_id' => $event->outlet_contents_id,
            'visibility' => Table::VISIBILITY_EVENT_ONLY,
            'booking_unit' => Table::UNIT_SEAT,
            'table_code' => 'RT-01',
            'capacity' => 8,
            'min_capacity' => 1,
            'is_active' => true,
        ]);

        // Attempt to pay for 1 guest while reserving 8 seats -> MUST be rejected
        $this->post(route('reservasi.hold', $this->outlet->code), [
            'event_id' => $event->outlet_contents_id,
            'customer_name' => 'Exploit User',
            'customer_phone' => '081234567890',
            'customer_email' => 'exploit@test.local',
            'adult_count' => 1,
            'children_count' => 0,
            'reservation_date' => $this->tomorrow,
            'start_time' => '19:00',
            'tables_id' => $seatTable->tables_id,
            'seats_requested' => 8,
        ])->assertSessionHasErrors('seats_requested');

        // Whole-table booking (booked_seats=0) on a table reports 0 remaining seats
        $wholeRes = Reservation::create([
            'reservation_code' => 'RRMS-WHOLE-01',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Whole Table Guest',
            'customer_phone' => '081234567890',
            'customer_email' => 'whole@test.local',
            'guest_count' => 4,
            'reservation_date' => $this->tomorrow,
            'start_time' => '19:00:00',
            'end_time' => '21:00:00',
            'reservation_status' => 'confirmed',
            'grand_total' => 200000,
        ]);
        $wholeRes->tables()->attach($seatTable->tables_id, ['booked_seats' => 0]);

        $remaining = app(ReservationAvailability::class)->remainingSeatsForTable(
            (int) $seatTable->tables_id,
            8,
            $this->tomorrow,
            '19:00:00',
            '21:00:00',
        );
        $this->assertSame(0, $remaining);

        // Availability JSON explicitly returns 0 for full seat table + allows_seat_booking = true
        $this->getJson(route('reservasi.availability', [
            'outlet' => $this->outlet->code,
            'guest_count' => 2,
            'reservation_date' => $this->tomorrow,
            'start_time' => '19:00',
            'event_id' => $event->outlet_contents_id,
        ]))
            ->assertOk()
            ->assertJsonPath('allows_seat_booking', true)
            ->assertJsonPath("seat_table_data.{$seatTable->tables_id}", 0);
    }

    public function test_h4_finance_reject_does_not_resurrect_cancelled_or_expired_reservation(): void
    {
        $cancelledRes = Reservation::create([
            'reservation_code' => 'RRMS-CXL-FIN',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Tamu Batal',
            'customer_phone' => '081234567890',
            'customer_email' => 'batal@test.local',
            'guest_count' => 2,
            'reservation_date' => $this->tomorrow,
            'start_time' => '19:00:00',
            'end_time' => '21:00:00',
            'reservation_status' => 'cancelled',
            'payment_due_at' => null,
            'grand_total' => 200000,
        ]);
        $pay = Payment::create([
            'reservations_id' => $cancelledRes->reservations_id,
            'payment_method' => 'bank_transfer',
            'bank_destination' => 'BCA 123',
            'amount' => 200000,
            'payment_status' => 'pending_verification',
        ]);

        $this->actingAs($this->finance, 'finance')
            ->post(route('finance.payments.reject', $pay), ['rejection_reason' => 'Reservasi sudah batal'])
            ->assertRedirect();

        $this->assertSame('rejected', $pay->fresh()->payment_status);
        $this->assertNull($cancelledRes->fresh()->payment_due_at);
    }

    public function test_h6_cashier_cannot_checkin_or_mark_noshow_for_future_date_and_expiry_closes_pending_cancellation(): void
    {
        $futureRes = Reservation::create([
            'reservation_code' => 'RRMS-FUTURE-01',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Tamu Besok',
            'customer_phone' => '081234567890',
            'customer_email' => 'besok@test.local',
            'guest_count' => 2,
            'reservation_date' => $this->tomorrow,
            'start_time' => '19:00:00',
            'end_time' => '21:00:00',
            'reservation_status' => 'confirmed',
            'grand_total' => 200000,
        ]);
        Payment::create([
            'reservations_id' => $futureRes->reservations_id,
            'payment_method' => 'bank_transfer',
            'bank_destination' => 'BCA 123',
            'amount' => 200000,
            'payment_status' => 'paid',
            'verified_at' => now(),
        ]);
        $token = Str::random(64);
        ReservationQrToken::create([
            'reservations_id' => $futureRes->reservations_id,
            'token' => $token,
            'valid_from' => Carbon::parse($this->tomorrow . ' 19:00:00', config('reservation.timezone')),
            'valid_until' => Carbon::parse($this->tomorrow . ' 21:00:00', config('reservation.timezone')),
            'is_active' => true,
        ]);

        // Future check-in rejected
        $this->actingAs($this->cashier, 'cashier')
            ->post(route('cashier.checkin.scan'), ['qr_token' => $token])
            ->assertSessionHasErrors('qr_token');

        // Future no-show rejected
        $this->actingAs($this->cashier, 'cashier')
            ->post(route('cashier.checkin.no-show', $futureRes))
            ->assertSessionHasErrors('reservation_status');
        $this->assertSame('confirmed', $futureRes->fresh()->reservation_status);

        // Overdue pending_payment expiry closes pending cancellation request cleanly
        $overdue = Reservation::create([
            'reservation_code' => 'RRMS-EXP-CXL',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Tamu Exp',
            'customer_phone' => '081234567890',
            'customer_email' => 'exp@test.local',
            'guest_count' => 2,
            'reservation_date' => $this->tomorrow,
            'start_time' => '19:00:00',
            'end_time' => '21:00:00',
            'reservation_status' => 'pending_payment',
            'payment_due_at' => now()->subMinutes(5),
            'grand_total' => 150000,
        ]);
        $cr = CancellationRequest::create([
            'reservations_id' => $overdue->reservations_id,
            'requested_by' => 'customer',
            'reason' => 'Berubah pikiran',
            'status' => 'pending',
        ]);

        Artisan::call('reservations:expire-unpaid');

        $this->assertSame('expired', $overdue->fresh()->reservation_status);
        $this->assertSame('rejected', $cr->fresh()->status);
    }

    public function test_h7_h8_h9_h10_content_display_status_tax_rates_area_guard_and_security(): void
    {
        // H7: Open-ended published content (ends_on = null) MUST report display_status = 'active'
        $openPromo = OutletContent::create([
            'outlets_id' => $this->outlet->outlets_id,
            'content_type' => 'promotion',
            'title' => 'Promo Tanpa Batas',
            'description' => 'Aktif terus',
            'starts_on' => now(config('reservation.timezone'))->toDateString(),
            'ends_on' => null,
            'status' => 'published',
        ]);
        $this->assertSame('active', $openPromo->display_status);

        // H7: Future promotion should NOT be immediately available as a MenuItem
        $futurePromo = OutletContent::create([
            'outlets_id' => $this->outlet->outlets_id,
            'content_type' => 'promotion',
            'title' => 'Promo Bulan Depan',
            'description' => 'Mulai bulan depan',
            'starts_on' => now(config('reservation.timezone'))->addMonth()->toDateString(),
            'ends_on' => now(config('reservation.timezone'))->addMonths(2)->toDateString(),
            'status' => 'published',
            'price_per_pax' => 99000,
        ]);
        $futurePromo->syncPromotionMenuItem();
        $this->assertFalse((bool) MenuItem::find($futurePromo->fresh()->menu_items_id)->is_available);

        // H8: Future scheduled tax rate does NOT permanently lock out interim updates
        $today = now(config('reservation.timezone'))->toDateString();
        TaxServiceRate::create([
            'outlets_id' => $this->outlet->outlets_id,
            'tax_rate' => 11,
            'service_rate' => 10,
            'effective_from' => $today,
        ]);
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tax-service.update', $this->outlet), [
                'tax_rate' => 15,
                'service_rate' => 12,
                'effective_from' => now(config('reservation.timezone'))->addMonths(2)->toDateString(),
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tax-service.update', $this->outlet), [
                'tax_rate' => 12,
                'service_rate' => 10,
                'effective_from' => now(config('reservation.timezone'))->addDays(3)->toDateString(),
            ])
            ->assertSessionHasNoErrors();

        // H9: destroyArea blocked when area holds event_only tables
        $eventArea = Area::create(['outlets_id' => $this->outlet->outlets_id, 'name' => 'Ballroom Event', 'is_active' => true]);
        Table::create([
            'outlets_id' => $this->outlet->outlets_id,
            'areas_id' => $eventArea->areas_id,
            'visibility' => Table::VISIBILITY_EVENT_ONLY,
            'booking_unit' => Table::UNIT_SEAT,
            'table_code' => 'E01',
            'capacity' => 1,
            'min_capacity' => 1,
            'is_active' => true,
        ]);
        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.areas.destroy', $eventArea))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('areas', ['areas_id' => $eventArea->areas_id]);

        // H10: Password reset rotates remember_token
        $oldRemember = Str::random(60);
        $this->manager->forceFill(['remember_token' => $oldRemember])->save();
        $resetToken = Password::broker()->createToken($this->manager);
        $this->post(route('password.update'), [
            'token' => $resetToken,
            'email' => $this->manager->email,
            'password' => 'NewStrongPass2026!',
            'password_confirmation' => 'NewStrongPass2026!',
        ])->assertRedirect(route('login'));
        $this->assertNotSame($oldRemember, $this->manager->fresh()->remember_token);

        // H10: Admin authenticated on 'admin' guard can access Manager portal
        $this->actingAs($this->admin, 'admin')
            ->get(route('manager.dashboard'))
            ->assertOk();

        // H10: Deactivated portal user is logged out & redirected instead of trapped in 403
        $this->manager->update(['is_active' => false]);
        $this->actingAs($this->manager, 'manager')
            ->get(route('manager.dashboard'))
            ->assertRedirect(route('login'));

        // Low 5: Table::expandCodes rejects punctuation-only garbage
        $this->assertSame([], Table::expandCodes(',,, ;;; '));
    }

    public function test_reservation_code_uses_fe_and_ik_prefix_formal_emails_and_unified_footer(): void
    {
        $ibis = Outlet::create(['name' => 'Ibis Kitchen', 'code' => 'ibis', 'is_active' => true]);

        $feCode = Reservation::generateCode($this->outlet, '2026-12-20');
        $ikCode = Reservation::generateCode($ibis, '2026-12-20');

        $this->assertMatchesRegularExpression('/^RRMS-FE-201226-[23456789A-HJ-NP-Z]{6}$/', $feCode);
        $this->assertMatchesRegularExpression('/^RRMS-IK-201226-[23456789A-HJ-NP-Z]{6}$/', $ikCode);
        $this->assertNotSame($feCode, Reservation::generateCode($this->outlet, '2026-12-20'));

        // Formal branded HTML OTP email renders cleanly
        $otpHtml = view('emails.guest.otp', ['code' => '952623', 'email' => 'tamu@test.local', 'minutes' => 10])->render();
        $this->assertStringContainsString('Yth. Bapak/Ibu,', $otpHtml);
        $this->assertStringContainsString('952623', $otpHtml);
        $this->assertStringContainsString('Hormat kami,', $otpHtml);

        // Unified footer renders across Customer and all 4 backend portals
        $this->get(route('guest.reservations'))->assertOk()->assertSee('min-height:56px', false);
        $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard'))->assertOk()->assertSee('min-height:56px', false);
        $this->actingAs($this->manager, 'manager')->get(route('manager.dashboard'))->assertOk()->assertSee('min-height:56px', false);
        $this->actingAs($this->finance, 'finance')->get(route('finance.dashboard'))->assertOk()->assertSee('min-height:56px', false);
        $this->actingAs($this->cashier, 'cashier')->get(route('cashier.dashboard'))->assertOk()->assertSee('min-height:56px', false);
    }

    public function test_my_reservations_shows_full_details_and_direct_qr_download(): void
    {
        $guestEmail = 'guest.detail@test.local';
        $category = MenuCategory::create([
            'outlets_id' => $this->outlet->outlets_id,
            'name' => 'Main Course',
            'is_active' => true,
        ]);
        $menuItem = MenuItem::create([
            'outlets_id' => $this->outlet->outlets_id,
            'menu_categories_id' => $category->menu_categories_id,
            'name' => 'Signature Nasi Goreng',
            'price' => 125000,
            'is_available' => true,
        ]);

        // 1) Confirmed + paid active reservation
        $confirmed = Reservation::create([
            'reservation_code' => 'FE-201226-QRTEST',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Budi Santoso',
            'customer_email' => $guestEmail,
            'customer_phone' => '081299988877',
            'guest_count' => 2,
            'reservation_date' => $this->tomorrow,
            'start_time' => '18:00:00',
            'end_time' => '21:00:00',
            'reservation_status' => 'confirmed',
            'notes' => 'Mohon kursi dekat jendela',
            'subtotal' => 250000,
            'service_rate_percent' => 10,
            'service_amount' => 25000,
            'tax_rate_percent' => 11,
            'tax_amount' => 30250,
            'grand_total' => 305250,
        ]);
        $confirmed->tables()->attach($this->table->tables_id);
        $confirmed->items()->create([
            'menu_items_id' => $menuItem->menu_items_id,
            'item_name_snapshot' => 'Signature Nasi Goreng',
            'unit_price_snapshot' => 125000,
            'quantity' => 2,
            'line_total' => 250000,
        ]);
        $confirmed->payments()->create([
            'payment_method' => 'bank_transfer',
            'bank_destination' => '1300012345678',
            'amount' => 305250,
            'payment_status' => 'paid',
        ]);

        // 2) Pending payment active reservation (QR should remain locked)
        $pending = Reservation::create([
            'reservation_code' => 'FE-201226-PEND01',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Budi Santoso',
            'customer_email' => $guestEmail,
            'customer_phone' => '081299988877',
            'guest_count' => 2,
            'reservation_date' => $this->tomorrow,
            'start_time' => '19:00:00',
            'end_time' => '22:00:00',
            'reservation_status' => 'pending_payment',
            'payment_due_at' => now()->addHours(2),
            'subtotal' => 125000,
            'grand_total' => 152625,
        ]);
        $pending->payments()->create([
            'payment_method' => 'bank_transfer',
            'bank_destination' => '1300012345678',
            'amount' => 152625,
            'payment_status' => 'unpaid',
        ]);

        // 3) Completed history reservation
        $completed = Reservation::create([
            'reservation_code' => 'FE-101226-HIST01',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Budi Santoso',
            'customer_email' => $guestEmail,
            'customer_phone' => '081299988877',
            'guest_count' => 2,
            'reservation_date' => now(config('reservation.timezone'))->subDays(5)->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '21:00:00',
            'reservation_status' => 'completed',
            'notes' => 'Kunjungan selesai',
            'subtotal' => 125000,
            'grand_total' => 152625,
        ]);
        $completed->payments()->create([
            'payment_method' => 'bank_transfer',
            'bank_destination' => '1300012345678',
            'amount' => 152625,
            'payment_status' => 'paid',
        ]);

        $qrUrl = route('reservasi.qr-download', [$this->outlet->code, $confirmed->reservation_code]);

        $response = $this->withSession([GuestReservationController::SESSION_KEY => $guestEmail])
            ->get(route('guest.reservations'));

        $response->assertOk()
            ->assertSee('data-open-reservation-detail="' . $confirmed->reservations_id . '"', false)
            ->assertSee('data-open-reservation-detail="' . $pending->reservations_id . '"', false)
            ->assertSee('data-open-reservation-detail="' . $completed->reservations_id . '"', false)
            ->assertSee($qrUrl, false)
            ->assertSee('data:image/svg+xml;base64,', false)
            ->assertSee('Signature Nasi Goreng')
            ->assertSee('Mohon kursi dekat jendela')
            ->assertSee('Kunjungan selesai')
            ->assertSee('QR Code Belum Aktif')
            ->assertSee('id="guest-reservation-detail-dialog"', false);

        // Direct QR download succeeds immediately with verified guest session
        $dl = $this->withSession([GuestReservationController::SESSION_KEY => $guestEmail])
            ->get($qrUrl);

        $dl->assertOk();
        $this->assertStringContainsString('image/png', (string) $dl->headers->get('Content-Type'));
        $this->assertStringContainsString('FE-201226-QRTEST-qr.png', (string) $dl->headers->get('Content-Disposition'));

        // GET to POST-only portal endpoints (e.g. mobile Back/Desktop-mode toggle) redirects cleanly instead of 405
        $this->get('/cashier/logout')->assertRedirect(route('login'));
        $this->get('/cashier/check-in/scan')->assertRedirect(route('cashier.dashboard'));
        $this->getJson('/cashier/logout')->assertStatus(405);

        // Mobile Chrome Desktop<->Mobile toggle replays stale /auth/google/callback after login:
        // must redirect cleanly to active portal instead of showing expired OAuth error.
        $this->actingAs($this->admin, 'admin')
            ->get(route('auth.google.callback', ['state' => 'consumed-state', 'code' => 'consumed-code']))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasNoErrors();

        auth('admin')->logout();
        $this->get(route('auth.google.callback', ['state' => 'invalid-state', 'code' => 'invalid-code']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        // Customer navbar respects locale: ID -> Restoran, EN -> Restaurant
        $this->withSession(['locale' => 'id'])->get('/')->assertOk()->assertSee('Restoran');
        $this->withSession(['locale' => 'en'])->get('/')->assertOk()->assertSee('Restaurant');

        // SMTP email embeds DINEA white logo as inline CID so it works on localhost & any production domain
        config(['mail.default' => 'array']);
        $transport = \Illuminate\Support\Facades\Mail::mailer('array')->getSymfonyTransport();
        $transport->flush();
        \Illuminate\Support\Facades\Mail::send('emails.guest.otp', [
            'code' => '123456',
            'email' => 'tamu@test.local',
            'minutes' => 10,
        ], fn ($m) => $m->to('tamu@test.local')->subject('Test CID Logo'));

        $sent = $transport->messages()->first();
        $this->assertNotNull($sent);
        $rawMime = $sent->getOriginalMessage()->toString();
        $this->assertStringContainsString('dinea-logo-white.png', $rawMime);
        $this->assertStringContainsString('src="cid:', (string) $sent->getOriginalMessage()->getHtmlBody());

        // Admin Users page shows interactive distribution & recent account activity (no static empty matrix)
        $this->actingAs($this->admin, 'admin')
            ->withSession(['locale' => 'id'])
            ->get(route('admin.users.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('Distribusi &amp; Filter Cepat', false)
            ->assertSee('Aktivitas Terbaru Akun &amp; Hak Akses', false)
            ->assertDontSee('Matriks hak akses tersimpan')
            ->assertDontSee('Belum ada permission yang ditetapkan');
    }
}
