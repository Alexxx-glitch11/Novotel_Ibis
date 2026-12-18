@php
    $filterOutlet = (string) ($filters['outlet'] ?? 'all');
    $filterType = (string) ($filters['type'] ?? 'all');
    $filterStatus = (string) ($filters['status'] ?? 'all');
    $filtersForSelection = [
        'outlet' => $filterOutlet,
        'type' => $filterType,
        'status' => $filterStatus,
    ];
    $hasActiveFilter = $filterOutlet !== 'all' || $filterType !== 'all' || $filterStatus !== 'all';

    $heroErrorKeys = ['title_line_1', 'title_line_2', 'subtitle_id', 'subtitle_en', 'cta_id', 'cta_en', 'interval_seconds', 'images', 'images.0'];
    $hasHeroErrors = collect($heroErrorKeys)->contains(fn (string $k) => $errors->has($k));
    $activeTab = (request()->query('tab') === 'hero' || $hasHeroErrors) && ! $formOpen ? 'hero' : 'content';

    $heroSlidesList = $heroSlides ?? [];
    $activeSlideCount = count(array_filter($heroSlidesList, fn (array $s): bool => ! empty($s['is_active'])));

    $statusLabels = [
        'active' => 'Aktif',
        'scheduled' => 'Terjadwal',
        'draft' => 'Draft',
        'ended' => 'Berakhir',
        'inactive' => 'Nonaktif',
    ];
    $statusTone = [
        'active' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70',
        'scheduled' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200/70',
        'draft' => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200/70',
        'ended' => 'bg-slate-100 text-slate-500 ring-1 ring-slate-200/70',
        'inactive' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200/70',
    ];
    $inputCls = 'mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-[#21265d] focus:ring-2 focus:ring-[#21265d]/15 focus:outline-none';
    $defaultOutletId = $editing?->outlets_id
        ?? ($filterOutlet !== 'all' ? (int) $filterOutlet : $outlets->first()?->outlets_id);
@endphp

<div class="w-full space-y-4">
    {{-- Header Halaman --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h1 class="text-2xl font-bold tracking-tight text-[#14123f] md:text-[26px]">{{ $pageTitle }}</h1>
            <p class="mt-0.5 text-sm text-slate-500">Kelola promosi menu, acara (event), dan banner hero beranda pelanggan.</p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <a href="{{ route('home') }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-[#14123f]">
                Lihat Halaman Pelanggan ↗
            </a>
            <a href="{{ route($indexRoute, [...$filtersForSelection, 'create' => 1]) }}"
               class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#21265d] px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#14123f] sm:text-sm {{ $outlets->isEmpty() ? 'pointer-events-none opacity-50' : '' }}">
                <span class="text-base leading-none" aria-hidden="true">+</span>
                <span>Buat Promosi / Event</span>
            </a>
        </div>
    </div>

    {{-- Tab Switcher + Filter Terpadu dalam Satu Bar Ringkas --}}
    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-2xs xl:flex-row xl:items-center xl:justify-between">
        <div class="inline-flex self-start rounded-xl bg-slate-100 p-1" role="tablist" aria-label="Bagian konten">
            <a href="{{ route($indexRoute, $filtersForSelection) }}"
               role="tab" aria-selected="{{ $activeTab === 'content' ? 'true' : 'false' }}"
               class="inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-xs font-semibold transition sm:text-sm {{ $activeTab === 'content' ? 'bg-white text-[#14123f] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                <span>Promosi &amp; Acara</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $activeTab === 'content' ? 'bg-indigo-50 text-[#21265d]' : 'bg-slate-200/80 text-slate-600' }}">{{ $contents->total() }}</span>
            </a>
            <a href="{{ route($indexRoute, [...$filtersForSelection, 'tab' => 'hero']) }}"
               role="tab" aria-selected="{{ $activeTab === 'hero' ? 'true' : 'false' }}"
               class="inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-xs font-semibold transition sm:text-sm {{ $activeTab === 'hero' ? 'bg-white text-[#14123f] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                <span>Banner Hero Beranda</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $activeTab === 'hero' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200/80 text-slate-600' }}">{{ $activeSlideCount }} aktif</span>
            </a>
        </div>

        @if ($activeTab === 'content')
            <div class="flex flex-wrap items-center gap-2">
                <div class="flex flex-wrap items-center gap-1 rounded-lg bg-slate-50 p-1 ring-1 ring-slate-200/70">
                    @foreach (['all' => 'Semua', 'promotion' => 'Promosi', 'event' => 'Event'] as $tKey => $tLabel)
                        <a href="{{ route($indexRoute, ['outlet' => $filterOutlet, 'type' => $tKey, 'status' => $filterStatus]) }}"
                           class="rounded-md px-3 py-1 text-xs font-semibold transition {{ $filterType === $tKey ? 'bg-[#21265d] text-white shadow-2xs' : 'text-slate-600 hover:bg-white hover:text-slate-900' }}">
                            {{ $tLabel }}
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route($indexRoute) }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="type" value="{{ $filterType }}">
                    <select name="outlet" aria-label="Filter outlet" onchange="this.form.submit()"
                            class="min-h-8 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 focus:border-[#21265d] focus:outline-none">
                        <option value="all">Semua outlet</option>
                        @foreach ($outlets as $outlet)
                            <option value="{{ $outlet->outlets_id }}" @selected($filterOutlet === (string) $outlet->outlets_id)>{{ $outlet->name }}</option>
                        @endforeach
                    </select>
                    <select name="status" aria-label="Filter status" onchange="this.form.submit()"
                            class="min-h-8 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 focus:border-[#21265d] focus:outline-none">
                        <option value="all">Semua status</option>
                        @foreach ($statusLabels as $st => $stLabel)
                            <option value="{{ $st }}" @selected($filterStatus === $st)>{{ $stLabel }}</option>
                        @endforeach
                    </select>
                    @if ($hasActiveFilter)
                        <a href="{{ route($indexRoute) }}" class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Reset</a>
                    @endif
                </form>
            </div>
        @endif
    </div>

    @if ($activeTab === 'hero')
        {{-- ===== TAB 2: BANNER HERO BERANDA ===== --}}
        @include('partials.backend-hero-editor', [
            'routePrefix' => $heroRoutePrefix,
            'heroConfig' => $heroConfig,
            'heroSlides' => $heroSlides,
        ])
    @else
        {{-- ===== TAB 1: DAFTAR PROMOSI & ACARA + PRATINJAU SEIMBANG ===== --}}
        <div class="grid gap-5 lg:grid-cols-12 lg:items-stretch">
            {{-- Kolom Kiri (7 kol): Daftar Promosi & Acara --}}
            <section class="flex flex-col rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs sm:p-5 lg:col-span-7">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-[#14123f]">Daftar Promosi &amp; Acara</h2>
                        <p class="text-xs text-slate-500">Pilih item untuk melihat pratinjau pelanggan atau mengelola meja custom event.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 tabular-nums">{{ $contents->total() }} item</span>
                </div>

                @if ($contents->isNotEmpty())
                    <form id="{{ $portalKey }}-content-bulk-form" method="POST" action="{{ route($bulkDestroyRoute) }}"
                          onsubmit="return confirm('Hapus ' + this.querySelectorAll('input[name=&quot;content_ids[]&quot;]').length + ' item terpilih?');"
                          class="mt-3.5 flex items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-slate-50/80 px-3 py-2 text-xs transition">
                        @csrf
                        <div id="{{ $portalKey }}-content-bulk-inputs" class="hidden"></div>
                        <label class="inline-flex cursor-pointer items-center gap-2 font-semibold text-slate-700">
                            <input type="checkbox" id="{{ $portalKey }}-content-select-all" class="size-4 cursor-pointer rounded accent-[#21265d]"
                                   onchange="document.querySelectorAll('.js-{{ $portalKey }}-content-check').forEach(c=>{c.checked=this.checked});window._syncContentBulk_{{ $portalKey }}();">
                            <span id="{{ $portalKey }}-content-bulk-count">Pilih semua</span>
                        </label>
                        <div class="flex items-center gap-1.5">
                            <button type="button" id="{{ $portalKey }}-content-bulk-clear" hidden
                                    onclick="document.querySelectorAll('.js-{{ $portalKey }}-content-check').forEach(c=>{c.checked=false});window._syncContentBulk_{{ $portalKey }}();"
                                    class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                            <button type="submit" id="{{ $portalKey }}-content-bulk-submit" disabled
                                    class="rounded-lg bg-rose-600 px-3 py-1 text-[11px] font-semibold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:bg-slate-200/80 disabled:text-slate-400">
                                Hapus Terpilih
                            </button>
                        </div>
                    </form>
                @endif

                <div class="mt-3 flex-1 space-y-2.5">
                    @forelse ($contents as $item)
                        @php
                            $st = $item->display_status;
                            $isSel = $selected?->outlet_contents_id === $item->outlet_contents_id;
                            $isEv = $item->content_type === 'event';
                        @endphp
                        <div class="flex items-center gap-3 rounded-xl border p-3 transition {{ $isSel ? 'border-[#21265d]/40 bg-indigo-50/45 ring-1 ring-[#21265d]/15' : 'border-slate-200/80 bg-white hover:border-slate-300 hover:bg-slate-50/60' }}">
                            <input type="checkbox"
                                   class="js-{{ $portalKey }}-content-check size-4 shrink-0 cursor-pointer accent-[#21265d]"
                                   value="{{ $item->outlet_contents_id }}"
                                   onchange="window._syncContentBulk_{{ $portalKey }}()"
                                   aria-label="Pilih {{ $item->title }}">

                            <a href="{{ route($indexRoute, [...$filtersForSelection, 'selected' => $item->outlet_contents_id]) }}"
                               class="flex min-w-0 flex-1 items-center gap-3">
                                {{-- Thumbnail 64x48 --}}
                                <div class="h-12 w-16 shrink-0 overflow-hidden rounded-lg border border-slate-200/70 bg-slate-100">
                                    @if ($item->image_url)
                                        <img src="{{ $item->image_url }}" alt="{{ $item->title }}" loading="lazy" class="h-full w-full object-cover">
                                    @else
                                        <div class="grid h-full w-full place-items-center text-[10px] font-bold {{ $isEv ? 'bg-violet-50 text-violet-600' : 'bg-indigo-50 text-indigo-600' }}">
                                            {{ $isEv ? 'EVENT' : 'PROMO' }}
                                        </div>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $isEv ? 'bg-violet-100 text-violet-800' : 'bg-indigo-100 text-[#21265d]' }}">
                                            {{ $isEv ? 'Event' : 'Promosi' }}
                                        </span>
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $statusTone[$st] ?? 'bg-slate-100 text-slate-600' }}">
                                            {{ $statusLabels[$st] ?? ucfirst($st) }}
                                        </span>
                                    </div>
                                    <p class="mt-1 truncate text-sm font-semibold text-slate-900">{{ $item->title }}</p>
                                    <p class="mt-0.5 truncate text-xs text-slate-500">
                                        {{ $item->outlet?->name }}
                                        · {{ $item->starts_on?->locale(app()->getLocale())->translatedFormat('d M') ?? 'Kapan saja' }}@if($item->ends_on)–{{ $item->ends_on->locale(app()->getLocale())->translatedFormat('d M Y') }}@endif
                                        @if ((float) $item->price_per_pax > 0)
                                            · <strong class="font-semibold text-emerald-700">Rp{{ number_format((float) $item->price_per_pax, 0, ',', '.') }}{{ $isEv ? '/pax' : '' }}</strong>
                                        @endif
                                    </p>
                                </div>
                            </a>

                            <div class="flex shrink-0 items-center gap-1.5">
                                <a href="{{ route($indexRoute, [...$filtersForSelection, 'edit' => $item->outlet_contents_id]) }}"
                                   class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#21265d] transition hover:bg-indigo-50">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route($destroyRoute, $item) }}"
                                      data-confirm="Hapus '{{ $item->title }}'?">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            title="Hapus {{ $item->title }}"
                                            class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[11px] font-semibold text-rose-700 transition hover:bg-rose-100">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 px-6 py-14 text-center">
                            <p class="text-sm font-semibold text-slate-700">Belum ada promosi atau acara</p>
                            <p class="mt-1 max-w-sm text-xs text-slate-500">Klik tombol <strong>Buat Promosi / Event</strong> di kanan atas untuk menambahkan penawaran pertama Anda.</p>
                            <a href="{{ route($indexRoute, [...$filtersForSelection, 'create' => 1]) }}"
                               class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-[#21265d] px-4 py-2 text-xs font-semibold text-white hover:bg-[#14123f]">
                                + Buat Promosi / Event
                            </a>
                        </div>
                    @endforelse
                </div>

                @if ($contents->hasPages())
                    <div class="mt-4 border-t border-slate-100 pt-3">{{ $contents->onEachSide(1)->links() }}</div>
                @endif
            </section>

            {{-- Kolom Kanan (5 kol): Pratinjau Pelanggan Ringkas & Proporsional --}}
            <aside class="lg:col-span-5">
                <section class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs sm:p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-[#14123f]">Detail &amp; Pratinjau Pelanggan</h2>
                        @if ($selected)
                            @php $selSt = $selected->display_status; @endphp
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusTone[$selSt] ?? 'bg-slate-100 text-slate-600' }}">
                                {{ $statusLabels[$selSt] ?? ucfirst($selSt) }}
                            </span>
                        @endif
                    </div>

                    @if ($selected)
                        @php $selIsEvent = $selected->content_type === 'event'; @endphp
                        <div class="mt-3.5 flex flex-1 flex-col overflow-hidden rounded-xl border border-slate-200/80 bg-white">
                            <div class="relative h-44 w-full bg-slate-100 sm:h-48">
                                @if ($selected->image_url)
                                    <img src="{{ $selected->image_url }}" alt="{{ $selected->title }}" class="h-full w-full object-cover">
                                @else
                                    <div class="grid h-full w-full place-items-center bg-gradient-to-br from-indigo-50 to-slate-100 text-xs font-semibold text-slate-400">
                                        Belum ada foto poster
                                    </div>
                                @endif
                                <span class="absolute top-3 left-3 rounded-full px-2.5 py-1 text-[11px] font-bold shadow-xs {{ $selIsEvent ? 'bg-violet-700 text-white' : 'bg-[#21265d] text-white' }}">
                                    {{ $selIsEvent ? 'Acara (Event)' : 'Promosi Menu' }}
                                </span>
                            </div>

                            <div class="flex flex-1 flex-col p-4">
                                <h3 class="text-base font-bold text-[#14123f] sm:text-lg">{{ $selected->title }}</h3>
                                <p class="mt-0.5 text-xs font-medium text-slate-500">
                                    {{ $selected->outlet?->name }} ·
                                    {{ $selected->starts_on?->locale(app()->getLocale())->translatedFormat('d M Y') ?? 'Tanpa batas mulai' }}@if($selected->ends_on) – {{ $selected->ends_on->locale(app()->getLocale())->translatedFormat('d M Y') }}@endif
                                </p>
                                @if (filled($selected->description))
                                    <p class="mt-2 line-clamp-3 text-xs leading-relaxed text-slate-600">{{ $selected->description }}</p>
                                @endif

                                {{-- Ringkasan Pengaturan --}}
                                @if ($selIsEvent)
                                    <dl class="mt-3.5 grid grid-cols-2 gap-x-3 gap-y-2 rounded-xl bg-slate-50 p-3 text-xs ring-1 ring-slate-200/70">
                                        <div>
                                            <dt class="text-[11px] text-slate-400">Pilih Kursi / Meja</dt>
                                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $selected->requires_table ? 'Wajib pilih' : 'Tanpa pilih kursi' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-[11px] text-slate-400">Pilih Menu</dt>
                                            <dd class="mt-0.5 font-semibold text-slate-800">{{ $selected->requires_menu ? 'Wajib pilih' : 'Tanpa pilih menu' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-[11px] text-slate-400">Harga Paket</dt>
                                            <dd class="mt-0.5 font-semibold {{ (float) $selected->price_per_pax > 0 ? 'text-emerald-700' : 'text-slate-700' }}">
                                                {{ (float) $selected->price_per_pax > 0 ? 'Rp' . number_format((float) $selected->price_per_pax, 0, ',', '.') . '/pax' : 'Sesuai menu / Gratis' }}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt class="text-[11px] text-slate-400">Tata Letak Meja</dt>
                                            <dd class="mt-0.5 font-semibold {{ $selected->uses_custom_layout ? 'text-[#21265d]' : 'text-slate-700' }}">
                                                {{ $selected->uses_custom_layout ? 'Custom (' . $selected->customTables->count() . ' unit)' : 'Meja reguler outlet' }}
                                            </dd>
                                        </div>
                                    </dl>
                                @else
                                    <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-indigo-50/60 px-3.5 py-2.5 text-xs ring-1 ring-indigo-100">
                                        <span class="font-medium text-[#21265d]">Tampil di kategori Menu: <strong>Promosi</strong></span>
                                        @if ((float) $selected->price_per_pax > 0)
                                            <strong class="font-bold text-emerald-700">Rp{{ number_format((float) $selected->price_per_pax, 0, ',', '.') }}</strong>
                                        @endif
                                    </div>
                                @endif

                                <div class="mt-auto flex flex-wrap gap-2 pt-4">
                                    <a href="{{ route($indexRoute, [...$filtersForSelection, 'edit' => $selected->outlet_contents_id]) }}"
                                       class="flex flex-1 items-center justify-center rounded-xl bg-[#21265d] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#14123f]">
                                        Edit Konten
                                    </a>
                                    <form method="POST" action="{{ route($destroyRoute, $selected) }}"
                                          data-confirm="Hapus '{{ $selected->title }}'?" class="flex-1">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="flex w-full items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">
                                            Hapus
                                        </button>
                                    </form>
                                    @if ($selIsEvent)
                                        <a href="#event-layout-workspace"
                                           class="flex w-full items-center justify-center gap-1 rounded-xl border border-indigo-200/80 bg-indigo-50/60 px-3 py-2 text-xs font-semibold text-[#21265d] transition hover:bg-indigo-100/70">
                                            Atur Meja &amp; Denah Khusus Event ↓
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="mt-3.5 flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 px-6 py-12 text-center">
                            <p class="text-sm font-medium text-slate-600">Pilih item di daftar kiri</p>
                            <p class="mt-1 text-xs text-slate-400">Pratinjau kartu, ringkasan aturan, dan pengaturan meja custom event akan tampil di sini.</p>
                        </div>
                    @endif
                </section>
            </aside>
        </div>

        {{-- Panel Penuh (Full-Width) Khusus Pengaturan Meja & Denah Event agar Proporsional --}}
        @if ($selected && $selected->content_type === 'event')
            @include('partials.event-custom-layout-manager', [
                'content' => $selected,
                'storeTableRoute' => $customTableStoreRoute,
                'destroyTableRoute' => $customTableDestroyRoute,
                'destroyFloorPlanRoute' => $customFloorPlanDestroyRoute,
            ])
        @endif

        <script>
            window._syncContentBulk_{{ $portalKey }} = function () {
                const all = Array.from(document.querySelectorAll('.js-{{ $portalKey }}-content-check'));
                const picked = all.filter(c => c.checked).map(c => c.value);
                const form = document.getElementById('{{ $portalKey }}-content-bulk-form');
                const inputs = document.getElementById('{{ $portalKey }}-content-bulk-inputs');
                const count = document.getElementById('{{ $portalKey }}-content-bulk-count');
                const clearBtn = document.getElementById('{{ $portalKey }}-content-bulk-clear');
                const submitBtn = document.getElementById('{{ $portalKey }}-content-bulk-submit');
                const selectAll = document.getElementById('{{ $portalKey }}-content-select-all');
                if (form) {
                    form.classList.toggle('border-rose-200', picked.length > 0);
                    form.classList.toggle('bg-rose-50/70', picked.length > 0);
                    form.classList.toggle('border-slate-200', picked.length === 0);
                    form.classList.toggle('bg-slate-50/80', picked.length === 0);
                }
                if (count) count.textContent = picked.length > 0 ? (picked.length + ' dipilih') : 'Pilih semua';
                if (clearBtn) clearBtn.hidden = picked.length === 0;
                if (submitBtn) {
                    submitBtn.disabled = picked.length === 0;
                    submitBtn.textContent = picked.length > 0 ? ('Hapus Terpilih (' + picked.length + ')') : 'Hapus Terpilih';
                }
                if (selectAll) {
                    selectAll.checked = all.length > 0 && picked.length === all.length;
                    selectAll.indeterminate = picked.length > 0 && picked.length < all.length;
                }
                if (inputs) {
                    inputs.innerHTML = '';
                    picked.forEach(id => {
                        const i = document.createElement('input');
                        i.type = 'hidden'; i.name = 'content_ids[]'; i.value = id;
                        inputs.appendChild(i);
                    });
                }
            };
        </script>
    @endif
</div>

{{-- ===== MODAL TAMBAH / EDIT (3 BAGIAN BERNOMOR YANG SUPER JELAS) ===== --}}
@if ($formOpen)
    @php
        $currType = old('content_type', $editing?->content_type ?? 'promotion');
        $isEventType = $currType === 'event';
        $reqTableChecked = old('_token') ? (bool) old('requires_table') : ($editing ? (bool) $editing->requires_table : true);
        $reqMenuChecked = old('_token') ? (bool) old('requires_menu') : ($editing ? (bool) $editing->requires_menu : true);
        $customLayoutChecked = old('_token') ? (bool) old('uses_custom_layout') : ($editing ? (bool) ($editing->uses_custom_layout || $editing->allows_seat_booking) : false);
    @endphp
    <div id="{{ $portalKey }}-content-modal"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-[2px]"
         onclick="if (event.target === this) window.location.href = @js(route($indexRoute, $filtersForSelection));">
        <section class="flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="content-modal-title">
            <header class="flex items-start justify-between gap-3 border-b border-slate-100 bg-[#14123f] px-6 py-4 text-white">
                <div>
                    <h2 id="content-modal-title" class="text-lg font-bold">{{ $editing ? 'Edit Promosi / Acara' : 'Buat Promosi atau Acara Baru' }}</h2>
                    <p class="mt-0.5 text-xs text-indigo-200">Ikuti 3 bagian singkat di bawah; opsi akan menyesuaikan jenis yang Anda pilih.</p>
                </div>
                <a href="{{ route($indexRoute, $filtersForSelection) }}" aria-label="Tutup"
                   class="grid size-8 shrink-0 place-items-center rounded-lg bg-white/15 text-sm font-semibold text-white transition hover:bg-white/25">✕</a>
            </header>

            <form method="POST" enctype="multipart/form-data"
                  action="{{ $editing ? route($updateRoute, $editing) : route($storeRoute) }}"
                  class="flex-1 space-y-5 overflow-y-auto px-6 py-5" data-crop-container>
                @csrf
                @if ($editing) @method('PUT') @endif

                {{-- BAGIAN 1: JENIS & INFORMASI UTAMA --}}
                <div class="space-y-4">
                    <div class="flex items-center gap-2">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-[#21265d] text-xs font-bold text-white">1</span>
                        <h3 class="text-sm font-bold text-[#14123f]">Pilih Jenis &amp; Info Utama</h3>
                    </div>

                    {{-- 2 Kartu Pilihan Visual Promosi vs Event --}}
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="js-type-card flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition {{ ! $isEventType ? 'border-[#21265d] bg-indigo-50/60 ring-1 ring-[#21265d]/20' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                            <input type="radio" name="content_type" value="promotion" @checked(! $isEventType) class="mt-0.5 size-4 accent-[#21265d]">
                            <span>
                                <span class="block text-sm font-bold text-[#14123f]">Promosi Menu</span>
                                <span class="mt-0.5 block text-xs text-slate-500">Promo spesial / diskon menu; otomatis muncul di kategori menu <strong>Promosi</strong>.</span>
                            </span>
                        </label>
                        <label class="js-type-card flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition {{ $isEventType ? 'border-violet-600 bg-violet-50/60 ring-1 ring-violet-500/20' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                            <input type="radio" name="content_type" value="event" @checked($isEventType) class="mt-0.5 size-4 accent-violet-600">
                            <span>
                                <span class="block text-sm font-bold text-[#14123f]">Acara (Event)</span>
                                <span class="mt-0.5 block text-xs text-slate-500">Buffet, Gala Dinner, atau acara khusus dengan paket/pax &amp; denah custom opsional.</span>
                            </span>
                        </label>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-xs font-semibold text-slate-600">
                            Outlet *
                            <select name="outlets_id" required class="{{ $inputCls }}">
                                @foreach ($outlets as $outlet)
                                    <option value="{{ $outlet->outlets_id }}" @selected((string) old('outlets_id', $defaultOutletId) === (string) $outlet->outlets_id)>{{ $outlet->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-xs font-semibold text-slate-600">
                            Status Publikasi *
                            <select name="status" required class="{{ $inputCls }}">
                                <option value="published" @selected(old('status', $editing?->status ?? 'published') === 'published')>Terbitkan (Tampil sesuai jadwal)</option>
                                <option value="draft" @selected(old('status', $editing?->status) === 'draft')>Draft (Disimpan, belum tampil)</option>
                                <option value="inactive" @selected(old('status', $editing?->status) === 'inactive')>Nonaktif (Disembunyikan)</option>
                            </select>
                        </label>
                    </div>

                    <label class="block text-xs font-semibold text-slate-600">
                        Judul Promosi / Acara *
                        <input name="title" maxlength="120" required
                               value="{{ old('title', $editing?->title) }}"
                               placeholder="Contoh: Ramadhan Iftar Buffet atau Promo Steak 20%"
                               class="{{ $inputCls }}">
                    </label>

                    <label class="block text-xs font-semibold text-slate-600">
                        Deskripsi Singkat *
                        <textarea name="description" rows="3" maxlength="5000" required
                                  placeholder="Jelaskan daya tarik, menu utama, atau syarat singkat yang mudah dipahami tamu…"
                                  class="{{ $inputCls }}">{{ old('description', $editing?->description) }}</textarea>
                    </label>
                </div>

                {{-- BAGIAN 2: JADWAL, HARGA & FOTO --}}
                <div class="space-y-4 border-t border-slate-100 pt-5">
                    <div class="flex items-center gap-2">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-[#21265d] text-xs font-bold text-white">2</span>
                        <h3 class="text-sm font-bold text-[#14123f]">Jadwal Tayang, Harga &amp; Foto</h3>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-xs font-semibold text-slate-600">
                            Tanggal Mulai (opsional)
                            <input type="date" name="starts_on" value="{{ old('starts_on', $editing?->starts_on?->format('Y-m-d')) }}" class="{{ $inputCls }}">
                        </label>
                        <label class="block text-xs font-semibold text-slate-600">
                            Tanggal Selesai (opsional)
                            <input type="date" name="ends_on" value="{{ old('ends_on', $editing?->ends_on?->format('Y-m-d')) }}" class="{{ $inputCls }}">
                        </label>
                    </div>

                    <label class="block text-xs font-semibold text-slate-600">
                        <span id="cw-price-label">{{ $isEventType ? 'Harga Paket per Tamu / Pax (Rp, opsional)' : 'Harga Menu Promosi (Rp)' }}</span>
                        <input type="number" name="price_per_pax" min="0" step="1000"
                               value="{{ old('price_per_pax', $editing ? (float) $editing->price_per_pax : 0) }}"
                               class="{{ $inputCls }}">
                        <span id="cw-price-help" class="mt-1 block text-[11px] font-normal text-slate-500">
                            {{ $isEventType ? 'Isi jika event memakai harga paket per orang (mis. Buffet / Gala Dinner). Isi 0 jika tamu membayar sesuai menu.' : 'Akan otomatis masuk sebagai item menu di kategori Promosi pada outlet ini.' }}
                        </span>
                    </label>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600">
                            Foto Poster / Kartu (JPG, PNG, WebP · maks. 5 MB)
                            <input type="file" name="image" accept="image/jpeg,image/png,image/webp"
                                   data-image-crop data-crop-ratio="3:2" data-crop-label="Foto promosi / event"
                                   class="mt-1.5 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-[#21265d]">
                        </label>
                        <p class="mt-1 text-[11px] text-slate-500" data-crop-status aria-live="polite">Rasio otomatis 3:2 agar tampil rapi di halaman pelanggan.</p>
                    </div>
                </div>

                {{-- BAGIAN 3: PENGATURAN KHUSUS EVENT (Hanya muncul bila jenis = Event) --}}
                <div id="cw-event-section" class="space-y-4 border-t border-slate-100 pt-5 {{ $isEventType ? '' : 'hidden' }}">
                    <div class="flex items-center gap-2">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-violet-700 text-xs font-bold text-white">3</span>
                        <h3 class="text-sm font-bold text-[#14123f]">Pengaturan Khusus Acara (Event)</h3>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-xs">
                            <input type="checkbox" name="requires_table" value="1" @checked($reqTableChecked) class="mt-0.5 size-4 accent-[#21265d]">
                            <span>
                                <strong class="block text-slate-800">Wajib pilih kursi / meja</strong>
                                <span class="text-slate-500">Hilangkan centang jika event tanpa tempat duduk tetap (mis. standing party).</span>
                            </span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-xs">
                            <input type="checkbox" name="requires_menu" value="1" @checked($reqMenuChecked) class="mt-0.5 size-4 accent-[#21265d]">
                            <span>
                                <strong class="block text-slate-800">Wajib pilih menu</strong>
                                <span class="text-slate-500">Hilangkan centang untuk Buffet / paket tetap tanpa perlu pilih menu satuan.</span>
                            </span>
                        </label>
                    </div>

                    <div class="rounded-xl border border-sky-200 bg-sky-50/60 p-3.5">
                        <label class="flex cursor-pointer items-start gap-2.5 text-xs">
                            <input type="checkbox" id="cw-custom-layout-cb" name="uses_custom_layout" value="1" @checked($customLayoutChecked) class="mt-0.5 size-4 accent-sky-600">
                            <span>
                                <strong class="block text-sky-950">Gunakan Meja / Kursi &amp; Denah Custom Khusus Event</strong>
                                <span class="mt-0.5 block text-slate-600">Aktifkan jika event ini punya susunan meja/kursi tersendiri (mis. Round Table atau kursi bernomor A1–A20) tanpa mengubah meja reguler outlet.</span>
                            </span>
                        </label>
                        <div id="cw-custom-floorplan-wrap" class="mt-3 border-t border-sky-200/70 pt-3 {{ $customLayoutChecked ? '' : 'hidden' }}">
                            <label class="block text-xs font-semibold text-sky-950">
                                Unggah Gambar Denah Custom Event (opsional, JPG/PNG/WebP · maks. 5 MB)
                                <input type="file" name="custom_floor_plan" accept=".jpg,.jpeg,.png,.webp"
                                       class="mt-1.5 block w-full rounded-lg border border-sky-200 bg-white px-2.5 py-1.5 text-xs">
                            </label>
                            <p class="mt-1 text-[11px] text-slate-500">Setelah disimpan, Anda dapat langsung menambahkan kode meja/kursi (mis. <code>A1-20</code> atau <code>RT-01 - RT-08</code>) di panel Kelola Meja &amp; Denah Khusus Event di bawah.</p>
                        </div>
                    </div>
                </div>

                <footer class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <a href="{{ route($indexRoute, $filtersForSelection) }}"
                       class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                        Batal
                    </a>
                    <button type="submit"
                            class="rounded-xl bg-[#21265d] px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#14123f]">
                        {{ $editing ? 'Simpan Perubahan' : 'Simpan Konten' }}
                    </button>
                </footer>
            </form>
        </section>
    </div>

    <script>
    (() => {
        const radios = document.querySelectorAll('input[name="content_type"]');
        const eventSection = document.getElementById('cw-event-section');
        const priceLabel = document.getElementById('cw-price-label');
        const priceHelp = document.getElementById('cw-price-help');
        const customCb = document.getElementById('cw-custom-layout-cb');
        const customFpWrap = document.getElementById('cw-custom-floorplan-wrap');

        const syncType = () => {
            const checked = document.querySelector('input[name="content_type"]:checked');
            const isEvent = checked?.value === 'event';
            if (eventSection) eventSection.classList.toggle('hidden', !isEvent);
            if (priceLabel) {
                priceLabel.textContent = isEvent
                    ? 'Harga Paket per Tamu / Pax (Rp, opsional)'
                    : 'Harga Menu Promosi (Rp)';
            }
            if (priceHelp) {
                priceHelp.textContent = isEvent
                    ? 'Isi jika event memakai harga paket per orang (mis. Buffet / Gala Dinner). Isi 0 jika tamu membayar sesuai menu.'
                    : 'Akan otomatis masuk sebagai item menu di kategori Promosi pada outlet ini.';
            }
            document.querySelectorAll('.js-type-card').forEach(card => {
                const input = card.querySelector('input[type="radio"]');
                const active = Boolean(input?.checked);
                const evCard = input?.value === 'event';
                card.classList.toggle('border-[#21265d]', active && !evCard);
                card.classList.toggle('bg-indigo-50/60', active && !evCard);
                card.classList.toggle('border-violet-600', active && evCard);
                card.classList.toggle('bg-violet-50/60', active && evCard);
                card.classList.toggle('border-slate-200', !active);
                card.classList.toggle('bg-white', !active);
            });
        };

        radios.forEach(r => r.addEventListener('change', syncType));
        customCb?.addEventListener('change', () => {
            if (customFpWrap) customFpWrap.classList.toggle('hidden', !customCb.checked);
        });
        syncType();

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                window.location.href = @js(route($indexRoute, $filtersForSelection));
            }
        });
    })();
    </script>
@endif

@push('scripts')
    <script type="module" src="{{ asset('js/image-cropper.js') }}"></script>
@endpush
