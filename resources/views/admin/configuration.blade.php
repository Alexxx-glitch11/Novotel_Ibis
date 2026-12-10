@extends('layouts.admin')
@section('title', __('admin.configuration_title'))
@section('content')
@php
    $fieldLabels = [
        'hold_minutes' => 'Temporary hold',
        'duration_minutes' => 'Durasi reservasi',
        'max_guests' => 'Maksimal tamu',
        'photo_retention_days' => 'Retensi foto bukti',
        'expired_photos_cleaned' => 'Foto kedaluwarsa dihapus',
        'bank_name' => 'Nama bank',
        'bank_account_number' => 'Nomor rekening',
        'bank_account_holder' => 'Atas nama',
        'bank_category' => 'Kategori bank',
        'bank_account_action' => 'Aksi rekening',
        'bank_status' => 'Status rekening',
        'bank_removed' => 'Penghapusan rekening',
    ];
    $activeBanksCount = collect($bankAccounts)->where('is_active', true)->count();
    $mbStored = $photoStats['total_bytes'] > 0 ? number_format($photoStats['total_bytes'] / (1024 * 1024), 2, ',', '.') . ' MB' : '0 MB';
@endphp

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
    <header class="admin-page-header min-w-0 flex-1" style="margin-bottom:0;">
        <h1>{{ __('admin.configuration_title') }}</h1>
        <p>{{ __('admin.configuration_subtitle') }}</p>
    </header>
</div>

{{-- 3 Ringkasan Status Konfigurasi --}}
<div class="mb-6 grid gap-4 md:grid-cols-3">
    <article class="rounded-2xl border border-[#e0e5f0] bg-white p-5">
        <p class="text-xs font-medium text-[#6e7a8f]">{{ __('admin.reservation_rules') }}</p>
        <p class="mt-1.5 text-2xl font-bold text-[#14123f]">Hold {{ $holdMinutes }} mnt · {{ $durationMinutes }} mnt</p>
        <p class="mt-1 text-xs text-[#6e7a8f]">Maksimal {{ $maxGuests }} tamu per reservasi</p>
    </article>

    <article class="rounded-2xl border border-[#e0e5f0] bg-white p-5">
        <p class="text-xs font-medium text-[#6e7a8f]">{{ __('admin.proof_retention') }}</p>
        <p class="mt-1.5 text-2xl font-bold text-[#14123f]">{{ $photoRetentionDays }} hari</p>
        <p class="mt-1 text-xs text-[#6e7a8f]">
            {{ $photoStats['active_files'] }} berkas tersimpan ({{ $mbStored }})
            @if ($photoStats['expired_files'] > 0)
                · <span class="font-semibold text-[#9e5c14]">{{ $photoStats['expired_files'] }} siap dibersihkan</span>
            @endif
        </p>
    </article>

    <article class="rounded-2xl border border-[#e0e5f0] bg-white p-5">
        <p class="text-xs font-medium text-[#6e7a8f]">{{ __('admin.customer_bank_accounts') }}</p>
        <p class="mt-1.5 text-2xl font-bold text-[#14123f]">{{ $activeBanksCount }} aktif</p>
        <p class="mt-1 text-xs text-[#6e7a8f]">{{ count($bankAccounts) }} total rekening dari {{ collect($bankAccounts)->pluck('category')->unique()->count() }} kategori</p>
    </article>
</div>

{{-- Grid 2 Kolom Utama --}}
<div class="grid items-stretch gap-6 lg:grid-cols-12">

    {{-- Kolom Kiri (5 cols): Aturan Operasional & Retensi Foto --}}
    <div class="space-y-6 lg:col-span-5">
        <section class="rounded-2xl border border-[#e0e5f0] bg-white p-5 md:p-6">
            <h2 class="text-lg font-bold text-[#14123f]">{{ __('admin.operational_rules') }}</h2>
            <p class="mt-1 text-xs text-[#6e7a8f]">{{ __('admin.operational_rules_help') }}</p>

            <form method="post" action="{{ route('admin.configuration.store') }}" class="mt-5 space-y-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-xs font-semibold text-[#596579]">
                        Temporary hold meja (menit)
                        <input id="hold-minutes" type="number" min="1" max="1440" required name="hold_minutes"
                               value="{{ old('hold_minutes', $holdMinutes) }}"
                               class="mt-1.5 w-full rounded-xl border border-[#e0e5f0] bg-[#f8f9fc] px-3 py-2.5 text-sm font-semibold text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
                        <span class="mt-1 block text-[11px] font-normal text-[#6e7a8f]">{{ __('admin.hold_help') }}</span>
                    </label>

                    <label class="block text-xs font-semibold text-[#596579]">
                        Durasi slot reservasi (menit)
                        <input id="duration-minutes" type="number" min="15" max="720" required name="duration_minutes"
                               value="{{ old('duration_minutes', $durationMinutes) }}"
                               class="mt-1.5 w-full rounded-xl border border-[#e0e5f0] bg-[#f8f9fc] px-3 py-2.5 text-sm font-semibold text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
                        <span class="mt-1 block text-[11px] font-normal text-[#6e7a8f]">{{ __('admin.duration_help') }}</span>
                    </label>
                </div>

                <label class="block text-xs font-semibold text-[#596579]">
                    Maksimal tamu per reservasi (orang)
                    <input id="max-guests" type="number" min="1" max="100" required name="max_guests"
                           value="{{ old('max_guests', $maxGuests) }}"
                           class="mt-1.5 w-full rounded-xl border border-[#e0e5f0] bg-[#f8f9fc] px-3 py-2.5 text-sm font-semibold text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
                    <span class="mt-1 block text-[11px] font-normal text-[#6e7a8f]">{{ __('admin.max_guests_help') }}</span>
                </label>

                <div class="rounded-xl border border-indigo-100 bg-[#f6f8ff] p-4">
                    <label for="photo-retention-days" class="block text-xs font-semibold text-[#21265d]">
                        Maksimal lama data foto tersimpan di sistem (hari)
                    </label>
                    <div class="mt-2 flex items-center gap-2.5">
                        <input id="photo-retention-days" type="number" min="1" max="3650" required name="photo_retention_days"
                               value="{{ old('photo_retention_days', $photoRetentionDays) }}"
                               class="w-32 rounded-xl border border-[#cfd8ee] bg-white px-3 py-2 text-sm font-bold text-[#21265d] focus:border-[#21265d] focus:outline-none">
                        <span class="text-xs font-semibold text-[#596579]">hari (1 – 3650 hari)</span>
                    </div>
                    <div class="mt-2.5 flex flex-wrap gap-1.5">
                        @foreach ([7 => '7 Hari', 30 => '30 Hari', 90 => '90 Hari', 180 => '180 Hari', 365 => '1 Tahun'] as $preset => $label)
                            <button type="button" data-retention-preset="{{ $preset }}"
                                    class="rounded-full border border-[#cfd8ee] bg-white px-2.5 py-1 text-[11px] font-semibold text-[#21265d] transition hover:bg-[#e8edff]">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    <p class="mt-2 text-[11px] leading-relaxed text-[#596579]">
                        Foto bukti transfer transaksi yang sudah selesai/ditolak dan melewati batas hari ini dibersihkan otomatis saat aturan disimpan atau melalui tombol pembersihan manual.
                    </p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <button type="submit" class="admin-button admin-primary" style="width:100%;" @disabled(!$available)>
                        Simpan aturan &amp; retensi foto
                    </button>
                </div>
            </form>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[#eef1f7] pt-4">
                <div class="text-xs text-[#6e7a8f]">
                    Status saat ini: <strong class="text-[#212b3b]">{{ $photoStats['active_files'] }} berkas</strong> ({{ $mbStored }})
                    · <strong class="{{ $photoStats['expired_files'] > 0 ? 'text-[#9e5c14]' : 'text-[#147a4f]' }}">{{ $photoStats['expired_files'] }} kedaluwarsa</strong>
                </div>
                <form method="post" action="{{ route('admin.configuration.prune-photos') }}"
                      data-confirm="Hapus seluruh foto bukti pembayaran yang sudah melewati {{ $photoRetentionDays }} hari? Data transaksi tetap aman.">
                    @csrf
                    <button type="submit" class="admin-button admin-outline" style="min-height:34px;padding:6px 12px;font-size:12px;">
                        Bersihkan foto kedaluwarsa
                    </button>
                </form>
            </div>

            <div class="mt-5 border-t border-[#eef1f7] pt-4">
                <h3 class="text-sm font-bold text-[#14123f]">{{ __('admin.proof_upload_rules') }}</h3>
                <dl class="mt-3 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                    <div class="border-t border-[#eef1f7] pt-2.5">
                        <dt class="text-xs text-[#6e7a8f]">{{ __('admin.accepted_formats') }}</dt>
                        <dd class="mt-0.5 text-xs font-semibold text-[#212b3b]">{{ __('admin.accepted_formats') }}: JPG · JPEG · PNG · WebP · PDF</dd>
                    </div>
                    <div class="border-t border-[#eef1f7] pt-2.5">
                        <dt class="text-xs text-[#6e7a8f]">{{ __('admin.file_size_limit') }}</dt>
                        <dd class="mt-0.5 text-xs font-semibold text-[#212b3b]">{{ __('admin.max_file_size') }}</dd>
                    </div>
                </dl>
            </div>
        </section>

    </div>

    {{-- Kolom Kanan (7 cols): Multi-Kategori & Rekening Bank Pelanggan --}}
    <div class="flex flex-col gap-6 lg:col-span-7">
        <section class="rounded-2xl border border-[#e0e5f0] bg-white p-5 md:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0 flex-1">
                    <h2 class="text-lg font-bold text-[#14123f]">{{ __('admin.bank_categories_title') }}</h2>
                    <p class="mt-1 text-xs text-[#6e7a8f]">Tambahkan beberapa kategori dan tujuan pembayaran agar tampil otomatis di halaman checkout pelanggan.</p>
                </div>
                <button type="button" id="btn-add-bank" class="admin-button admin-primary shrink-0">
                    + Tambah rekening / kategori bank
                </button>
            </div>

            {{-- Form Tambah / Ubah Rekening Bank --}}
            <form id="bank-form-panel" method="post" action="{{ route('admin.configuration.banks.store') }}"
                  @if (! $errors->hasAny(['category', 'custom_category', 'bank_name', 'account_number', 'account_holder', 'is_active'])) hidden @endif
                  class="mt-4 rounded-xl border border-[#dfe5fb] bg-[#f8f9ff] p-4">
                @csrf
                <input type="hidden" name="bank_id" id="bank-id-input" value="{{ old('bank_id', '') }}">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#e5eaf8]">
                    <h3 id="bank-form-title" class="text-sm font-bold text-[#21265d]">{{ __('admin.add_bank_category') }}</h3>
                    <button type="button" id="btn-close-bank" class="text-xs font-semibold text-[#6e7a8f] hover:text-[#ab3333]">Tutup ×</button>
                </div>

                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <label class="block text-xs font-semibold text-[#596579]">
                        Kategori bank / kanal
                        <select id="bank-category-select" name="category" required
                                class="mt-1 w-full rounded-lg border border-[#e0e5f0] bg-white px-3 py-2 text-sm text-[#212b3b] focus:border-[#21265d] focus:outline-none">
                            @foreach ($bankCategories as $cat)
                                <option value="{{ $cat }}" @selected(old('category', 'Transfer Bank') === $cat)>{{ $cat }}</option>
                            @endforeach
                            <option value="__custom__" @selected(old('category') === '__custom__')>+ Buat kategori baru…</option>
                        </select>
                    </label>

                    <label id="custom-category-wrap" class="block text-xs font-semibold text-[#596579]" @if(old('category') !== '__custom__') hidden @endif>
                        Nama kategori baru
                        <input id="bank-custom-category" type="text" name="custom_category" maxlength="50"
                               value="{{ old('custom_category') }}" placeholder="{{ __('admin.category_example') }}"
                               class="mt-1 w-full rounded-lg border border-[#e0e5f0] bg-white px-3 py-2 text-sm text-[#212b3b] focus:border-[#21265d] focus:outline-none">
                    </label>

                    <label class="block text-xs font-semibold text-[#596579]">
                        Nama bank / penyedia
                        <input id="bank-name-input" type="text" name="bank_name" maxlength="100" required
                               value="{{ old('bank_name') }}" placeholder="{{ __('admin.bank_example') }}"
                               class="mt-1 w-full rounded-lg border border-[#e0e5f0] bg-white px-3 py-2 text-sm text-[#212b3b] focus:border-[#21265d] focus:outline-none">
                    </label>

                    <label class="block text-xs font-semibold text-[#596579]">
                        Nomor rekening / VA / ID
                        <input id="bank-number-input" type="text" name="account_number" maxlength="50" required
                               value="{{ old('account_number') }}" placeholder="{{ __('admin.account_number_example') }}"
                               class="mt-1 w-full rounded-lg border border-[#e0e5f0] bg-white px-3 py-2 font-mono text-sm text-[#212b3b] focus:border-[#21265d] focus:outline-none">
                    </label>

                    <label class="block text-xs font-semibold text-[#596579] sm:col-span-2">
                        Atas nama pemilik rekening
                        <input id="bank-holder-input" type="text" name="account_holder" maxlength="100" required
                               value="{{ old('account_holder') }}" placeholder="{{ __('admin.account_holder_example') }}"
                               class="mt-1 w-full rounded-lg border border-[#e0e5f0] bg-white px-3 py-2 text-sm text-[#212b3b] focus:border-[#21265d] focus:outline-none">
                    </label>
                </div>

                <label class="mt-3 inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-[#212b3b]">
                    <input id="bank-active-input" type="checkbox" name="is_active" value="1" @checked(old('_token') ? old('is_active') : true) class="size-4 accent-[#21265d]">
                    Tampilkan ke halaman pembayaran pelanggan
                </label>

                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="submit" id="bank-submit-btn" class="admin-button admin-primary">{{ __('admin.save_bank_account') }}</button>
                    <button type="button" id="btn-cancel-bank" class="admin-button">Batal</button>
                </div>
            </form>

            {{-- Daftar Kategori & Rekening Bank --}}
            <div class="admin-table-wrap mt-4">
                <table class="admin-table [&_th]:!px-2 [&_td]:!px-2">
                    <thead>
                        <tr>
                            <th>KATEGORI</th>
                            <th>BANK &amp; NOMOR REKENING</th>
                            <th>STATUS</th>
                            <th style="text-align:right;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($bankAccounts as $bank)
                            <tr>
                                <td>
                                    <span class="inline-flex rounded-lg bg-[#e8edff] px-2.5 py-1 text-[11px] font-semibold text-[#21265d]">
                                        {{ $bank['category'] }}
                                    </span>
                                </td>
                                <td>
                                    <strong translate="no">{{ $bank['bank_name'] }}</strong>
                                    <div class="font-mono text-xs font-semibold text-[#21265d]" translate="no">{{ $bank['account_number'] }}</div>
                                    <small class="admin-cell-note" translate="no">a.n. {{ $bank['account_holder'] }}</small>
                                </td>
                                <td>
                                    <span class="admin-badge {{ $bank['is_active'] ? 'is-active' : 'is-inactive' }}">
                                        {{ $bank['is_active'] ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td style="text-align:right;">
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <button type="button" class="js-edit-bank admin-mini-button"
                                                data-bank='@json($bank)'>
                                            Edit
                                        </button>
                                        <form method="post" action="{{ route('admin.configuration.banks.toggle', $bank['id']) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="admin-mini-button" style="color:#596579;">
                                                {{ $bank['is_active'] ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        @if (count($bankAccounts) > 1)
                                            <form method="post" action="{{ route('admin.configuration.banks.destroy', $bank['id']) }}" class="inline"
                                                  data-confirm="Hapus rekening {{ $bank['bank_name'] }} ({{ $bank['account_number'] }})?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="admin-mini-button" style="color:#ab3333;">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="admin-empty">Belum ada rekening bank yang ditambahkan. Klik “+ Tambah rekening / kategori bank”.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="flex min-h-0 flex-1 flex-col rounded-2xl border border-[#e0e5f0] bg-white p-5 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold text-[#14123f]">{{ __('admin.configuration_history') }}</h2>
                    <p class="mt-0.5 text-xs text-[#6e7a8f]">Perubahan aturan dan rekening tercatat di audit log.</p>
                </div>
                <a href="{{ route('admin.audit.index', ['action' => 'admin_configuration_updated']) }}" class="admin-text-link text-xs">{{ __('admin.view_full_log') }}</a>
            </div>

            <div class="mt-4 min-h-0 flex-1 space-y-3 overflow-y-auto pr-1">
                @forelse ($history as $log)
                    @php
                        $old = $log->old_values ?? [];
                        $new = $log->new_values ?? [];
                    @endphp
                    <article class="border-t border-[#eef1f7] pt-3 first:border-0 first:pt-0">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 text-xs">
                            <time class="font-semibold text-[#212b3b]">{{ $log->created_at?->locale(app()->getLocale())->translatedFormat('d M Y H.i') }}</time>
                            <span class="text-[#6e7a8f]" translate="no">{{ $log->user?->name ?? 'Admin' }}</span>
                        </div>
                        <div class="mt-1.5 space-y-1 text-xs leading-relaxed text-[#596579]">
                            @foreach ($new as $k => $v)
                                <p>
                                    <strong class="text-[#212b3b]">{{ $fieldLabels[$k] ?? $k }}:</strong>
                                    @if (isset($old[$k]) && $old[$k] !== '')
                                        <span>{{ is_scalar($old[$k]) ? $old[$k] : json_encode($old[$k]) }}</span> →
                                    @endif
                                    <span>{{ is_scalar($v) ? $v : json_encode($v) }}</span>
                                </p>
                            @endforeach
                        </div>
                    </article>
                @empty
                    <p class="border-t border-[#eef1f7] pt-3 text-xs text-[#6e7a8f]">Belum ada perubahan konfigurasi tercatat.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const retentionInput = document.getElementById('photo-retention-days');
    document.querySelectorAll('[data-retention-preset]').forEach(btn => {
        btn.addEventListener('click', () => {
            if (retentionInput) {
                retentionInput.value = btn.getAttribute('data-retention-preset');
            }
        });
    });

    const panel = document.getElementById('bank-form-panel');
    const title = document.getElementById('bank-form-title');
    const idInput = document.getElementById('bank-id-input');
    const catSelect = document.getElementById('bank-category-select');
    const customWrap = document.getElementById('custom-category-wrap');
    const customInput = document.getElementById('bank-custom-category');
    const nameInput = document.getElementById('bank-name-input');
    const numberInput = document.getElementById('bank-number-input');
    const holderInput = document.getElementById('bank-holder-input');
    const activeInput = document.getElementById('bank-active-input');

    const syncCategoryField = () => {
        if (!catSelect || !customWrap) return;
        const isCustom = catSelect.value === '__custom__';
        customWrap.hidden = !isCustom;
        if (customInput) customInput.required = isCustom;
    };

    const openBankForm = (bank = null) => {
        if (!panel) return;
        if (bank) {
            title.textContent = 'Ubah rekening bank · ' + (bank.bank_name || '');
            idInput.value = bank.id || '';
            const hasOption = Array.from(catSelect.options).some(o => o.value === bank.category);
            if (hasOption) {
                catSelect.value = bank.category;
                customInput.value = '';
            } else {
                catSelect.value = '__custom__';
                customInput.value = bank.category || '';
            }
            nameInput.value = bank.bank_name || '';
            numberInput.value = bank.account_number || '';
            holderInput.value = bank.account_holder || '';
            activeInput.checked = Boolean(bank.is_active);
        } else {
            title.textContent = 'Tambah kategori / rekening bank baru';
            idInput.value = '';
            catSelect.value = 'Transfer Bank';
            if (customInput) customInput.value = '';
            nameInput.value = '';
            numberInput.value = '';
            holderInput.value = '';
            activeInput.checked = true;
        }
        syncCategoryField();
        panel.hidden = false;
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        nameInput?.focus({ preventScroll: true });
    };

    document.getElementById('btn-add-bank')?.addEventListener('click', () => openBankForm(null));
    document.getElementById('btn-close-bank')?.addEventListener('click', () => { if (panel) panel.hidden = true; });
    document.getElementById('btn-cancel-bank')?.addEventListener('click', () => { if (panel) panel.hidden = true; });
    catSelect?.addEventListener('change', syncCategoryField);
    syncCategoryField();

    document.addEventListener('click', (e) => {
        const editBtn = e.target.closest?.('.js-edit-bank');
        if (!editBtn) return;
        try { openBankForm(JSON.parse(editBtn.dataset.bank)); }
        catch { /* ignore malformed payload */ }
    });
})();
</script>
@endpush
