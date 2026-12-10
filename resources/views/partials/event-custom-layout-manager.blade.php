@if ($content && $content->content_type === 'event')
    <div class="mt-4 rounded-xl border {{ $content->uses_custom_layout ? 'border-indigo-200 bg-indigo-50/40' : 'border-slate-200 bg-slate-50/70' }} p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <p class="text-xs font-bold uppercase tracking-wide text-[#201f5c]">Meja & Denah Khusus Event</p>
                <p class="mt-0.5 text-[11px] text-slate-500">
                    @if ($content->uses_custom_layout)
                        Event ini memakai meja dan denah custom tersendiri (tidak mengubah meja reguler outlet).
                    @else
                        Saat ini event memakai meja & denah reguler outlet. Aktifkan di form Edit atau tambahkan meja custom di bawah.
                    @endif
                </p>
            </div>
            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $content->uses_custom_layout ? 'bg-indigo-100 text-[#201f5c]' : 'bg-slate-200 text-slate-600' }}">
                {{ $content->uses_custom_layout ? 'Layout Custom Aktif' : 'Layout Reguler' }}
            </span>
        </div>

        @if ($content->custom_floor_plan_url)
            <div class="mt-3 rounded-lg border border-slate-200 bg-white p-2.5">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold text-slate-600">Denah Custom Event</span>
                    <form method="POST" action="{{ route($destroyFloorPlanRoute, $content) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-[11px] font-semibold text-rose-600 hover:underline">Hapus Denah</button>
                    </form>
                </div>
                <img src="{{ $content->custom_floor_plan_url }}" alt="Denah {{ $content->title }}" class="max-h-40 w-full rounded object-contain bg-slate-50">
            </div>
        @endif

        <div class="mt-3">
            <p class="text-[11px] font-semibold text-slate-600">Daftar Meja Custom ({{ $content->customTables->count() }})</p>
            @if ($content->customTables->isNotEmpty())
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @foreach ($content->customTables as $ct)
                        <div class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-white px-2.5 py-1 text-xs">
                            <span class="font-semibold text-[#201f5c]">{{ $ct->table_code }}</span>
                            <span class="text-[11px] text-slate-500">({{ $ct->capacity }} kursi)</span>
                            <form method="POST" action="{{ route($destroyTableRoute, [$content, $ct]) }}" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" title="Hapus meja {{ $ct->table_code }}" class="ml-1 text-slate-400 hover:text-rose-600">✕</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-1 text-[11px] text-slate-400">Belum ada meja custom untuk event ini.</p>
            @endif
        </div>

        <form method="POST" action="{{ route($storeTableRoute, $content) }}" class="mt-3 grid gap-2 border-t border-slate-200/80 pt-3 sm:grid-cols-[1fr_90px_90px_auto] sm:items-end">
            @csrf
            <label class="block text-[11px] font-medium text-slate-600">
                Kode meja (mis. RT-01 atau RT-01 - RT-08)
                <input name="table_code" required maxlength="255" placeholder="A1-20, B1-20 atau 1A-20, 1B-20" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-indigo-400 focus:outline-none">
            </label>
            <label class="block text-[11px] font-medium text-slate-600">
                Kapasitas
                <input type="number" name="capacity" required min="1" max="100" value="8" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-indigo-400 focus:outline-none">
            </label>
            <label class="block text-[11px] font-medium text-slate-600">
                Min tamu
                <input type="number" name="min_capacity" min="1" max="100" value="1" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-indigo-400 focus:outline-none">
            </label>
            <button type="submit" class="rounded-lg bg-[#201f5c] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#151442]">+ Tambah Meja</button>
        </form>
    </div>
@endif
