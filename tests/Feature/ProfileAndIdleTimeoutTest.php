<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProfileAndIdleTimeoutTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;

    protected function setUp(): void
    {
        parent::setUp();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->outlet = Outlet::create([
            'name' => 'Novotel Food Exchange',
            'code' => 'novotel',
            'is_active' => true,
        ]);
    }

    private function makePortalUser(string $roleName, string $email): User
    {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $user = User::factory()->create([
            'name' => 'Staf Awal',
            'email' => $email,
            'password' => 'secret123',
            'outlets_id' => $this->outlet->outlets_id,
            'is_active' => true,
        ]);
        $user->assignRole($role);
        $user->outlets()->syncWithoutDetaching([$this->outlet->outlets_id]);

        return $user;
    }

    public function test_manager_can_update_own_profile_and_avatar_and_action_is_audited(): void
    {
        Storage::fake('public');
        $manager = $this->makePortalUser('manager', 'mgr-prof@test.local');

        $this->actingAs($manager, 'manager')
            ->get(route('manager.profile.edit'))
            ->assertOk()
            ->assertSee('Profil & Keamanan Akun');

        $this->actingAs($manager, 'manager')
            ->put(route('manager.profile.update'), [
                'name' => 'Manajer Baru',
                'email' => 'mgr-baru@test.local',
                'phone_number' => '081299998888',
                'avatar' => UploadedFile::fake()->image('foto.jpg', 200, 200),
            ])
            ->assertRedirect(route('manager.profile.edit'))
            ->assertSessionHas('success');

        $manager->refresh();
        $this->assertSame('Manajer Baru', $manager->name);
        $this->assertSame('mgr-baru@test.local', $manager->email);
        $this->assertSame('081299998888', $manager->phone_number);
        $this->assertNotNull($manager->avatar_path);
        Storage::disk('public')->assertExists($manager->avatar_path);
        $this->assertDatabaseHas('audit_logs', [
            'users_id' => $manager->users_id,
            'action' => 'profile_updated',
        ]);
    }

    public function test_user_can_change_own_password_and_wrong_current_password_is_rejected(): void
    {
        $finance = $this->makePortalUser('finance', 'fin-pwd@test.local');

        // Kata sandi lama salah -> ditolak
        $this->actingAs($finance, 'finance')
            ->from(route('finance.profile.edit'))
            ->put(route('finance.profile.password'), [
                'current_password' => 'salah123',
                'password' => 'baruAman99',
                'password_confirmation' => 'baruAman99',
            ])
            ->assertRedirect(route('finance.profile.edit'))
            ->assertSessionHasErrors('current_password');

        // Kata sandi lama benar -> diperbarui & tetap login
        $this->actingAs($finance, 'finance')
            ->put(route('finance.profile.password'), [
                'current_password' => 'secret123',
                'password' => 'baruAman99',
                'password_confirmation' => 'baruAman99',
            ])
            ->assertRedirect(route('finance.profile.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('baruAman99', $finance->refresh()->password));
        $this->assertDatabaseHas('audit_logs', [
            'users_id' => $finance->users_id,
            'action' => 'password_changed',
        ]);
    }

    public function test_idle_session_over_twenty_minutes_auto_logs_out_even_with_live_status_polling(): void
    {
        $manager = $this->makePortalUser('manager', 'mgr-idle@test.local');

        $this->startSession();
        $this->withCookie(config('session.cookie'), session()->getId());

        // Login via /login -> menginisialisasi last_activity_at.manager
        $this->post(route('login.store'), [
            'email' => 'mgr-idle@test.local',
            'password' => 'secret123',
        ])->assertRedirect(route('manager.dashboard'));

        // Polling latar belakang pada menit ke-10 TIDAK memperpanjang waktu aktif
        $this->travel(10)->minutes();
        $this->getJson(route('manager.live-status'))->assertOk();

        // Setelah total 21 menit tanpa interaksi nyata (> 20 menit default):
        // polling menerima 401 idle_expired dan akses halaman diarahkan ke /login?idle=1
        $this->travel(11)->minutes();
        $this->getJson(route('manager.live-status'))
            ->assertStatus(401)
            ->assertJson(['idle_expired' => true]);

        $this->assertGuest('manager');

        $this->get(route('manager.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_forgot_password_email_link_allows_resetting_without_current_password(): void
    {
        $cashier = $this->makePortalUser('cashier', 'kasir-lupa@test.local');

        $this->get(route('password.request'))->assertOk()->assertSee('Lupa Kata Sandi');

        $this->post(route('password.email'), ['email' => 'kasir-lupa@test.local'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $token = \Illuminate\Support\Facades\Password::broker()->createToken($cashier);

        $this->get(route('password.reset', ['token' => $token, 'email' => $cashier->email]))
            ->assertOk()
            ->assertSee('Buat Kata Sandi Baru');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $cashier->email,
            'password' => 'pulihAman88',
            'password_confirmation' => 'pulihAman88',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('reset_success');

        $this->assertTrue(Hash::check('pulihAman88', $cashier->refresh()->password));
        $this->assertDatabaseHas('audit_logs', [
            'users_id' => $cashier->users_id,
            'action' => 'password_reset_via_email',
        ]);
    }
}
