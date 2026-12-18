@extends('layouts.finance')

@section('title', __('finance.history_title'))

@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-[26px] font-semibold leading-[34px] text-[#212b3b]">{{ __('finance.history_title') }}</h1>
        <p class="mt-1 text-sm text-[#6e7a8f]">{{ __('finance.history_subtitle') }}</p>
    </div>
    @include('partials.period-quick-filter', ['activePeriod' => $activePeriod ?? ''])
</div>

{{-- 3 Metric Cards --}}
<section class="mt-5 grid gap-4 md:grid-cols-3">
    <div class="min-h-[104px] rounded-2xl border border-[#e0e5f0] bg-white px-5 py-4">
        <p class="text-xs text-[#6e7a8f]">{{ __('finance.paid_today') }}</p>
        <p class="mt-1 text-2xl font-semibold text-[#212b3b]">{{ $metrics['paid_today'] }}</p>
        <p class="mt-1 text-[11px] text-[#6e7a8f]">{{ __('finance.verified_transactions') }}</p>
    </div>

    <div class="min-h-[104px] rounded-2xl border border-[#e0e5f0] bg-white px-5 py-4">
        <p class="text-xs text-[#6e7a8f]">Total Paid</p>
        <p class="mt-1 text-2xl font-semibold text-[#212b3b]">{{ $metrics['paid_total'] ?? 0 }}</p>
        <p class="mt-1 text-[11px] text-[#6e7a8f]">{{ __('finance.all_time') }}</p>
    </div>

    <div class="min-h-[104px] rounded-2xl border border-[#e0e5f0] bg-white px-5 py-4">
        <p class="text-xs text-[#6e7a8f]">{{ __('finance.payment_rejected') }}</p>
        <p class="mt-1 text-2xl font-semibold text-[#212b3b]">{{ $metrics['rejected'] }}</p>
        <p class="mt-1 text-[11px] text-[#6e7a8f]">{{ __('finance.requires_follow_up') }}</p>
    </div>
</section>

{{-- Payment History Table Card --}}
<section class="mt-5 rounded-2xl border border-[#e0e5f0] bg-white p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold text-[#212b3b]">{{ __('finance.all_decisions') }}</h2>
        <a href="{{ route('finance.history.export', request()->only('q', 'from', 'to', 'period', 'status', 'outlet')) }}" class="inline-flex h-9 items-center rounded-lg border border-[#dfe4ef] bg-white px-4 text-xs font-semibold text-[#21265d] hover:bg-[#f6f8fc]">{{ __('finance.export_history') }}</a>
    </div>

    <form method="GET" action="{{ route('finance.history.index') }}" class="mt-4 grid gap-3 rounded-xl bg-[#f8f9fc] p-3 sm:grid-cols-2 xl:grid-cols-[minmax(220px,1.6fr)_minmax(140px,1fr)_minmax(140px,1fr)_minmax(150px,1fr)_minmax(145px,1fr)_auto] xl:items-end">
        <label class="relative block min-w-0 text-[11px] font-semibold text-[#596579]">{{ __('finance.search_reservation_guest') }}
          <div class="relative mt-1">
            <svg class="pointer-events-none absolute left-3 top-1/2 size-[18px] -translate-y-1/2 text-[#64748b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
            </svg>
            <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('finance.search_reservation_guest') }}"
                   class="h-[38px] w-full rounded-[9px] border border-[#e0e5f0] bg-[#f6f8fc] pl-10 pr-3.5 text-xs text-[#212b3b] placeholder-[#6e7a8f] focus:border-[#21265d] focus:bg-white focus:outline-none">
          </div>
        </label>
        <label class="block min-w-0 text-[11px] font-semibold text-[#596579]">{{ __('finance.from_date') }}
            <input type="date" name="from" value="{{ $from }}" aria-label="{{ __('finance.from_date') }}" class="mt-1 h-[38px] w-full rounded-[9px] border border-[#e0e5f0] bg-[#f6f8fc] px-3 text-xs text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
        </label>
        <label class="block min-w-0 text-[11px] font-semibold text-[#596579]">{{ __('finance.to_date') }}
            <input type="date" name="to" value="{{ $to }}" aria-label="{{ __('finance.to_date') }}" class="mt-1 h-[38px] w-full rounded-[9px] border border-[#e0e5f0] bg-[#f6f8fc] px-3 text-xs text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
        </label>
        <label class="block min-w-0 text-[11px] font-semibold text-[#596579]">{{ __('finance.status') }}
            <select name="status" aria-label="{{ __('finance.status') }}" class="mt-1 h-[38px] w-full rounded-[9px] border border-[#e0e5f0] bg-[#f6f8fc] px-3 text-xs text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
                <option value="all" @selected($status === 'all')>{{ __('finance.all_statuses') }}</option>
                <option value="paid" @selected($status === 'paid')>Paid</option>
                <option value="rejected" @selected($status === 'rejected')>{{ __('finance.payment_rejected') }}</option>
            </select>
        </label>
        <label class="block min-w-0 text-[11px] font-semibold text-[#596579]">{{ __('finance.outlet') }}
            <select name="outlet" aria-label="{{ __('finance.outlet') }}" class="mt-1 h-[38px] w-full rounded-[9px] border border-[#e0e5f0] bg-[#f6f8fc] px-3 text-xs text-[#212b3b] focus:border-[#21265d] focus:bg-white focus:outline-none">
                <option value="">{{ __('finance.all_outlets_filter') }}</option>
                @foreach ($outlets as $o)
                    <option value="{{ $o->outlets_id }}" @selected((string) $outletId === (string) $o->outlets_id)>{{ $o->name }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex items-end">
            <button type="submit" class="h-[38px] w-full rounded-[9px] bg-[#21265d] px-4 text-xs font-semibold text-white hover:bg-[#171c4f]">{{ __('finance.apply_filters') }}</button>
        </div>
    </form>

    <div class="mt-5 overflow-x-auto">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-[#e0e5f0] text-[10px] font-semibold uppercase tracking-wide text-[#6e7a8f]">
                    <th class="py-2.5 pr-3">Kode / Tamu</th>
                    <th class="py-2.5 pr-3">Outlet</th>
                    <th class="py-2.5 pr-3">{{ __('finance.amount') }}</th>
                    <th class="py-2.5 pr-3">{{ __('finance.status') }}</th>
                    <th class="py-2.5 pr-3">{{ __('finance.verified_by') }}</th>
                    <th class="py-2.5">Waktu</th>
                    <th class="py-2.5 text-right">{{ __('finance.proof') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e0e5f0] text-[11px]">
                @forelse ($payments as $row)
                    @php
                        $statusInfo = match ($row->payment_status) {
                            'paid' => ['Paid', 'text-[#147a4f]'],
                            'rejected' => ['Rejected / Follow-up', 'text-[#ab3333]'],
                            'pending_verification' => ['Pending', 'text-[#9e5c14]'],
                            default => ['Unpaid', 'text-[#6e7a8f]'],
                        };
                    @endphp
                    <tr class="hover:bg-[#f6f8fc]">
                        <td class="py-4 pr-3 font-semibold text-[#212b3b]">
                            <a href="{{ route('finance.payments.show', $row) }}" class="hover:text-[#21265d] hover:underline">
                                {{ $row->reservation?->reservation_code ?? '—' }} • {{ $row->reservation?->customer_name ?? '—' }}
                            </a>
                            @if ($row->rejection_reason)
                                <span class="mt-0.5 block font-normal text-[#ab3333]">Catatan: {{ \Illuminate\Support\Str::limit($row->rejection_reason, 70) }}</span>
                            @endif
                        </td>
                        <td class="py-4 pr-3 text-[#6e7a8f]">{{ $row->reservation?->outlet?->name ?? '—' }}</td>
                        <td class="py-4 pr-3 font-semibold text-[#212b3b]">Rp{{ number_format((float) $row->amount, 0, ',', '.') }}</td>
                        <td class="py-4 pr-3 text-[10px] font-semibold {{ $statusInfo[1] }}">{{ $statusInfo[0] }}</td>
                        <td class="py-4 pr-3 text-[#6e7a8f]">{{ $row->verifiedBy?->name ?? '—' }}</td>
                        <td class="py-4 text-[#6e7a8f]">{{ ($row->verified_at ?? $row->proof_uploaded_at)?->format('d/m/Y H.i') ?? '—' }}</td>
                        <td class="py-4 text-right">
                            @if ($row->proof_file_path)
                                <a href="{{ route('finance.payments.proof', $row) }}" target="_blank" rel="noopener" class="inline-flex whitespace-nowrap rounded-lg bg-[#e8edff] px-3 py-1.5 text-[11px] font-semibold text-[#21265d] hover:bg-[#dce3ff]">{{ __('finance.proof_link') }}</a>
                            @else
                                <span class="text-[11px] text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-10 text-center text-xs text-[#6e7a8f]">Belum ada riwayat pembayaran yang cocok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $payments->links() }}
    </div>
</section>

<p class="mt-5 text-xs text-[#6e7a8f]">Riwayat bersifat telusur; perubahan status menyimpan petugas, waktu, dan alasan.</p>
@endsection
