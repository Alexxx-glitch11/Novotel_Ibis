<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\OutletContent;
use App\Models\User;
use App\Services\ReservationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ManagedImageUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->admin = User::factory()->create(['is_active' => true]);
        $role = Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::create(['name' => 'admin.outlets.manage', 'guard_name' => 'web']));
        $role->givePermissionTo(Permission::create(['name' => 'admin.content.manage', 'guard_name' => 'web']));
        $this->admin->assignRole($role);
    }

    public function test_hero_slides_have_no_implicit_static_image_defaults(): void
    {
        $this->assertSame([], app(ReservationSettings::class)->heroSlides());
    }

    public function test_uploaded_hero_images_are_converted_to_webp(): void
    {
        Storage::fake('public');
        app(ReservationSettings::class)->addHeroUploadedSlides([
            UploadedFile::fake()->image('hero.png', 80, 60),
        ]);

        $slide = app(ReservationSettings::class)->heroSlides()[0];
        $this->assertStringEndsWith('.webp', $slide['file']);
        Storage::disk('public')->assertExists($slide['file']);
    }

    public function test_public_homepage_uses_managed_media_without_static_hero_files(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee('images/hero/FE1.jpg');
        $response->assertSee('linear-gradient(135deg,#21205c 0%,#49477f 52%,#8b7890 100%)', false);
    }

    public function test_admin_can_create_outlet_with_a_webp_photo(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin, 'admin')->post(route('admin.outlets.store'), [
            'name' => 'Novotel Food Exchange',
            'code' => 'novotel',
            'image' => UploadedFile::fake()->image('outlet.png', 80, 60),
        ])->assertSessionHasNoErrors();

        $outlet = Outlet::where('code', 'novotel')->firstOrFail();
        $this->assertStringEndsWith('.webp', $outlet->image_path);
        Storage::disk('public')->assertExists($outlet->image_path);
    }

    public function test_admin_stores_promotion_card_photo_as_webp(): void
    {
        Storage::fake('public');
        $outlet = Outlet::create(['name' => 'Ibis Kitchen', 'code' => 'ibis', 'is_active' => true]);

        $this->actingAs($this->admin, 'admin')->post(route('admin.content.store'), [
            'outlets_id' => $outlet->outlets_id,
            'content_type' => 'promotion',
            'title' => 'Menu Spesial',
            'description' => 'Promo akhir pekan',
            'status' => 'draft',
            'image' => UploadedFile::fake()->image('promo.png', 80, 60),
        ])->assertSessionHasNoErrors();

        $content = OutletContent::where('title', 'Menu Spesial')->firstOrFail();
        $this->assertStringEndsWith('.webp', $content->image_path);
        Storage::disk('public')->assertExists($content->image_path);
    }

    public function test_manager_can_replace_the_image_for_an_assigned_outlet(): void
    {
        Storage::fake('public');
        $outlet = Outlet::create(['name' => 'Novotel Food Exchange', 'code' => 'novotel', 'is_active' => true]);
        $manager = User::factory()->create(['is_active' => true, 'outlets_id' => $outlet->outlets_id]);
        $manager->assignRole(Role::create(['name' => 'manager', 'guard_name' => 'web']));

        $this->actingAs($manager, 'manager')->post(route('manager.outlets.image', $outlet), [
            'image' => UploadedFile::fake()->image('outlet.jpg', 80, 60),
        ])->assertSessionHasNoErrors();

        $outlet->refresh();
        $this->assertStringEndsWith('.webp', $outlet->image_path);
        Storage::disk('public')->assertExists($outlet->image_path);
    }

    public function test_manager_cannot_replace_an_unassigned_outlet_image(): void
    {
        Storage::fake('public');
        $outlet = Outlet::create(['name' => 'Ibis Kitchen', 'code' => 'ibis', 'is_active' => true]);
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole(Role::create(['name' => 'manager', 'guard_name' => 'web']));

        $this->actingAs($manager, 'manager')->post(route('manager.outlets.image', $outlet), [
            'image' => UploadedFile::fake()->image('outlet.jpg', 80, 60),
        ])->assertForbidden();

        $this->assertNull($outlet->fresh()->image_path);
    }
}
