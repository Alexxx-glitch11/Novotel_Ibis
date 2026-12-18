<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CancellationRequest;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Outlet;
use App\Models\OutletContent;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Table;
use App\Models\TaxServiceRate;
use App\Models\User;
use Database\Seeders\AdminRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncParityAndGuardsTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private Area $area;
    private User $admin;
    private User $manager;
    private User $finance;
    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();
        config(['broadcasting.default' => 'null']);
        $this->seed(AdminRolePermissionSeeder::class);

        $this->outlet = Outlet::create(['name' => 'Novotel Food Exchange', 'code' => 'novotel', 'is_active' => true]);
        $this->area = Area::create(['outlets_id' => $this->outlet->outlets_id, 'name' => 'Indoor', 'is_active' => true]);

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
    }

    public function test_cashier_cannot_change_customer_chosen_seat_but_can_assign_for_group_exceeding_capacity(): void
    {
        $t1 = Table::create(['outlets_id' => $this->outlet->outlets_id, 'areas_id' => $this->area->areas_id, 'table_code' => '01', 'capacity' => 4, 'min_capacity' => 1, 'is_active' => true]);
        $t2 = Table::create(['outlets_id' => $this->outlet->outlets_id, 'areas_id' => $this->area->areas_id, 'table_code' => '02', 'capacity' => 4, 'min_capacity' => 1, 'is_active' => true]);
        $t3 = Table::create(['outlets_id' => $this->outlet->outlets_id, 'areas_id' => $this->area->areas_id, 'table_code' => '03', 'capacity' => 4, 'min_capacity' => 1, 'is_active' => true]);

        // 1. Reservasi normal (2 tamu, sudah pilih Meja 01 berkapasitas 4, maxSingle = 4) -> KASIR DILARANG GANTI MEJA
        $normalRes = Reservation::create([
            'reservation_code' => 'RRMS-NORM-01',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Budi Normal',
            'customer_email' => 'budi@example.test',
            'customer_phone' => '08123456789',
            'reservation_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'start_time' => '18:00',
            'end_time' => '20:00',
            'guest_count' => 2,
            'reservation_status' => 'confirmed',
            'subtotal' => 50000,
            'tax_amount' => 5500,
            'service_amount' => 5000,
            'grand_total' => 60500,
        ]);
        $normalRes->tables()->sync([$t1->tables_id]);

        $this->actingAs($this->cashier, 'cashier')
            ->get(route('cashier.reservations.show', $normalRes))
            ->assertOk()
            ->assertSee('Tempat Duduk Terkunci')
            ->assertDontSee('id="cashier-table-assign-card"', false);

        $this->actingAs($this->cashier, 'cashier')
            ->post(route('cashier.reservations.assign-tables', $normalRes), [
                'mode' => 'manual',
                'table_ids' => [$t2->tables_id],
            ])
            ->assertSessionHasErrors('table_ids');

        $this->assertEquals([$t1->tables_id], $normalRes->fresh()->tables->pluck('tables_id')->all());

        // 2. Reservasi rombongan (6 tamu > maxSingle 4 kursi, belum ada meja) -> KASIR BOLEH MENETAPKAN & MENGGABUNGKAN MEJA
        $groupRes = Reservation::create([
            'reservation_code' => 'RRMS-GRP-01',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Rombongan Enam',
            'customer_email' => 'grp@example.test',
            'customer_phone' => '08123456788',
            'reservation_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'start_time' => '18:00',
            'end_time' => '20:00',
            'guest_count' => 6,
            'reservation_status' => 'confirmed',
            'subtotal' => 250000,
            'tax_amount' => 27500,
            'service_amount' => 25000,
            'grand_total' => 302500,
        ]);

        $this->actingAs($this->cashier, 'cashier')
            ->get(route('cashier.reservations.show', $groupRes))
            ->assertOk()
            ->assertSee('id="cashier-table-assign-card"', false);

        $this->actingAs($this->cashier, 'cashier')
            ->post(route('cashier.reservations.assign-tables', $groupRes), [
                'mode' => 'manual',
                'table_ids' => [$t2->tables_id, $t3->tables_id],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing([$t2->tables_id, $t3->tables_id], $groupRes->fresh()->tables->pluck('tables_id')->all());
    }

    public function test_table_checkboxes_event_delete_buttons_and_non_mirrored_qr_render_on_both_admin_and_manager(): void
    {
        Table::create(['outlets_id' => $this->outlet->outlets_id, 'areas_id' => $this->area->areas_id, 'table_code' => 'A1', 'capacity' => 2, 'min_capacity' => 1, 'is_active' => true]);
        OutletContent::create(['outlets_id' => $this->outlet->outlets_id, 'content_type' => 'event', 'title' => 'Gala Test', 'description' => 'Desc', 'status' => 'published']);

        $this->actingAs($this->manager, 'manager')->get(route('manager.tables.index'))
            ->assertOk()
            ->assertSee('id="manager-table-select-all"', false)
            ->assertSee('id="manager-table-list-bulk-form"', false);

        $this->actingAs($this->admin, 'admin')->get(route('admin.tables.index'))
            ->assertOk()
            ->assertSee('id="admin-table-select-all"', false)
            ->assertSee('id="admin-table-list-bulk-form"', false);

        $this->actingAs($this->manager, 'manager')->get(route('manager.events.index'))
            ->assertOk()
            ->assertSee('id="manager-content-select-all"', false)
            ->assertSee('title="Hapus Gala Test"', false);

        $this->actingAs($this->admin, 'admin')->get(route('admin.content.index'))
            ->assertOk()
            ->assertSee('id="admin-content-select-all"', false)
            ->assertSee('title="Hapus Gala Test"', false);

        $this->actingAs($this->cashier, 'cashier')->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee('id="qr-modal-flip-cam"', false);

        $this->actingAs($this->admin, 'admin')->get(route('admin.reservations.index'))
            ->assertOk()
            ->assertSee('id="ar-scan-flip"', false);
    }

    public function test_period_filters_work_across_reports_reservations_history_and_admin_syncs_with_manager(): void
    {
        foreach (['weekly', 'monthly', 'yearly'] as $period) {
            $this->actingAs($this->admin, 'admin')->get(route('admin.reports.index', ['period' => $period]))->assertOk();
            $this->actingAs($this->manager, 'manager')->get(route('manager.reports.index', ['period' => $period]))->assertOk();
            $this->actingAs($this->finance, 'finance')->get(route('finance.reports.index', ['period' => $period]))->assertOk();
            $this->actingAs($this->admin, 'admin')->get(route('admin.reservations.index', ['period' => $period]))->assertOk();
            $this->actingAs($this->manager, 'manager')->get(route('manager.reservations.index', ['period' => $period]))->assertOk();
            $this->actingAs($this->admin, 'admin')->get(route('admin.audit.index', ['period' => $period]))->assertOk();
            $this->actingAs($this->finance, 'finance')->get(route('finance.history.index', ['period' => $period]))->assertOk();
            $this->actingAs($this->cashier, 'cashier')->get(route('cashier.reservations.index', ['period' => $period]))->assertOk();
            $this->actingAs($this->cashier, 'cashier')->get(route('cashier.history.index', ['period' => $period]))->assertOk();
        }
        $this->actingAs($this->manager, 'manager')->get(route('manager.activities.index', ['range' => '1y']))->assertOk();

        // Kalender custom dari tanggal - sampai tanggal di Laporan Admin & Manager
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.reports.index', ['from' => '2026-11-01', 'to' => '2026-12-15']))
            ->assertOk()
            ->assertSee('name="from"', false)
            ->assertSee('name="to"', false);

        // Event yang punya reservasi selesai/batal (mis. Round Table Gala Dinner) tetap BISA dihapus & hilang dari daftar, riwayat tetap utuh
        $pastEvent = OutletContent::create([
            'outlets_id' => $this->outlet->outlets_id,
            'content_type' => 'event',
            'title' => 'Round Table Gala Dinner',
            'description' => 'Event selesai',
            'status' => 'published',
            'uses_custom_layout' => true,
        ]);
        Table::create([
            'outlets_id' => $this->outlet->outlets_id,
            'outlet_contents_id' => $pastEvent->outlet_contents_id,
            'visibility' => Table::VISIBILITY_EVENT_ONLY,
            'table_code' => 'RT-01',
            'capacity' => 6,
            'min_capacity' => 1,
            'is_active' => true,
        ]);
        $pastRes = Reservation::create([
            'reservation_code' => 'RRMS-RT-DONE',
            'outlets_id' => $this->outlet->outlets_id,
            'outlet_contents_id' => $pastEvent->outlet_contents_id,
            'customer_name' => 'Tamu Selesai',
            'customer_email' => 'done@example.test',
            'customer_phone' => '0811111112',
            'reservation_date' => now('Asia/Jakarta')->subDays(5)->toDateString(),
            'start_time' => '19:00',
            'end_time' => '21:00',
            'guest_count' => 4,
            'reservation_status' => 'completed',
            'subtotal' => 200000,
            'tax_amount' => 22000,
            'service_amount' => 20000,
            'grand_total' => 242000,
        ]);

        $this->actingAs($this->admin, 'admin')
            ->delete(route('admin.content.destroy', $pastEvent))
            ->assertRedirect(route('admin.content.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('outlet_contents', ['outlet_contents_id' => $pastEvent->outlet_contents_id]);
        $this->assertSame('Round Table Gala Dinner', $pastRes->fresh()->eventContent?->title);

        // Admin <-> Manager sync: Admin updates tax/service rate -> Manager immediately sees exact same rate
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.tax-service.update', $this->outlet), [
                'tax_rate' => 12,
                'service_rate' => 8,
                'effective_from' => now('Asia/Jakarta')->toDateString(),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $latest = TaxServiceRate::latestFor($this->outlet->outlets_id);
        $this->assertEquals(12.0, (float) $latest->tax_rate);
        $this->assertEquals(8.0, (float) $latest->service_rate);

        $this->actingAs($this->manager, 'manager')
            ->get(route('manager.tax-service.index'))
            ->assertOk()
            ->assertSee('value="12"', false)
            ->assertSee('value="8"', false);

        // Admin can approve pending cancellation directly and it syncs everywhere
        $res = Reservation::create([
            'reservation_code' => 'RRMS-SYNC-CANC',
            'outlets_id' => $this->outlet->outlets_id,
            'customer_name' => 'Tamu Batal',
            'customer_email' => 'batal@example.test',
            'customer_phone' => '0811111111',
            'reservation_date' => now('Asia/Jakarta')->addDay()->toDateString(),
            'start_time' => '19:00',
            'end_time' => '21:00',
            'guest_count' => 2,
            'reservation_status' => 'confirmed',
            'subtotal' => 100000,
            'tax_amount' => 12000,
            'service_amount' => 8000,
            'grand_total' => 120000,
        ]);
        $cr = CancellationRequest::create([
            'reservations_id' => $res->reservations_id,
            'requested_by' => 'cashier',
            'reason' => 'Tamu berhalangan',
            'status' => 'pending',
            'created_at' => now(),
        ]);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.cancellations.approve', $cr), ['decision_note' => 'Disetujui Admin'])
            ->assertRedirect(route('admin.reservations.show', ['reservation' => $res->reservations_id]))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $res->fresh()->reservation_status);
        $this->assertSame('approved', $cr->fresh()->status);

        // Unified custom layout checkbox (no separate allows_seat_booking checkbox) + auto-sync seat mode from floor plan units
        $this->actingAs($this->manager, 'manager')->get(route('manager.events.index', ['create' => 1]))
            ->assertOk()
            ->assertSee('name="uses_custom_layout"', false)
            ->assertDontSee('name="allows_seat_booking"', false);

        $this->actingAs($this->admin, 'admin')->get(route('admin.content.index', ['create' => 1]))
            ->assertOk()
            ->assertSee('name="uses_custom_layout"', false)
            ->assertDontSee('name="allows_seat_booking"', false);

        $uniEvent = OutletContent::create([
            'outlets_id' => $this->outlet->outlets_id,
            'content_type' => 'event',
            'title' => 'Concert Seat Test',
            'description' => 'Desc',
            'status' => 'published',
            'uses_custom_layout' => true,
            'allows_seat_booking' => false,
        ]);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.content.custom-tables.store', $uniEvent), [
                'table_code' => 'A1-A2',
                'booking_unit' => Table::UNIT_SEAT,
                'capacity' => 1,
                'min_capacity' => 1,
            ])
            ->assertRedirect();

        $this->assertTrue((bool) $uniEvent->fresh()->allows_seat_booking);

        foreach ($uniEvent->customTables()->get() as $seat) {
            $this->actingAs($this->admin, 'admin')
                ->delete(route('admin.content.custom-tables.destroy', [$uniEvent, $seat]))
                ->assertRedirect();
        }

        $this->assertFalse((bool) $uniEvent->fresh()->allows_seat_booking);
    }

    public function test_finance_reports_custom_date_range_adapts_chart_and_filters_rejected_count(): void
    {
        $makeReservation = function (string $code, string $date, int $total): Reservation {
            return Reservation::create([
                'reservation_code' => $code,
                'outlets_id' => $this->outlet->outlets_id,
                'customer_name' => 'Tamu ' . $code,
                'customer_email' => strtolower($code) . '@example.test',
                'customer_phone' => '08123456700',
                'reservation_date' => $date,
                'start_time' => '18:00',
                'end_time' => '20:00',
                'guest_count' => 2,
                'reservation_status' => 'confirmed',
                'subtotal' => $total,
                'tax_amount' => 0,
                'service_amount' => 0,
                'grand_total' => $total,
            ]);
        };

        $rPaid1 = $makeReservation('RRMS-FIN-P1', '2026-11-10', 150000);
        $rPaid2 = $makeReservation('RRMS-FIN-P2', '2026-12-05', 250000);
        $rRejIn = $makeReservation('RRMS-FIN-R1', '2026-12-02', 100000);
        $rRejOut = $makeReservation('RRMS-FIN-R2', '2026-09-15', 100000);

        $p1 = Payment::create([
            'reservations_id' => $rPaid1->reservations_id,
            'payment_method' => 'bank_transfer',
            'bank_destination' => 'BCA 1234567890',
            'amount' => 150000,
            'payment_status' => 'paid',
            'verified_at' => '2026-11-10 12:00:00',
        ]);
        $p2 = Payment::create([
            'reservations_id' => $rPaid2->reservations_id,
            'payment_method' => 'bank_transfer',
            'bank_destination' => 'BCA 1234567890',
            'amount' => 250000,
            'payment_status' => 'paid',
            'verified_at' => '2026-12-05 14:00:00',
        ]);
        $rIn = Payment::create([
            'reservations_id' => $rRejIn->reservations_id,
            'payment_method' => 'bank_transfer',
            'bank_destination' => 'BCA 1234567890',
            'amount' => 100000,
            'payment_status' => 'rejected',
            'verified_at' => '2026-12-02 10:00:00',
        ]);
        $rOut = Payment::create([
            'reservations_id' => $rRejOut->reservations_id,
            'payment_method' => 'bank_transfer',
            'bank_destination' => 'BCA 1234567890',
            'amount' => 100000,
            'payment_status' => 'rejected',
            'verified_at' => '2026-09-15 10:00:00',
        ]);
        $rOut->created_at = '2026-09-15 10:00:00';
        $rOut->save();

        $response = $this->actingAs($this->finance, 'finance')
            ->get(route('finance.reports.index', ['from' => '2026-11-01', 'to' => '2026-12-15']));

        $response->assertOk();
        $response->assertViewHas('rejectedCount', 1);
        $this->assertEquals(400000.0, (float) $response->viewData('verifiedRevenue'));
        $response->assertViewHas('chartTrendLabel', 'Rentang tanggal pilihan');
        $bars = collect($response->viewData('bars'));
        $this->assertNotEmpty($bars);
        $this->assertSame(400000, (int) $bars->sum('value'));
    }

    public function test_manager_can_delete_empty_menu_category_but_blocked_when_category_has_active_items(): void
    {
        $emptyCategory = MenuCategory::create([
            'outlets_id' => $this->outlet->outlets_id,
            'name' => 'Kategori Kosong',
            'is_active' => true,
        ]);

        $usedCategory = MenuCategory::create([
            'outlets_id' => $this->outlet->outlets_id,
            'name' => 'Kategori Aktif',
            'is_active' => true,
        ]);

        MenuItem::create([
            'outlets_id' => $this->outlet->outlets_id,
            'menu_categories_id' => $usedCategory->menu_categories_id,
            'name' => 'Nasi Goreng Hotel',
            'price' => 85000,
            'is_available' => true,
        ]);

        $this->actingAs($this->manager, 'manager')
            ->delete(route('manager.menu-categories.destroy', $emptyCategory))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('menu_categories', ['menu_categories_id' => $emptyCategory->menu_categories_id]);

        $this->actingAs($this->manager, 'manager')
            ->delete(route('manager.menu-categories.destroy', $usedCategory))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('menu_categories', ['menu_categories_id' => $usedCategory->menu_categories_id, 'is_active' => true]);
    }
}
