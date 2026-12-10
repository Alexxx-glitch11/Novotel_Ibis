@php
    $defaultVis = $selectedEvent ? 'event_only' : 'public';
    $defaultEventId = $selectedEvent?->outlet_contents_id ?? '';
@endphp

<div class="sm:col-span-2 rounded-lg border border-slate-200 bg-white p-3 space-y-3">
    <input type="hidden" name="booking_unit" id="f-unit" value="table">
    <input type="hidden" name="visibility" id="f-visibility" value="{{ $defaultVis }}" data-default="{{ $defaultVis }}">

    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <span class="block text-xs font-semibold text-slate-600">Pilih jenis</span>
            <div class="mt-1.5 grid grid-cols-2 gap-1.5 rounded-lg bg-slate-100 p-1">
                <button type="button" data-unit-btn="table"
                        class="rounded-md px-2.5 py-1.5 text-xs font-semibold transition">
                    🪑 Meja
                </button>
                <button type="button" data-unit-btn="seat"
                        class="rounded-md px-2.5 py-1.5 text-xs font-semibold transition">
                    💺 Kursi
                </button>
            </div>
        </div>

        <div>
            <span class="block text-xs font-semibold text-slate-600">Berlaku untuk</span>
            <div id="f-vis-pills" class="mt-1.5 grid grid-cols-3 gap-1 rounded-lg bg-slate-100 p-1">
                <button type="button" data-vis-btn="public"
                        class="rounded-md px-2 py-1.5 text-[11px] font-semibold transition">
                    Publik
                </button>
                <button type="button" data-vis-btn="event_only"
                        class="rounded-md px-2 py-1.5 text-[11px] font-semibold transition">
                    Khusus Event
                </button>
                <button type="button" data-vis-btn="both"
                        class="rounded-md px-2 py-1.5 text-[11px] font-semibold transition">
                    Keduanya
                </button>
            </div>
            <p id="f-unit-hint" class="mt-1 hidden text-[11px] font-medium text-violet-700">Kursi hanya berlaku khusus untuk Event.</p>
        </div>
    </div>

    <div id="f-event-wrap" class="hidden border-t border-slate-100 pt-2.5">
        <label for="f-event" class="block text-xs font-semibold text-slate-600">Pilih Event</label>
        <select id="f-event" name="outlet_contents_id" data-default="{{ $defaultEventId }}" class="{{ $inputCls }}">
            <option value="">— Pilih Event —</option>
            @foreach ($events as $ev)
                <option value="{{ $ev->outlet_contents_id }}">{{ $ev->title }}</option>
            @endforeach
        </select>
    </div>
</div>
