@if ($content && $content->content_type === 'event')
    @php
        $customUnits = $content->customTables;
        $unitCount = $customUnits->count();
        $unitPrefixes = $customUnits
            ->map(function ($ct) {
                $code = strtoupper(trim((string) $ct->table_code));
                if (preg_match('/^([A-Z]+)/', $code, $m)) {
                    return $m[1];
                }
                return '#';
            })
            ->unique()
            ->values();
        $widgetId = 'ev-layout-' . $content->outlet_contents_id;
    @endphp

    <section id="event-layout-workspace"
             class="rounded-2xl border {{ $content->uses_custom_layout ? 'border-indigo-200/90 bg-white' : 'border-slate-200 bg-white' }} shadow-2xs">
        <details class="group" @if ($content->uses_custom_layout || $unitCount > 0) open @endif>
            <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-5 py-4 transition hover:bg-slate-50/70">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl {{ $content->uses_custom_layout ? 'bg-indigo-50 text-[#21265d]' : 'bg-slate-100 text-slate-500' }}">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1.5" />
                            <rect x="14" y="3" width="7" height="7" rx="1.5" />
                            <rect x="3" y="14" width="7" height="7" rx="1.5" />
                            <rect x="14" y="14" width="7" height="7" rx="1.5" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-bold text-[#14123f] sm:text-base">Kelola Meja &amp; Denah Khusus Event</h2>
                            <span class="truncate rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">{{ $content->title }}</span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500">
                            @if ($content->uses_custom_layout)
                                Layout custom aktif — meja &amp; kursi ini hanya tampil saat tamu memilih event ini (tidak mengubah meja reguler outlet).
                            @else
                                Opsional — tambahkan meja atau kursi khusus apabila event ini menggunakan tata letak berbeda dari meja reguler.
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2.5">
                    <span class="rounded-full px-3 py-1 text-xs font-semibold tabular-nums {{ $content->uses_custom_layout ? 'bg-indigo-50 text-[#21265d] ring-1 ring-indigo-200/70' : 'bg-slate-100 text-slate-600' }}">
                        {{ $content->uses_custom_layout ? $unitCount . ' unit custom' : 'Layout Reguler' }}
                    </span>
                    <span class="grid size-7 place-items-center rounded-lg border border-slate-200 bg-white text-slate-500 transition group-open:rotate-180" aria-hidden="true">
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </div>
            </summary>

            <div class="border-t border-slate-100 p-5">
                <div class="grid items-start gap-5 lg:grid-cols-12">
                    {{-- Kiri (5 kol): Denah Custom + Form Tambah Meja/Kursi --}}
                    <div class="space-y-4 lg:col-span-5">
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-700">Denah Custom Event</span>
                                @if ($content->custom_floor_plan_url)
                                    <form method="POST" action="{{ route($destroyFloorPlanRoute, $content) }}"
                                          data-confirm="Hapus gambar denah custom untuk event ini?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-md px-2 py-0.5 text-[11px] font-semibold text-rose-600 transition hover:bg-rose-50">
                                            Hapus Denah
                                        </button>
                                    </form>
                                @endif
                            </div>

                            @if ($content->custom_floor_plan_url)
                                <div class="mt-2.5 overflow-hidden rounded-lg border border-slate-200 bg-white p-2">
                                    <img src="{{ $content->custom_floor_plan_url }}"
                                         alt="Denah {{ $content->title }}"
                                         class="max-h-52 w-full rounded object-contain">
                                </div>
                            @else
                                <p class="mt-2 rounded-lg border border-dashed border-slate-200 bg-white px-3 py-4 text-center text-xs text-slate-400">
                                    Belum ada gambar denah custom. Unggah melalui tombol <strong class="text-slate-600">Edit Konten</strong>.
                                </p>
                            @endif
                        </div>

                        <form method="POST" action="{{ route($storeTableRoute, $content) }}"
                              class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4">
                            @csrf
                            <p class="text-xs font-bold text-[#14123f]">Tambah Meja / Kursi Custom</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">Bisa banyak sekaligus, contoh: <code class="rounded bg-white px-1 py-0.5 text-[10px] font-semibold text-slate-700 ring-1 ring-slate-200">A1-10, B1-10</code> atau <code class="rounded bg-white px-1 py-0.5 text-[10px] font-semibold text-slate-700 ring-1 ring-slate-200">RT-01 - RT-08</code></p>

                            <div class="mt-3 space-y-3">
                                <label class="block text-xs font-semibold text-slate-700">
                                    Kode Meja / Kursi
                                    <input name="table_code" required maxlength="255" placeholder="Contoh: A1-10, B1-10 atau RT-01 - RT-08"
                                           class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#21265d] focus:ring-2 focus:ring-[#21265d]/15 focus:outline-none">
                                </label>

                                <div class="grid grid-cols-3 gap-2.5">
                                    <label class="block text-xs font-semibold text-slate-700">
                                        Tipe Unit
                                        <select name="booking_unit"
                                                class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-800 focus:border-[#21265d] focus:outline-none">
                                            <option value="table">Meja</option>
                                            <option value="seat" @selected($content->allows_seat_booking)>Kursi</option>
                                        </select>
                                    </label>
                                    <label class="block text-xs font-semibold text-slate-700">
                                        Kapasitas
                                        <input type="number" name="capacity" required min="1" max="100"
                                               value="{{ $content->allows_seat_booking ? 1 : 8 }}"
                                               class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-800 focus:border-[#21265d] focus:outline-none">
                                    </label>
                                    <label class="block text-xs font-semibold text-slate-700">
                                        Min Tamu
                                        <input type="number" name="min_capacity" min="1" max="100" value="1"
                                               class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-800 focus:border-[#21265d] focus:outline-none">
                                    </label>
                                </div>

                                <button type="submit"
                                        class="w-full rounded-xl bg-[#21265d] px-4 py-2.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-[#14123f]">
                                    + Tambah Meja / Kursi Custom
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Kanan (7 kol): Daftar Unit Custom dalam Grid Rapi + Filter Cepat + Scroll --}}
                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/40 p-4 lg:col-span-7" id="{{ $widgetId }}">
                        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-xs font-bold text-[#14123f]">
                                    Daftar Meja / Kursi Custom
                                    <span class="ml-1 rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-[#21265d] tabular-nums" data-visible-count>{{ $unitCount }}</span>
                                </p>
                                <p class="mt-0.5 text-[11px] text-slate-500">Klik ikon ✕ pada kartu untuk menghapus unit yang tidak terpakai.</p>
                            </div>

                            @if ($unitCount > 8)
                                <input type="search"
                                       placeholder="Cari kode (mis. A1)..."
                                       aria-label="Cari kode meja atau kursi"
                                       data-unit-search
                                       class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-700 placeholder:text-slate-400 focus:border-[#21265d] focus:outline-none sm:w-48">
                            @endif
                        </div>

                        @if ($unitCount > 12 && $unitPrefixes->count() > 1)
                            <div class="mt-3 flex flex-wrap items-center gap-1" data-prefix-bar>
                                <button type="button" data-prefix="ALL"
                                        class="rounded-md bg-[#21265d] px-2.5 py-1 text-[11px] font-semibold text-white transition">
                                    Semua ({{ $unitCount }})
                                </button>
                                @foreach ($unitPrefixes as $pref)
                                    <button type="button" data-prefix="{{ $pref }}"
                                            class="rounded-md bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200 transition hover:bg-slate-100">
                                        {{ $pref }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        @if ($unitCount > 0)
                            <div class="mt-3 grid max-h-[380px] grid-cols-2 gap-2 overflow-y-auto pr-1 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5"
                                 data-unit-grid>
                                @foreach ($customUnits as $ct)
                                    @php
                                        $codeUp = strtoupper(trim((string) $ct->table_code));
                                        $prefKey = preg_match('/^([A-Z]+)/', $codeUp, $pm) ? $pm[1] : '#';
                                        $isSeat = $ct->isSeatUnit();
                                    @endphp
                                    <div data-unit-card
                                         data-code="{{ strtolower($ct->table_code) }}"
                                         data-prefix="{{ $prefKey }}"
                                         class="flex items-center justify-between gap-1.5 rounded-lg border {{ $isSeat ? 'border-violet-200/80 bg-white' : 'border-indigo-200/80 bg-white' }} px-2.5 py-2 shadow-2xs transition hover:border-slate-300">
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-bold {{ $isSeat ? 'text-violet-900' : 'text-[#21265d]' }}">{{ $ct->table_code }}</p>
                                            <p class="text-[10px] font-medium text-slate-500">{{ $ct->capacity }} {{ $isSeat ? 'kursi' : 'org' }}</p>
                                        </div>
                                        <form method="POST" action="{{ route($destroyTableRoute, [$content, $ct]) }}" class="shrink-0">
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                    title="Hapus {{ $ct->table_code }}"
                                                    aria-label="Hapus {{ $ct->table_code }}"
                                                    class="grid size-6 place-items-center rounded-md text-slate-400 transition hover:bg-rose-50 hover:text-rose-600">
                                                ✕
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                            <p class="mt-3 hidden rounded-lg border border-dashed border-slate-200 bg-white px-4 py-6 text-center text-xs text-slate-400" data-empty-search>
                                Tidak ada kode meja/kursi yang cocok dengan filter tersebut.
                            </p>
                        @else
                            <div class="mt-3 flex min-h-[200px] flex-col items-center justify-center rounded-lg border border-dashed border-slate-200 bg-white px-6 py-8 text-center">
                                <p class="text-xs font-semibold text-slate-600">Belum ada meja atau kursi custom</p>
                                <p class="mt-1 max-w-xs text-[11px] text-slate-400">Gunakan form di sebelah kiri untuk menambahkan kode meja atau kursi khusus event ini.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </details>
    </section>

    @if ($unitCount > 8)
        <script>
            (function () {
                const root = document.getElementById(@json($widgetId));
                if (!root) return;
                const search = root.querySelector('[data-unit-search]');
                const prefixBtns = Array.from(root.querySelectorAll('[data-prefix-bar] [data-prefix]'));
                const cards = Array.from(root.querySelectorAll('[data-unit-card]'));
                const countEl = root.querySelector('[data-visible-count]');
                const emptyEl = root.querySelector('[data-empty-search]');
                let activePrefix = 'ALL';

                function applyFilter() {
                    const q = (search ? search.value : '').trim().toLowerCase();
                    let visible = 0;
                    cards.forEach((card) => {
                        const matchPref = activePrefix === 'ALL' || card.dataset.prefix === activePrefix;
                        const matchQ = !q || (card.dataset.code || '').includes(q);
                        const show = matchPref && matchQ;
                        card.classList.toggle('hidden', !show);
                        if (show) visible++;
                    });
                    if (countEl) countEl.textContent = String(visible);
                    if (emptyEl) emptyEl.classList.toggle('hidden', visible > 0);
                }

                if (search) search.addEventListener('input', applyFilter);
                prefixBtns.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        activePrefix = btn.dataset.prefix || 'ALL';
                        prefixBtns.forEach((b) => {
                            const on = b === btn;
                            b.className = on
                                ? 'rounded-md bg-[#21265d] px-2.5 py-1 text-[11px] font-semibold text-white transition'
                                : 'rounded-md bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200 transition hover:bg-slate-100';
                        });
                        applyFilter();
                    });
                });
            })();
        </script>
    @endif
@endif
