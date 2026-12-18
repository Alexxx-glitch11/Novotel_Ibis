<?php

namespace Tests\Feature;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Outlet;
use App\Models\User;
use App\Services\MenuCategoryClassifier;
use Database\Seeders\AdminRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuAutoCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_classifier_matches_indonesian_and_english_outlet_categories(): void
    {
        $novotelCats = collect([
            new MenuCategory(['menu_categories_id' => 1, 'name' => 'Makanan']),
            new MenuCategory(['menu_categories_id' => 2, 'name' => 'Minuman']),
            new MenuCategory(['menu_categories_id' => 3, 'name' => 'Dessert']),
            new MenuCategory(['menu_categories_id' => 4, 'name' => 'Promosi']),
            new MenuCategory(['menu_categories_id' => 5, 'name' => 'Ice Cream']),
        ]);

        $this->assertSame('Dessert', MenuCategoryClassifier::classify('Donat Cokelat', null, $novotelCats)?->name);
        $this->assertSame('Dessert', MenuCategoryClassifier::classify('Tiramisu Classic', null, $novotelCats)?->name);
        $this->assertSame('Ice Cream', MenuCategoryClassifier::classify('Vanilla Ice Cream', null, $novotelCats)?->name);
        $this->assertSame('Minuman', MenuCategoryClassifier::classify('Es Teh Manis', null, $novotelCats)?->name);
        $this->assertSame('Minuman', MenuCategoryClassifier::classify('Cappuccino Hot', null, $novotelCats)?->name);
        $this->assertSame('Makanan', MenuCategoryClassifier::classify('Nasi Goreng Kampung', null, $novotelCats)?->name);
        $this->assertSame('Makanan', MenuCategoryClassifier::classify('Wagyu Sirloin Steak', null, $novotelCats)?->name);
        $this->assertSame('Promosi', MenuCategoryClassifier::classify('Paket Hemat Ramadhan', null, $novotelCats)?->name);
        $this->assertNull(MenuCategoryClassifier::classify('Item Misterius XYZ', null, $novotelCats));

        $ibisCats = collect([
            new MenuCategory(['menu_categories_id' => 10, 'name' => 'Food']),
            new MenuCategory(['menu_categories_id' => 11, 'name' => 'Beverage']),
            new MenuCategory(['menu_categories_id' => 12, 'name' => 'Dessert']),
        ]);

        $this->assertSame('Dessert', MenuCategoryClassifier::classify('Glazed Donut', null, $ibisCats)?->name);
        $this->assertSame('Dessert', MenuCategoryClassifier::classify('Strawberry Ice Cream', null, $ibisCats)?->name);
        $this->assertSame('Beverage', MenuCategoryClassifier::classify('Iced Latte', null, $ibisCats)?->name);
        $this->assertSame('Food', MenuCategoryClassifier::classify('Grilled Salmon', null, $ibisCats)?->name);
    }

    public function test_admin_and_manager_menu_pages_render_auto_category_and_server_fallback_works(): void
    {
        $this->seed(AdminRolePermissionSeeder::class);

        $outlet = Outlet::create(['name' => 'Novotel Food Exchange', 'code' => 'novotel', 'is_active' => true]);
        $catFood = MenuCategory::create(['outlets_id' => $outlet->outlets_id, 'name' => 'Makanan', 'is_active' => true]);
        $catDrink = MenuCategory::create(['outlets_id' => $outlet->outlets_id, 'name' => 'Minuman', 'is_active' => true]);
        $catDessert = MenuCategory::create(['outlets_id' => $outlet->outlets_id, 'name' => 'Dessert', 'is_active' => true]);

        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('admin');

        $manager = User::factory()->create(['is_active' => true, 'outlets_id' => $outlet->outlets_id]);
        $manager->assignRole('manager');
        $manager->outlets()->sync([$outlet->outlets_id]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.menu.index', ['outlet' => $outlet->outlets_id]))
            ->assertOk()
            ->assertSee('menu-auto-category.js', false)
            ->assertSee('id="menu-category-auto-hint"', false);

        $this->actingAs($manager, 'manager')
            ->get(route('manager.menu.index', ['outlet' => $outlet->outlets_id]))
            ->assertOk()
            ->assertSee('menu-auto-category.js', false)
            ->assertSee('id="menu-category-auto-hint"', false);

        // Admin creates "Donat Gula Halus" with auto category -> lands in Dessert
        $this->actingAs($admin, 'admin')
            ->post(route('admin.menu.store'), [
                'outlets_id' => $outlet->outlets_id,
                'menu_categories_id' => 'auto',
                'name' => 'Donat Gula Halus',
                'price' => 25000,
                'is_available' => '1',
            ])
            ->assertRedirect();

        $donat = MenuItem::where('name', 'Donat Gula Halus')->firstOrFail();
        $this->assertSame($catDessert->menu_categories_id, $donat->menu_categories_id);

        // Manager creates "Kopi Susu Gula Aren" with empty category -> lands in Minuman
        $this->actingAs($manager, 'manager')
            ->post(route('manager.menu.store'), [
                'outlets_id' => $outlet->outlets_id,
                'menu_categories_id' => '',
                'name' => 'Kopi Susu Gula Aren',
                'price' => 38000,
                'is_available' => '1',
            ])
            ->assertRedirect();

        $kopi = MenuItem::where('name', 'Kopi Susu Gula Aren')->firstOrFail();
        $this->assertSame($catDrink->menu_categories_id, $kopi->menu_categories_id);
        $this->assertNotSame($catFood->menu_categories_id, $kopi->menu_categories_id);
    }
}
