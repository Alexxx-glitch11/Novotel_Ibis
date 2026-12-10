<?php

namespace Tests\Feature;

use App\Http\Controllers\Cashier\CheckInController;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\CheckIn;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationQrToken;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CashierGroupCheckInTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier;
    private Outlet $outlet;
    private Reservation $groupReservation;
    private string $groupToken;
    private Reservation $otherReservation;
    private string $otherToken;

    protected function setUp(): void
    {
        parent::setUp();

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        config(['broadcasting.default' => 'null']);
        $role = Role::create(['name' => 'cashier', 'guard_name' => 'web']);

        $this->outlet = Outlet::create([
            'name' => 'Novotel Food Exchange',
            'code' => 'novotel',
            'is_active' => true,
        ]);

        $area = Area::create([
            'outlets_id' => $this->outlet->outlets_id,
            'name' => 'Indoor',
            'is_active' => true,
        ]);

        Table::create([
            'outlets_id' => $this->outlet->outlets_id,
            'areas_id' => $area->areas_id,
            'table_code' => 'W01',
            'capacity' => 6,
            'min_capacity' => 2,
            'position_x' => 10,
            'position_y' => 10,
            'is_active' => true,
        ]);

        $this->cashier = User::factory()->create([
            'name' => 'Kasir Shift 1',
            'email' => 'kasir@example.test',
            'outlets_id' => $this->outlet->outlets_id,
            'is_active' => true,
        ]);
        $this->cashier->assignRole($role);

        $today = now(config('reservation.timezone', 'Asia/Jakarta'))->toDateString();

        $this->groupReservation = Reservation::create([
            'reservation_code' => 'RRMS-NOVFE-2411-GRP20X',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Rombongan Andi 20',
            'customer_phone' => '081234567890',
            'customer_email' => 'andi@example.test',
            'guest_count' => 20,
            'reservation_date' => $today,
            'start_time' => '18:00:00',
            'end_time' => '21:00:00',
            'reservation_status' => 'confirmed',
            'subtotal' => 2000000,
            'service_rate_percent' => 5,
            'service_amount' => 100000,
            'tax_rate_percent' => 10,
            'tax_amount' => 210000,
            'grand_total' => 2310000,
        ]);

        Payment::create([
            'reservations_id' => $this->groupReservation->reservations_id,
            'payment_method' => 'bank_transfer',
            'bank_destination' => 'BCA 1234567890',
            'amount' => 2310000,
            'payment_status' => 'paid',
            'verified_at' => now(),
        ]);

        $this->groupToken = Str::random(64);
        ReservationQrToken::create([
            'reservations_id' => $this->groupReservation->reservations_id,
            'token' => $this->groupToken,
            'valid_from' => now()->subHour(),
            'valid_until' => now()->addHours(4),
            'is_active' => true,
        ]);

        $this->otherReservation = Reservation::create([
            'reservation_code' => 'RRMS-NOVFE-2411-OTH04Y',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Tamu Lain Budi',
            'customer_phone' => '081298765432',
            'customer_email' => 'budi@example.test',
            'guest_count' => 4,
            'reservation_date' => $today,
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
            'reservation_status' => 'confirmed',
            'subtotal' => 400000,
            'service_rate_percent' => 5,
            'service_amount' => 20000,
            'tax_rate_percent' => 10,
            'tax_amount' => 42000,
            'grand_total' => 462000,
        ]);

        Payment::create([
            'reservations_id' => $this->otherReservation->reservations_id,
            'payment_method' => 'bank_transfer',
            'bank_destination' => 'BCA 1234567890',
            'amount' => 462000,
            'payment_status' => 'paid',
            'verified_at' => now(),
        ]);

        $this->otherToken = Str::random(64);
        ReservationQrToken::create([
            'reservations_id' => $this->otherReservation->reservations_id,
            'token' => $this->otherToken,
            'valid_from' => now()->subHour(),
            'valid_until' => now()->addHours(4),
            'is_active' => true,
        ]);
    }

    public function test_staggered_group_checkin_requires_qr_scan_per_batch_and_rejects_excess_or_full_quota(): void
    {
        $this->actingAs($this->cashier, 'cashier');
        $showUrl = route('cashier.reservations.show', $this->groupReservation);

        // 1. Direct POST without scanning QR is rejected
        $this->from($showUrl)
            ->post(route('cashier.checkin.record', $this->groupReservation), [
                'guest_count_arrived' => 5,
            ])
            ->assertSessionHasErrors('guest_count_arrived');

        $this->assertSame(0, CheckIn::where('reservations_id', $this->groupReservation->reservations_id)->count());

        // 2. Scan valid QR for batch 1 -> record 5 guests -> session pass consumed
        $this->post(route('cashier.checkin.scan'), [
            'qr_token' => $this->groupToken,
            'expected_reservation_id' => $this->groupReservation->reservations_id,
        ])
            ->assertRedirect($showUrl . '#checkin-card')
            ->assertSessionHas('checkin_scan_success');

        $this->from($showUrl)
            ->post(route('cashier.checkin.record', $this->groupReservation), [
                'guest_count_arrived' => 5,
                'notes' => 'Rombongan pertama tiba',
            ])
            ->assertRedirect($showUrl)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->groupReservation->refresh();
        $this->assertSame('partially_arrived', $this->groupReservation->reservation_status);
        $this->assertSame(5, (int) $this->groupReservation->checkIns()->max('cumulative_guest_count'));
        $this->assertFalse(session()->has(CheckInController::qrBatchSessionKey($this->groupReservation->reservations_id)));

        // 3. Attempting batch 2 (+3) WITHOUT re-scanning QR is rejected
        $this->from($showUrl)
            ->post(route('cashier.checkin.record', $this->groupReservation), [
                'guest_count_arrived' => 3,
            ])
            ->assertSessionHasErrors('guest_count_arrived');

        $this->assertSame(1, $this->groupReservation->checkIns()->count());

        // 4. Scanning a different reservation QR with expected_reservation_id fails mismatch guard & does not unlock
        $this->post(route('cashier.checkin.scan'), [
            'qr_token' => $this->otherToken,
            'expected_reservation_id' => $this->groupReservation->reservations_id,
        ])
            ->assertRedirect($showUrl)
            ->assertSessionHas('checkin_qr_mismatch')
            ->assertSessionHasErrors('qr_token');

        $this->assertFalse(session()->has(CheckInController::qrBatchSessionKey($this->groupReservation->reservations_id)));

        // 5. Re-scanning matching QR unlocks batch 2 -> record +3 -> cumulative 8/20
        $this->post(route('cashier.checkin.scan'), [
            'qr_token' => $this->groupToken,
            'expected_reservation_id' => $this->groupReservation->reservations_id,
        ])
            ->assertRedirect($showUrl . '#checkin-card')
            ->assertSessionHas('checkin_scan_success');

        $this->from($showUrl)
            ->post(route('cashier.checkin.record', $this->groupReservation), [
                'guest_count_arrived' => 3,
            ])
            ->assertRedirect($showUrl)
            ->assertSessionHasNoErrors();

        $this->groupReservation->refresh();
        $this->assertSame('partially_arrived', $this->groupReservation->reservation_status);
        $this->assertSame(8, (int) $this->groupReservation->checkIns()->max('cumulative_guest_count'));

        // 6. Re-scan QR, then attempt 15 (exceeds remaining 12) -> over-quota error mentioning walk-in, and pass stays unlocked!
        $this->post(route('cashier.checkin.scan'), [
            'qr_token' => $this->groupToken,
        ])->assertSessionHas('checkin_scan_success');

        $respExcess = $this->from($showUrl)
            ->post(route('cashier.checkin.record', $this->groupReservation), [
                'guest_count_arrived' => 15,
            ]);
        $respExcess->assertSessionHasErrors('guest_count_arrived');
        $excessMsg = session('errors')->first('guest_count_arrived');
        $this->assertStringContainsString('pemesanan biasa', mb_strtolower($excessMsg));
        $this->assertTrue(session()->has(CheckInController::qrBatchSessionKey($this->groupReservation->reservations_id)));

        // 7. Submit corrected 12 -> completes 20/20 (checked_in)
        $this->from($showUrl)
            ->post(route('cashier.checkin.record', $this->groupReservation), [
                'guest_count_arrived' => 12,
            ])
            ->assertRedirect($showUrl)
            ->assertSessionHasNoErrors();

        $this->groupReservation->refresh();
        $this->assertSame('checked_in', $this->groupReservation->reservation_status);
        $this->assertSame(20, (int) $this->groupReservation->checkIns()->max('cumulative_guest_count'));

        // 8. Scanning QR again after 20/20 is full automatically rejects & writes audit log
        $this->post(route('cashier.checkin.scan'), [
            'qr_token' => $this->groupToken,
        ])
            ->assertRedirect($showUrl)
            ->assertSessionHas('checkin_quota_rejected')
            ->assertSessionHasErrors('qr_token');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'reservation_checkin_rejected_quota_full',
            'entity_type' => 'reservation',
            'entity_id' => $this->groupReservation->reservations_id,
        ]);

        // Also check the detail page renders cleanly when quota rejected & full
        $this->get($showUrl)
            ->assertOk()
            ->assertSee('Kuota Reservasi Penuh')
            ->assertSee('Arahkan ke Pemesanan Biasa');
    }
}
