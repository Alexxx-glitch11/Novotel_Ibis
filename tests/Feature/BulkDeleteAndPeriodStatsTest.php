<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Outlet;
use App\Models\OutletContent;
use App\Models\Reservation;
use App\Models\Table;
use App\Models\User;
use Database\Seeders\AdminRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkDeleteAndPeriodStatsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $manager;
    private User $finance;
    private User $cashier;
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

        $this->finance = User::factory()->create(['is_active' => true, 'outlets_id' => $this->outlet->outlets_id]);
        $this->finance->assignRole('finance');
        $this->finance->outlets()->sync([$this->outlet->outlets_id]);

        $this->cashier = User::factory()->create(['is_active' => true, 'outlets_id' => $this->outlet->outlets_id]);
        $this->cashier->assignRole('cashier');
        $this->cashier->outlets()->sync([$this->outlet->outlets_id]);
    }

    public function test_bulk_delete_tables_deletes_free_and_skips_active_bookings(): void
    {
        $t1 = Table::create(['outlets_id' => $this->outlet->outlets_id, 'areas_id' => $this->area->areas_id, 'table_code' => 'A1', 'capacity' => 2, 'min_capacity' => 1, 'is_active' => true]);
        $t2 = Table::create(['outlets_id' => $this->outlet->outlets_id, 'areas_id' => $this->area->areas_id, 'table_code' => 'A2', 'capacity' => 2, 'min_capacity' => 1, 'is_active' => true]);
        $t3 = Table::create(['outlets_id' => $this->outlet->outlets_id, 'areas_id' => $this->area->areas_id, 'table_code' => 'A3', 'capacity' => 2, 'min_capacity' => 1, 'is_active' => true]);

        $activeRes = Reservation::create([
            'reservation_code' => 'RRMS-BULK01',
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
        $activeRes->tables()->attach($t3->tables_id, ['booked_seats' => 0]);

        $this->actingAs($this->manager, 'manager')
            ->post(route('manager.tables.bulk-destroy'), [
                'table_ids' => [$t1->tables_id, $t2->tables_id, $t3->tables_id],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tables', ['tables_id' => $t1->tables_id]);
        $this->assertDatabaseMissing('tables', ['tables_id' => $t2->tables_id]);
        $this->assertDatabaseHas('tables', ['tables_id' => $t3->tables_id, 'deleted_at' => null]);
    }

    public function test_bulk_delete_menus_and_events_works_for_admin_and_manager(): void
    {
        $cat = MenuCategory::create(['outlets_id' => $this->outlet->outlets_id, 'name' => 'Utama', 'is_active' => true]);
        $m1 = MenuItem::create(['outlets_id' => $this->outlet->outlets_id, 'menu_categories_id' => $cat->menu_categories_id, 'name' => 'Menu 1', 'price' => 50000, 'is_available' => true]);
        $m2 = MenuItem::create(['outlets_id' => $this->outlet->outlets_id, 'menu_categories_id' => $cat->menu_categories_id, 'name' => 'Menu 2', 'price' => 60000, 'is_available' => true]);

        $this->actingAs($this->manager, 'manager')
            ->post(route('manager.menu.bulk-destroy'), ['menu_ids' => [$m1->menu_items_id, $m2->menu_items_id]])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('menu_items', ['menu_items_id' => $m1->menu_items_id]);
        $this->assertDatabaseMissing('menu_items', ['menu_items_id' => $m2->menu_items_id]);

        $e1 = OutletContent::create(['outlets_id' => $this->outlet->outlets_id, 'content_type' => 'event', 'title' => 'Event Uji 1', 'description' => 'Desc', 'status' => 'draft']);
        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.content.bulk-destroy'), ['content_ids' => [$e1->outlet_contents_id]])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('outlet_contents', ['outlet_contents_id' => $e1->outlet_contents_id]);
    }

    public function test_all_four_roles_support_weekly_monthly_and_yearly_statistics_filter(): void
    {
        $roles = [
            ['guard' => 'admin', 'user' => $this->admin, 'route' => 'admin.dashboard'],
            ['guard' => 'manager', 'user' => $this->manager, 'route' => 'manager.dashboard'],
            ['guard' => 'finance', 'user' => $this->finance, 'route' => 'finance.dashboard'],
            ['guard' => 'cashier', 'user' => $this->cashier, 'route' => 'cashier.dashboard'],
        ];

        foreach ($roles as $role) {
            foreach (['weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'yearly' => 'Tahunan'] as $period => $label) {
                $this->actingAs($role['user'], $role['guard'])
                    ->get(route($role['route'], ['period' => $period]))
                    ->assertOk()
                    ->assertSee($label);
            }
        }
    }

    public function test_homepage_contains_hidden_staff_trigger_and_active_nav_keys(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-staff-login-trigger', false)
            ->assertSee('data-login-url="' . route('login') . '"', false)
            ->assertSee('data-nav-key="home"', false)
            ->assertSee('data-nav-key="restaurant"', false)
            ->assertDontSee('data-bg=', false);
    }
}
