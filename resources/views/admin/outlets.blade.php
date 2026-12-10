@extends('layouts.admin')
@section('title', __('admin.outlets_title'))
@section('content')
@php
    $inputCls = 'mt-1 block w-full rounded-lg border border-[#e0e5f0] bg-white px-3 py-2 text-sm text-[#212b3b] focus:border-[#21265d] focus:outline-none';
@endphp

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
    <header class="admin-page-header min-w-0 flex-1" style="margin-bottom:0;">
        <h1>{{ __('admin.outlets_title') }}</h1>
        <p>Kelola informasi outlet, status operasional, dan pembagian area meja pelanggan.</p>
    </header>
    <div class="flex shrink-0 flex-wrap gap-2">
        <button class="admin-button admin-outline" type="button" data-toggle="area-form" @disabled($outlets->isEmpty())>+ Tambah area</button>
        <button class="admin-button admin-primary" type="button" id="btn-open-outlet-add">+ Tambah outlet</button>
    </div>
</div>

<div class="grid items-stretch gap-6 lg:grid-cols-12">
    {{-- Daftar & Form Outlet --}}
    <section class="rounded-2xl border border-[#e0e5f0] bg-white p-5 md:p-6 lg:col-span-7">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-lg font-bold text-[#14123f]">{{ __('admin.registered_outlets') }}</h2>
                <p class="mt-0.5 text-xs text-[#6e7a8f]">{{ $outlets->count() }} outlet terdaftar dalam sistem</p>
            </div>
        </div>

        <form id="outlet-form-panel" class="mt-4 rounded-xl border border-[#dfe5fb] bg-[#f8f9ff] p-4"
              method="post" action="{{ route('admin.outlets.store') }}"
              enctype="multipart/form-data"
              data-store-url="{{ route('admin.outlets.store') }}"
              data-update-url="{{ route('admin.outlets.update', ['outlet' => '__ID__']) }}"
              @if(!old('code') && !$errors->hasAny(['name', 'code', 'address', 'phone'])) hidden @endif>
            @csrf
            <input type="hidden" name="_method" id="outlet-form-method" value="PUT" disabled>
            <div class="flex items-center justify-between pb-2.5 border-b border-[#e5eaf8]">
                <h3 id="outlet-form-title" class="text-sm font-bold text-[#21265d]">Tambah outlet baru</h3>
                <button type="button" id="btn-close-outlet-form" class="text-xs font-semibold text-[#6e7a8f] hover:text-[#ab3333]">Tutup ×</button>
            </div>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <label class="block text-xs font-semibold text-[#596579]">Nama outlet
                    <input id="out-name" name="name" maxlength="100" required value="{{ old('name') }}" placeholder="Contoh: Novotel Food Exchange" class="{{ $inputCls }}">
                </label>
                <label class="block text-xs font-semibold text-[#596579]">Kode outlet
                    <input id="out-code" name="code" maxlength="20" required value="{{ old('code') }}" placeholder="NOV" class="{{ $inputCls }}">
                </label>
                <label class="block text-xs font-semibold text-[#596579]">Telepon (opsional)
                    <input id="out-phone" name="phone" maxlength="20" value="{{ old('phone') }}" class="{{ $inputCls }}">
                </label>
                <label class="block text-xs font-semibold text-[#596579]">Alamat (opsional)
                    <input id="out-address" name="address" maxlength="2000" value="{{ old('address') }}" class="{{ $inputCls }}">
                </label>
            </div>
            <div class="mt-3" data-crop-container>
                <label class="block text-xs font-semibold text-[#596579]">Foto outlet (JPG, PNG, WebP · maks. 5 MB)
                    <input id="out-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-crop data-crop-ratio="5:3" data-crop-label="Foto outlet" class="{{ $inputCls }}">
                </label>
                <p class="mt-1 text-[11px] text-[#6e7a8f]">Sesuaikan crop sebelum menyimpan. Gambar akan otomatis disimpan sebagai WebP. Kosongkan saat mengedit untuk mempertahankan foto saat ini.</p>
                <p class="mt-1 text-[11px] text-[#21265d]" data-crop-status aria-live="polite"></p>
            </div>
            <p id="out-image-current" class="mt-1 hidden text-[11px] text-[#21265d]"></p>
            <div class="mt-4 flex gap-2">
                <button type="submit" id="outlet-submit-btn" class="admin-button admin-primary">Simpan outlet</button>
                <button type="button" id="btn-cancel-outlet-form" class="admin-button">Batal</button>
            </div>
        </form>

        <div class="admin-table-wrap mt-4">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>OUTLET</th>
                        <th>KODE</th>
                        <th>STATUS</th>
                        <th style="text-align:right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($outlets as $outlet)
                        @php
                            $outPayload = [
                                'outlets_id' => $outlet->outlets_id,
                                'name' => $outlet->name,
                                'code' => $outlet->code,
                                'phone' => $outlet->phone,
                                'address' => $outlet->address,
                                'has_image' => (bool) $outlet->image_path,
                            ];
                        @endphp
                        <tr>
                            <td>
                                @if ($outlet->image_url)
                                    <img src="{{ $outlet->image_url }}" alt="Foto {{ $outlet->name }}" class="mb-2 h-12 w-20 rounded-md object-cover">
                                @endif
                                <strong>{{ $outlet->name }}</strong>
                                <small class="admin-cell-note">{{ $outlet->areas->count() }} area · {{ $outlet->tables_count }} meja · {{ $outlet->reservations_count }} reservasi</small>
                            </td>
                            <td class="font-mono text-xs font-semibold text-[#21265d]">{{ $outlet->code }}</td>
                            <td>
                                <span class="admin-badge {{ $outlet->is_active ? 'is-active' : 'is-inactive' }}">
                                    {{ $outlet->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <button type="button" class="js-edit-outlet admin-mini-button" data-outlet='@json($outPayload)'>Edit</button>
                                    <form method="post" action="{{ route('admin.outlets.toggle', $outlet) }}" class="inline">
                                        @csrf @method('put')
                                        <input type="hidden" name="is_active" value="{{ $outlet->is_active ? 0 : 1 }}">
                                        <button type="submit" class="admin-mini-button" style="color:#596579;">
                                            {{ $outlet->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="admin-empty">Belum ada outlet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Daftar & Form Area --}}
    <section class="rounded-2xl border border-[#e0e5f0] bg-white p-5 md:p-6 lg:col-span-5">
        <h2 class="text-lg font-bold text-[#14123f]">{{ __('admin.restaurant_areas') }}</h2>
        <p class="mt-0.5 text-xs text-[#6e7a8f]">Kelola area duduk (Indoor, Outdoor, Poolside, dll.) per outlet.</p>

        <form id="area-form" class="mt-4 rounded-xl border border-[#dfe5fb] bg-[#f8f9ff] p-4"
              method="post" action="{{ route('admin.areas.store') }}"
              @if(!old('outlets_id') && !$errors->hasAny(['outlets_id', 'name', 'description'])) hidden @endif>
            @csrf
            <h3 class="text-sm font-bold text-[#21265d]">Tambah area baru</h3>
            <div class="mt-3 space-y-3">
                <label class="block text-xs font-semibold text-[#596579]">Outlet
                    <select name="outlets_id" required class="{{ $inputCls }}">
                        @foreach ($outlets as $outlet)
                            <option value="{{ $outlet->outlets_id }}" @selected(old('outlets_id') == $outlet->outlets_id)>{{ $outlet->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs font-semibold text-[#596579]">Nama area
                    <input name="name" maxlength="50" required value="{{ old('name') }}" placeholder="Contoh: Indoor / VIP" class="{{ $inputCls }}">
                </label>
                <label class="block text-xs font-semibold text-[#596579]">Zona Ruangan
                    <select name="smoking_type" class="{{ $inputCls }}">
                        <option value="" @selected(old('smoking_type') === null || old('smoking_type') === '')>Belum ditandai</option>
                        <option value="free_smoking" @selected(old('smoking_type') === 'free_smoking')>Free Smoking (Hijau)</option>
                        <option value="smoking" @selected(old('smoking_type') === 'smoking')>Smoking Area (Merah)</option>
                    </select>
                </label>
                <label class="block text-xs font-semibold text-[#596579]">Deskripsi (opsional)
                    <input name="description" maxlength="255" value="{{ old('description') }}" placeholder="Keterangan singkat" class="{{ $inputCls }}">
                </label>
            </div>
            <div class="mt-4 flex gap-2">
                <button class="admin-button admin-primary">Simpan area</button>
                <button class="admin-button" type="button" data-toggle="area-form">Batal</button>
            </div>
        </form>

        <div class="mt-4 max-h-[520px] space-y-4 overflow-y-auto pr-1">
            @forelse ($outlets as $outlet)
                <div class="rounded-xl border border-[#eef1f7] bg-[#f8f9fc] p-3.5">
                    <div class="flex items-center justify-between border-b border-[#e5eaf5] pb-2">
                        <strong class="text-xs font-bold text-[#14123f]">{{ $outlet->name }}</strong>
                        <span class="text-[11px] text-[#6e7a8f]">{{ $outlet->areas->count() }} area</span>
                    </div>
                    <div class="mt-2.5 space-y-2">
                        @forelse ($outlet->areas as $area)
                            <div class="rounded-lg border border-[#e0e5f0] bg-white px-3 py-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong class="text-xs text-[#212b3b]">{{ $area->name }}</strong>
                                        @include('partials.area-smoking-badge', ['area' => $area, 'compact' => true])
                                        <span class="text-[11px] text-[#6e7a8f]">{{ $area->tables_count }} meja</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button type="button" data-toggle="edit-area-{{ $area->areas_id }}" class="admin-mini-button">Edit</button>
                                        @if ($area->tables_count === 0)
                                            <form method="post" action="{{ route('admin.areas.destroy', $area) }}" class="inline"
                                                  data-confirm="Hapus area {{ $area->name }}?">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="admin-mini-button" style="color:#ab3333;">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                                <form id="edit-area-{{ $area->areas_id }}" method="post" action="{{ route('admin.areas.update', $area) }}" hidden class="mt-2.5 space-y-2 border-t border-[#eef1f7] pt-2.5">
                                    @csrf @method('PUT')
                                    <input name="name" maxlength="50" required value="{{ $area->name }}" class="{{ $inputCls }} !py-1.5 text-xs">
                                    <select name="smoking_type" class="{{ $inputCls }} !py-1.5 text-xs">
                                        <option value="" @selected(empty($area->smoking_type))>Belum ditandai</option>
                                        <option value="free_smoking" @selected($area->smoking_type === 'free_smoking')>Free Smoking (Hijau)</option>
                                        <option value="smoking" @selected($area->smoking_type === 'smoking')>Smoking Area (Merah)</option>
                                    </select>
                                    <input name="description" maxlength="255" value="{{ $area->description }}" placeholder="Deskripsi opsional" class="{{ $inputCls }} !py-1.5 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <label class="inline-flex items-center gap-1.5 text-xs text-[#596579]">
                                            <input type="checkbox" name="is_active" value="1" @checked($area->is_active) class="accent-[#21265d]">
                                            Area aktif
                                        </label>
                                        <div class="flex gap-1.5">
                                            <button type="submit" class="admin-button admin-primary" style="min-height:30px;padding:4px 10px;font-size:11.5px;">Simpan</button>
                                            <button type="button" data-toggle="edit-area-{{ $area->areas_id }}" class="admin-button" style="min-height:30px;padding:4px 10px;font-size:11.5px;">Batal</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        @empty
                            <p class="py-2 text-center text-xs text-[#6e7a8f]">Belum ada area pada outlet ini.</p>
                        @endforelse
                    </div>
                </div>
            @empty
                <p class="py-4 text-center text-xs text-[#6e7a8f]">Tambahkan outlet sebelum membuat area.</p>
            @endforelse
        </div>
    </section>
</div>

<p class="admin-footnote">Outlet yang dinonaktifkan otomatis tertutup dari reservasi pelanggan maupun opsi outlet aktif di portal operasional.</p>
@endsection

@push('scripts')
<script type="module" src="{{ asset('js/image-cropper.js') }}"></script>
<script>
(() => {
    const panel = document.getElementById('outlet-form-panel');
    const method = document.getElementById('outlet-form-method');
    const title = document.getElementById('outlet-form-title');
    const submitBtn = document.getElementById('outlet-submit-btn');
    const fName = document.getElementById('out-name');
    const fCode = document.getElementById('out-code');
    const fPhone = document.getElementById('out-phone');
    const fAddr = document.getElementById('out-address');
    const fImage = document.getElementById('out-image');
    const currentImage = document.getElementById('out-image-current');

    const openOutletForm = (data = null) => {
        if (!panel) return;
        if (data) {
            panel.action = panel.dataset.updateUrl.replace('__ID__', data.outlets_id);
            method.disabled = false;
            title.textContent = 'Ubah outlet · ' + data.name;
            submitBtn.textContent = 'Simpan perubahan';
            fName.value = data.name || '';
            fCode.value = data.code || '';
            fPhone.value = data.phone || '';
            fAddr.value = data.address || '';
            fImage.value = '';
            currentImage.textContent = data.has_image ? 'Foto outlet saat ini sudah tersimpan.' : 'Belum ada foto outlet.';
            currentImage.classList.remove('hidden');
        } else {
            panel.action = panel.dataset.storeUrl;
            method.disabled = true;
            title.textContent = 'Tambah outlet baru';
            submitBtn.textContent = 'Simpan outlet';
            fName.value = '';
            fCode.value = '';
            fPhone.value = '';
            fAddr.value = '';
            fImage.value = '';
            currentImage.classList.add('hidden');
        }
        panel.hidden = false;
        fName?.focus();
    };

    document.getElementById('btn-open-outlet-add')?.addEventListener('click', () => openOutletForm(null));
    document.getElementById('btn-close-outlet-form')?.addEventListener('click', () => { if (panel) panel.hidden = true; });
    document.getElementById('btn-cancel-outlet-form')?.addEventListener('click', () => { if (panel) panel.hidden = true; });
    document.querySelectorAll('.js-edit-outlet').forEach(btn => {
        btn.addEventListener('click', () => openOutletForm(JSON.parse(btn.dataset.outlet)));
    });
})();
</script>
@endpush
