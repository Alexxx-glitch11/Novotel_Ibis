@extends('layouts.cashier')

@section('title', __('cashier.dashboard_title'))

@section('content')
<div class="cashier-page-head">
    <h1>{{ __('cashier.dashboard_title') }}</h1>
    <p>{{ __('cashier.dashboard_subtitle') }}</p>
</div>

{{-- 4 KPI Bento Kasir (sejajar horizontal lintas semua kartu) --}}
<section class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="kpi-bento">
        <div class="kpi-bento-top">
            <p class="kpi-bento-label">{{ __('cashier.arrivals_today') }}</p>
            <span class="kpi-bento-icon bg-[#e8edff] text-[#21265d]">
                @include('partials.backend-icon', ['name' => 'calendar', 'class' => 'size-[17px]'])
            </span>
        </div>
        <div>
            <p class="kpi-bento-value">{{ $metrics['today_total'] }}</p>
            <p class="kpi-bento-note">{{ $metrics['upcoming_two_hours'] }} berikutnya dalam 2 jam</p>
        </div>
    </div>

    <div class="kpi-bento">
        <div class="kpi-bento-top">
            <p class="kpi-bento-label">{{ __('cashier.not_checked_in') }}</p>
            <span class="kpi-bento-icon bg-[#fff2db] text-[#9e5c14]">
                @include('partials.backend-icon', ['name' => 'clock', 'class' => 'size-[17px]'])
            </span>
        </div>
        <div>
            <p class="kpi-bento-value">{{ $metrics['not_checked_in'] }}</p>
            <p class="kpi-bento-note">{{ __('cashier.active_schedule') }}</p>
        </div>
    </div>

    <div class="kpi-bento">
        <div class="kpi-bento-top">
            <p class="kpi-bento-label">{{ __('cashier.checked_in') }}</p>
            <span class="kpi-bento-icon bg-[#e3f5eb] text-[#147a4f]">
                @include('partials.backend-icon', ['name' => 'check', 'class' => 'size-[17px]'])
            </span>
        </div>
        <div>
            <p class="kpi-bento-value">{{ $metrics['checked_in'] }}</p>
            <p class="kpi-bento-note">{{ __('cashier.arrivals_recorded') }}</p>
        </div>
    </div>

    <div class="kpi-bento">
        <div class="kpi-bento-top">
            <p class="kpi-bento-label">{{ __('cashier.cancellation_requests_short') }}</p>
            <span class="kpi-bento-icon bg-[#e8edff] text-[#21265d]">
                @include('partials.backend-icon', ['name' => 'alert', 'class' => 'size-[17px]'])
            </span>
        </div>
        <div>
            <p class="kpi-bento-value">{{ $metrics['pending_cancellations'] }}</p>
            <p class="kpi-bento-note">{{ __('cashier.waiting_manager') }}</p>
        </div>
    </div>
</section>

{{-- Statistik Kunjungan & Check-In Mingguan / Bulanan / Tahunan --}}
<div class="mt-5">
    @include('partials.period-stats-card', [
        'routeName' => 'cashier.dashboard',
        'periodStats' => $periodStats,
        'title' => 'Statistik Kunjungan & Check-In (' . ($periodStats['period_label'] ?? 'Mingguan') . ')',
        'subtitle' => 'Filter statistik jadwal & kedatangan tamu mingguan, bulanan, atau tahunan',
        'summaryNote' => ($periodStats['count'] ?? 0) . ' reservasi hadir',
        'summaryPills' => [
            ['label' => 'Tamu Hadir', 'value' => ($periodStats['guests_count'] ?? 0) . ' org'],
            ['label' => 'Check-In / Selesai', 'value' => ($periodStats['count'] ?? 0) . ' reservasi'],
            ['label' => 'No-show', 'value' => ($periodStats['no_show_count'] ?? 0) . ' reservasi'],
        ],
    ])
</div>

<div class="cashier-split-main cashier-split-main--stretch">
    {{-- Left Card: Kedatangan berikutnya --}}
    <section class="cashier-card cashier-card-pad cashier-card--stretch">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="cashier-card-title">{{ __('cashier.next_arrivals') }}</h2>
                <p class="cashier-card-sub">{{ $upcomingReservations->count() }} jadwal terdekat • klik baris untuk memilih di panel Catat kedatangan, atau klik Buka.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('cashier.dashboard') }}" class="mt-3.5 flex flex-wrap items-center gap-2 lg:flex-nowrap">
            @if ($outletId)
                <input type="hidden" name="outlet" value="{{ $outletId }}">
            @endif
            <div class="cashier-search-box" style="flex: 1 1 180px; min-width: 150px;">
                <svg class="cashier-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                </svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('cashier.search_name_code') }}" aria-label="{{ __('cashier.search_reservation_label') }}" class="cashier-input">
            </div>
            <select name="status" onchange="this.form.submit()" aria-label="{{ __('cashier.filter_status') }}" class="cashier-select" style="width:auto;min-width:130px;flex:0 0 auto;">
                <option value="all" @selected($status === 'all')>{{ __('cashier.all_statuses') }}</option>
                <option value="confirmed" @selected($status === 'confirmed')>{{ __('cashier.upcoming') }}</option>
                <option value="partially_arrived" @selected($status === 'partially_arrived')>{{ __('cashier.partially_arrived') }}</option>
                <option value="checked_in" @selected($status === 'checked_in')>{{ __('cashier.checked_in') }}</option>
            </select>
            <select name="area" onchange="this.form.submit()" aria-label="{{ __('cashier.filter_area') }}" class="cashier-select" style="width:auto;min-width:124px;flex:0 0 auto;">
                <option value="0">{{ __('cashier.all_areas') }}</option>
                @foreach ($areas as $a)
                    <option value="{{ $a->areas_id }}" @selected($areaId === (int) $a->areas_id)>{{ $a->name }}</option>
                @endforeach
            </select>
        </form>

        <div class="cashier-table-wrap mt-4 rounded-xl border border-slate-100" tabindex="0" role="region" aria-label="{{ __('cashier.next_arrivals') }}">
            <table class="cashier-table">
                <thead>
                    <tr>
                        <th>{{ __('cashier.time') }}</th>
                        <th>{{ __('cashier.guest_code') }}</th>
                        <th>{{ __('cashier.table') }}</th>
                        <th>{{ __('cashier.status') }}</th>
                        <th style="text-align:right;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($upcomingReservations as $row)
                        @php
                            $isSelected = $selectedReservation && $selectedReservation->reservations_id === $row->reservations_id;
                            $arrivedRowCount = (int) ($row->checkIns->max('cumulative_guest_count') ?? 0);
                            $remainingRowCount = max(0, (int) $row->guest_count - $arrivedRowCount);
                            $rowIsPaid = $row->latestPayment?->payment_status === 'paid';
                            $isNoTableEv = $row->eventContent && ! $row->eventContent->requires_table;
                            $tableText = $row->tables->isNotEmpty()
                                ? $row->tables->map(fn ($t) => $t->table_code . ($t->area ? ' • ' . $t->area->name : ''))->implode(', ')
                                : ($isNoTableEv ? 'Tanpa kursi (Event)' : 'Perlu pilih meja');
                            $pill = match ($row->reservation_status) {
                                'partially_arrived' => ['Sebagian hadir', 'is-amber'],
                                'checked_in', 'completed' => ['Sudah check-in', 'is-green'],
                                default => ['Akan datang', 'is-neutral'],
                            };
                            $rowPayload = [
                                'id' => $row->reservations_id,
                                'code' => $row->reservation_code,
                                'customer_name' => $row->customer_name,
                                'guest_count' => (int) $row->guest_count,
                                'arrived_count' => $arrivedRowCount,
                                'remaining' => $remainingRowCount,
                                'status' => $row->reservation_status,
                                'is_paid' => $rowIsPaid,
                                'can_checkin' => $rowIsPaid && in_array($row->reservation_status, ['confirmed', 'partially_arrived'], true) && $remainingRowCount > 0,
                                'notes' => $row->notes ?? '',
                                'table_text' => $tableText,
                                'schedule' => ($row->reservation_date?->locale(app()->getLocale())->translatedFormat('d M') ?? '—') . ' • ' . substr((string) $row->start_time, 0, 5),
                                'checkin_url' => route('cashier.checkin.record', $row),
                                'complete_url' => route('cashier.checkin.complete', $row),
                                'detail_url' => route('cashier.reservations.show', array_filter(['reservation' => $row->reservations_id, 'outlet' => $outletId])),
                                'outlet_url' => $row->outlet?->code ? route('reservasi.outlet', ['outlet' => $row->outlet->code]) : '',
                                'cancel_url' => route('cashier.cancellations.index', array_filter(['reservation' => $row->reservations_id, 'outlet' => $outletId])),
                            ];
                        @endphp
                        <tr class="cashier-arrival-row {{ $isSelected ? 'is-selected-arrival' : '' }}"
                            data-arrival-row
                            data-reservation='@json($rowPayload)'
                            tabindex="0">
                            <td style="white-space:nowrap;">
                                <div style="font-weight:600;">{{ substr((string) $row->start_time, 0, 5) }}</div>
                                <div style="font-size:11px;color:var(--text-muted);">{{ $row->reservation_date?->locale(app()->getLocale())->translatedFormat('d M') }}</div>
                            </td>
                            <td>
                                <span style="font-weight:500;" translate="no">{{ $row->customer_name }}</span>
                                <span style="color:var(--text-muted);" translate="no"> • {{ $row->reservation_code }}</span>
                            </td>
                            <td style="color:var(--text-muted);">{{ $tableText }}</td>
                            <td><span class="cashier-pill {{ $pill[1] }}">{{ $pill[0] }}</span></td>
                            <td style="text-align:right;">
                                <a href="{{ route('cashier.reservations.show', array_filter(['reservation' => $row->reservations_id, 'outlet' => $outletId])) }}"
                                   data-row-ignore-select
                                   class="cashier-btn cashier-btn-primary cashier-btn-sm">
                                    Buka
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:48px 16px;text-align:center;">
                                <div class="mx-auto flex flex-col items-center justify-center gap-2 text-slate-400">
                                    @include('partials.backend-icon', ['name' => 'inbox', 'class' => 'size-7 text-slate-300'])
                                    <p class="text-xs font-medium text-slate-500">Belum ada jadwal kedatangan yang sesuai dengan filter hari ini.</p>
                                    <a href="{{ route('cashier.reservations.index', request()->only('outlet')) }}" class="mt-1 inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-[#21265d] transition hover:bg-indigo-50">
                                        Lihat daftar semua reservasi →
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Responsive Mobile Cards (< 768px) --}}
        <div class="cashier-mobile-list mt-4">
            @forelse ($upcomingReservations as $row)
                @php
                    $isSelected = $selectedReservation && $selectedReservation->reservations_id === $row->reservations_id;
                    $pill = match ($row->reservation_status) {
                        'partially_arrived' => ['Sebagian hadir', 'is-amber'],
                        'checked_in', 'completed' => ['Sudah check-in', 'is-green'],
                        default => ['Akan datang', 'is-neutral'],
                    };
                @endphp
                <a href="{{ route('cashier.reservations.show', array_filter(['reservation' => $row->reservations_id, 'outlet' => $outletId])) }}"
                   class="cashier-mobile-item {{ $isSelected ? 'is-selected' : '' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div style="font-weight:600;color:var(--brand-navy);">{{ $row->reservation_date?->locale(app()->getLocale())->translatedFormat('d M') }} • {{ substr((string) $row->start_time, 0, 5) }} • {{ $row->customer_name }}</div>
                            <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">{{ $row->reservation_code }}</div>
                        </div>
                        <span class="cashier-pill {{ $pill[1] }}">{{ $pill[0] }}</span>
                    </div>
                </a>
            @empty
                <p style="text-align:center;color:var(--text-muted);font-size:13px;padding:24px 0;">Belum ada jadwal kedatangan hari ini.</p>
            @endforelse
        </div>

        <div class="mt-auto pt-5">
            <a href="{{ route('cashier.reservations.index', request()->only('outlet')) }}"
               style="font-size:12.5px;font-weight:600;color:var(--brand-navy);text-decoration:none;">
                Lihat semua reservasi →
            </a>
        </div>
    </section>

    {{-- Right Side Stack --}}
    <div class="cashier-side-stack">
        {{-- Card 1: Pindai QR reservasi --}}
        <section class="cashier-card cashier-card-pad">
            <div class="flex items-center gap-3.5">
                <div style="width:52px;height:52px;border-radius:12px;background:var(--brand-soft);color:var(--brand-navy);display:grid;place-items:center;flex-shrink:0;">
                    @include('partials.backend-icon', ['name' => 'qr', 'class' => 'size-6'])
                </div>
                <h2 class="cashier-card-title" style="font-size:18px;">Pindai QR reservasi</h2>
            </div>
            <p class="cashier-card-sub mt-3">Pindai kode atau cari nomor reservasi untuk membuka detail check-in.</p>
            <button type="button" data-open-qr-scanner class="cashier-btn cashier-btn-primary cashier-btn-lg mt-4" style="width:100%;">
                Buka pemindai QR
            </button>
        </section>

        {{-- Card 2: Ringkasan Kloter & Verifikasi QR --}}
        <section id="cashier-quick-checkin-card" class="cashier-card cashier-card-pad">
            <div class="flex items-center justify-between gap-2">
                <h2 class="cashier-card-title">Catat kedatangan</h2>
                @if (! $selectedReservation)
                    <span class="cashier-pill is-neutral">Pilih reservasi</span>
                @endif
            </div>
            @if ($selectedReservation)
                @php
                    $arrivedCount = (int) ($selectedReservation->checkIns->max('cumulative_guest_count') ?? 0);
                    $remaining = max(0, (int) $selectedReservation->guest_count - $arrivedCount);
                    $pct = $selectedReservation->guest_count > 0
                        ? min(100, (int) round(($arrivedCount / $selectedReservation->guest_count) * 100))
                        : 0;
                    $canCheckIn = in_array($selectedReservation->reservation_status, ['confirmed', 'partially_arrived'], true)
                        && $selectedReservation->latestPayment?->payment_status === 'paid'
                        && $remaining > 0;
                    $selectedTable = $selectedReservation->tables->isNotEmpty()
                        ? $selectedReservation->tables->map(fn ($t) => $t->table_code . ($t->area ? ' • ' . $t->area->name : ''))->implode(', ')
                        : 'Tanpa kursi';
                    $verifyLabel = $selectedReservation->customer_name . ' (' . $selectedReservation->reservation_code . ' · Sisa ' . $remaining . '/' . $selectedReservation->guest_count . ' org)';
                @endphp
                <p id="qc-sub" class="cashier-card-sub"><span translate="no">{{ $selectedReservation->customer_name }} • {{ $selectedReservation->reservation_code }}</span> ({{ $arrivedCount }}/{{ $selectedReservation->guest_count }})</p>
                <p id="qc-table-line" class="mt-1 text-[11px] font-medium text-[#6e7a8f]">Meja {{ $selectedTable }} • {{ $selectedReservation->reservation_date?->locale(app()->getLocale())->translatedFormat('d M') }} {{ substr((string) $selectedReservation->start_time, 0, 5) }}</p>
                <div id="qc-notes-wrap" class="mt-2.5 rounded-lg border border-indigo-200 bg-[#f5f7ff] px-3 py-2 text-xs text-[#21265d]" @if (! $selectedReservation->notes) hidden @endif>
                    <span class="font-semibold">{{ __('cashier.customer_note') }}</span> <span id="qc-notes-text">{{ $selectedReservation->notes }}</span>
                </div>

                <div id="qc-body">
                    <div class="mt-3 rounded-xl border border-slate-100 bg-[#f8fafc] px-3.5 py-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-500">Sudah masuk</span>
                            <strong class="text-[#14123f] tabular-nums">{{ $arrivedCount }} / {{ $selectedReservation->guest_count }} orang</strong>
                        </div>
                        <div class="cashier-progress-track mt-2" style="height:7px;">
                            <div class="cashier-progress-bar" style="width:{{ $pct }}%;"></div>
                        </div>
                        <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500 tabular-nums">
                            <span>Sisa kuota</span>
                            <strong class="{{ $remaining > 0 ? 'text-[#21265d]' : 'text-[#147a4f]' }}">{{ $remaining }} orang</strong>
                        </div>
                    </div>

                    @if ($canCheckIn)
                        <p class="mt-2.5 text-[11.5px] leading-snug text-slate-500">
                            Setiap kloter tamu yang tiba wajib memindai QR reservasi terlebih dahulu.
                        </p>
                        <div class="mt-3 flex flex-col gap-2">
                            <button type="button"
                                    data-open-qr-scanner
                                    data-verify-reservation-id="{{ $selectedReservation->reservations_id }}"
                                    data-verify-reservation-label="{{ $verifyLabel }}"
                                    class="cashier-btn cashier-btn-primary" style="width:100%;">
                                Pindai QR Rombongan
                            </button>
                            <a href="{{ route('cashier.reservations.show', array_filter(['reservation' => $selectedReservation->reservations_id, 'outlet' => $outletId])) }}"
                               class="cashier-btn cashier-btn-outline cashier-btn-sm" style="width:100%;">
                                Buka Detail Reservasi →
                            </a>
                        </div>
                    @elseif ($selectedReservation->reservation_status === 'checked_in' || ($selectedReservation->guest_count > 0 && $arrivedCount >= $selectedReservation->guest_count))
                        <div class="mt-3 space-y-2.5">
                            <div class="rounded-lg border border-emerald-200 bg-[#e3f5eb] px-3 py-2 text-xs font-medium text-[#147a4f]">
                                Kuota Penuh ({{ $arrivedCount }}/{{ $selectedReservation->guest_count }} hadir) — Tamu ekstra arahkan ke pemesanan biasa.
                            </div>
                            @if ($selectedReservation->outlet?->code)
                                <a href="{{ route('reservasi.outlet', ['outlet' => $selectedReservation->outlet->code]) }}"
                                   target="_blank" rel="noopener"
                                   class="cashier-btn cashier-btn-outline cashier-btn-sm" style="width:100%;">
                                    Buka Pemesanan Biasa ↗
                                </a>
                            @endif
                            @if ($selectedReservation->reservation_status !== 'completed')
                                <form method="POST" action="{{ route('cashier.checkin.complete', $selectedReservation) }}"
                                      onsubmit="return confirm(@json(__('portal.checkout_confirm'))) ">
                                    @csrf
                                    <button type="submit" class="cashier-btn cashier-btn-primary cashier-btn-sm" style="width:100%;">
                                        {{ __('portal.checkout_label') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @elseif ($selectedReservation->reservation_status === 'completed')
                        <div class="mt-3">
                            <span class="cashier-pill is-green">Kunjungan selesai ({{ $arrivedCount }}/{{ $selectedReservation->guest_count }})</span>
                        </div>
                    @else
                        <p class="cashier-card-sub mt-3">{{ __('cashier.waiting_finance_or_checkin') }}</p>
                        <a href="{{ route('cashier.reservations.show', array_filter(['reservation' => $selectedReservation->reservations_id, 'outlet' => $outletId])) }}"
                           class="cashier-btn cashier-btn-outline cashier-btn-sm mt-3" style="width:100%;">
                            Buka Detail Reservasi →
                        </a>
                    @endif
                </div>
            @else
                <p id="qc-sub" class="cashier-card-sub">{{ __('cashier.group_reservation_help') }}</p>
                <p id="qc-table-line" class="mt-1 text-[11px] font-medium text-[#6e7a8f]" hidden></p>
                <div id="qc-notes-wrap" class="mt-2.5 rounded-lg border border-indigo-200 bg-[#f5f7ff] px-3 py-2 text-xs text-[#21265d]" hidden>
                    <span class="font-semibold">{{ __('cashier.customer_note') }}</span> <span id="qc-notes-text"></span>
                </div>
                <div id="qc-body" class="mt-3.5 rounded-xl border border-slate-100 bg-[#f8fafc] px-3.5 py-3">
                    <p style="margin:0;font-size:12px;color:var(--text-muted);">{{ __('cashier.guest_attendance') }}</p>
                    <p style="margin:2px 0 0;font-size:24px;line-height:1.15;font-weight:700;color:#14123f;" class="tabular-nums">0</p>
                </div>
            @endif
            <p class="cashier-card-sub mt-4">{{ __('cashier.checkin_batch_help') }}</p>
        </section>

        {{-- Card 3: Permintaan pembatalan --}}
        <section class="cashier-card cashier-card-pad">
            <h2 class="cashier-card-title">{{ __('cashier.cancellations_title') }}</h2>
            <p class="cashier-card-sub">{{ __('cashier.cashier_records_manager_decides') }}</p>
            <a id="qc-cancel-link" href="{{ route('cashier.cancellations.index', array_filter(['reservation' => $selectedReservation?->reservations_id, 'outlet' => $outletId])) }}"
               class="cashier-btn cashier-btn-subtle mt-4" style="width:100%;">
                Ajukan ke Manager →
            </a>
        </section>
    </div>
</div>

{{-- Riwayat Reservasi Terbaru --}}
<section class="cashier-card cashier-card-pad mt-5">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <div>
            <h2 class="cashier-card-title">{{ __('cashier.recent_reservation_history') }}</h2>
            <p class="cashier-card-sub">{{ $recentHistory->count() }} aktivitas operasional terakhir • {{ $activeOutlet?->name ?? 'Semua outlet' }}</p>
        </div>
        <a href="{{ route('cashier.history.index', request()->only('outlet')) }}"
           style="font-size:12.5px;font-weight:600;color:var(--brand-navy);text-decoration:none;">
            Lihat semua riwayat →
        </a>
    </div>

    <div class="cashier-table-wrap mt-4">
        <table class="cashier-table cashier-table--compact">
            <thead>
                <tr style="background:var(--bg-page);">
                    <th>{{ __('cashier.schedule') }}</th>
                    <th>{{ __('cashier.guest_code') }}</th>
                    <th>Meja &amp; Kehadiran</th>
                    <th>{{ __('cashier.status') }}</th>
                    <th>{{ __('cashier.handled_by') }}</th>
                    <th style="text-align:right;">{{ __('cashier.follow_up') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentHistory as $row)
                    @php
                        $arrived = (int) ($row->checkIns->max('cumulative_guest_count') ?? 0);
                        $checkInsSorted = $row->checkIns->sortByDesc('checked_in_at');
                        $lastCheckIn = $checkInsSorted->first();
                        $lastCancel = $row->cancellationRequests->sortByDesc('cancellation_requests_id')->first();
                        $payment = $row->latestPayment;
                        $statusLog = ($statusLogsByReservation->get($row->reservations_id) ?? collect())->first();
                        $histPill = match ($row->reservation_status) {
                            'checked_in' => ['Sudah check-in', 'is-green'],
                            'completed' => ['Selesai', 'is-green'],
                            'partially_arrived' => ['Sebagian hadir', 'is-amber'],
                            'no_show' => ['No-show', 'is-red'],
                            'cancelled' => ['Dibatalkan', 'is-red'],
                            'confirmed' => ['Terkonfirmasi', 'is-navy'],
                            default => [ucfirst(str_replace('_', ' ', $row->reservation_status)), 'is-neutral'],
                        };
                        $tableText = $row->tables->isNotEmpty()
                            ? 'Meja ' . $row->tables->map(fn ($t) => $t->table_code . ($t->area ? ' • ' . $t->area->name : ''))->implode(', ')
                            : 'Tanpa kursi';
                    @endphp
                    <tr>
                        <td style="white-space:nowrap;">
                            <div style="font-weight:600;">{{ $row->reservation_date?->locale(app()->getLocale())->translatedFormat('d M') }}</div>
                            <div style="font-size:11px;color:var(--text-muted);">{{ substr((string) $row->start_time, 0, 5) }} WIB</div>
                        </td>
                        <td>
                            <div style="font-weight:600;color:var(--text-ink);" translate="no">{{ $row->customer_name }}</div>
                            <div style="font-size:11px;color:var(--brand-navy);font-weight:600;" translate="no">{{ $row->reservation_code }}</div>
                            <div style="font-size:11px;color:var(--text-muted);">{{ $row->outlet?->name ?? 'Outlet' }}</div>
                        </td>
                        <td style="font-size:12px;">
                            <div style="color:var(--text-ink);">{{ $tableText }}</div>
                            <div style="font-size:11px;color:var(--text-muted);">{{ $arrived }} / {{ $row->guest_count }} tamu hadir</div>
                        </td>
                        <td>
                            <span class="cashier-pill {{ $histPill[1] }}">{{ $histPill[0] }}</span>
                        </td>
                        <td style="font-size:12px;line-height:1.45;">
                            @if ($lastCheckIn)
                                <div>
                                    <span style="font-weight:600;color:var(--green-ink);">Kasir:</span>
                                    <span translate="no">{{ $lastCheckIn->checkedInBy?->name ?? 'Kasir' }}</span>
                                    <span style="color:var(--text-muted);">({{ $lastCheckIn->checked_in_at?->format('d M H:i') }})</span>
                                </div>
                            @endif
                            @if ($statusLog)
                                <div>
                                    <span style="font-weight:600;color:var(--brand-navy);">Kasir ({{ $row->reservation_status === 'no_show' ? 'No-show' : 'Selesai' }}):</span>
                                    <span translate="no">{{ $statusLog->user?->name ?? 'Kasir' }}</span>
                                </div>
                            @endif
                            @if ($payment?->verifiedBy)
                                <div>
                                    <span style="font-weight:600;color:var(--brand-navy);">Finance:</span>
                                    <span translate="no">{{ $payment->verifiedBy->name }}</span>
                                    <span style="color:var(--text-muted);">({{ $payment->payment_status === 'paid' ? 'Paid' : ucfirst($payment->payment_status) }})</span>
                                </div>
                            @endif
                            @if ($lastCancel)
                                <div>
                                    <span style="font-weight:600;color:var(--amber-ink);">Batal:</span>
                                    <span>{{ $lastCancel->requested_by === 'cashier' ? 'Kasir' : 'Pelanggan' }}</span>
                                    @if ($lastCancel->reviewedBy)
                                        <span style="color:var(--text-muted);">• Manager: <span translate="no">{{ $lastCancel->reviewedBy->name }}</span></span>
                                    @endif
                                </div>
                            @endif
                            @if (! $lastCheckIn && ! $statusLog && ! $payment?->verifiedBy && ! $lastCancel)
                                <span style="color:var(--text-muted);">{{ __('cashier.waiting_guest_arrival') }}</span>
                            @endif
                        </td>
                        <td style="text-align:right;white-space:nowrap;">
                            @if (in_array($row->reservation_status, ['checked_in', 'partially_arrived'], true))
                                <form method="POST" action="{{ route('cashier.checkin.complete', $row) }}" class="inline-block"
                                      onsubmit="return confirm(@json(__('portal.checkout_confirm'))) ">
                                    @csrf
                                    <button type="submit" class="cashier-btn cashier-btn-primary cashier-btn-sm">{{ __('portal.checkout_short') }}</button>
                                </form>
                            @elseif ($row->reservation_status === 'confirmed')
                                <a href="{{ route('cashier.reservations.show', array_filter(['reservation' => $row->reservations_id, 'outlet' => $outletId])) }}"
                                   class="cashier-btn cashier-btn-soft cashier-btn-sm">
                                    Buka →
                                </a>
                            @else
                                <span style="font-size:11.5px;color:var(--text-muted);">{{ __('cashier.archive') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding:28px 12px;text-align:center;color:var(--text-muted);font-size:13px;">
                            {{ __('cashier.no_cancel_history') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="cashier-mobile-list mt-4">
        @forelse ($recentHistory as $row)
            @php
                $arrived = (int) ($row->checkIns->max('cumulative_guest_count') ?? 0);
                $lastCheckIn = $row->checkIns->sortByDesc('checked_in_at')->first();
                $payment = $row->latestPayment;
                $histPill = match ($row->reservation_status) {
                    'checked_in' => ['Sudah check-in', 'is-green'],
                    'completed' => ['Selesai', 'is-green'],
                    'partially_arrived' => ['Sebagian hadir', 'is-amber'],
                    'no_show' => ['No-show', 'is-red'],
                    'cancelled' => ['Dibatalkan', 'is-red'],
                    'confirmed' => ['Terkonfirmasi', 'is-navy'],
                    default => [ucfirst(str_replace('_', ' ', $row->reservation_status)), 'is-neutral'],
                };
            @endphp
            <div class="cashier-mobile-item">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div style="font-weight:600;color:var(--brand-navy);" translate="no">{{ $row->customer_name }}</div>
                        <div style="font-size:12px;color:var(--text-muted);"><span translate="no">{{ $row->reservation_code }}</span> • {{ $row->reservation_date?->locale(app()->getLocale())->translatedFormat('d M') }} {{ substr((string) $row->start_time, 0, 5) }}</div>
                    </div>
                    <span class="cashier-pill {{ $histPill[1] }}">{{ $histPill[0] }}</span>
                </div>
                <div style="margin-top:6px;font-size:12px;color:var(--text-muted);">
                    <div>Hadir: <strong style="color:var(--text-ink);">{{ $arrived }} / {{ $row->guest_count }}</strong></div>
                    @if ($lastCheckIn)
                        <div>Kasir: <strong style="color:var(--text-ink);" translate="no">{{ $lastCheckIn->checkedInBy?->name ?? 'Kasir' }}</strong></div>
                    @endif
                    @if ($payment?->verifiedBy)
                        <div>Finance: <strong style="color:var(--text-ink);" translate="no">{{ $payment->verifiedBy->name }}</strong></div>
                    @endif
                </div>
            </div>
        @empty
            <p style="text-align:center;color:var(--text-muted);font-size:13px;padding:18px 0;">{{ __('cashier.no_cancel_history') }}</p>
        @endforelse
    </div>
</section>

<p class="cashier-footnote">{{ __('cashier.checkin_note') }}</p>
@endsection
