@extends('layouts.manager')

@section('title', __('manager.tbl_title'))
@section('active-outlet', $outlet->name)

@section('content')
    @php
        $input = 'mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#1f1d5c] focus:ring-2 focus:ring-[#1f1d5c]/20 focus:outline-none';
        $label = 'block text-xs font-semibold text-slate-600';
        $jsText = [
            'add'      => __('manager.panel_add'),
            'edit'     => __('manager.panel_edit', ['code' => ':code']),
            'saveNew'  => __('manager.f_save_new'),
            'saveEdit' => __('manager.f_save_edit'),
        ];
    @endphp

    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0 flex-1">
            <h1 class="text-3xl font-bold tracking-tight text-[#14123f]">{{ __('manager.tbl_title') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('manager.tbl_sub') }}</p>
        </div>
        @if ($area || $selectedEvent)
            <button type="button" id="btn-add-table" class="shrink-0 rounded-lg bg-[#1f1d5c] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#14123f]">{{ __('manager.add_table') }}</button>
        @endif
    </div>

    {{-- Pesan --}}
    @if (session('success'))
        <div class="mt-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-200">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    @php
        $totalTablesCount = $tables->count();
        $activeTablesCount = $tables->where('is_active', true)->count();
        $totalSeatsCount = (int) $tables->sum('capacity');
    @endphp

    {{-- Bar Filter Outlet, Tab Area & Ringkasan Kapasitas --}}
    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs">
        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('manager.tables.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="outlet" aria-label="{{ __('manager.outlet_label') }}"
                        class="cursor-pointer rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs font-semibold text-slate-800 transition hover:border-slate-300 hover:bg-white focus:border-[#1f1d5c] focus:bg-white focus:ring-2 focus:ring-[#1f1d5c]/15 focus:outline-none"
                        onchange="this.form.area.disabled = true; this.form.submit()">
                    @foreach ($outlets as $o)
                        <option value="{{ $o->outlets_id }}" @selected($o->outlets_id === $outlet->outlets_id)>{{ $o->name }}{{ $o->is_active ? '' : ' ' . __('manager.inactive_tag') }}</option>
                    @endforeach
                </select>
                <select name="area" aria-label="{{ __('manager.area_label') }}" class="{{ $input }} !mt-0 !w-auto min-w-36 text-xs font-medium sr-only" onchange="this.form.submit()">
                    @foreach ($areas as $a)
                        <option value="{{ $a->areas_id }}" @selected($area && $a->areas_id === $area->areas_id)>{{ $a->name }}</option>
                    @endforeach
                </select>
            </form>

            @if ($areas->isNotEmpty() || $events->isNotEmpty())
                <div class="flex flex-wrap items-center gap-1 rounded-lg bg-slate-100 p-1" role="tablist" aria-label="{{ __('manager.area_label') }}">
                    @foreach ($areas as $a)
                        @php $isCurrentArea = ! $selectedEvent && $area && $a->areas_id === $area->areas_id; @endphp
                        <a href="{{ route('manager.tables.index', ['outlet' => $outlet->outlets_id, 'area' => $a->areas_id]) }}"
                           class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $isCurrentArea ? 'bg-white text-[#1f1d5c] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                            @if ($a->isFreeSmoking())
                                <span class="size-2 rounded-full bg-emerald-500" title="Free Smoking"></span>
                            @elseif ($a->isSmokingArea())
                                <span class="size-2 rounded-full bg-red-500" title="Smoking Area"></span>
                            @endif
                            <span>{{ $a->name }}</span>
                        </a>
                    @endforeach
                    @foreach ($events as $ev)
                        @php $isCurrentEvent = $selectedEvent && $selectedEvent->outlet_contents_id === $ev->outlet_contents_id; @endphp
                        <a href="{{ route('manager.tables.index', ['outlet' => $outlet->outlets_id, 'event' => $ev->outlet_contents_id]) }}"
                           class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $isCurrentEvent ? 'bg-[#1f1d5c] text-white shadow-xs' : 'text-violet-700 hover:bg-violet-50' }}">
                            <span>🎭 {{ \Illuminate\Support\Str::limit($ev->title, 26) }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($area || $selectedEvent)
            <div class="flex flex-wrap items-center gap-2 text-xs font-medium tabular-nums">
                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-slate-700">{{ $totalTablesCount }} meja</span>
                <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-emerald-700">{{ $activeTablesCount }} aktif</span>
                <span class="rounded-lg bg-indigo-50 px-2.5 py-1 text-[#1f1d5c]">{{ $totalSeatsCount }} kursi</span>
            </div>
        @endif
    </div>

    @if (! $area && ! $selectedEvent)
        <p class="mt-6 rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">{{ __('manager.no_area') }}</p>
    @else
        @php
            $activeFloorPlanUrl = $selectedEvent ? $selectedEvent->custom_floor_plan_url : $area?->floor_plan_url;
            $activeFloorPlanPath = $selectedEvent ? $selectedEvent->custom_floor_plan_path : $area?->floor_plan_path;
            $floorPlanStoreUrl = $selectedEvent ? route('manager.tables.event-floorplan.store', $selectedEvent) : route('manager.floorplan.store', $area);
            $floorPlanDestroyUrl = $selectedEvent ? route('manager.tables.event-floorplan.destroy', $selectedEvent) : route('manager.floorplan.destroy', $area);
            $activeContextLabel = $selectedEvent ? $selectedEvent->title : $area->name;
        @endphp
        <div class="mt-5 grid items-stretch gap-5 lg:grid-cols-12">

            {{-- ===== DENAH & KURSI TERBATAS (BOUNDED SPLIT-VIEW) ===== --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-6">
                @php
                    $sortedTables = $tables->sortBy('table_code', SORT_NATURAL | SORT_FLAG_CASE);
                    $groupedRows = $sortedTables->groupBy(fn ($t) => \App\Models\Table::rowGroupLabel((string) $t->table_code));
                @endphp

                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-[#14123f]">
                                {{ $selectedEvent ? 'Denah event ' . $selectedEvent->title : __('manager.plan_title', ['area' => $area->name]) }}
                            </h2>
                            @if ($area)
                                @include('partials.area-smoking-badge', ['area' => $area, 'showUnset' => true])
                            @else
                                <span class="rounded-full bg-violet-100 px-2.5 py-0.5 text-[11px] font-semibold text-violet-800">Khusus Event</span>
                            @endif
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500">Klik meja/kursi pada denah untuk membuka editor.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2 py-1 text-[11px] font-medium text-slate-600">
                            <span class="size-2 rounded-full bg-[#1f1d5c]"></span> Aktif
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-md border border-dashed border-slate-300 bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-500">
                            <span class="size-2 rounded-full bg-slate-400"></span> Nonaktif
                        </span>
                        @if ($activeFloorPlanUrl)
                            <button type="button" onclick="document.getElementById('manager-floorplan-modal').classList.remove('hidden'); document.getElementById('manager-floorplan-modal').classList.add('flex');"
                                    class="inline-flex items-center gap-1 rounded-lg bg-[#e8edff] px-2.5 py-1 text-[11px] font-semibold text-[#1f1d5c] transition hover:bg-[#dce3ff]">
                                Lihat Denah
                            </button>
                        @endif
                    </div>
                </div>

                @if ($area)
                    {{-- Kontrol Penandaan Zona Ruangan (Free Smoking / Smoking Area) --}}
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-slate-50/80 px-3 py-2">
                        @include('partials.area-smoking-control', ['area' => $area, 'actionUrl' => route('manager.areas.smoking', $area)])
                    </div>
                @elseif ($selectedEvent)
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-violet-200/80 bg-violet-50/60 px-3 py-2 text-xs text-violet-900">
                        <span>Menampilkan meja &amp; kursi untuk event <strong>{{ $selectedEvent->title }}</strong>.</span>
                        <a href="{{ route('manager.events.index', ['outlet' => $outlet->outlets_id, 'selected' => $selectedEvent->outlet_contents_id]) }}" class="font-semibold text-[#1f1d5c] hover:underline">Pengaturan Event →</a>
                    </div>
                @endif

                {{-- Legend visibilitas --}}
                <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px] font-medium">
                    <span class="inline-flex items-center gap-1 rounded-full border border-[#1f1d5c]/30 bg-white px-2 py-0.5 text-[#1f1d5c]">
                        <span class="size-1.5 rounded-full bg-[#1f1d5c]/60"></span> Publik
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full border border-sky-300 bg-sky-50 px-2 py-0.5 text-sky-800">
                        <span class="size-1.5 rounded-full bg-sky-400"></span> Khusus Event
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full border border-violet-300 bg-violet-50 px-2 py-0.5 text-violet-800">
                        <span class="size-1.5 rounded-full bg-violet-400"></span> Kursi
                    </span>
                    <span class="ml-auto inline-flex items-center gap-1 rounded-full border border-dashed border-slate-300 bg-slate-100 px-2 py-0.5 text-slate-400">
                        <span class="size-1.5 rounded-full bg-slate-400"></span> Nonaktif
                    </span>
                    @if ($sortedTables->isNotEmpty())
                        <button type="button" id="manager-bulk-toggle"
                                class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-semibold text-red-700 transition hover:bg-red-100">
                            Hapus Massal
                        </button>
                    @endif
                </div>

                @if ($sortedTables->isNotEmpty())
                    <form id="manager-bulk-table-form" method="POST" action="{{ route('manager.tables.bulk-destroy') }}" hidden
                          onsubmit="return confirm('Hapus ' + this.querySelectorAll('input[name=&quot;table_ids[]&quot;]').length + ' meja/kursi terpilih? Meja dengan reservasi aktif akan dilewati otomatis.');"
                          class="mt-2.5 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-red-200 bg-red-50/80 px-3 py-2 text-xs">
                        @csrf
                        <div id="manager-bulk-hidden-inputs"></div>
                        <div class="flex flex-wrap items-center gap-2 text-red-900">
                            <strong id="manager-bulk-count">0 dipilih</strong>
                            <span class="text-[11px] text-red-700">· Klik meja/kursi atau klik huruf baris (A, B, C) untuk pilih 1 baris sekaligus.</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" id="manager-bulk-select-all" class="rounded-lg border border-red-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">Pilih Semua</button>
                            <button type="button" id="manager-bulk-clear" class="rounded-lg border border-red-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">Batal Pilih</button>
                            <button type="submit" id="manager-bulk-submit" disabled
                                    class="rounded-lg bg-red-600 px-3 py-1 text-[11px] font-semibold text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-45">
                                Hapus Terpilih
                            </button>
                        </div>
                    </form>
                @endif

                {{-- Grid Meja — gaya customer table picker --}}
                <div id="denah-canvas" class="mt-2.5 max-h-[400px] overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
                    @if ($sortedTables->isEmpty())
                        <p class="py-10 text-center text-xs text-slate-400">{{ __('manager.no_tables') }}</p>
                    @else
                        <div class="space-y-2.5">
                            @foreach ($groupedRows as $rowLabel => $rowTables)
                                <div class="flex items-start gap-2.5" data-bulk-row="{{ $rowLabel }}">
                                    <button type="button" data-bulk-row-btn="{{ $rowLabel }}" title="Klik untuk pilih/batal 1 baris {{ $rowLabel }}"
                                            class="mt-1 grid size-7 shrink-0 cursor-pointer place-items-center rounded-md bg-slate-200/80 text-[11px] font-bold text-slate-700 transition hover:bg-red-100 hover:text-red-700">{{ $rowLabel }}</button>
                                    <div class="grid flex-1 grid-cols-4 gap-2 sm:grid-cols-6 md:grid-cols-7">
                                        @foreach ($rowTables as $t)
                                            @php
                                                $visBadge = '';
                                                if ($t->is_active) {
                                                    if ($t->isSeatUnit()) {
                                                        $cardCls = 'border-violet-300 bg-violet-50 text-violet-900 hover:border-violet-500 hover:bg-violet-100';
                                                        $dotCls  = 'bg-violet-400';
                                                    } elseif ($t->visibility === \App\Models\Table::VISIBILITY_EVENT_ONLY) {
                                                        $cardCls = 'border-sky-300 bg-sky-50 text-sky-900 hover:border-sky-500 hover:bg-sky-100';
                                                        $dotCls  = 'bg-sky-400';
                                                    } else {
                                                        $cardCls = 'border-[#1f1d5c]/30 bg-white text-[#1f1d5c] hover:border-[#1f1d5c] hover:bg-[#eef2ff]';
                                                        $dotCls  = 'bg-[#1f1d5c]/50';
                                                    }
                                                } else {
                                                    $cardCls = 'border-dashed border-slate-300 bg-slate-100 text-slate-400 cursor-default';
                                                    $dotCls  = 'bg-slate-300';
                                                }
                                            @endphp
                                            <button type="button"
                                                    data-marker="{{ $t->tables_id }}"
                                                    data-code="{{ $t->table_code }}"
                                                    data-active="{{ $t->is_active ? '1' : '0' }}"
                                                    title="{{ __('manager.panel_edit', ['code' => $t->table_code]) }}"
                                                    class="group relative flex h-11 flex-col items-center justify-center rounded-lg border shadow-2xs transition {{ $cardCls }}">
                                                <span data-code-label class="text-xs font-bold leading-none">{{ $t->table_code }}</span>
                                                <span class="mt-0.5 text-[10px] font-medium opacity-75 tabular-nums">
                                                    {{ $t->capacity }} {{ $t->isSeatUnit() ? 'krs' : 'org' }}
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Upload & Pratinjau Denah Referensi Ringkas --}}
                <div class="mt-4 border-t border-slate-100 pt-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-xs font-bold text-slate-700">{{ $selectedEvent ? 'Gambar denah khusus event' : __('manager.plan_image') }}</h3>
                        @if ($activeFloorPlanPath)
                            <form method="POST" action="{{ $floorPlanDestroyUrl }}" data-confirm="{{ __('manager.plan_delete_confirm') }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-red-600 hover:underline">{{ __('manager.plan_delete') }}</button>
                            </form>
                        @endif
                    </div>

                    <div class="mt-2.5 flex flex-col gap-3 sm:flex-row sm:items-center">
                        @if ($activeFloorPlanUrl)
                            <div class="shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-1">
                                <img src="{{ $activeFloorPlanUrl }}" alt="Denah {{ $activeContextLabel }}" class="h-20 w-32 rounded object-cover">
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            @if (! $activeFloorPlanUrl)
                                <p class="mb-2 text-xs text-slate-400">{{ __('manager.no_plan') }}</p>
                            @endif
                            <form method="POST" action="{{ $floorPlanStoreUrl }}" enctype="multipart/form-data"
                                  class="flex flex-col gap-2">
                                @csrf
                                <input type="file" name="floor_plan" accept="image/png,image/jpeg,image/webp" required
                                       class="w-full min-w-0 text-xs file:mr-2.5 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold hover:file:bg-slate-200">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-[11px] text-slate-500">Panduan letak nomor meja/kursi untuk pelanggan (mis. A12).</p>
                                    <button type="submit" class="shrink-0 rounded-lg bg-[#1f1d5c] px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-[#14123f]">
                                        {{ $activeFloorPlanPath ? __('manager.plan_replace') : __('manager.plan_upload') }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ===== DATA MEJA (TERBATAS + PENCARIAN INSTAN + HEADER STICKY) ===== --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-[#14123f]">{{ __('manager.data_title') }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('manager.data_sub') }}</p>
                    </div>
                    <span id="table-visible-count" class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 tabular-nums">{{ $totalTablesCount }} meja</span>
                </div>

                {{-- Form tambah / ubah --}}
                <div id="table-panel" hidden class="mt-3.5 rounded-xl border border-indigo-200/80 bg-[#f8f9ff] p-4">
                    <h3 id="panel-title" class="text-base font-bold"></h3>

                    <form id="table-form" method="POST" action="{{ route('manager.tables.store') }}"
                          data-store-url="{{ route('manager.tables.store') }}"
                          data-update-url="{{ route('manager.tables.update', ['table' => '__ID__']) }}">
                        @csrf
                        <input type="hidden" name="_method" value="PUT" id="f-method" disabled>
                        <input type="hidden" name="outlets_id" value="{{ $outlet->outlets_id }}">
                        @if ($selectedEvent)
                            <input type="hidden" name="return_event" value="{{ $selectedEvent->outlet_contents_id }}">
                        @endif

                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="f-code" class="{{ $label }}">Kode meja / rentang</label>
                                <input id="f-code" name="table_code" maxlength="255" required placeholder="Mis: A1-20, B1-20 atau 1A-20, 1B-20" class="{{ $input }}">
                            </div>
                            <div>
                                <label for="f-area" class="{{ $label }}">{{ __('manager.f_area') }}</label>
                                <select id="f-area" name="areas_id" data-current="{{ $area?->areas_id ?? '' }}" class="{{ $input }}">
                                    <option value="">— Tanpa area reguler —</option>
                                    @foreach ($areas as $a)
                                        <option value="{{ $a->areas_id }}">{{ $a->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            {{-- Hidden selects (nilai dikirim ke server) --}}
                            <select id="f-visibility" name="visibility" data-default="{{ $selectedEvent ? 'event_only' : 'public' }}" class="sr-only" aria-hidden="true" tabindex="-1">
                                <option value="public">Publik</option>
                                <option value="event_only">Khusus Event</option>
                                <option value="both">Keduanya</option>
                            </select>
                            <select id="f-unit" name="booking_unit" class="sr-only" aria-hidden="true" tabindex="-1">
                                <option value="table">Meja</option>
                                <option value="seat">Kursi</option>
                            </select>

                            {{-- Pill toggle: Tipe Unit --}}
                            <div class="sm:col-span-2">
                                <span class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Tipe Unit</span>
                                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 gap-0.5">
                                    <button type="button" data-unit-btn="table"
                                            class="pill-unit rounded-md px-4 py-1.5 text-xs font-medium transition-all bg-white text-slate-800 shadow-sm">
                                        🪑 Meja
                                    </button>
                                    <button type="button" data-unit-btn="seat"
                                            class="pill-unit rounded-md px-4 py-1.5 text-xs font-medium transition-all text-slate-500">
                                        💺 Kursi
                                    </button>
                                </div>
                                <p id="f-unit-hint" class="mt-1.5 hidden text-[11px] text-violet-700 font-medium">⚠ Kursi otomatis menjadi Khusus Event.</p>
                            </div>

                            {{-- Pill toggle: Peruntukan --}}
                            <div class="sm:col-span-2">
                                <span class="mb-1.5 block text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Peruntukan</span>
                                <div id="vis-pill-group" class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 gap-0.5">
                                    <button type="button" data-vis-btn="public"
                                            class="pill-vis rounded-md px-4 py-1.5 text-xs font-medium transition-all bg-white text-slate-800 shadow-sm">
                                        🌐 Publik
                                    </button>
                                    <button type="button" data-vis-btn="event_only"
                                            class="pill-vis rounded-md px-4 py-1.5 text-xs font-medium transition-all text-slate-500">
                                        🎪 Khusus Event
                                    </button>
                                    <button type="button" data-vis-btn="both"
                                            class="pill-vis rounded-md px-4 py-1.5 text-xs font-medium transition-all text-slate-500">
                                        ✨ Keduanya
                                    </button>
                                </div>
                            </div>

                            {{-- Event dropdown (muncul jika bukan Publik) --}}
                            <div id="f-event-wrap" class="sm:col-span-2 hidden">
                                <label for="f-event" class="{{ $label }}">Event Terkait</label>
                                <select id="f-event" name="outlet_contents_id" data-default="{{ $selectedEvent?->outlet_contents_id ?? '' }}" class="{{ $input }}">
                                    <option value="">— Pilih Event —</option>
                                    @foreach ($events as $ev)
                                        <option value="{{ $ev->outlet_contents_id }}">{{ $ev->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="f-cap" class="{{ $label }}">{{ __('manager.f_cap') }}</label>
                                <input id="f-cap" type="number" name="capacity" min="1" max="100" required class="{{ $input }}">
                            </div>
                            <div>
                                <label for="f-min" class="{{ $label }}">{{ __('manager.f_min') }}</label>
                                <input id="f-min" type="number" name="min_capacity" min="1" max="100" required class="{{ $input }}">
                            </div>
                        </div>
                        <input id="f-x" type="hidden" name="position_x" value="50">
                        <input id="f-y" type="hidden" name="position_y" value="50">
                        <p id="f-code-hint" class="mt-2 text-xs text-slate-500">Bisa isi banyak rentang sekaligus: <strong>A1-20, B1-20, C1-20</strong> (atau singkat <strong>A-C:1-20</strong>) maupun kebalikannya <strong>1A-20, 1B-20, 1C-20</strong> (atau <strong>1-20:A-C</strong>).</p>

                        <label class="mt-3 flex items-center gap-2 text-sm">
                            <input type="checkbox" name="is_active" value="1" id="f-active" class="size-4 accent-[#1f1d5c]">
                            {{ __('manager.f_active') }}
                        </label>

                        <div class="mt-4 flex gap-2">
                            <button type="submit" id="f-submit" class="rounded-lg bg-[#1f1d5c] px-4 py-2 text-sm font-semibold text-white hover:bg-[#14123f]"></button>
                            <button type="button" id="f-cancel" class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-200">{{ __('manager.cancel') }}</button>
                        </div>
                    </form>
                </div>

                {{-- Toolbar Pencarian & Filter Instan --}}
                <div class="mt-3.5 flex flex-wrap items-center gap-2">
                    <div class="relative min-w-0 flex-1">
                        <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                        </svg>
                        <input id="table-quick-search" type="search" placeholder="Cari kode meja (mis. A1, 05)..."
                               aria-label="Cari kode meja"
                               class="w-full rounded-lg border border-slate-200 bg-slate-50/70 py-2 pr-3 pl-9 text-xs text-slate-800 placeholder:text-slate-400 focus:border-[#1f1d5c] focus:bg-white focus:ring-2 focus:ring-[#1f1d5c]/15 focus:outline-none">
                    </div>
                    <select id="table-quick-status" aria-label="Filter status meja"
                            class="rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs font-medium text-slate-700 focus:border-[#1f1d5c] focus:bg-white focus:ring-2 focus:ring-[#1f1d5c]/15 focus:outline-none">
                        <option value="all">Semua status</option>
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>

                {{-- Toolbar Hapus Massal Tabel Data Meja --}}
                @if ($tables->isNotEmpty())
                    <form id="manager-table-list-bulk-form" method="POST" action="{{ route('manager.tables.bulk-destroy') }}"
                          onsubmit="return confirm('Hapus ' + this.querySelectorAll('input[name=&quot;table_ids[]&quot;]').length + ' meja/kursi terpilih? Meja dengan reservasi aktif akan dilewati otomatis.');"
                          class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-xs transition" data-list-bulk-bar>
                        @csrf
                        @if ($selectedEvent)
                            <input type="hidden" name="return_event" value="{{ $selectedEvent->outlet_contents_id }}">
                        @endif
                        <div id="manager-table-list-bulk-inputs"></div>
                        <span class="font-semibold text-slate-600" id="manager-table-list-bulk-count">Centang meja di tabel untuk hapus cepat</span>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" id="manager-table-list-bulk-clear" hidden class="rounded-lg border border-red-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                            <button type="submit" id="manager-table-list-bulk-submit" disabled
                                    class="rounded-lg bg-red-600 px-3 py-1 text-[11px] font-semibold text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400">
                                Hapus Terpilih
                            </button>
                        </div>
                    </form>
                @endif

                {{-- Tabel Terbatas dengan Sticky Header --}}
                <div class="mt-3 max-h-[440px] overflow-x-auto overflow-y-auto rounded-lg border border-slate-200">
                    <table class="w-full text-left text-xs">
                        <thead class="sticky top-0 z-10 bg-[#f8fafc] text-[11px] font-semibold tracking-wider text-slate-500 uppercase [&_th]:bg-[#f8fafc] [&_th]:shadow-[inset_0_-1px_0_#e2e8f0]">
                            <tr>
                                <th class="w-9 px-3 py-2.5">
                                    <input type="checkbox" id="manager-table-select-all" aria-label="Pilih semua meja" class="size-4 cursor-pointer accent-[#1f1d5c]">
                                </th>
                                <th class="px-3 py-2.5">{{ __('manager.col_code') }}</th>
                                <th class="px-3 py-2.5">{{ __('manager.col_capacity') }}</th>
                                <th class="px-3 py-2.5">{{ __('manager.col_area') }}</th>
                                <th class="px-3 py-2.5">{{ __('manager.col_status') }}</th>
                                <th class="py-2.5 pr-4 pl-3 text-right">{{ __('manager.col_actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($tables as $t)
                                @php
                                    $payload = [
                                        'tables_id' => $t->tables_id,
                                        'areas_id' => $t->areas_id,
                                        'outlet_contents_id' => $t->outlet_contents_id,
                                        'visibility' => $t->visibility ?? 'public',
                                        'booking_unit' => $t->booking_unit ?? 'table',
                                        'table_code' => $t->table_code,
                                        'capacity' => $t->capacity,
                                        'min_capacity' => $t->min_capacity,
                                        'position_x' => (float) $t->position_x,
                                        'position_y' => (float) $t->position_y,
                                        'is_active' => $t->is_active,
                                    ];
                                    $visBadge = match ($t->visibility) {
                                        \App\Models\Table::VISIBILITY_EVENT_ONLY => 'bg-sky-50 text-sky-700',
                                        \App\Models\Table::VISIBILITY_BOTH => 'bg-indigo-50 text-indigo-700',
                                        default => 'bg-slate-100 text-slate-600',
                                    };
                                @endphp
                                <tr data-table-row data-row-id="{{ $t->tables_id }}" data-row-code="{{ strtolower($t->table_code) }}" data-row-active="{{ $t->is_active ? '1' : '0' }}"
                                    class="transition hover:bg-[#f8fafc]">
                                    <td class="px-3 py-2.5">
                                        <input type="checkbox" class="js-manager-table-check size-4 cursor-pointer accent-[#1f1d5c]"
                                               value="{{ $t->tables_id }}" aria-label="Pilih meja {{ $t->table_code }}">
                                    </td>
                                    <td class="px-3 py-2.5 font-semibold text-slate-800">
                                        {{ $t->table_code }}
                                        @if ($t->isSeatUnit())
                                            <span class="ml-1 rounded bg-violet-100 px-1.5 py-0.5 text-[10px] font-semibold text-violet-800">Kursi</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600 tabular-nums">{{ $t->min_capacity }}–{{ $t->capacity }} {{ $t->isSeatUnit() ? 'kursi' : 'org' }}</td>
                                    <td class="px-3 py-2.5 text-slate-600">
                                        <div>{{ $t->area?->name ?? '—' }}</div>
                                        <span class="mt-0.5 inline-block rounded px-1.5 py-0.5 text-[10px] font-medium {{ $visBadge }}">
                                            {{ $t->visibilityLabel() }}@if($t->eventContent) · {{ \Illuminate\Support\Str::limit($t->eventContent->title, 18) }}@endif
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $t->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $t->is_active ? __('manager.st_active') : __('manager.st_inactive') }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 pr-4 pl-3 text-right">
                                        <div class="flex flex-wrap justify-end gap-2">
                                            <button type="button" class="js-edit font-semibold text-[#1f1d5c] hover:underline"
                                                    data-id="{{ $t->tables_id }}" data-table="{{ json_encode($payload) }}">{{ __('manager.edit') }}</button>
                                            <form method="POST" action="{{ route('manager.tables.destroy', $t) }}" class="inline"
                                                  data-confirm="{{ __('manager.delete_table_confirm', ['code' => $t->table_code]) }}">
                                                @csrf @method('DELETE')
                                                @if ($selectedEvent)
                                                    <input type="hidden" name="return_event" value="{{ $selectedEvent->outlet_contents_id }}">
                                                @endif
                                                <button type="submit" class="font-medium text-red-600 hover:underline">{{ __('manager.delete') }}</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-8 text-center text-xs text-slate-400">{{ __('manager.no_tables') }}</td></tr>
                            @endforelse
                            <tr id="table-filter-empty" class="hidden">
                                <td colspan="6" class="py-8 text-center text-xs text-slate-400">Tidak ada meja yang cocok dengan filter.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <p class="mt-6 text-sm text-slate-500">{{ __('manager.tbl_footer') }}</p>

        @if ($activeFloorPlanUrl)
            <div id="manager-floorplan-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/75 p-4" role="dialog" aria-modal="true" onclick="if (event.target === this) { this.classList.add('hidden'); this.classList.remove('flex'); }">
                <div class="flex max-h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                        <h3 class="text-sm font-bold text-[#1f1d5c]">Denah {{ $activeContextLabel }} · {{ $outlet->name }}</h3>
                        <button type="button" onclick="var m = document.getElementById('manager-floorplan-modal'); m.classList.add('hidden'); m.classList.remove('flex');" class="grid size-8 place-items-center rounded-lg bg-slate-100 text-sm font-semibold text-slate-600 hover:bg-red-50 hover:text-red-600">✕</button>
                    </div>
                    <div class="overflow-auto bg-slate-100 p-4">
                        <img src="{{ $activeFloorPlanUrl }}" alt="Denah {{ $activeContextLabel }}" class="mx-auto max-h-[72vh] w-auto rounded-lg shadow-sm">
                    </div>
                </div>
            </div>
        @endif
    @endif
@endsection

@push('scripts')
@if ($area || $selectedEvent)
<script>
(() => {
    const T = @json($jsText);
    const panel = document.getElementById('table-panel');
    const form = document.getElementById('table-form');
    const canvas = document.getElementById('denah-canvas');
    const f = {
        area: form.elements.areas_id, code: form.elements.table_code, cap: form.elements.capacity,
        min: form.elements.min_capacity, x: form.elements.position_x, y: form.elements.position_y,
        active: form.elements.is_active,
        visibility: form.elements.visibility, unit: form.elements.booking_unit, event: form.elements.outlet_contents_id,
    };
    const eventWrap = document.getElementById('f-event-wrap');
    const unitHint = document.getElementById('f-unit-hint');

    // --- Pill toggle helpers ---
    function highlightPills() {
        const vis = f.visibility.value;
        const unit = f.unit.value;
        const isSeat = unit === 'seat';

        document.querySelectorAll('.pill-unit').forEach(b => {
            const active = b.dataset.unitBtn === unit;
            b.classList.toggle('bg-white', active);
            b.classList.toggle('text-slate-800', active);
            b.classList.toggle('shadow-sm', active);
            b.classList.toggle('text-slate-500', !active);
        });

        document.querySelectorAll('.pill-vis').forEach(b => {
            const active = b.dataset.visBtn === vis;
            const disabled = isSeat && b.dataset.visBtn !== 'event_only';
            b.classList.toggle('bg-white', active);
            b.classList.toggle('text-slate-800', active);
            b.classList.toggle('shadow-sm', active);
            b.classList.toggle('text-slate-500', !active);
            b.classList.toggle('opacity-40', disabled);
            b.classList.toggle('cursor-not-allowed', disabled);
            b.disabled = disabled;
        });
    }

    function syncScopeFields(source) {
        if (source === 'unit' && f.unit.value === 'seat') {
            f.visibility.value = 'event_only';
        }
        if (source === 'visibility' && f.visibility.value !== 'event_only' && f.unit.value === 'seat') {
            f.unit.value = 'table';
        }
        const isSeat = f.unit.value === 'seat';
        const needsEvent = f.visibility.value !== 'public';
        if (eventWrap) eventWrap.classList.toggle('hidden', !needsEvent);
        if (f.event) f.event.required = needsEvent;
        if (f.area) f.area.required = !needsEvent;
        if (unitHint) unitHint.classList.toggle('hidden', !isSeat);
        highlightPills();
    }

    // Wire unit pills
    document.querySelectorAll('.pill-unit').forEach(btn => {
        btn.addEventListener('click', () => {
            f.unit.value = btn.dataset.unitBtn;
            syncScopeFields('unit');
        });
    });

    // Wire visibility pills
    document.querySelectorAll('.pill-vis').forEach(btn => {
        btn.addEventListener('click', () => {
            if (btn.disabled) return;
            f.visibility.value = btn.dataset.visBtn;
            syncScopeFields('visibility');
        });
    });

    const rx = document.getElementById('range-x');
    const ry = document.getElementById('range-y');
    const hi = ['!bg-[#1f1d5c]', '!text-white', '!border-[#1f1d5c]', 'ring-4', 'ring-[#1f1d5c]/20'];

    const markers = {};
    canvas.querySelectorAll('[data-marker]').forEach((m) => {
        markers[m.dataset.marker] = { el: m, left: m.style.left, top: m.style.top, text: m.dataset.code };
    });

    let editingId = null;
    let ghost = null;

    const clamp = (v) => Math.min(100, Math.max(0, parseFloat(v) || 0));

    function current() {
        return editingId ? markers[editingId]?.el : ghost;
    }

    function preview() {
        const m = current();
        if (!m) return;
        const codeSpan = m.querySelector('[data-code-label]');
        if (codeSpan) {
            codeSpan.textContent = f.code.value || '?';
        }
    }

    function reset() {
        Object.values(markers).forEach((o) => {
            const codeSpan = o.el.querySelector('[data-code-label]');
            if (codeSpan) codeSpan.textContent = o.text;
            o.el.classList.remove(...hi);
        });
        ghost = null;
        editingId = null;
    }

    function open(data) {
        reset();
        editingId = data ? String(data.tables_id) : null;

        form.action = data ? form.dataset.updateUrl.replace('__ID__', data.tables_id) : form.dataset.storeUrl;
        document.getElementById('f-method').disabled = !data;
        document.getElementById('panel-title').textContent = data ? T.edit.replace(':code', data.table_code) : T.add;
        document.getElementById('f-submit').textContent = data ? T.saveEdit : T.saveNew;

        f.area.value = data ? (data.areas_id || '') : (f.area.dataset.current || '');
        f.visibility.value = data ? (data.visibility || 'public') : (f.visibility.dataset.default || 'public');
        f.unit.value = data ? (data.booking_unit || 'table') : 'table';
        f.event.value = data ? (data.outlet_contents_id || '') : (f.event.dataset.default || '');
        syncScopeFields();
        highlightPills();
        f.code.value = data ? data.table_code : '';
        f.cap.value = data ? data.capacity : 2;
        f.min.value = data ? data.min_capacity : 1;
        f.x.value = data ? data.position_x : 50;
        f.y.value = data ? data.position_y : 50;
        f.active.checked = data ? data.is_active : true;
        document.getElementById('f-code-hint').hidden = Boolean(data);

        if (data) {
            markers[editingId]?.el.classList.add(...hi);
        }

        panel.hidden = false;
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        f.code.focus({ preventScroll: true });
        preview();
    }

    function close() {
        reset();
        panel.hidden = true;
    }

    document.getElementById('btn-add-table').addEventListener('click', () => open(null));
    document.getElementById('f-cancel').addEventListener('click', close);

    document.querySelectorAll('.js-edit').forEach((b) =>
        b.addEventListener('click', () => open(JSON.parse(b.dataset.table))));

    // Mode Hapus Massal (pilih banyak / pilih 1 baris)
    let bulkMode = false;
    const bulkSelected = new Set();
    const bulkToggleBtn = document.getElementById('manager-bulk-toggle');
    const bulkForm = document.getElementById('manager-bulk-table-form');
    const bulkInputs = document.getElementById('manager-bulk-hidden-inputs');
    const bulkCountEl = document.getElementById('manager-bulk-count');
    const bulkSubmitBtn = document.getElementById('manager-bulk-submit');

    function syncBulkUI() {
        Object.entries(markers).forEach(([id, o]) => {
            o.el.classList.toggle('!border-red-500', bulkSelected.has(id));
            o.el.classList.toggle('!bg-red-100', bulkSelected.has(id));
            o.el.classList.toggle('!text-red-800', bulkSelected.has(id));
            o.el.classList.toggle('ring-2', bulkSelected.has(id));
            o.el.classList.toggle('ring-red-400/60', bulkSelected.has(id));
        });
        if (bulkInputs) {
            bulkInputs.innerHTML = '';
            bulkSelected.forEach((id) => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'table_ids[]';
                inp.value = id;
                bulkInputs.appendChild(inp);
            });
        }
        if (bulkCountEl) bulkCountEl.textContent = `${bulkSelected.size} dipilih`;
        if (bulkSubmitBtn) {
            bulkSubmitBtn.disabled = bulkSelected.size === 0;
            bulkSubmitBtn.textContent = bulkSelected.size > 0 ? `Hapus Terpilih (${bulkSelected.size})` : 'Hapus Terpilih';
        }
    }

    function setBulkMode(on) {
        bulkMode = on;
        if (bulkForm) bulkForm.hidden = !on;
        if (bulkToggleBtn) {
            bulkToggleBtn.textContent = on ? 'Tutup Mode Hapus' : 'Hapus Massal';
            bulkToggleBtn.classList.toggle('bg-red-600', on);
            bulkToggleBtn.classList.toggle('text-white', on);
            bulkToggleBtn.classList.toggle('bg-red-50', !on);
            bulkToggleBtn.classList.toggle('text-red-700', !on);
        }
        if (!on) {
            bulkSelected.clear();
            syncBulkUI();
        } else {
            close();
        }
    }

    bulkToggleBtn?.addEventListener('click', () => setBulkMode(!bulkMode));
    document.getElementById('manager-bulk-select-all')?.addEventListener('click', () => {
        Object.keys(markers).forEach((id) => bulkSelected.add(id));
        syncBulkUI();
    });
    document.getElementById('manager-bulk-clear')?.addEventListener('click', () => {
        bulkSelected.clear();
        syncBulkUI();
    });
    canvas.querySelectorAll('[data-bulk-row-btn]').forEach((rowBtn) => {
        rowBtn.addEventListener('click', () => {
            if (!bulkMode) setBulkMode(true);
            const rowWrap = rowBtn.closest('[data-bulk-row]');
            const ids = Array.from(rowWrap.querySelectorAll('[data-marker]')).map((el) => el.dataset.marker);
            const allPicked = ids.every((id) => bulkSelected.has(id));
            ids.forEach((id) => allPicked ? bulkSelected.delete(id) : bulkSelected.add(id));
            syncBulkUI();
        });
    });

    // klik meja di denah = pilih (mode hapus massal) atau ubah meja tersebut
    Object.entries(markers).forEach(([id, o]) =>
        o.el.addEventListener('click', () => {
            if (bulkMode) {
                bulkSelected.has(id) ? bulkSelected.delete(id) : bulkSelected.add(id);
                syncBulkUI();
                return;
            }
            document.querySelector(`.js-edit[data-id="${id}"]`)?.click();
        }));

    f.code.addEventListener('input', preview);

    // Filter instan daftar meja & sorot kursi di denah
    const quickSearch = document.getElementById('table-quick-search');
    const quickStatus = document.getElementById('table-quick-status');
    const visibleCountEl = document.getElementById('table-visible-count');
    const emptyFilterRow = document.getElementById('table-filter-empty');
    const tableRows = Array.from(document.querySelectorAll('[data-table-row]'));

    function applyTableFilter() {
        const q = (quickSearch?.value || '').trim().toLowerCase();
        const st = quickStatus?.value || 'all';
        let visible = 0;

        tableRows.forEach((row) => {
            const code = row.dataset.rowCode || '';
            const active = row.dataset.rowActive || '';
            const matchCode = !q || code.includes(q);
            const matchStatus = st === 'all' || active === st;
            const show = matchCode && matchStatus;
            row.classList.toggle('hidden', !show);
            if (show) visible++;

            const marker = markers[row.dataset.rowId]?.el;
            if (marker) {
                marker.classList.toggle('opacity-25', !show);
            }
        });

        if (visibleCountEl) {
            visibleCountEl.textContent = `${visible} meja`;
        }
        if (emptyFilterRow && tableRows.length > 0) {
            emptyFilterRow.classList.toggle('hidden', visible > 0);
        }
        syncTableListBulk();
    }

    // Checkbox hapus massal langsung pada Tabel Data Meja
    const listSelectAll = document.getElementById('manager-table-select-all');
    const listBulkBar = document.getElementById('manager-table-list-bulk-form');
    const listBulkInputs = document.getElementById('manager-table-list-bulk-inputs');
    const listBulkCount = document.getElementById('manager-table-list-bulk-count');
    const listBulkClear = document.getElementById('manager-table-list-bulk-clear');
    const listBulkSubmit = document.getElementById('manager-table-list-bulk-submit');
    const listChecks = () => Array.from(document.querySelectorAll('.js-manager-table-check'));

    function syncTableListBulk() {
        const checks = listChecks();
        const visibleChecks = checks.filter((c) => !c.closest('tr')?.classList.contains('hidden'));
        const checked = checks.filter((c) => c.checked);
        const ids = checked.map((c) => c.value);

        if (listBulkInputs) {
            listBulkInputs.innerHTML = '';
            ids.forEach((id) => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'table_ids[]';
                inp.value = id;
                listBulkInputs.appendChild(inp);
            });
        }
        if (listBulkCount) {
            listBulkCount.textContent = ids.length > 0 ? `${ids.length} meja dipilih` : 'Centang meja di tabel untuk hapus cepat';
            listBulkCount.classList.toggle('text-red-900', ids.length > 0);
            listBulkCount.classList.toggle('text-slate-600', ids.length === 0);
        }
        if (listBulkBar) {
            listBulkBar.classList.toggle('border-red-200', ids.length > 0);
            listBulkBar.classList.toggle('bg-red-50/80', ids.length > 0);
            listBulkBar.classList.toggle('border-slate-200', ids.length === 0);
            listBulkBar.classList.toggle('bg-slate-50/80', ids.length === 0);
        }
        if (listBulkClear) listBulkClear.hidden = ids.length === 0;
        if (listBulkSubmit) {
            listBulkSubmit.disabled = ids.length === 0;
            listBulkSubmit.textContent = ids.length > 0 ? `Hapus Terpilih (${ids.length})` : 'Hapus Terpilih';
        }
        if (listSelectAll) {
            listSelectAll.checked = visibleChecks.length > 0 && visibleChecks.every((c) => c.checked);
            listSelectAll.indeterminate = visibleChecks.some((c) => c.checked) && !listSelectAll.checked;
        }
    }

    listChecks().forEach((c) => c.addEventListener('change', syncTableListBulk));
    listSelectAll?.addEventListener('change', () => {
        listChecks()
            .filter((c) => !c.closest('tr')?.classList.contains('hidden'))
            .forEach((c) => { c.checked = listSelectAll.checked; });
        syncTableListBulk();
    });
    listBulkClear?.addEventListener('click', () => {
        listChecks().forEach((c) => { c.checked = false; });
        syncTableListBulk();
    });

    quickSearch?.addEventListener('input', applyTableFilter);
    quickStatus?.addEventListener('change', applyTableFilter);
})();
</script>
@endif
@endpush
