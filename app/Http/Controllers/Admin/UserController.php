<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Outlet;
use App\Models\OutletContent;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AdminAuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = trim((string) $request->query('role', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $users = User::with(['outlet', 'outlets', 'roles'])
            ->when($search !== '', function (Builder $q) use ($search): void {
                $term = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone_number', 'like', $term);
                });
            })
            ->when($roleFilter !== '', function (Builder $q) use ($roleFilter): void {
                $q->whereHas('roles', fn (Builder $r) => $r->where('name', $roleFilter)->where('guard_name', 'web'));
            })
            ->when($statusFilter === 'active', fn (Builder $q) => $q->where('is_active', true))
            ->when($statusFilter === 'inactive', fn (Builder $q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $roles = Role::query()->where('guard_name', 'web')->whereIn('name', ['admin', 'manager', 'finance', 'kasir', 'cashier'])->orderBy('name')->get();
        $outlets = Outlet::ordered()->get();

        // Statistik real-time akun & distribusi per role (untuk card kanan interaktif)
        $allUsers = User::with(['roles', 'outlets'])->get(['users_id', 'is_active', 'outlets_id']);
        $userStats = [
            'total' => $allUsers->count(),
            'active' => $allUsers->where('is_active', true)->count(),
            'inactive' => $allUsers->where('is_active', false)->count(),
            'unassigned_outlets' => $allUsers->filter(function (User $u): bool {
                if (! $u->is_active || $u->hasRole('admin')) {
                    return false;
                }

                return $u->outlets->isEmpty() && empty($u->outlets_id);
            })->count(),
        ];

        $roleSummary = $roles->mapWithKeys(function (Role $role) use ($allUsers): array {
            $matched = $allUsers->filter(fn (User $u) => $u->roles->contains('id', $role->id));

            return [$role->name => [
                'total' => $matched->count(),
                'active' => $matched->where('is_active', true)->count(),
            ]];
        })->all();

        // Riwayat aktivitas terbaru khusus manajemen akun & hak akses (untuk card bawah)
        $recentUserAudits = AuditLog::with('user')
            ->where(function (Builder $q): void {
                $q->where('entity_type', 'user')
                    ->orWhere('action', 'like', 'admin_user_%')
                    ->orWhereIn('action', ['profile_updated', 'password_changed']);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('audit_logs_id')
            ->limit(10)
            ->get();

        $targetIds = $recentUserAudits->pluck('entity_id')->filter()->unique()->values()->all();
        $targetUserNames = $targetIds
            ? User::whereIn('users_id', $targetIds)->pluck('name', 'users_id')->all()
            : [];

        return view('admin.users', compact(
            'users',
            'roles',
            'outlets',
            'search',
            'roleFilter',
            'statusFilter',
            'userStats',
            'roleSummary',
            'recentUserAudits',
            'targetUserNames',
        ));
    }

    public function store(Request $request, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'outlet_scope' => ['nullable', 'string'],
            'outlets_id' => ['nullable', 'array'],
            'outlets_id.*' => ['required', 'integer', 'distinct', 'exists:outlets,outlets_id'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('guard_name', 'web')],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);
        $role = Role::where('guard_name', 'web')->findOrFail($data['role_id']);
        abort_unless(in_array($role->name, ['admin', 'manager', 'finance', 'kasir', 'cashier'], true), 403);
        $outletIds = $this->resolveOutletIds($data['outlet_scope'] ?? null, $data['outlets_id'] ?? []);
        if ($role->name !== 'admin' && ! $outletIds) {
            return back()->withErrors(['outlet_scope' => __('admin.outlet_scope_required')])->withInput();
        }

        $plainPassword = filled($data['password'] ?? null) ? $data['password'] : Str::random(32);

        DB::transaction(function () use ($data, $role, $request, $audit, $outletIds, $plainPassword): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => strtolower(trim($data['email'])),
                'phone_number' => $data['phone_number'] ?? null,
                'outlets_id' => $role->name === 'admin' ? null : ($outletIds[0] ?? null),
                'password' => $plainPassword,
                'is_active' => true,
            ]);
            $user->assignRole($role);
            $user->outlets()->sync($role->name === 'admin' ? [] : $outletIds);
            $audit->record($request, 'admin_user_created', 'user', $user->users_id, null, ['name' => $user->name, 'email' => $user->email, 'role' => $role->name, 'outlets_ids' => $role->name === 'admin' ? [] : $outletIds, 'is_active' => true]);

            return $user;
        });

        return back()->with('success', __('admin.user_added_success'));
    }

    public function update(Request $request, User $user, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->users_id, 'users_id')],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'outlet_scope' => ['nullable', 'string'],
            'outlets_id' => ['nullable', 'array'],
            'outlets_id.*' => ['required', 'integer', 'distinct', 'exists:outlets,outlets_id'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('guard_name', 'web')],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $role = Role::where('guard_name', 'web')->findOrFail($data['role_id']);
        abort_unless(in_array($role->name, ['admin', 'manager', 'finance', 'kasir', 'cashier'], true), 403);
        $outletIds = $this->resolveOutletIds($data['outlet_scope'] ?? null, $data['outlets_id'] ?? []);
        if ($role->name !== 'admin' && ! $outletIds) {
            return back()->withErrors(['outlet_scope' => __('admin.outlet_scope_required')])->withInput();
        }

        if ($request->user()->is($user) && $role->name !== 'admin') {
            return back()->with('error', __('admin.admin_role_immutable'));
        }

        $old = [
            'name' => $user->name,
            'email' => $user->email,
            'phone_number' => $user->phone_number,
            'role' => $user->roles->pluck('name')->first(),
        ];

        DB::transaction(function () use ($request, $user, $data, $role, $outletIds, $audit, $old): void {
            $updates = [
                'name' => $data['name'],
                'email' => strtolower(trim($data['email'])),
                'phone_number' => $data['phone_number'] ?? null,
                'outlets_id' => $role->name === 'admin' ? null : ($outletIds[0] ?? null),
            ];
            if (filled($data['password'] ?? null)) {
                $updates['password'] = $data['password'];
            }
            $user->update($updates);
            $user->syncRoles([$role]);
            $user->outlets()->sync($role->name === 'admin' ? [] : $outletIds);

            $audit->record($request, 'admin_user_updated', 'user', $user->users_id, $old, [
                'name' => $user->name,
                'email' => $user->email,
                'phone_number' => $user->phone_number,
                'role' => $role->name,
                'password_changed' => filled($data['password'] ?? null) ? 'Ya' : 'Tidak',
            ]);
        });

        return back()->with('success', 'Data pengguna ' . $user->name . ' berhasil diperbarui.');
    }

    public function updateOutlet(Request $request, User $user, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'outlet_scope' => ['nullable', 'string'],
            'outlets_id' => ['nullable', 'array'],
            'outlets_id.*' => ['required', 'integer', 'distinct', 'exists:outlets,outlets_id'],
        ]);
        $outletIds = $this->resolveOutletIds($data['outlet_scope'] ?? null, $data['outlets_id'] ?? []);
        abort_if(! $user->hasRole('admin') && ! $outletIds, 422, 'Pilih satu outlet atau Semua outlet untuk akun non-admin.');

        DB::transaction(function () use ($request, $user, $outletIds, $audit): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->users_id);
            $oldOutletIds = app(\App\Services\OutletAccess::class)->outletIds($locked);
            $newOutletIds = $locked->hasRole('admin') ? [] : $outletIds;
            $locked->outlets()->sync($newOutletIds);
            $locked->update(['outlets_id' => $newOutletIds[0] ?? null]);
            $audit->record($request, 'admin_user_outlet_changed', 'user', $locked->users_id,
                ['outlets_ids' => $oldOutletIds], ['outlets_ids' => $newOutletIds]);
        });

        return back()->with('success', 'Outlet akun berhasil diperbarui.');
    }

    public function toggle(Request $request, User $user, AdminAuditLogger $audit): RedirectResponse
    {
        $result = DB::transaction(function () use ($request, $user, $audit): string {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->users_id);
            if ($request->user()->is($lockedUser)) {
                return 'self';
            }

            $old = (bool) $lockedUser->is_active;
            $new = ! $old;
            if ($old && $lockedUser->hasRole('admin')) {
                $activeAdmins = User::query()
                    ->where('is_active', true)
                    ->whereHas('roles', fn ($query) => $query->where('name', 'admin')->where('guard_name', 'web'))
                    ->lockForUpdate()
                    ->get(['users_id'])
                    ->count();
                if ($activeAdmins <= 1) {
                    return 'last-admin';
                }
            }

            $lockedUser->update(['is_active' => $new]);
            $audit->record($request, 'admin_user_status_changed', 'user', $lockedUser->users_id, ['is_active' => $old], ['is_active' => $new]);

            return $new ? 'activated' : 'deactivated';
        });

        return match ($result) {
            'self' => back()->with('error', 'Akun yang sedang digunakan tidak dapat dinonaktifkan.'),
            'last-admin' => back()->with('error', 'Admin aktif terakhir tidak dapat dinonaktifkan.'),
            'activated' => back()->with('success', 'Akun diaktifkan.'),
            default => back()->with('success', 'Akun dinonaktifkan.'),
        };
    }

    public function destroy(Request $request, User $user, AdminAuditLogger $audit): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }

        if ($user->is_active && $user->hasRole('admin')) {
            $activeAdmins = User::query()
                ->where('is_active', true)
                ->whereHas('roles', fn ($query) => $query->where('name', 'admin')->where('guard_name', 'web'))
                ->count();
            if ($activeAdmins <= 1) {
                return back()->with('error', 'Admin aktif terakhir tidak dapat dihapus.');
            }
        }

        $hasHistory = $user->reservations()->exists()
            || $user->verifiedPayments()->exists()
            || $user->checkIns()->exists()
            || $user->reviewedCancellations()->exists()
            || $user->auditLogs()->exists()
            || OutletContent::where('users_id_created_by', $user->users_id)->exists();

        if ($hasHistory) {
            $old = (bool) $user->is_active;
            $user->update(['is_active' => false]);
            $audit->record($request, 'admin_user_status_changed', 'user', $user->users_id, ['is_active' => $old], ['is_active' => false]);

            return back()->with('success', 'Akun memiliki riwayat transaksi/aktivitas di sistem, sehingga statusnya dinonaktifkan untuk menjaga jejak audit.');
        }

        $old = ['name' => $user->name, 'email' => $user->email];
        DB::transaction(function () use ($user, $old, $request, $audit): void {
            $id = (int) $user->users_id;
            $user->outlets()->detach();
            $user->syncRoles([]);
            $user->delete();
            $audit->record($request, 'admin_user_deleted', 'user', $id, $old, null);
        });

        return back()->with('success', 'Akun pengguna berhasil dihapus.');
    }

    /** @param array<int, int|string> $ids @return list<int> */
    private function resolveOutletIds(?string $scope, array $ids): array
    {
        if ($scope === 'all') {
            return Outlet::ordered()->pluck('outlets_id')->map(fn ($id) => (int) $id)->all();
        }

        if ($scope !== null && is_numeric($scope) && (int) $scope > 0) {
            return $this->orderedOutletIds([(int) $scope]);
        }

        return $this->orderedOutletIds($ids);
    }

    /** @param array<int, int|string> $ids @return list<int> */
    private function orderedOutletIds(array $ids): array
    {
        $selected = array_values(array_unique(array_map('intval', $ids)));

        return Outlet::ordered()->whereIn('outlets_id', $selected)->pluck('outlets_id')->map(fn ($id) => (int) $id)->all();
    }
}
