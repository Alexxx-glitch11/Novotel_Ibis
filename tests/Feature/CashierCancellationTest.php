<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CancellationRequest;
use App\Models\Outlet;
use App\Models\Reservation;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CashierCancellationTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier;
    private Outlet $outlet;
    private Reservation $reservation;

    protected function setUp(): void
    {
        parent::setUp();

        config(['broadcasting.default' => 'null']);
        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'cashier', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);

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

        $table = Table::create([
            'outlets_id' => $this->outlet->outlets_id,
            'areas_id' => $area->areas_id,
            'table_code' => '01',
            'capacity' => 4,
            'min_capacity' => 1,
            'is_active' => true,
        ]);

        $this->cashier = User::factory()->create([
            'name' => 'Kasir Novotel',
            'email' => 'kasir.test@dinea.test',
            'outlets_id' => $this->outlet->outlets_id,
            'is_active' => true,
        ]);
        $this->cashier->assignRole('cashier');

        $this->reservation = Reservation::create([
            'reservation_code' => 'TEST-RES-001',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_email' => 'budi@example.com',
            'guest_count' => 4,
            'reservation_date' => now()->addDay()->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
            'reservation_status' => 'confirmed',
            'subtotal' => 200000,
            'tax_rate_percent' => 10,
            'tax_amount' => 20000,
            'service_rate_percent' => 5,
            'service_amount' => 10000,
            'total_amount' => 230000,
            'grand_total' => 230000,
        ]);
        $this->reservation->tables()->attach($table->tables_id);
    }

    public function test_cashier_can_view_cancellation_page_with_manager_layout(): void
    {
        $cr = CancellationRequest::create([
            'reservations_id' => $this->reservation->reservations_id,
            'requested_by' => 'cashier',
            'reason' => 'Tamu ada keperluan mendesak di luar kota.',
            'status' => 'pending',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->cashier, 'cashier')
            ->get(route('cashier.cancellations.index'));

        $response->assertOk();
        $response->assertSee('Permintaan pembatalan');
        $response->assertSee('Budi Santoso');
        $response->assertSee('Menunggu keputusan');
        $response->assertSee('Tamu ada keperluan mendesak di luar kota.');

        // Memastikan kasir TIDAK memiliki tombol untuk menyetujui atau menolak
        $response->assertDontSee('Setujui pembatalan');
        $response->assertDontSee('Tolak permintaan');
        $response->assertSee('Menunggu keputusan Manager');
    }

    public function test_cashier_can_submit_new_cancellation_request(): void
    {
        $response = $this->actingAs($this->cashier, 'cashier')
            ->post(route('cashier.cancellations.store'), [
                'reservations_id' => $this->reservation->reservations_id,
                'reason' => 'Pelanggan membatalkan karena jadwal penerbangan berubah.',
                'manager_note' => 'Tamu menghubungi via WhatsApp jam 14.00.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('cancellation_requests', [
            'reservations_id' => $this->reservation->reservations_id,
            'requested_by' => 'cashier',
            'status' => 'pending',
        ]);
    }

    public function test_cashier_cannot_approve_or_reject_cancellations(): void
    {
        $cr = CancellationRequest::create([
            'reservations_id' => $this->reservation->reservations_id,
            'requested_by' => 'cashier',
            'reason' => 'Tamu sakit.',
            'status' => 'pending',
            'created_at' => now(),
        ]);

        // Route cashier approve tidak ada, mencoba route manager harus gagal (redirect login / 403)
        $responseApprove = $this->actingAs($this->cashier, 'cashier')
            ->post(route('manager.cancellations.approve', $cr));

        $this->assertTrue(in_array($responseApprove->status(), [302, 403, 404], true));

        $responseReject = $this->actingAs($this->cashier, 'cashier')
            ->post(route('manager.cancellations.reject', $cr));

        $this->assertTrue(in_array($responseReject->status(), [302, 403, 404], true));

        // Status di database tetap pending
        $this->assertEquals('pending', $cr->fresh()->status);
    }

    public function test_manager_cancellations_workspace_renders_all_status_tabs_search_and_decision_flows(): void
    {
        $managerRole = Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'web']);
        $manager = User::factory()->create([
            'outlets_id' => $this->outlet->outlets_id,
            'is_active' => true,
        ]);
        $manager->assignRole($managerRole);
        $manager->outlets()->sync([$this->outlet->outlets_id]);

        $cr = CancellationRequest::create([
            'reservations_id' => $this->reservation->reservations_id,
            'requested_by' => 'cashier',
            'reason' => 'Tamu berhalangan hadir mendadak.',
            'status' => 'pending',
            'created_at' => now(),
        ]);

        foreach (['pending', 'approved', 'rejected', 'all'] as $status) {
            $this->actingAs($manager, 'manager')
                ->get(route('manager.cancellations.index', ['status' => $status, 'q' => $this->reservation->reservation_code]))
                ->assertOk();
        }

        $this->actingAs($manager, 'manager')
            ->post(route('manager.cancellations.approve', $cr), ['decision_note' => 'Disetujui sesuai konfirmasi.'])
            ->assertRedirect(route('manager.cancellations.index', [
                'status' => 'approved',
                'selected' => $cr->cancellation_requests_id,
            ]));

        $this->actingAs($manager, 'manager')
            ->get(route('manager.cancellations.index', ['status' => 'approved', 'selected' => $cr->cancellation_requests_id]))
            ->assertOk()
            ->assertSee('Pembatalan Disetujui')
            ->assertSee('Disetujui sesuai konfirmasi.');
    }
}
