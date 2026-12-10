<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Outlet;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AreaSmokingPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_manager_can_mark_area_smoking_type_and_customer_sees_signs(): void
    {
        $adminRole = Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $managerRole = Role::create(['name' => 'manager', 'guard_name' => 'web']);
        Permission::create(['name' => 'admin.outlets.manage', 'guard_name' => 'web']);
        $adminRole->givePermissionTo('admin.outlets.manage');

        $admin = User::factory()->create(['email' => 'admin@test.local', 'is_active' => true]);
        $admin->assignRole($adminRole);

        $manager = User::factory()->create(['email' => 'manager@test.local', 'is_active' => true]);
        $manager->assignRole($managerRole);

        $outlet = Outlet::create([
            'name' => 'Novotel Food Exchange',
            'code' => 'novotel',
            'is_active' => true,
        ]);

        $manager->outlets()->attach($outlet->outlets_id);

        $indoor = Area::create([
            'outlets_id' => $outlet->outlets_id,
            'name' => 'Indoor',
            'is_active' => true,
        ]);

        $outdoor = Area::create([
            'outlets_id' => $outlet->outlets_id,
            'name' => 'Outdoor',
            'is_active' => true,
        ]);

        Table::create([
            'outlets_id' => $outlet->outlets_id,
            'areas_id' => $indoor->areas_id,
            'table_code' => 'I1',
            'capacity' => 4,
            'min_capacity' => 1,
            'is_active' => true,
        ]);

        Table::create([
            'outlets_id' => $outlet->outlets_id,
            'areas_id' => $outdoor->areas_id,
            'table_code' => 'O1',
            'capacity' => 4,
            'min_capacity' => 1,
            'is_active' => true,
        ]);

        // Admin menandai Indoor sebagai Free Smoking
        $this->actingAs($admin, 'admin')
            ->put(route('admin.areas.smoking', $indoor), ['smoking_type' => Area::SMOKING_FREE])
            ->assertRedirect();

        $this->assertSame(Area::SMOKING_FREE, $indoor->fresh()->smoking_type);

        // Manager menandai Outdoor sebagai Smoking Area
        $this->actingAs($manager, 'manager')
            ->put(route('manager.areas.smoking', $outdoor), ['smoking_type' => Area::SMOKING_AREA])
            ->assertRedirect();

        $this->assertSame(Area::SMOKING_AREA, $outdoor->fresh()->smoking_type);

        // Halaman pemilihan meja pelanggan menampilkan kedua sign dengan aksen hijau & merah
        $response = $this->get(route('reservasi.outlet', $outlet->code));
        $response->assertOk();
        $response->assertSee('Free Smoking');
        $response->assertSee('Smoking Area');
        $response->assertSee('emerald');
        $response->assertSee('red');
    }
}
