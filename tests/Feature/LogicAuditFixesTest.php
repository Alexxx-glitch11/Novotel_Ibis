<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CancellationRequest;
use App\Models\Outlet;
use App\Models\Reservation;
use App\Models\Table;
use App\Models\User;
use Database\Seeders\AdminRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogicAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $manager;
    private Outlet $outlet;
    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AdminRolePermissionSeeder::class);

        $this->outlet = Outlet::create(['name' => 'Novotel Food Exchange', 'code' => 'novotel', 'is_active' => true]);
        $this->area = Area::create(['outlets_id' => $this->outlet->outlets_id, 'name' => 'Indoor', 'is_active' => true]);

        $this->admin = User::factory()->create(['is_active' => true]);
        $this->admin->assignRole('admin');

        $this->manager = User::factory()->create(['is_active' => true, 'outlets_id' => $this->outlet->outlets_id]);
        $this->manager->assignRole('manager');
        $this->manager->outlets()->sync([$this->outlet->outlets_id]);
    }

    public function test_table_with_completed_reservation_can_be_deleted_while_preserving_history(): void
    {
        $table = Table::create([
            'outlets_id' => $this->outlet->outlets_id,
            'areas_id' => $this->area->areas_id,
            'table_code' => 'A1',
            'capacity' => 4,
            'min_capacity' => 1,
            'is_active' => true,
        ]);

        $reservation = Reservation::create([
            'reservation_code' => 'RRMS-DONE01',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Tamu Selesai',
            'customer_phone' => '08123456789',
            'customer_email' => 'selesai@example.com',
            'guest_count' => 2,
            'reservation_date' => now()->subDay()->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
            'reservation_status' => 'completed',
            'subtotal' => 100000,
            'service_rate_percent' => 5,
            'service_amount' => 5000,
            'tax_rate_percent' => 10,
            'tax_amount' => 10000,
            'grand_total' => 115000,
        ]);
        $reservation->tables()->attach($table->tables_id, ['booked_seats' => 0]);

        $response = $this->actingAs($this->manager, 'manager')
            ->delete(route('manager.tables.destroy', $table));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSoftDeleted('tables', ['tables_id' => $table->tables_id]);

        // Riwayat reservasi lama tetap menampilkan kode meja A1
        $this->assertSame('A1', $reservation->fresh()->tables->first()?->table_code);
    }

    public function test_table_with_active_reservation_cannot_be_deleted_or_structurally_edited(): void
    {
        $table = Table::create([
            'outlets_id' => $this->outlet->outlets_id,
            'areas_id' => $this->area->areas_id,
            'table_code' => 'B1',
            'capacity' => 4,
            'min_capacity' => 1,
            'is_active' => true,
        ]);

        $reservation = Reservation::create([
            'reservation_code' => 'RRMS-ACTV01',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Tamu Aktif',
            'customer_phone' => '08123456789',
            'customer_email' => 'aktif@example.com',
            'guest_count' => 2,
            'reservation_date' => now()->addDay()->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
            'reservation_status' => 'confirmed',
            'subtotal' => 100000,
            'service_rate_percent' => 5,
            'service_amount' => 5000,
            'tax_rate_percent' => 10,
            'tax_amount' => 10000,
            'grand_total' => 115000,
        ]);
        $reservation->tables()->attach($table->tables_id, ['booked_seats' => 0]);

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.tables.destroy', $table))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('tables', ['tables_id' => $table->tables_id]);

        $this->actingAs($this->manager, 'manager')
            ->put(route('manager.tables.update', $table), [
                'outlets_id' => $this->outlet->outlets_id,
                'areas_id' => $this->area->areas_id,
                'visibility' => Table::VISIBILITY_PUBLIC,
                'booking_unit' => Table::UNIT_TABLE,
                'table_code' => 'B99',
                'capacity' => 8,
                'min_capacity' => 1,
                'is_active' => 1,
            ])
            ->assertSessionHas('error');

        $this->assertSame('B1', $table->fresh()->table_code);
    }

    public function test_manager_cannot_approve_cancellation_for_completed_reservation(): void
    {
        $reservation = Reservation::create([
            'reservation_code' => 'RRMS-COMP02',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Tamu Selesai 2',
            'customer_phone' => '08123456789',
            'customer_email' => 'selesai2@example.com',
            'guest_count' => 2,
            'reservation_date' => now()->toDateString(),
            'start_time' => '12:00:00',
            'end_time' => '14:00:00',
            'reservation_status' => 'completed',
            'subtotal' => 100000,
            'service_rate_percent' => 5,
            'service_amount' => 5000,
            'tax_rate_percent' => 10,
            'tax_amount' => 10000,
            'grand_total' => 115000,
        ]);

        $cancelReq = CancellationRequest::create([
            'reservations_id' => $reservation->reservations_id,
            'requested_by' => 'customer',
            'reason' => 'Perubahan jadwal',
            'status' => 'pending',
        ]);

        $this->actingAs($this->manager, 'manager')
            ->post(route('manager.cancellations.approve', $cancelReq), ['decision_note' => 'OK'])
            ->assertSessionHasErrors('decision_note');

        $this->assertSame('completed', $reservation->fresh()->reservation_status);
        $this->assertSame('pending', $cancelReq->fresh()->status);
    }

    public function test_admin_can_delete_inactive_admin_even_when_only_one_active_admin_exists(): void
    {
        $inactiveAdmin = User::factory()->create(['is_active' => false]);
        $inactiveAdmin->assignRole('admin');

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.users.destroy', $inactiveAdmin))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['users_id' => $inactiveAdmin->users_id]);
    }
}
