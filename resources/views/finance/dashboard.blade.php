@extends('layouts.finance')

@section('title', __('finance.dashboard_title'))

@section('content')
@php
    $formatShort = function (float $amount): string {
        if ($amount >= 1_000_000_000) {
            return 'Rp' . number_format($amount / 1_000_000_000, 1, ',', '.') . ' M';
        }
        if ($amount >= 1_000_000) {
            return 'Rp' . number_format($amount / 1_000_000, 1, ',', '.') . ' jt';
        }
        return 'Rp' . number_format($amount, 0, ',', '.');
    };
@endphp

<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-[26px] font-bold leading-tight tracking-tight text-[#14123f]">{{ __('finance.dashboard_title') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('finance.dashboard_subtitle') }}</p>
    </div>
    <a href="{{ route('finance.payments.index', request()->only('outlet')) }}"
       class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-[#1f1d5c] shadow-2xs transition hover:border-slate-300 hover:bg-slate-50">
        {{ __('finance.open_queue') }}
    </a>
</div>
@if (!auth()->user()->hasRole('admin') && !app(\App\Services\OutletAccess::class)->outletIds(auth()->user()))
    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">{{ __('finance.access_missing_outlet') }}</div>
@endif

{{-- 4 KPI Bento Finance (sejajar horizontal lintas semua kartu) --}}
<section class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="kpi-bento">
        <div class="kpi-bento-top">
            <p class="kpi-bento-label">{{ __('finance.waiting') }}</p>
            <span class="kpi-bento-icon bg-[#fff2db] text-[#9e5c14]">
                @include('partials.backend-icon', ['name' => 'clock', 'class' => 'size-[17px]'])
            </span>
        </div>
        <div>
            <p class="kpi-bento-value">{{ $metrics['pending'] }}</p>
            <p class="kpi-bento-note">{{ __('finance.needs_review') }}</p>
        </div>
    </div>

    <div class="kpi-bento">
        <div class="kpi-bento-top">
            <p class="kpi-bento-label">{{ __('finance.verified_today') }}</p>
            <span class="kpi-bento-icon bg-[#e3f5eb] text-[#147a4f]">
                @include('partials.backend-icon', ['name' => 'check', 'class' => 'size-[17px]'])
            </span>
        </div>
        <div>
            <p class="kpi-bento-value">{{ $metrics['verified_today'] }}</p>
            <p class="kpi-bento-note">{{ __('finance.matched_transactions') }}</p>
        </div>
    </div>

    <div class="kpi-bento">
        <div class="kpi-bento-top">
            <p class="kpi-bento-label">{{ __('finance.follow_up') }}</p>
            <span class="kpi-bento-icon bg-[#ffe8e8] text-[#ab3333]">
                @include('partials.backend-icon', ['name' => 'alert', 'class' => 'size-[17px]'])
            </span>
        </div>
        <div>
            <p class="kpi-bento-value">{{ $metrics['rejected'] }}</p>
            <p class="kpi-bento-note">{{ __('finance.proof_mismatch') }}</p>
        </div>
    </div>

    <div class="kpi-bento">
        <div class="kpi-bento-top">
            <p class="kpi-bento-label">Total {{ __('finance.paid_today') }}</p>
            <span class="kpi-bento-icon bg-[#e8edff] text-[#21265d]">
                @include('partials.backend-icon', ['name' => 'wallet', 'class' => 'size-[17px]'])
            </span>
        </div>
        <div>
            <p class="kpi-bento-value">{{ $formatShort($metrics['paid_today_total']) }}</p>
            <p class="kpi-bento-note">{{ __('finance.after_verification') }}</p>
        </div>
    </div>
</section>

{{-- Statistik Pembayaran Mingguan / Bulanan / Tahunan --}}
<div class="mt-5">
    @include('partials.period-stats-card', [
        'routeName' => 'finance.dashboard',
        'periodStats' => $periodStats,
        'title' => 'Statistik Pemasukan Terverifikasi (' . ($periodStats['period_label'] ?? 'Mingguan') . ')',
        'subtitle' => 'Filter statistik pembayaran mingguan, bulanan, atau tahunan',
        'summaryNote' => ($periodStats['count'] ?? 0) . ' transaksi paid',
        'summaryPills' => [
            ['label' => 'Paid', 'value' => ($periodStats['count'] ?? 0) . ' transaksi'],
            ['label' => 'Ditolak / Follow-up', 'value' => ($periodStats['rejected_count'] ?? 0) . ' transaksi'],
            ['label' => 'Total Tamu', 'value' => ($periodStats['guests_count'] ?? 0) . ' org'],
        ],
    ])
</div>

{{-- Queue + Detail & Bukti Transfer --}}
<section class="mt-5 grid items-stretch gap-5 lg:grid-cols-[minmax(0,1.45fr)_minmax(310px,0.9fr)]">
    {{-- Payment queue --}}
    <div class="bento-card p-5 md:p-6">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-[17px] font-bold text-[#14123f]">{{ __('finance.payment_queue') }}</h2>
                <p class="mt-0.5 text-xs text-slate-500">{{ __('finance.proof_not_auto') }}</p>
            </div>
            <a href="{{ route('finance.history.index', request()->only('outlet')) }}" class="shrink-0 whitespace-nowrap text-xs font-semibold text-[#21265d] hover:underline">
                {{ __('finance.view_history') }}
            </a>
        </div>

        <form method="GET" action="{{ route('finance.dashboard') }}" class="mt-4 flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-[#f8fafc] px-3 py-2">
            <select name="outlet" onchange="this.form.submit()" aria-label="Filter outlet" class="cursor-pointer bg-transparent text-xs font-medium text-slate-700 focus:outline-none">
                <option value="">Semua outlet</option>
                @foreach ($outlets as $o)
                    <option value="{{ $o->outlets_id }}" @selected((string) $outletId === (string) $o->outlets_id)>{{ $o->name }}</option>
                @endforeach
            </select>
            <span class="text-slate-300">|</span>
            <svg class="size-[16px] shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
            </svg>
            <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('finance.search_reservation_guest') }}" class="min-w-[140px] flex-1 bg-transparent text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none">
            <button type="submit" class="rounded-lg bg-white px-3 py-1 text-xs font-semibold text-[#21265d] ring-1 ring-slate-200 transition hover:bg-indigo-50">Cari</button>
        </form>

        <div class="mt-4 overflow-x-auto rounded-xl border border-slate-100" tabindex="0" role="region" aria-label="{{ __('finance.payment_queue') }}">
            <table class="backend-table w-full text-left">
                <thead>
                    <tr class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                        <th class="py-2.5 pr-3">{{ __('finance.reservation_guest') }}</th>
                        <th class="py-2.5 pr-3">Outlet</th>
                        <th class="py-2.5 pr-3">{{ __('finance.amount') }}</th>
                        <th class="py-2.5 text-center">{{ __('finance.status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($payments as $row)
                        @php
                            $isSelected = $selectedPayment && $selectedPayment->payments_id === $row->payments_id;
                            $badge = match ($row->payment_status) {
                                'paid' => ['Paid', 'bg-[#e3f5eb] text-[#147a4f]'],
                                'rejected' => ['Follow-up', 'bg-[#ffe8e8] text-[#ab3333]'],
                                'pending_verification' => ['Pending', 'bg-[#fff2db] text-[#9e5c14]'],
                                default => ['Unpaid', 'bg-slate-100 text-slate-600'],
                            };
                        @endphp
                        <tr class="transition-colors {{ $isSelected ? 'bg-[#f5f7ff]' : '' }}">
                            <td class="py-3.5 pr-3 font-semibold text-slate-800">
                                <a href="{{ route('finance.dashboard', array_merge(request()->query(), ['selected' => $row->payments_id])) }}" class="hover:text-[#21265d] hover:underline">
                                    {{ $row->reservation?->reservation_code ?? '—' }} • {{ $row->reservation?->customer_name ?? '—' }}
                                </a>
                            </td>
                            <td class="py-3.5 pr-3 text-slate-500">{{ $row->reservation?->outlet?->name ?? '—' }}</td>
                            <td class="py-3.5 pr-3 font-semibold tabular-nums text-slate-800">Rp{{ number_format((float) $row->amount, 0, ',', '.') }}</td>
                            <td class="py-3.5 text-center">
                                <span class="inline-flex min-w-[82px] items-center justify-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $badge[1] }}">
                                    {{ $badge[0] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-10 text-center">
                                <div class="mx-auto flex flex-col items-center justify-center gap-1.5 text-slate-400">
                                    @include('partials.backend-icon', ['name' => 'inbox', 'class' => 'size-6 text-slate-300'])
                                    <span class="text-xs font-medium">{{ __('finance.empty_queue') }}</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $payments->links() }}
        </div>
    </div>

    {{-- Payment details --}}
    <div class="bento-card p-5 md:p-6">
        @if ($selectedPayment)
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-[17px] font-semibold text-[#212b3b]">{{ __('finance.detail_proof') }}</h2>
                    <p class="mt-0.5 text-xs text-[#6e7a8f]">Reservasi {{ $selectedPayment->reservation?->reservation_code ?? '—' }}</p>
                </div>
                <a href="{{ route('finance.payments.show', $selectedPayment) }}" class="text-xs font-semibold text-[#21265d] hover:underline">{{ __('finance.open_detail') }}</a>
            </div>

            <div class="mt-4 flex flex-col items-center justify-center rounded-xl border border-[#e0e5f0] bg-[#f6f8fc] p-4">
                <div class="w-[164px] rounded-lg border border-[#e0e5f0] bg-white px-3 py-4 text-center shadow-xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-[#6e7a8f]">{{ __('finance.proof_transfer') }}</p>
                    <p class="mt-2 text-base font-semibold text-[#212b3b]">Rp{{ number_format((float) $selectedPayment->amount, 0, ',', '.') }}</p>
                    <p class="mt-1.5 text-[10px] text-[#6e7a8f]">{{ $selectedPayment->proof_uploaded_at?->copy()->timezone(config('reservation.timezone', 'Asia/Jakarta'))->format('d M • H.i') ?? '—' }} WIB</p>
                    <p class="mt-0.5 text-[10px] text-[#6e7a8f]">{{ $selectedPayment->bank_destination ?: 'Transfer Bank' }}</p>
                </div>
            </div>

            <div class="mt-2 flex items-center justify-between text-[11px] text-[#6e7a8f]">
                <span class="truncate">{{ $selectedProofMeta['filename'] }} • {{ $selectedProofMeta['size'] }}</span>
                @if ($selectedProofMeta['exists'])
                    <button type="button"
                            data-proof-preview
                            data-proof-url="{{ route('finance.payments.proof', $selectedPayment) }}"
                            data-proof-name="{{ $selectedProofMeta['filename'] }}"
                            data-proof-meta="{{ $selectedProofMeta['ext'] }} • {{ $selectedProofMeta['size'] }}"
                            data-proof-is-image="{{ $selectedProofMeta['is_image'] ? '1' : '0' }}"
                            class="shrink-0 font-semibold text-[#21265d] hover:underline">
                        {{ __('finance.view_file') }}
                    </button>
                @endif
            </div>

            <div class="mt-4 rounded-xl bg-[#e3f5eb] px-4 py-3.5">
                <p class="text-sm font-semibold text-[#147a4f]">{{ __('finance.match_transaction') }}</p>
                <p class="mt-0.5 text-xs text-[#212b3b]">{{ __('finance.check_bank') }}</p>
            </div>

            @if ($selectedPayment->reservation?->notes)
                <div class="mt-3 rounded-xl border border-indigo-200 bg-[#f5f7ff] px-3.5 py-2.5 text-xs text-[#21265d]">
                    <span class="font-semibold">{{ __('finance.customer_note') }}</span> {{ $selectedPayment->reservation->notes }}
                </div>
            @endif

            @if ($selectedPayment->payment_status === 'pending_verification')
                <div class="mt-4 space-y-2.5">
                    <form method="POST" action="{{ route('finance.payments.approve', $selectedPayment) }}">
                        @csrf
                        <button type="submit" class="h-[42px] w-full rounded-[10px] bg-[#21265d] text-[15px] font-semibold text-white transition hover:bg-[#171c4f]">
                            {{ __('finance.mark_paid') }}
                        </button>
                    </form>

                    <button type="button" onclick="document.getElementById('dashboard-reject-box').classList.toggle('hidden')"
                            class="h-[42px] w-full rounded-[10px] border border-[#e0e5f0] bg-white text-sm font-semibold text-[#ab3333] transition hover:bg-[#fff0ef]">
                        {{ __('finance.reject_follow_up') }}
                    </button>

                    <form id="dashboard-reject-box" method="POST" action="{{ route('finance.payments.reject', $selectedPayment) }}" class="hidden space-y-2 rounded-xl border border-[#e0e5f0] bg-[#f6f8fc] p-3">
                        @csrf
                        <label for="dash-reject-reason" class="block text-xs font-semibold text-[#212b3b]">{{ __('finance.rejection_reason') }}</label>
                        <textarea id="dash-reject-reason" name="rejection_reason" rows="2" required maxlength="1000" placeholder="{{ __('finance.rejection_example') }}" class="w-full rounded-lg border border-[#e0e5f0] bg-white px-3 py-2 text-xs text-[#212b3b] focus:border-[#21265d] focus:outline-none"></textarea>
                        <button type="submit" class="w-full rounded-lg bg-[#ab3333] py-2 text-xs font-semibold text-white hover:bg-[#8e2727]">{{ __('finance.send_rejection') }}</button>
                    </form>
                </div>
            @elseif ($selectedPayment->payment_status === 'rejected')
                <div class="mt-4 rounded-xl bg-[#fff0ef] px-4 py-3 text-xs text-[#ab3333]">
                    <span class="font-semibold">{{ __('finance.rejected_reason') }}</span> {{ $selectedPayment->rejection_reason ?: '—' }}
                </div>
            @else
                <div class="mt-4 rounded-xl bg-[#e8edff] px-4 py-3 text-xs font-medium text-[#21265d]">
                    Sudah diverifikasi Paid oleh {{ $selectedPayment->verifiedBy?->name ?? 'Finance' }} pada {{ $selectedPayment->verified_at?->format('d/m/Y H:i') ?? '—' }}.
                </div>
            @endif

            <p class="mt-4 text-[11px] text-[#6e7a8f]">{{ __('finance.staff_time_status_reason') }}</p>
        @else
            <h2 class="text-[17px] font-bold text-[#14123f]">{{ __('finance.detail_proof') }}</h2>
            <div class="mt-5 flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-[#f8fafc] px-4 py-10 text-center">
                @include('partials.backend-icon', ['name' => 'shield-check', 'class' => 'size-7 text-slate-300'])
                <p class="mt-2.5 text-xs font-medium text-slate-500">{{ __('finance.select_queue_item') }}</p>
            </div>
        @endif
    </div>
</section>

@endsection
