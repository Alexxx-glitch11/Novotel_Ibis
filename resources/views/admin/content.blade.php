@extends('layouts.admin')
@section('title', __('admin.content_title'))
@section('content')
@php
    $filterOutlet = $filters['outlet'] ?? 'all';
    $filterType = $filters['type'] ?? 'all';
    $filterStatus = $filters['status'] ?? 'all';
    $formOpen = request()->boolean('create') || (bool) $editing;
    $statusTone = [
        'active' => 'bg-emerald-50 text-emerald-700',
        'scheduled' => 'bg-amber-50 text-amber-700',
        'draft' => 'bg-slate-100 text-slate-600',
        'ended' => 'bg-slate-100 text-slate-500',
        'inactive' => 'bg-rose-50 text-rose-700',
    ];
    $filtersForSelection = ['outlet' => $filterOutlet, 'type' => $filterType, 'status' => $filterStatus];
    $inputCls = 'mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-[#21265d] focus:outline-none';
@endphp

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
    <header class="admin-page-header min-w-0 flex-1" style="margin-bottom:0;">
        <h1>{{ __('admin.content_title') }}</h1>
        <p>Kelola hero beranda pelanggan, konten promosi, dan paket event per outlet.</p>
    </header>
    <a class="admin-button admin-primary shrink-0 {{ $outlets->isEmpty() ? 'pointer-events-none opacity-50' : '' }}"
       @if($outlets->isNotEmpty()) href="{{ route('admin.content.index', [...$filtersForSelection, 'create' => 1]) }}" @endif>
        + Tambah konten
    </a>
</div>

@include('partials.backend-hero-editor', [
    'routePrefix' => 'admin.content.hero',
    'heroConfig' => $heroConfig,
    'heroSlides' => $heroSlides,
])

{{-- Filter Bar --}}
<section class="mb-6 rounded-2xl border border-[#e0e5f0] bg-white p-4">
    <form class="grid gap-3 sm:grid-cols-3" method="get" action="{{ route('admin.content.index') }}">
        <label class="block text-xs font-semibold text-[#596579]">
            Outlet
            <select name="outlet" onchange="this.form.submit()" class="mt-1 w-full rounded-lg border border-[#e0e5f0] bg-[#f8f9fc] px-3 py-2 text-sm text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
                <option value="all">Semua outlet</option>
                @foreach ($outlets as $outlet)
                    <option value="{{ $outlet->outlets_id }}" @selected($filterOutlet == $outlet->outlets_id)>{{ $outlet->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-xs font-semibold text-[#596579]">
            Jenis konten
            <select name="type" onchange="this.form.submit()" class="mt-1 w-full rounded-lg border border-[#e0e5f0] bg-[#f8f9fc] px-3 py-2 text-sm text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
                <option value="all">Semua jenis</option>
                <option value="promotion" @selected($filterType === 'promotion')>Promosi</option>
                <option value="event" @selected($filterType === 'event')>Acara (Event)</option>
            </select>
        </label>
        <label class="block text-xs font-semibold text-[#596579]">
            Status tayang
            <select name="status" onchange="this.form.submit()" class="mt-1 w-full rounded-lg border border-[#e0e5f0] bg-[#f8f9fc] px-3 py-2 text-sm text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
                <option value="all">Semua status</option>
                @foreach (['active' => 'Aktif', 'scheduled' => 'Terjadwal', 'draft' => 'Draft', 'ended' => 'Berakhir', 'inactive' => 'Nonaktif'] as $st => $stLabel)
                    <option value="{{ $st }}" @selected($filterStatus === $st)>{{ $stLabel }}</option>
                @endforeach
            </select>
        </label>
    </form>
</section>

{{-- Grid 2 Kolom (Seragam dengan Manager) --}}
<div class="grid items-stretch gap-6 lg:grid-cols-[minmax(0,1.2fr)_minmax(310px,.85fr)]">
    <section class="flex min-h-[480px] flex-col rounded-2xl border border-[#e0e5f0] bg-white p-5 md:p-6">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-[#14123f]">{{ __('admin.content_list') }}</h2>
            <span class="rounded-full bg-[#f6f8fc] px-3 py-1 text-xs font-semibold text-[#596579]">{{ $contents->total() }} item</span>
        </div>

        <div class="mt-4 space-y-3">
            @forelse ($contents as $content)
                @php
                    $displayStatus = $content->display_status;
                    $isSel = $selected?->outlet_contents_id === $content->outlet_contents_id;
                @endphp
                <a href="{{ route('admin.content.index', [...$filtersForSelection, 'selected' => $content->outlet_contents_id]) }}"
                   class="admin-content-row block rounded-xl border px-4 py-4 transition {{ $isSel ? 'border-indigo-200 bg-indigo-50/50 ring-1 ring-indigo-100' : 'border-slate-100 bg-[#f8f9fc] hover:border-slate-200 hover:bg-white' }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-slate-800">{{ $content->title }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $content->content_type === 'event' ? 'Acara (Event)' : 'Promosi' }} • {{ $content->outlet?->name }}</p>
                        </div>
                        <div class="flex shrink-0 flex-col items-end gap-2">
                            <span class="whitespace-nowrap text-[11px] text-slate-400">
                                {{ $content->starts_on?->locale(app()->getLocale())->translatedFormat('d M') ?? '—' }}@if($content->ends_on)–{{ $content->ends_on->locale(app()->getLocale())->translatedFormat('d M') }}@endif
                            </span>
                            <span class="rounded-full px-3 py-0.5 text-[11px] font-semibold {{ $statusTone[$displayStatus] ?? 'bg-slate-100 text-slate-600' }}">
                                {{ ucfirst($displayStatus) }}
                            </span>
                        </div>
                    </div>
                </a>
            @empty
                <div class="grid min-h-60 place-items-center rounded-xl border border-dashed border-slate-200 px-6 text-center text-sm text-[#6e7a8f]">
                    Belum ada konten promosi atau acara yang cocok dengan filter ini.
                </div>
            @endforelse
        </div>

        <div class="mt-4">{{ $contents->links() }}</div>

        <div class="mt-auto border-t border-[#eef1f7] pt-4">
            <h3 class="text-sm font-bold text-[#14123f]">{{ __('admin.before_publish') }}</h3>
            <p class="mt-1.5 text-xs leading-relaxed text-[#6e7a8f]">
                Pastikan outlet, tanggal tayang, harga paket/promosi, dan status publikasi <strong>Published</strong> sudah sesuai sebelum tampil di landing page pelanggan.
            </p>
        </div>
    </section>

    <aside class="space-y-4">
        <section class="rounded-2xl border border-[#e0e5f0] bg-white p-5">
            <h2 class="text-lg font-bold text-[#14123f]">{{ __('admin.content_preview') }}</h2>
            @if ($selected)
                <div class="mt-4 overflow-hidden rounded-xl border border-slate-100">
                    @if ($selected->image_url)
                        <img src="{{ $selected->image_url }}" alt="{{ $selected->title }}" class="h-48 w-full bg-slate-50 object-contain">
                    @else
                        <div class="grid h-40 place-items-center bg-[#e8edff] text-xs font-semibold tracking-wide text-[#21265d]">AREA GAMBAR PROMOSI</div>
                    @endif
                    <div class="p-4">
                        <p class="text-lg font-bold text-[#14123f]">{{ $selected->title }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-[#596579]">{{ $selected->description }}</p>
                        <p class="mt-3 text-xs font-medium text-[#21265d]">
                            {{ $selected->outlet?->name }} • {{ $selected->starts_on?->format('d–m–Y') ?? 'Tanpa tanggal mulai' }}@if($selected->ends_on) – {{ $selected->ends_on->format('d–m–Y') }}@endif
                        </p>

                        @if ($selected->content_type === 'event')
                            <div class="mt-3 flex flex-wrap gap-2">
                                <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $selected->requires_table ? 'bg-indigo-50 text-[#21265d]' : 'bg-amber-50 text-amber-800' }}">
                                    {{ $selected->requires_table ? 'Wajib pilih kursi' : 'Tanpa pilih kursi' }}
                                </span>
                                <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $selected->requires_menu ? 'bg-indigo-50 text-[#21265d]' : 'bg-amber-50 text-amber-800' }}">
                                    {{ $selected->requires_menu ? 'Wajib pilih menu' : 'Tanpa pilih menu' }}
                                </span>
                                @if ((float) $selected->price_per_pax > 0)
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-800">
                                        Paket Rp{{ number_format((float) $selected->price_per_pax, 0, ',', '.') }}/pax
                                    </span>
                                @endif
                                @if ($selected->allows_seat_booking)
                                    <span class="rounded-full bg-violet-100 px-2.5 py-1 text-[11px] font-semibold text-violet-800">
                                        🪑 Mode Pemesanan Kursi
                                    </span>
                                @endif
                                @if ($selected->uses_custom_layout)
                                    <span class="rounded-full bg-sky-100 px-2.5 py-1 text-[11px] font-semibold text-sky-800">
                                        🗺️ Meja & Denah Custom
                                    </span>
                                @endif
                            </div>
                        @else
                            <div class="mt-3 flex flex-wrap gap-2">
                                <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-semibold text-[#21265d]">Kategori Menu: Promosi</span>
                                @if ((float) $selected->price_per_pax > 0)
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-800">
                                        Harga Promo Rp{{ number_format((float) $selected->price_per_pax, 0, ',', '.') }}
                                    </span>
                                @endif
                            </div>
                        @endif

                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ route('admin.content.index', [...$filtersForSelection, 'edit' => $selected->outlet_contents_id]) }}"
                               class="admin-button admin-outline flex-1">
                                Edit konten
                            </a>
                            <form method="POST" action="{{ route('admin.content.destroy', $selected) }}"
                                  data-confirm="Hapus konten '{{ $selected->title }}'?" class="flex-1">
                                @csrf @method('DELETE')
                                <button type="submit" class="admin-button w-full" style="color:#ab3333;border-color:#fecaca;">
                                    Hapus
                                </button>
                            </form>
                        </div>
                        @include('partials.event-custom-layout-manager', [
                            'content' => $selected,
                            'storeTableRoute' => 'admin.content.custom-tables.store',
                            'destroyTableRoute' => 'admin.content.custom-tables.destroy',
                            'destroyFloorPlanRoute' => 'admin.content.custom-floorplan.destroy',
                        ])
                    </div>
                </div>
            @else
                <div class="mt-4 grid h-56 place-items-center rounded-xl border border-dashed border-slate-200 text-center text-sm text-[#6e7a8f]">
                    Pilih konten di sebelah kiri untuk melihat pratinjau.
                </div>
            @endif
        </section>

    </aside>
</div>

{{-- Modal Tambah / Edit Konten --}}
@if ($formOpen)
    <div id="admin-content-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 p-4"
         onclick="if (event.target === this) window.location.href = @js(route('admin.content.index', $filtersForSelection));">
        <section class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-5 shadow-2xl md:p-7" role="dialog" aria-modal="true">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-xl font-bold text-[#14123f]">{{ $editing ? 'Edit konten' : 'Tambah konten promosi / acara' }}</h2>
                    <p class="mt-1 text-xs text-[#6e7a8f]">Lengkapi informasi konten, alur event, dan periode tayang.</p>
                </div>
                <a href="{{ route('admin.content.index', $filtersForSelection) }}" class="grid size-9 place-items-center rounded-lg text-lg text-slate-500 hover:bg-slate-100">×</a>
            </div>

            <form method="post" enctype="multipart/form-data"
                  action="{{ $editing ? route('admin.content.update', $editing) : route('admin.content.store') }}"
                  class="mt-4 space-y-4">
                @csrf @if($editing)@method('PUT')@endif
                @php
                    $adminIsEvent = old('content_type', $editing?->content_type ?? 'promotion') === 'event';
                    $adminReqTable = old('_token') ? (bool) old('requires_table') : ($editing ? (bool) $editing->requires_table : true);
                    $adminReqMenu = old('_token') ? (bool) old('requires_menu') : ($editing ? (bool) $editing->requires_menu : true);
                    $adminSeatBooking = old('_token') ? (bool) old('allows_seat_booking') : ($editing ? (bool) $editing->allows_seat_booking : false);
                    $adminCustomLayout = old('_token') ? (bool) old('uses_custom_layout') : ($editing ? (bool) $editing->uses_custom_layout : false);
                @endphp

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-xs font-semibold text-[#596579]">Outlet
                        <select name="outlets_id" required class="{{ $inputCls }}">
                            @foreach ($outlets as $outlet)
                                <option value="{{ $outlet->outlets_id }}" @selected(old('outlets_id', $editing?->outlets_id) == $outlet->outlets_id)>{{ $outlet->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-xs font-semibold text-[#596579]">Jenis konten
                        <select id="admin-content-type" name="content_type" required class="{{ $inputCls }}">
                            <option value="promotion" @selected(old('content_type', $editing?->content_type ?? 'promotion') === 'promotion')>Promosi</option>
                            <option value="event" @selected(old('content_type', $editing?->content_type) === 'event')>Acara (Event)</option>
                        </select>
                    </label>
                    <label class="block text-xs font-semibold text-[#596579]">Status publikasi
                        <select name="status" required class="{{ $inputCls }}">
                            @foreach (['draft','published','inactive'] as $status)
                                <option value="{{ $status }}" @selected(old('status', $editing?->status ?? 'draft') === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-xs font-semibold text-[#596579]">Judul
                        <input name="title" maxlength="120" required value="{{ old('title', $editing?->title) }}" class="{{ $inputCls }}">
                    </label>
                </div>

                <label class="block text-xs font-semibold text-[#596579]">Deskripsi
                    <textarea name="description" rows="3" maxlength="5000" required class="{{ $inputCls }}">{{ old('description', $editing?->description) }}</textarea>
                </label>

                <div id="admin-event-flow" class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div id="admin-event-checks" class="{{ $adminIsEvent ? '' : 'hidden' }} mb-3 space-y-2.5">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-[#212b3b]">
                                <input type="checkbox" name="requires_table" value="1" @checked($adminReqTable) class="accent-[#21265d]">
                                Wajib pilih kursi / meja
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-[#212b3b]">
                                <input type="checkbox" name="requires_menu" value="1" @checked($adminReqMenu) class="accent-[#21265d]">
                                Wajib pilih menu
                            </label>
                        </div>
                        <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-violet-200 bg-violet-50 px-3 py-2 text-xs text-[#212b3b]">
                            <input type="checkbox" name="allows_seat_booking" value="1" @checked($adminSeatBooking) class="mt-0.5 accent-violet-600">
                            <span>
                                <span class="font-semibold text-violet-800">Mode Pemesanan Kursi (Round Table / Gala Dinner)</span><br>
                                <span class="font-normal text-slate-500">Pelanggan hanya memesan sejumlah kursi di meja bersama hingga penuh.</span>
                            </span>
                        </label>
                        <div class="rounded-lg border border-sky-200 bg-sky-50/70 px-3 py-2 space-y-2">
                            <label class="flex cursor-pointer items-start gap-2 text-xs text-[#212b3b]">
                                <input type="checkbox" name="uses_custom_layout" value="1" @checked($adminCustomLayout) class="mt-0.5 accent-sky-600">
                                <span>
                                    <span class="font-semibold text-sky-900">Gunakan Meja & Denah Custom Khusus Event</span><br>
                                    <span class="font-normal text-slate-500">Meja dan denah ini hanya berlaku untuk event ini.</span>
                                </span>
                            </label>
                            <label class="block text-[11px] font-medium text-slate-600">
                                Upload Denah Custom Event (opsional)
                                <input type="file" name="custom_floor_plan" accept=".jpg,.jpeg,.png,.webp" class="mt-1 block w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs">
                            </label>
                        </div>
                    </div>
                    <label class="block text-xs font-semibold text-[#596579]">
                        Harga promosi / paket event (Rp)
                        <input type="number" name="price_per_pax" min="0" step="1000" value="{{ old('price_per_pax', $editing ? (float) $editing->price_per_pax : 0) }}" class="{{ $inputCls }}">
                    </label>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-xs font-semibold text-[#596579]">Tanggal mulai
                        <input type="date" name="starts_on" value="{{ old('starts_on', $editing?->starts_on?->format('Y-m-d')) }}" class="{{ $inputCls }}">
                    </label>
                    <label class="block text-xs font-semibold text-[#596579]">Tanggal selesai
                        <input type="date" name="ends_on" value="{{ old('ends_on', $editing?->ends_on?->format('Y-m-d')) }}" class="{{ $inputCls }}">
                    </label>
                </div>

                <div data-crop-container>
                    <label class="block text-xs font-semibold text-[#596579]">Gambar konten (JPG, PNG, WebP; maks. 5 MB)
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-crop data-crop-ratio="3:2" data-crop-label="Gambar konten" class="mt-1.5 block w-full rounded-lg border border-slate-200 px-3 py-2 text-xs">
                    </label>
                    <p class="mt-1 text-[11px] text-slate-500" data-crop-status aria-live="polite">Sesuaikan area gambar agar tampil pas di kartu promosi atau event.</p>
                </div>

                <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4">
                    <a href="{{ route('admin.content.index', $filtersForSelection) }}" class="admin-button">Batal</a>
                    <button type="submit" class="admin-button admin-primary">{{ $editing ? 'Simpan perubahan' : 'Simpan konten' }}</button>
                </div>
            </form>
        </section>
    </div>
    <script>
        document.getElementById('admin-content-type')?.addEventListener('change', function () {
            const checks = document.getElementById('admin-event-checks');
            if (checks) checks.classList.toggle('hidden', this.value !== 'event');
        });
    </script>
@endif

<p class="admin-footnote">Admin dan Manager dapat mengelola promosi dan acara yang sama per outlet.</p>
@push('scripts')
    <script type="module" src="{{ asset('js/image-cropper.js') }}"></script>
@endpush
@endsection
