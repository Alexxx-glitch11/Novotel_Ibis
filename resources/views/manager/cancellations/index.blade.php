@extends('layouts.manager')

@section('title', __('manager.cancel_title'))

@section('content')
    <h1 class="text-2xl font-bold text-[#1e1b4b]">{{ __('manager.cancel_title') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('manager.cancel_queue_subtitle') }}</p>

    @if (session('success'))
        <div class="mt-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-200">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">{{ $errors->first() }}</div>
    @endif

    {{-- 2 kolom: daftar (kiri) + detail (kanan) --}}
    <div class="mt-5 grid items-stretch gap-6 lg:grid-cols-[360px_minmax(0,1fr)]">

        {{-- ===== KIRI: daftar menunggu keputusan ===== --}}
        <section class="w-full rounded-2xl border border-slate-200 bg-white p-4 shadow-sm md:p-5">
            <h2 class="px-1 text-lg font-semibold text-[#1e1b4b]">{{ __('manager.cancel_waiting_title') }}</h2>
            <p class="px-1 text-sm text-slate-500">{{ __('manager.cancel_waiting_caption', ['count' => $cancellations->count()]) }}</p>

            <div class="mt-3">
                @forelse ($cancellations as $item)
                    @php
                        $active = $selectedRequest && $selectedRequest->cancellation_requests_id === $item->cancellation_requests_id;
                        $r = $item->reservation;
                    @endphp
                    @if (! $loop->first && ! $active && ! ($selectedRequest && $cancellations[$loop->index - 1]->cancellation_requests_id === $selectedRequest->cancellation_requests_id))
                        <div class="mx-3 border-t border-slate-200"></div>
                    @endif
                    <a href="{{ route('manager.cancellations.index', ['selected' => $item->cancellation_requests_id]) }}"
                       class="block rounded-xl px-4 py-4 {{ $active ? 'bg-[#e8ebfb]' : 'hover:bg-slate-50' }}">
                        <p class="text-base font-semibold text-[#1e1b4b]">{{ $r?->customer_name }}</p>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $r?->outlet?->name }}  {{ str_replace(':', '.', substr($r?->start_time ?? '', 0, 5)) }}
                        </p>
                        <div class="mt-2.5 flex items-center gap-3">
                            <span class="rounded-full bg-[#fdebc8] px-4 py-1 text-xs font-medium text-[#8a5a00]">{{ __('manager.cancel_status_pending') }}</span>
                            <span class="truncate text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($item->reason, 28) }}</span>
                        </div>
                    </a>
                @empty
                    <p class="px-1 py-12 text-center text-xs text-slate-400">{{ __('manager.cancel_empty_state') }}</p>
                @endforelse
            </div>
        </section>

        {{-- ===== KANAN: detail permintaan ===== --}}
        <section class="w-full min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-6">
            @if (! $selectedRequest)
                <p class="py-24 text-center text-sm text-slate-400">{{ __('manager.cancel_select_prompt') }}</p>
            @else
                @php
                    $r = $selectedRequest->reservation;
                    $tables = $r?->tables ?? collect();
                    $pay = $r?->latestPayment;
                    $isPaid = $pay?->payment_status === 'paid';
                    $statusLabel = __('manager.cancel_status_' . $selectedRequest->status);
                    $paymentStatus = match ($pay?->payment_status) {
                        'paid' => __('manager.pay_status_paid'),
                        'pending_verification' => __('manager.pay_status_pending_verification'),
                        'rejected' => __('manager.pay_status_rejected'),
                        default => __('manager.pay_status_unpaid'),
                    };
                    $statusClass = ['pending' => 'bg-[#fdebc8] text-[#8a5a00]', 'approved' => 'bg-emerald-100 text-emerald-700', 'rejected' => 'bg-red-100 text-red-700'][$selectedRequest->status];
                    $rows = [
                        __('manager.cancel_guest_label') => $r?->customer_name,
                        __('manager.cancel_code_label') => $r?->reservation_code,
                        __('manager.cancel_outlet_table_label') => $r?->outlet?->name . '  ' . $tables->pluck('table_code')->join(', ') . ' ' . ($tables->first()?->area?->name ?? ''),
                        __('manager.cancel_schedule_label') => $r?->reservation_date?->locale(app()->getLocale())->translatedFormat('l, d M Y') . '  ' . str_replace(':', '.', substr($r?->start_time ?? '', 0, 5)),
                        __('manager.cancel_payment_label') => $paymentStatus . '  Rp' . number_format($r?->grand_total ?? 0, 0, ',', '.'),
                        __('manager.cancel_customer_note_label') => $r?->notes ?: '—',
                    ];
                @endphp

                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-[#1e1b4b]">{{ __('manager.cancel_detail_title') }}</h2>
                        <p class="text-sm text-slate-500">{{ __('manager.cancel_selected_reservation') }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-6 py-1.5 text-xs font-medium {{ $statusClass }}">{{ $statusLabel }}</span>
                </div>

                <dl class="mt-4">
                    @foreach ($rows as $label => $value)
                        <div class="flex items-start gap-3 border-b border-slate-200 py-4">
                            <dt class="w-[155px] shrink-0 text-sm text-slate-500 sm:w-[175px]">{{ $label }}</dt>
                            <dd class="min-w-0 flex-1 break-words text-sm font-semibold text-[#1e1b4b]">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                <p class="mt-8 text-sm text-slate-600">{{ __('manager.cancel_reason_label') }}</p>
                <div class="mt-2 rounded-xl border border-slate-200 bg-white px-4 py-4 text-sm text-slate-700">
                    {{ $selectedRequest->reason }}
                </div>

                @if ($selectedRequest->status === 'pending')
                    <form method="POST" id="decision-form" action="{{ route('manager.cancellations.approve', $selectedRequest) }}">
                        @csrf
                        <label for="decision-note" class="mt-6 block text-sm font-semibold text-[#1e1b4b]">{{ __('manager.cancel_decision_note_required') }}</label>
                        <textarea id="decision-note" name="decision_note" rows="2"
                                  placeholder="{{ __('manager.cancel_decision_note_placeholder') }}"
                                  class="mt-2 block w-full resize-none rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm placeholder:text-slate-400 focus:border-[#1f1d5c] focus:outline-none">{{ old('decision_note') }}</textarea>

                        @if ($isPaid)
                            <div class="mt-4 rounded-lg bg-[#fdf3dd] px-4 py-3.5 text-sm font-medium text-[#8a5a00]">
                                {{ __('manager.paid_cancel_no_refund') }}
                            </div>
                        @endif

                        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                            <button type="submit"
                                    formaction="{{ route('manager.cancellations.reject', $selectedRequest) }}"
                                    onclick="return confirmReject()"
                                    class="rounded-lg border border-slate-200 bg-white px-8 py-3 text-sm font-semibold text-red-700 hover:bg-red-50">
                                Tolak permintaan
                            </button>
                            <button type="submit"
                                    onclick="return confirm('Setujui pembatalan ini? Reservasi akan dibatalkan dan meja dilepas.')"
                                    class="rounded-lg bg-[#1f1d5c] px-9 py-3 text-sm font-semibold text-white hover:bg-[#14123f]">
                                Setujui pembatalan
                            </button>
                        </div>
                    </form>
                @else
                    <div class="mt-5 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600 ring-1 ring-slate-200">
                        {{ __('manager.cancel_decided_by') }} <b>{{ $selectedRequest->reviewedBy?->name ?? __('portal.manager_role') }}</b>
                        pada {{ $selectedRequest->reviewed_at?->format('d/m/Y H.i') }}.
                        @if ($selectedRequest->decision_note)
                            <p class="mt-1 italic">"{{ $selectedRequest->decision_note }}"</p>
                        @endif
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection

@push('scripts')
<script>
    function confirmReject() {
        const note = document.getElementById('decision-note');
        if (!note.value.trim()) {
            alert('Catatan keputusan wajib diisi saat menolak permintaan.');
            note.focus();
            return false;
        }
        return confirm('Tolak permintaan pembatalan ini? Reservasi tetap aktif.');
    }
</script>
@endpush
