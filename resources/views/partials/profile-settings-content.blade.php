@php
    $initials = mb_strtoupper(mb_substr($user->name ?: 'U', 0, 2));
    $roleLabels = $user->roles->pluck('name')->map(fn ($r) => ucfirst($r))->implode(', ') ?: ucfirst($portal);
    $assignedOutlets = collect([$user->outlet?->name])
        ->merge($user->outlets->pluck('name'))
        ->filter()
        ->unique()
        ->values();
    $outletLabel = $user->hasRole('admin')
        ? 'Seluruh Outlet (Global)'
        : ($assignedOutlets->isNotEmpty() ? $assignedOutlets->implode(', ') : 'Belum ditetapkan');
    $idleMinutes = app(\App\Services\ReservationSettings::class)->idleTimeoutMinutes();
    $inputCls = 'mt-1.5 block w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#1f1d5c] focus:bg-white focus:ring-2 focus:ring-[#1f1d5c]/15 focus:outline-none';
    $labelCls = 'block text-xs font-semibold tracking-wide text-slate-600 uppercase';
@endphp

<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#14123f]">Profil &amp; Keamanan Akun</h1>
        <p class="mt-1 text-sm text-slate-500">Perbarui informasi profil, foto akun, dan kata sandi Anda secara mandiri.</p>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-[1.15fr_.85fr]">
        {{-- Kartu Informasi Profil --}}
        <section class="rounded-2xl bg-white p-6 shadow-xs ring-1 ring-slate-200/90">
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-[#14123f]">Informasi Profil</h2>
                <p class="mt-0.5 text-xs text-slate-500">Data ini ditampilkan pada header portal dan catatan aktivitas.</p>
            </div>

            <form method="POST" action="{{ $updateProfileRoute }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div class="flex flex-wrap items-center gap-4 rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                    <div id="profile-avatar-box" class="relative grid size-16 shrink-0 place-items-center overflow-hidden rounded-full bg-[#1f1d5c] text-lg font-bold text-white ring-2 ring-white shadow-sm">
                        @if ($user->avatar_url)
                            <img id="profile-avatar-preview" src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="size-full object-cover">
                            <span id="profile-avatar-initials" class="hidden" translate="no">{{ $initials }}</span>
                        @else
                            <img id="profile-avatar-preview" src="" alt="{{ $user->name }}" class="hidden size-full object-cover">
                            <span id="profile-avatar-initials" translate="no">{{ $initials }}</span>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <label for="profile-avatar-input" class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            Pilih foto baru
                        </label>
                        <input id="profile-avatar-input" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only">
                        <p id="profile-avatar-filename" class="mt-1.5 text-[11px] text-slate-500">JPG, PNG, atau WebP · maks. 2 MB.</p>
                        @if ($user->avatar_path)
                            <label class="mt-1.5 inline-flex items-center gap-1.5 text-xs font-medium text-rose-600 cursor-pointer">
                                <input type="checkbox" name="remove_avatar" value="1" class="size-3.5 accent-rose-600">
                                Hapus foto profil saat ini
                            </label>
                        @endif
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="prof-name" class="{{ $labelCls }}">Nama Lengkap</label>
                        <input id="prof-name" type="text" name="name" required maxlength="100"
                               value="{{ old('name', $user->name) }}" class="{{ $inputCls }}">
                    </div>

                    <div>
                        <label for="prof-email" class="{{ $labelCls }}">Alamat Email</label>
                        <input id="prof-email" type="email" name="email" required maxlength="100"
                               value="{{ old('email', $user->email) }}" class="{{ $inputCls }}">
                    </div>

                    <div>
                        <label for="prof-phone" class="{{ $labelCls }}">Nomor Telepon <span class="font-normal text-slate-400 normal-case">(opsional)</span></label>
                        <input id="prof-phone" type="tel" name="phone_number" maxlength="20"
                               placeholder="08xxxxxxxxxx"
                               value="{{ old('phone_number', $user->phone_number) }}" class="{{ $inputCls }}">
                    </div>

                    <div>
                        <span class="{{ $labelCls }}">Peran (Role)</span>
                        <p class="mt-1.5 rounded-xl border border-slate-200/80 bg-slate-100/80 px-3.5 py-2.5 text-sm font-medium text-slate-600">{{ $roleLabels }}</p>
                    </div>

                    <div>
                        <span class="{{ $labelCls }}">Akses Outlet</span>
                        <p class="mt-1.5 truncate rounded-xl border border-slate-200/80 bg-slate-100/80 px-3.5 py-2.5 text-sm font-medium text-slate-600" title="{{ $outletLabel }}">{{ $outletLabel }}</p>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="rounded-xl bg-[#1f1d5c] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#14123f]">
                        Simpan perubahan profil
                    </button>
                </div>
            </form>
        </section>

        {{-- Kartu Ubah Kata Sandi --}}
        <section class="rounded-2xl bg-white p-6 shadow-xs ring-1 ring-slate-200/90">
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-[#14123f]">Ubah Kata Sandi</h2>
                <p class="mt-0.5 text-xs text-slate-500">Gunakan minimal 8 karakter untuk menjaga keamanan akun Anda.</p>
            </div>

            <form method="POST" action="{{ $updatePasswordRoute }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label for="pwd-current" class="{{ $labelCls }}">Kata Sandi Saat Ini</label>
                        <a href="{{ route('password.request', ['email' => $user->email]) }}" class="text-[11px] font-semibold text-[#1f1d5c] hover:underline">Lupa kata sandi?</a>
                    </div>
                    <div class="relative">
                        <input id="pwd-current" type="password" name="current_password" required autocomplete="current-password"
                               class="{{ $inputCls }} pr-10">
                        <button type="button" data-toggle-pwd="pwd-current" aria-label="Tampilkan kata sandi"
                                class="absolute top-1/2 right-3 -translate-y-1/2 text-xs font-semibold text-slate-400 hover:text-slate-700">Lihat</button>
                    </div>
                </div>

                <div>
                    <label for="pwd-new" class="{{ $labelCls }}">Kata Sandi Baru</label>
                    <div class="relative">
                        <input id="pwd-new" type="password" name="password" required minlength="8" autocomplete="new-password"
                               placeholder="Minimal 8 karakter"
                               class="{{ $inputCls }} pr-10">
                        <button type="button" data-toggle-pwd="pwd-new" aria-label="Tampilkan kata sandi"
                                class="absolute top-1/2 right-3 -translate-y-1/2 text-xs font-semibold text-slate-400 hover:text-slate-700">Lihat</button>
                    </div>
                </div>

                <div>
                    <label for="pwd-confirm" class="{{ $labelCls }}">Konfirmasi Kata Sandi Baru</label>
                    <div class="relative">
                        <input id="pwd-confirm" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                               placeholder="Ulangi kata sandi baru"
                               class="{{ $inputCls }} pr-10">
                        <button type="button" data-toggle-pwd="pwd-confirm" aria-label="Tampilkan kata sandi"
                                class="absolute top-1/2 right-3 -translate-y-1/2 text-xs font-semibold text-slate-400 hover:text-slate-700">Lihat</button>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full rounded-xl bg-[#1f1d5c] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#14123f] sm:w-auto">
                        Perbarui kata sandi
                    </button>
                </div>
            </form>

            <div class="mt-6 rounded-xl border border-indigo-100 bg-indigo-50/60 p-3.5 text-xs text-slate-600">
                <p class="font-semibold text-[#1f1d5c]">Keamanan Sesi Otomatis</p>
                <p class="mt-0.5 leading-relaxed">Untuk melindungi akun, sistem otomatis mengeluarkan (logout) sesi apabila tidak ada aktivitas selama <strong>{{ $idleMinutes }} menit</strong>.</p>
            </div>
        </section>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const avatarInput = document.getElementById('profile-avatar-input');
    const previewImg = document.getElementById('profile-avatar-preview');
    const initialsEl = document.getElementById('profile-avatar-initials');
    const fileLabel = document.getElementById('profile-avatar-filename');

    avatarInput?.addEventListener('change', () => {
        const file = avatarInput.files?.[0];
        if (!file) return;
        if (fileLabel) fileLabel.textContent = `${file.name} (${(file.size / 1024).toFixed(0)} KB)`;
        const url = URL.createObjectURL(file);
        if (previewImg) {
            previewImg.src = url;
            previewImg.classList.remove('hidden');
        }
        initialsEl?.classList.add('hidden');
    });

    document.querySelectorAll('[data-toggle-pwd]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.togglePwd);
            if (!target) return;
            const show = target.type === 'password';
            target.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Sembunyi' : 'Lihat';
        });
    });
})();
</script>
@endpush
