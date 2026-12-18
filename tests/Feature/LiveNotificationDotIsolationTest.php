<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CancellationRequest;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\AdminRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveNotificationDotIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AdminRolePermissionSeeder::class);
    }

    private function makeStaff(string $role, Outlet $outlet): User
    {
        $user = User::factory()->create([
            'is_active' => true,
            'outlets_id' => $role === 'admin' ? null : $outlet->outlets_id,
        ]);
        $user->assignRole($role);
        if ($role !== 'admin') {
            $user->outlets()->syncWithoutDetaching([$outlet->outlets_id]);
        }

        return $user;
    }

    public function test_each_domain_event_only_updates_its_own_channel_signature(): void
    {
        $outlet = Outlet::create(['name' => 'Novotel Food Exchange', 'code' => 'novotel', 'is_active' => true]);
        $admin = $this->makeStaff('admin', $outlet);

        $before = $this->actingAs($admin, 'admin')->getJson(route('admin.live-status'))->assertOk()->json('channels');

        // 1. Audit log baru (mis. ubah tarif / setting) tidak mengubah channel reservasi/pembayaran/batal/check-in
        AuditLog::create([
            'users_id' => $admin->users_id,
            'action' => 'tax_updated',
            'entity_type' => 'tax_service_rate',
            'entity_id' => 1,
        ]);
        $afterAudit = $this->actingAs($admin, 'admin')->getJson(route('admin.live-status'))->assertOk()->json('channels');
        $this->assertNotSame($before['audit']['signature'], $afterAudit['audit']['signature']);
        $this->assertSame($before['reservations']['signature'], $afterAudit['reservations']['signature']);
        $this->assertSame($before['payments']['signature'], $afterAudit['payments']['signature']);
        $this->assertSame($before['payments_history']['signature'], $afterAudit['payments_history']['signature']);
        $this->assertSame($before['cancellations']['signature'], $afterAudit['cancellations']['signature']);
        $this->assertSame($before['checkins']['signature'], $afterAudit['checkins']['signature']);

        // 2. Reservasi baru HANYA mengubah reservations (tidak menyalakan checkins/cancellations/payments)
        $reservation = Reservation::create([
            'reservation_code' => 'RRMS-ISO-01',
            'outlets_id' => $outlet->outlets_id,
            'customer_name' => 'Tamu Uji',
            'customer_email' => 'tamu@example.test',
            'customer_phone' => '08123456789',
            'reservation_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'start_time' => '19:00',
            'end_time' => '21:00',
            'guest_count' => 2,
            'reservation_status' => 'pending_payment',
            'subtotal' => 100000,
            'tax_amount' => 11000,
            'service_amount' => 10000,
            'grand_total' => 121000,
        ]);
        $afterRes = $this->actingAs($admin, 'admin')->getJson(route('admin.live-status'))->assertOk()->json('channels');
        $this->assertNotSame($afterAudit['reservations']['signature'], $afterRes['reservations']['signature']);
        $this->assertSame($afterAudit['checkins']['signature'], $afterRes['checkins']['signature']);
        $this->assertSame($afterAudit['cancellations']['signature'], $afterRes['cancellations']['signature']);
        $this->assertSame($afterAudit['payments']['signature'], $afterRes['payments']['signature']);
        $this->assertSame($afterAudit['payments_history']['signature'], $afterRes['payments_history']['signature']);

        // 3. Bukti bayar pending_verification HANYA mengubah payments (TIDAK mengubah payments_history)
        Payment::create([
            'reservations_id' => $reservation->reservations_id,
            'amount' => 121000,
            'payment_method' => 'bank_transfer',
            'bank_destination' => 'BCA',
            'payment_status' => 'pending_verification',
        ]);
        $afterPay = $this->actingAs($admin, 'admin')->getJson(route('admin.live-status'))->assertOk()->json('channels');
        $this->assertNotSame($afterRes['payments']['signature'], $afterPay['payments']['signature']);
        $this->assertSame($afterRes['payments_history']['signature'], $afterPay['payments_history']['signature']);
        $this->assertSame($afterRes['cancellations']['signature'], $afterPay['cancellations']['signature']);
        $this->assertSame($afterRes['checkins']['signature'], $afterPay['checkins']['signature']);

        // 4. Pengajuan pembatalan HANYA mengubah cancellations (TIDAK mengubah reservations/checkins/payments)
        CancellationRequest::create([
            'reservations_id' => $reservation->reservations_id,
            'requested_by' => 'cashier',
            'reason' => 'Tamu berhalangan hadir',
            'status' => 'pending',
            'created_at' => now(),
        ]);
        $afterCancel = $this->actingAs($admin, 'admin')->getJson(route('admin.live-status'))->assertOk()->json('channels');
        $this->assertNotSame($afterPay['cancellations']['signature'], $afterCancel['cancellations']['signature']);
        $this->assertSame($afterPay['reservations']['signature'], $afterCancel['reservations']['signature']);
        $this->assertSame($afterPay['payments']['signature'], $afterCancel['payments']['signature']);
        $this->assertSame($afterPay['payments_history']['signature'], $afterCancel['payments_history']['signature']);
        $this->assertSame($afterPay['checkins']['signature'], $afterCancel['checkins']['signature']);
    }

    public function test_sidebars_only_render_red_dots_on_specific_actionable_menus(): void
    {
        $outlet = Outlet::create(['name' => 'Novotel Food Exchange', 'code' => 'novotel', 'is_active' => true]);

        $admin = $this->makeStaff('admin', $outlet);
        $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-live-dot="reservations"', false)
            ->assertSee('data-live-dot="cancellations"', false)
            ->assertDontSee('data-live-dot="dashboard"', false)
            ->assertDontSee('data-live-dot="audit"', false);

        $manager = $this->makeStaff('manager', $outlet);
        $this->actingAs($manager, 'manager')->get(route('manager.dashboard'))
            ->assertOk()
            ->assertSee('data-live-dot="reservations"', false)
            ->assertSee('data-live-dot="cancellations"', false)
            ->assertDontSee('data-live-dot="dashboard"', false)
            ->assertDontSee('data-live-dot="reports"', false)
            ->assertDontSee('data-live-dot="audit"', false);

        $finance = $this->makeStaff('finance', $outlet);
        $this->actingAs($finance, 'finance')->get(route('finance.dashboard'))
            ->assertOk()
            ->assertSee('data-live-dot="payments"', false)
            ->assertSee('data-live-dot="payments_history"', false)
            ->assertDontSee('data-live-dot="dashboard"', false)
            ->assertDontSee('data-live-dot="reports"', false);

        $cashier = $this->makeStaff('cashier', $outlet);
        $this->actingAs($cashier, 'cashier')->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee('data-live-dot="reservations"', false)
            ->assertSee('data-live-dot="checkins"', false)
            ->assertSee('data-live-dot="cancellations"', false)
            ->assertDontSee('data-live-dot="dashboard"', false);
    }
}
