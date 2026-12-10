@extends('layouts.admin')
@section('title', __('admin.users_title'))
@section('content')
@php
    $inputCls = 'mt-1 block w-full rounded-lg border border-[#e0e5f0] bg-white px-3 py-2 text-sm text-[#212b3b] focus:border-[#21265d] focus:outline-none';
@endphp

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
    <header class="admin-page-header min-w-0 flex-1" style="margin-bottom:0;">
        <h1>{{ __('admin.users_title') }}</h1>
        <p>Buat, edit, tetapkan role/outlet, aktifkan/nonaktifkan, atau hapus akun internal secara aman.</p>
    </header>
    <button class="admin-button admin-primary shrink-0" type="button" id="btn-open-user-add" @disabled($roles->isEmpty())>+ Tambah pengguna</button>
</div>

{{-- Bar Filter Pencarian & Role --}}
<section class="mb-6 rounded-2xl border border-[#e0e5f0] bg-white p-4">
    <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-3">
        <div class="relative min-w-[220px] flex-1">
            <svg class="pointer-events-none absolute left-3 top-1/2 size-[18px] -translate-y-1/2 text-[#64748b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
            </svg>
            <input type="search" name="q" value="{{ $search ?? '' }}" placeholder="Cari nama, email, atau nomor telepon…"
                   class="min-h-10 w-full rounded-lg border border-[#e0e5f0] bg-[#f8f9fc] pl-10 pr-3 text-sm text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
        </div>
        <select name="role" aria-label="Filter role" onchange="this.form.submit()"
                class="min-h-10 min-w-44 rounded-lg border border-[#e0e5f0] bg-[#f8f9fc] px-3 text-sm text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
            <option value="">{{ __('admin.all_roles') }}</option>
            @foreach ($roles as $role)
                <option value="{{ $role->name }}" @selected(($roleFilter ?? '') === $role->name)>
                    {{ $role->name === 'cashier' ? 'Kasir' : ucfirst($role->name) }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="admin-button admin-primary">Cari</button>
        @if (!empty($search) || !empty($roleFilter))
            <a href="{{ route('admin.users.index') }}" class="admin-button">Reset</a>
        @endif
    </form>
</section>

<div class="grid items-start gap-6 lg:grid-cols-12">
    {{-- Tabel & Form Akun Internal --}}
    <section class="rounded-2xl border border-[#e0e5f0] bg-white p-5 md:p-6 lg:col-span-8">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-lg font-bold text-[#14123f]">{{ __('admin.account_list') }}</h2>
                <p class="mt-0.5 text-xs text-[#6e7a8f]">{{ $users->total() }} akun ditemukan</p>
            </div>
        </div>

        <form id="user-form-panel" class="mt-4 rounded-xl border border-[#dfe5fb] bg-[#f8f9ff] p-4"
              method="post" action="{{ route('admin.users.store') }}"
              data-store-url="{{ route('admin.users.store') }}"
              data-update-url="{{ route('admin.users.update', ['user' => '__ID__']) }}"
              @if(!$errors->any()) hidden @endif>
            @csrf
            <input type="hidden" name="_method" id="user-form-method" value="PUT" disabled>
            <div class="flex items-center justify-between border-b border-[#e5eaf8] pb-2.5">
                <h3 id="user-form-title" class="text-sm font-bold text-[#21265d]">{{ __('admin.new_user') }}</h3>
                <button type="button" id="btn-close-user-form" class="text-xs font-semibold text-[#6e7a8f] hover:text-[#ab3333]">Tutup ×</button>
            </div>

            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <label class="block text-xs font-semibold text-[#596579]">Nama pengguna
                    <input id="uf-name" name="name" maxlength="100" required value="{{ old('name') }}" class="{{ $inputCls }}">
                </label>
                <label class="block text-xs font-semibold text-[#596579]">Email / Akun Gmail
                    <input id="uf-email" name="email" type="email" maxlength="100" required value="{{ old('email') }}" placeholder="contoh@gmail.com" class="{{ $inputCls }}">
                </label>
                <label class="block text-xs font-semibold text-[#596579]">Role
                    <select id="uf-role" name="role_id" required class="{{ $inputCls }}">
                        <option value="">{{ __('admin.choose_role') }}</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected(old('role_id') == $role->id)>{{ $role->name === 'cashier' ? 'Kasir' : ucfirst($role->name) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs font-semibold text-[#596579]">Outlet (Admin otomatis semua)
                    <select id="uf-outlet" name="outlet_scope" class="{{ $inputCls }}">
                        <option value="all" @selected(old('outlet_scope') === 'all')>Semua outlet</option>
                        @foreach ($outlets as $outlet)
                            <option value="{{ $outlet->outlets_id }}" @selected((string) old('outlet_scope') === (string) $outlet->outlets_id)>{{ $outlet->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs font-semibold text-[#596579]">Telepon (opsional)
                    <input id="uf-phone" name="phone_number" maxlength="20" value="{{ old('phone_number') }}" class="{{ $inputCls }}">
                </label>
                <label class="block text-xs font-semibold text-[#596579]">Kata sandi (opsional, min. 12 karakter)
                    <input id="uf-pass" type="password" name="password" minlength="12" autocomplete="new-password" placeholder="Kosongkan jika tetap / pakai Google" class="{{ $inputCls }}">
                </label>
                <label class="block text-xs font-semibold text-[#596579] sm:col-span-2">Konfirmasi kata sandi (opsional)
                    <input id="uf-pass-conf" type="password" name="password_confirmation" minlength="12" autocomplete="new-password" placeholder="Ulangi kata sandi jika diisi" class="{{ $inputCls }}">
                </label>
            </div>
            <p class="mt-2.5 text-xs text-[#6e7a8f]">Pengguna dapat masuk dengan kata sandi atau melalui tombol <strong>Masuk dengan Google</strong>.</p>

            <div class="mt-4 flex gap-2">
                <button type="submit" id="user-submit-btn" class="admin-button admin-primary" @disabled($roles->isEmpty())>{{ __('admin.save_user') }}</button>
                <button type="button" id="btn-cancel-user-form" class="admin-button">Batal</button>
            </div>
        </form>

        <div class="admin-table-wrap mt-4">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>PENGGUNA</th>
                        <th>ROLE</th>
                        <th>OUTLET</th>
                        <th>STATUS</th>
                        <th style="text-align:right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        @php
                            $assignedCount = $user->outlets->count();
                            $isAllOutlets = $outlets->isNotEmpty() && $assignedCount >= $outlets->count();
                            $assignedOutlets = $isAllOutlets ? 'Semua outlet' : $user->outlets->pluck('name')->join(', ');
                            $currentScope = $isAllOutlets ? 'all' : (string) ($user->outlets->first()?->outlets_id ?? 'all');
                            $userPayload = [
                                'users_id' => $user->users_id,
                                'name' => $user->name,
                                'email' => $user->email,
                                'phone_number' => $user->phone_number,
                                'role_id' => $user->roles->first()?->id,
                                'outlet_scope' => $currentScope,
                            ];
                        @endphp
                        <tr>
                            <td>
                                <strong translate="no">{{ $user->name }}</strong>
                                <small class="admin-cell-note" translate="no">{{ $user->email }}</small>
                            </td>
                            <td>
                                <strong class="admin-role-text">{{ $user->roles->pluck('name')->map(fn ($role) => $role === 'cashier' ? 'Kasir' : ucfirst($role))->join(', ') ?: '—' }}</strong>
                            </td>
                            <td>
                                @if($user->hasRole('admin'))
                                    <span class="admin-muted">Semua</span>
                                @else
                                    <div class="admin-outlet-cell">
                                        <span class="{{ $assignedOutlets ? '' : 'admin-muted' }}">{{ $assignedOutlets ?: 'Belum ada' }}</span>
                                        <button type="button" class="admin-mini-button" data-toggle="outlet-edit-{{ $user->users_id }}">Ubah</button>
                                    </div>
                                    <form id="outlet-edit-{{ $user->users_id }}" method="post" action="{{ route('admin.users.outlet', $user) }}" class="admin-outlet-form" hidden>
                                        @csrf @method('PUT')
                                        <select name="outlet_scope" aria-label="Outlet {{ $user->name }}">
                                            <option value="all" @selected($currentScope === 'all')>Semua outlet</option>
                                            @foreach ($outlets as $outlet)
                                                <option value="{{ $outlet->outlets_id }}" @selected($currentScope === (string) $outlet->outlets_id)>{{ $outlet->name }}</option>
                                            @endforeach
                                        </select>
                                        <div class="admin-outlet-actions">
                                            <button type="submit" class="admin-mini-button">Simpan</button>
                                            <button type="button" class="admin-mini-button admin-muted" data-toggle="outlet-edit-{{ $user->users_id }}">Batal</button>
                                        </div>
                                    </form>
                                @endif
                            </td>
                            <td>
                                <span class="admin-badge {{ $user->is_active ? 'is-active' : 'is-inactive' }}">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    <button type="button" class="js-edit-user admin-mini-button" data-user='@json($userPayload)'>Edit</button>
                                    <form method="post" action="{{ route('admin.users.toggle', $user) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="admin-mini-button" style="color:#596579;" @disabled(auth()->user()->is($user))>
                                            {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    @if (! auth()->user()->is($user))
                                        <form method="post" action="{{ route('admin.users.destroy', $user) }}" class="inline"
                                              data-confirm="Hapus akun {{ $user->name }}? Bila memiliki jejak aktivitas, akun akan otomatis dinonaktifkan.">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="admin-mini-button" style="color:#ab3333;">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="admin-empty">Belum ada akun internal yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="admin-pagination">{{ $users->links() }}</div>
    </section>

    {{-- Ringkasan Role --}}
    <aside class="rounded-2xl border border-[#e0e5f0] bg-white p-5 md:p-6 lg:col-span-4">
        <h2 class="text-lg font-bold text-[#14123f]">Ringkasan role</h2>
        <div class="mt-3 space-y-3">
            @forelse ($roles as $role)
                <article class="rounded-xl bg-[#f6f8fc] p-4">
                    <strong class="text-sm text-[#21265d]">{{ $role->name === 'cashier' ? 'Kasir' : ucfirst($role->name) }}</strong>
                    <p class="mt-1 text-xs text-[#596579]">{{ $roleDescriptions[$role->name] ?? 'Hak akses yang ditetapkan pada role ini.' }}</p>
                    <a href="#role-matrix" class="mt-2 inline-block text-xs font-semibold text-[#6e7a8f] hover:text-[#21265d]">Lihat matriks hak akses →</a>
                </article>
            @empty
                <div class="admin-empty-inline">Belum ada role terdaftar.</div>
            @endforelse
        </div>
    </aside>
</div>

<section id="role-matrix" class="mt-6 rounded-2xl border border-[#e0e5f0] bg-white p-5 md:p-6">
    <h2 class="text-lg font-bold text-[#14123f]">Matriks hak akses tersimpan</h2>
    <p class="mt-0.5 text-xs text-[#6e7a8f]">Data permission berasal dari Spatie; seluruh perubahan akses dicatat pada audit log.</p>
    <div class="admin-table-wrap mt-3">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ROLE</th>
                    <th>PERMISSION</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($roles as $role)
                    <tr>
                        <td><strong>{{ $role->name === 'cashier' ? 'Kasir' : ucfirst($role->name) }}</strong></td>
                        <td class="text-xs text-[#596579]">{{ $role->permissions->pluck('name')->join(', ') ?: 'Belum ada permission yang ditetapkan' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="admin-empty">Belum ada role.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<p class="admin-footnote">Finance memverifikasi pembayaran; Manager menyetujui pembatalan dan tarif. Guest/customer bukan akun internal.</p>
@endsection

@push('scripts')
<script>
(() => {
    const panel = document.getElementById('user-form-panel');
    const method = document.getElementById('user-form-method');
    const title = document.getElementById('user-form-title');
    const submitBtn = document.getElementById('user-submit-btn');
    const fName = document.getElementById('uf-name');
    const fEmail = document.getElementById('uf-email');
    const fRole = document.getElementById('uf-role');
    const fOutlet = document.getElementById('uf-outlet');
    const fPhone = document.getElementById('uf-phone');
    const fPass = document.getElementById('uf-pass');
    const fPassConf = document.getElementById('uf-pass-conf');

    const openUserForm = (data = null) => {
        if (!panel) return;
        if (data) {
            panel.action = panel.dataset.updateUrl.replace('__ID__', data.users_id);
            method.disabled = false;
            title.textContent = 'Ubah akun · ' + data.name;
            submitBtn.textContent = 'Simpan perubahan';
            fName.value = data.name || '';
            fEmail.value = data.email || '';
            fPhone.value = data.phone_number || '';
            fRole.value = data.role_id || '';
            fOutlet.value = data.outlet_scope || 'all';
            fPass.value = '';
            fPassConf.value = '';
        } else {
            panel.action = panel.dataset.storeUrl;
            method.disabled = true;
            title.textContent = 'Tambah pengguna baru';
            submitBtn.textContent = 'Simpan pengguna';
            fName.value = '';
            fEmail.value = '';
            fPhone.value = '';
            fRole.value = '';
            fOutlet.value = 'all';
            fPass.value = '';
            fPassConf.value = '';
        }
        panel.hidden = false;
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        fName?.focus({ preventScroll: true });
    };

    document.getElementById('btn-open-user-add')?.addEventListener('click', () => openUserForm(null));
    document.getElementById('btn-close-user-form')?.addEventListener('click', () => { if (panel) panel.hidden = true; });
    document.getElementById('btn-cancel-user-form')?.addEventListener('click', () => { if (panel) panel.hidden = true; });
    document.querySelectorAll('.js-edit-user').forEach(btn => {
        btn.addEventListener('click', () => openUserForm(JSON.parse(btn.dataset.user)));
    });
})();
</script>
@endpush
