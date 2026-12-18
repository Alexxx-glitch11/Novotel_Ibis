@extends('layouts.cashier')

@section('title', __('cashier.reservation_detail') . ' · ' . $reservation->reservation_code)

@section('content')
@php
    $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
    $statusMeta = match ($reservation->reservation_status) {
        'confirmed' => ['Terkonfirmasi', 'is-navy'],
        'partially_arrived' => ['Sebagian hadir', 'is-amber'],
        'checked_in' => ['Sudah check-in', 'is-green'],
        'completed' => ['Selesai', 'is-green'],
        'pending_payment' => ['Menunggu pembayaran', 'is-amber'],
        'cancelled' => ['Dibatalkan', 'is-red'],
        'no_show' => ['No-show', 'is-red'],
        'expired' => ['Kedaluwarsa', 'is-neutral'],
        default => [ucfirst(str_replace('_', ' ', (string) $reservation->reservation_status)), 'is-neutral'],
    };
    $payment = $reservation->latestPayment;
    $isPaid = $payment?->payment_status === 'paid';
    $payMeta = match ($payment?->payment_status) {
        'paid' => ['Lunas', 'is-green'],
        'pending_verification' => ['Menunggu verifikasi Finance', 'is-amber'],
        'rejected' => ['Bukti ditolak', 'is-red'],
        default => ['Belum dibayar', 'is-neutral'],
    };
    $arrivedCount = (int) ($reservation->checkIns->max('cumulative_guest_count') ?? 0);
    $remaining = max(0, (int) $reservation->guest_count - $arrivedCount);
    $pct = $reservation->guest_count > 0
        ? min(100, (int) round(($arrivedCount / $reservation->guest_count) * 100))
        : 0;
    $checkInsChronological = $reservation->checkIns->sortBy('check_ins_id')->values();
    $batchCount = $checkInsChronological->count();
    $nextBatchNumber = $batchCount + 1;
    $qrVerifiedForBatch = $qrVerifiedForBatch ?? false;
    $walkInFreeTableCount = $walkInFreeTableCount ?? 0;
    $walkInFreeSeatCount = $walkInFreeSeatCount ?? 0;
    $canCheckIn = $isPaid && in_array($reservation->reservation_status, ['confirmed', 'partially_arrived'], true) && $remaining > 0;
    $isCompleted = $reservation->reservation_status === 'completed';
    $isCheckedIn = $reservation->reservation_status === 'checked_in';
    $isClosed = in_array($reservation->reservation_status, ['cancelled', 'no_show', 'expired'], true);
    $isNoTableEvent = $reservation->eventContent && ! $reservation->eventContent->requires_table;
    $needsTableAssignment = $reservation->tables->isEmpty() && ! $isNoTableEvent && ! $isClosed && ! $isCompleted;
    $canAssignTables = (bool) ($canAssignTables ?? false);
    $assignedTableIds = $reservation->tables->pluck('tables_id')->map(fn ($id) => (int) $id)->all();
    $tableLabel = $reservation->tables->isNotEmpty()
        ? 'Meja ' . $reservation->tables->map(fn ($t) => $t->table_code . ($t->area ? ' • ' . $t->area->name : ''))->implode(', ')
        : ($isNoTableEvent ? 'Tanpa kursi khusus (Event)' : 'Belum ditetapkan Kasir (Rombongan)');
    $menuTotal = (float) $reservation->items->sum('line_total');
    $initialBatchInput = max(1, min(max(1, $remaining), (int) old('guest_count_arrived', 1)));
@endphp

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('cashier.reservations.index', array_filter(['outlet' => $outletId])) }}"
       class="cashier-btn cashier-btn-outline cashier-btn-sm" style="min-height:36px;padding:6px 12px;">
        ← Kembali ke daftar reservasi
    </a>
    <button type="button" data-open-qr-scanner class="cashier-btn cashier-btn-primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3z"/><path d="M17 17h4v4h-4z"/><path d="M21 14v.01"/><path d="M14 21v.01"/>
        </svg>
        <span>Pindai QR</span>
    </button>
</div>

@if ($rejected = session('checkin_quota_rejected'))
    <div id="quota-rejected-banner" role="alert" class="mb-5 rounded-2xl border-2 border-red-300 bg-[#fff5f5] p-5 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-3 py-1 text-[11px] font-bold tracking-wide text-[#ab3333] uppercase">
                QR DITOLAK OTOMATIS · KUOTA PENUH
            </span>
            <span class="text-xs font-medium text-[#ab3333] tabular-nums">{{ $rejected['rejected_at'] }} WIB</span>
        </div>
        <h2 class="mt-2.5 text-base font-bold text-[#7f1d1d]">
            QR Ditolak — Melebihi Kuota Reservasi ({{ $rejected['arrived_count'] }}/{{ $rejected['guest_count'] }} Tamu Sudah Masuk)
        </h2>
        <p class="mt-1 text-xs leading-relaxed text-[#7f1d1d]">
            {{ $rejected['reason'] }} Seluruh kursi reservasi a.n. <strong translate="no">{{ $reservation->customer_name }}</strong> (<span translate="no">{{ $reservation->reservation_code }}</span>) telah terisi.
        </p>
        <div class="mt-3.5 rounded-xl border border-red-200 bg-white/90 p-3.5">
            <p class="text-xs font-bold text-[#212b3b]">Tindak Lanjut Kasir — Arahkan ke Pemesanan Biasa (Walk-in)</p>
            <p class="mt-1 text-xs text-slate-600">
                Tersedia saat ini di <strong>{{ $reservation->outlet?->name ?? 'outlet ini' }}</strong>:
                <strong class="tabular-nums">{{ $walkInFreeTableCount }} meja reguler kosong</strong> ({{ $walkInFreeSeatCount }} kursi).
            </p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                @if ($reservation->outlet?->code)
                    <a href="{{ route('reservasi.outlet', ['outlet' => $reservation->outlet->code]) }}"
                       target="_blank" rel="noopener"
                       class="cashier-btn cashier-btn-primary cashier-btn-sm">
                        Buka Pemesanan Biasa ({{ $reservation->outlet->name }}) ↗
                    </a>
                @endif
                <button type="button" data-open-qr-scanner class="cashier-btn cashier-btn-outline cashier-btn-sm">
                    Pindai QR Tiket Lain
                </button>
            </div>
        </div>
    </div>
@endif

@if ($mismatch = session('checkin_qr_mismatch'))
    <div id="qr-mismatch-banner" role="alert" class="mb-5 rounded-2xl border-2 border-amber-300 bg-[#fffbeb] p-5 shadow-xs">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-[11px] font-bold tracking-wide text-[#92400e] uppercase">
            QR TIDAK COCOK
        </span>
        <h2 class="mt-2.5 text-base font-bold text-[#78350f]">
            QR Milik Reservasi Lain — Bukan Rombongan <span translate="no">{{ $reservation->customer_name }}</span>
        </h2>
        <p class="mt-1 text-xs leading-relaxed text-[#78350f]">
            QR yang baru dipindai terdaftar atas nama <strong translate="no">{{ $mismatch['scanned_name'] }}</strong>
            (<span translate="no">{{ $mismatch['scanned_code'] }}</span>), bukan milik reservasi
            <strong translate="no">{{ $reservation->customer_name }}</strong> (<span translate="no">{{ $reservation->reservation_code }}</span>).
        </p>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <button type="button"
                    data-open-qr-scanner
                    data-verify-reservation-id="{{ $reservation->reservations_id }}"
                    data-verify-reservation-label="{{ $reservation->customer_name }} ({{ $reservation->reservation_code }} · Sisa {{ $remaining }}/{{ $reservation->guest_count }} org)"
                    class="cashier-btn cashier-btn-primary cashier-btn-sm">
                Pindai Ulang QR {{ $reservation->customer_name }}
            </button>
            <a href="{{ route('cashier.reservations.show', array_filter(['reservation' => $mismatch['scanned_id'], 'outlet' => $outletId])) }}"
               class="cashier-btn cashier-btn-outline cashier-btn-sm">
                Buka Reservasi {{ $mismatch['scanned_code'] }} →
            </a>
        </div>
    </div>
@endif

<div class="grid gap-5 lg:grid-cols-[minmax(0,1.22fr)_minmax(350px,0.92fr)] lg:items-start">
    {{-- Kolom Kiri: Informasi Reservasi & Tamu + Pesanan & Pembayaran --}}
    <div class="space-y-4 min-w-0">
        <section class="cashier-card cashier-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="cashier-eyebrow" style="margin:0 0 4px;">
                        Reservasi • <span translate="no" style="color:var(--brand-navy);">{{ $reservation->reservation_code }}</span>
                    </p>
                    <h1 style="margin:0;font-size:22px;line-height:1.25;font-weight:700;color:var(--text-ink);" translate="no">
                        {{ $reservation->customer_name }}
                    </h1>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <span class="cashier-pill {{ $statusMeta[1] }}">{{ $statusMeta[0] }}</span>
                    <span class="cashier-pill {{ $payMeta[1] }}">{{ $payMeta[0] }}</span>
                </div>
            </div>

            <div class="mt-4 grid gap-x-6 gap-y-3.5 border-t border-[#e0e5f0] pt-4 text-xs sm:grid-cols-2">
                <div>
                    <p class="text-[11px] font-medium text-[#6e7a8f]">Outlet</p>
                    <p class="mt-0.5 font-semibold text-[#212b3b]">{{ $reservation->outlet?->name ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-medium text-[#6e7a8f]">Jadwal kedatangan</p>
                    <p class="mt-0.5 font-semibold text-[#212b3b]">
                        {{ $reservation->reservation_date?->locale(app()->getLocale())->translatedFormat('l, d M Y') ?? '—' }}
                        • {{ substr((string) $reservation->start_time, 0, 5) }}–{{ substr((string) $reservation->end_time, 0, 5) }} WIB
                    </p>
                </div>
                <div>
                    <p class="text-[11px] font-medium text-[#6e7a8f]">Meja &amp; area</p>
                    <p class="mt-0.5 font-semibold {{ $needsTableAssignment ? 'text-[#9e5c14]' : 'text-[#212b3b]' }}">{{ $tableLabel }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-medium text-[#6e7a8f]">Jumlah tamu</p>
                    <p class="mt-0.5 font-semibold text-[#212b3b]">{{ $reservation->guest_count }} orang ({{ $arrivedCount }} sudah hadir)</p>
                </div>
                <div>
                    <p class="text-[11px] font-medium text-[#6e7a8f]">Telepon</p>
                    <p class="mt-0.5 font-semibold text-[#212b3b]" translate="no">{{ $reservation->customer_phone ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-[11px] font-medium text-[#6e7a8f]">Email</p>
                    <p class="mt-0.5 break-all font-semibold text-[#212b3b]" translate="no">{{ $reservation->customer_email ?: '—' }}</p>
                </div>
            </div>

            <div class="mt-4 border-t border-[#e0e5f0] pt-3.5">
                <p class="text-[11px] font-medium text-[#6e7a8f]">Catatan pelanggan</p>
                @if ($reservation->notes)
                    <div class="mt-1.5 rounded-lg border border-indigo-200 bg-[#f5f7ff] px-3 py-2 text-xs font-medium text-[#21265d]">
                        {{ $reservation->notes }}
                    </div>
                @else
                    <p class="mt-1 text-xs text-[#6e7a8f]">Tidak ada catatan khusus.</p>
                @endif
            </div>
        </section>

        @if ($canAssignTables)
            @php
                $exceedsSingleMax = (int) ($maxSingleTableCapacity ?? 0) > 0 && (int) $reservation->guest_count > (int) $maxSingleTableCapacity;
            @endphp
            <section id="cashier-table-assign-card" class="cashier-card cashier-card-pad" style="{{ $needsTableAssignment ? 'border-color:#fcd34d;background:#fffdf7;' : '' }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="cashier-card-title">{{ $exceedsSingleMax ? 'Penetapan & Penggabungan Meja (Rombongan)' : 'Penetapan Meja Reservasi' }}</h2>
                        <p class="cashier-card-sub mt-0.5">
                            @if ($needsTableAssignment && $exceedsSingleMax)
                                Permintaan tamu melebihi kapasitas kursi meja tunggal (maks. {{ $maxSingleTableCapacity ?? 0 }} kursi). Pilihkan otomatis atau gabungkan meja kosong untuk {{ $reservation->guest_count }} tamu.
                            @elseif ($needsTableAssignment)
                                Reservasi ini belum memiliki nomor meja. Pilihkan otomatis atau pilih meja kosong yang sesuai untuk {{ $reservation->guest_count }} tamu.
                            @else
                                Reservasi rombongan ({{ $reservation->guest_count }} tamu, melebihi batas kursi meja tunggal). Kasir dapat menyesuaikan penggabungan meja bila diperlukan.
                            @endif
                        </p>
                    </div>
                    @if ($needsTableAssignment)
                        <span class="cashier-pill is-amber">Perlu ditetapkan Kasir</span>
                    @else
                        <span class="cashier-pill is-green">{{ $reservation->tables->sum('capacity') }} kursi ditetapkan</span>
                    @endif
                </div>

                {{-- 1-Klik Pilihkan Otomatis (Acak) --}}
                <form method="POST" action="{{ route('cashier.reservations.assign-tables', $reservation) }}"
                      class="mt-3.5 flex flex-wrap items-center gap-2 rounded-xl border border-[#e0e5f0] bg-[#f8fafc] p-3">
                    @csrf
                    <input type="hidden" name="mode" value="auto">
                    <select name="area_id" aria-label="{{ __('cashier.area_auto_assignment') }}"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 focus:border-[#21265d] focus:outline-none">
                        <option value="">Semua area ({{ $reservation->outlet?->name }})</option>
                        @foreach ($assignableAreas ?? [] as $a)
                            <option value="{{ $a->areas_id }}">{{ $a->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="cashier-btn cashier-btn-primary cashier-btn-sm" style="min-height:34px;">
                        Pilihkan Otomatis (Acak)
                    </button>
                    <span class="text-[11px] text-[#6e7a8f]">Otomatis memilih kombinasi meja kosong ≥ {{ $reservation->guest_count }} kursi.</span>
                </form>

                {{-- Pilih / Gabungkan Meja Manual --}}
                <form method="POST" action="{{ route('cashier.reservations.assign-tables', $reservation) }}" class="mt-3.5" id="manual-assign-form">
                    @csrf
                    <input type="hidden" name="mode" value="manual">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-semibold text-[#212b3b]">Pilih / gabungkan meja manual</p>
                        <span id="assign-capacity-counter" data-target-guests="{{ (int) $reservation->guest_count }}"
                              class="rounded-md bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-700 tabular-nums">
                            Terpilih: {{ (int) $reservation->tables->sum('capacity') }} / {{ (int) $reservation->guest_count }} kursi
                        </span>
                    </div>

                    @if (($assignableTablesByArea ?? collect())->isEmpty())
                        <p class="mt-2.5 rounded-lg border border-dashed border-slate-200 p-4 text-center text-xs text-slate-400">
                            Tidak ada meja kosong tersedia pada jadwal ini.
                        </p>
                    @else
                        <div class="mt-2.5 max-h-[240px] space-y-3 overflow-y-auto rounded-xl border border-[#e0e5f0] bg-white p-3">
                            @foreach ($assignableTablesByArea as $areaName => $areaTables)
                                <div>
                                    <p class="mb-2 text-[11px] font-bold tracking-wide text-[#6e7a8f] uppercase">{{ $areaName }} ({{ $areaTables->count() }} meja tersedia · {{ $areaTables->sum('capacity') }} kursi)</p>
                                    <div class="grid grid-cols-3 gap-2 sm:grid-cols-5">
                                        @foreach ($areaTables as $tbl)
                                            @php $checked = in_array((int) $tbl->tables_id, $assignedTableIds, true); @endphp
                                            <label class="flex cursor-pointer flex-col items-center justify-center rounded-lg border border-slate-200 bg-slate-50/70 px-2 py-2 text-center transition hover:border-[#21265d] has-[:checked]:border-[#21265d] has-[:checked]:bg-[#eef2ff]">
                                                <input type="checkbox" name="table_ids[]" value="{{ $tbl->tables_id }}"
                                                       data-assign-table-cap="{{ (int) $tbl->capacity }}"
                                                       @checked($checked)
                                                       class="sr-only">
                                                <span class="text-xs font-bold text-[#21265d]">{{ $tbl->table_code }}</span>
                                                <span class="text-[10px] font-medium text-slate-500 tabular-nums">{{ $tbl->capacity }} org</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-3 flex flex-wrap items-center justify-end gap-2">
                            <button type="submit" id="manual-assign-submit" class="cashier-btn cashier-btn-outline cashier-btn-sm" style="min-height:36px;">
                                Simpan Meja Terpilih
                            </button>
                        </div>
                    @endif
                </form>
            </section>
            <script>
                (() => {
                    const form = document.getElementById('manual-assign-form');
                    const counter = document.getElementById('assign-capacity-counter');
                    if (!form || !counter) return;
                    const target = Number(counter.dataset.targetGuests || 0);
                    const boxes = Array.from(form.querySelectorAll('input[data-assign-table-cap]'));
                    const sync = () => {
                        const sum = boxes.reduce((acc, b) => acc + (b.checked ? Number(b.dataset.assignTableCap || 0) : 0), 0);
                        counter.textContent = @json(__('cashier.selected_seats')).replace(':sum', sum).replace(':target', target);
                        counter.className = sum >= target
                            ? 'rounded-md bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 tabular-nums'
                            : 'rounded-md bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800 tabular-nums';
                    };
                    boxes.forEach(b => b.addEventListener('change', sync));
                    sync();
                })();
            </script>
        @elseif (! $isNoTableEvent && ! $isClosed && ! $isCompleted && $reservation->tables->isNotEmpty())
            <section class="cashier-card cashier-card-pad" style="background:#f8fafc;">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="cashier-card-title" style="font-size:14px;">Tempat Duduk Terkunci (Pilihan Pelanggan)</h2>
                        <p class="cashier-card-sub mt-0.5">
                            Pelanggan memilih <strong>{{ $tableLabel }}</strong>. Kasir tidak dapat mengganti tempat duduk kecuali untuk permintaan rombongan yang melebihi kapasitas maksimal 1 meja tunggal ({{ $maxSingleTableCapacity ?? 0 }} kursi).
                        </p>
                    </div>
                    <span class="cashier-pill is-neutral">Terkunci</span>
                </div>
            </section>
        @endif

        <section class="cashier-card cashier-card-pad">
            <h2 class="cashier-card-title">Pesanan &amp; rincian pembayaran</h2>

            @if ($reservation->eventContent)
                <div class="mt-3 rounded-xl border border-indigo-200 bg-[#f5f7ff] p-3 text-xs">
                    <strong class="text-[#21265d]">{{ $reservation->eventContent->content_type === 'event' ? 'Event' : 'Promosi' }}: {{ $reservation->eventContent->title }}</strong>
                    <div class="mt-0.5 text-slate-500">
                        @if ((float) $reservation->eventContent->price_per_pax > 0)
                            {{ $rp($reservation->eventContent->price_per_pax) }}/pax × {{ $reservation->guest_count }} tamu = {{ $rp($eventTotal) }}
                        @else
                            Tanpa biaya per pax
                        @endif
                    </div>
                </div>
            @endif

            @if ($reservation->items->isNotEmpty())
                <ul class="mt-3 divide-y divide-[#e0e5f0] text-xs">
                    @foreach ($reservation->items as $item)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <span>{{ $item->quantity }} × {{ $item->item_name_snapshot }} <span style="color:var(--text-muted);">• {{ $rp($item->unit_price_snapshot) }}</span></span>
                            <strong>{{ $rp($item->line_total) }}</strong>
                        </li>
                    @endforeach
                </ul>
            @elseif (! $reservation->eventContent)
                <p class="cashier-card-sub mt-3">Belum ada menu atau event pada reservasi ini.</p>
            @endif

            <dl class="mt-3 space-y-2 border-t border-[#e0e5f0] pt-3 text-xs">
                <div class="flex justify-between gap-3"><dt style="color:var(--text-muted);">Menu</dt><dd>{{ $rp($menuTotal) }}</dd></div>
                @if ($eventTotal > 0)
                    <div class="flex justify-between gap-3"><dt style="color:var(--text-muted);">Event / paket</dt><dd>{{ $rp($eventTotal) }}</dd></div>
                @endif
                <div class="flex justify-between gap-3"><dt style="color:var(--text-muted);">Subtotal</dt><dd>{{ $rp($reservation->subtotal) }}</dd></div>
                <div class="flex justify-between gap-3"><dt style="color:var(--text-muted);">Biaya layanan ({{ rtrim(rtrim(number_format((float) $reservation->service_rate_percent, 2, ',', ''), '0'), ',') }}%)</dt><dd>{{ $rp($reservation->service_amount) }}</dd></div>
                <div class="flex justify-between gap-3"><dt style="color:var(--text-muted);">Pajak ({{ rtrim(rtrim(number_format((float) $reservation->tax_rate_percent, 2, ',', ''), '0'), ',') }}%)</dt><dd>{{ $rp($reservation->tax_amount) }}</dd></div>
                <div class="flex justify-between gap-3 border-t border-[#e0e5f0] pt-2.5 text-sm font-bold text-[#21265d]"><dt>Total tagihan</dt><dd>{{ $rp($reservation->grand_total) }}</dd></div>
            </dl>

            <div class="mt-3 border-t border-[#e0e5f0] pt-3 text-xs">
                <span style="color:var(--text-muted);">Diverifikasi Finance:</span>
                <strong>{{ $payment?->verifiedBy?->name ?? '—' }}</strong>
                @if ($payment?->verified_at)
                    <span style="color:var(--text-muted);">({{ $payment->verified_at->locale(app()->getLocale())->translatedFormat('d M Y H.i') }})</span>
                @endif
            </div>
        </section>
    </div>

    {{-- Kolom Kanan: Verifikasi QR & Catat Kloter Kedatangan + Riwayat Kloter --}}
    <div class="cashier-side-stack min-w-0">
        <section id="checkin-card" class="cashier-card cashier-card-pad">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="cashier-card-title">Catat kedatangan tamu</h2>
                    <p class="cashier-card-sub mt-0.5">
                        @if ($remaining > 0 && ! $isClosed && ! $isCompleted)
                            Kedatangan bertahap per kloter via verifikasi QR
                        @else
                            {{ $arrivedCount }} dari {{ $reservation->guest_count }} tamu hadir
                        @endif
                    </p>
                </div>
                <span class="cashier-pill {{ $arrivedCount >= $reservation->guest_count && $reservation->guest_count > 0 ? 'is-green' : ($arrivedCount > 0 ? 'is-amber' : 'is-navy') }}">
                    {{ $arrivedCount }} / {{ $reservation->guest_count }} hadir
                </span>
            </div>

            {{-- 3 Kartu Ringkasan Kuota --}}
            <div class="mt-3.5 grid grid-cols-3 gap-2">
                <div class="rounded-xl border border-[#e0e5f0] bg-[#f8fafc] px-2.5 py-2 text-center">
                    <p class="text-[10.5px] font-medium text-[#6e7a8f]">Kuota Reservasi</p>
                    <p class="mt-0.5 text-sm font-bold text-[#14123f] tabular-nums">{{ $reservation->guest_count }} org</p>
                </div>
                <div class="rounded-xl border border-[#e0e5f0] bg-[#f8fafc] px-2.5 py-2 text-center">
                    <p class="text-[10.5px] font-medium text-[#6e7a8f]">Sudah Masuk</p>
                    <p class="mt-0.5 text-sm font-bold text-[#147a4f] tabular-nums">{{ $arrivedCount }} org</p>
                    <p class="text-[10px] text-slate-400 tabular-nums">{{ $batchCount }} kloter</p>
                </div>
                <div class="rounded-xl border border-[#e0e5f0] {{ $remaining > 0 ? 'bg-[#eef2ff]/60' : 'bg-[#e3f5eb]/60' }} px-2.5 py-2 text-center">
                    <p class="text-[10.5px] font-medium text-[#6e7a8f]">Sisa Kuota</p>
                    <p class="mt-0.5 text-sm font-bold {{ $remaining > 0 ? 'text-[#21265d]' : 'text-[#147a4f]' }} tabular-nums">{{ $remaining }} org</p>
                </div>
            </div>

            <div class="cashier-progress-track mt-3" style="height:8px;">
                <div class="cashier-progress-bar" style="width:{{ $pct }}%;"></div>
            </div>

            {{-- Info Meja Tujuan --}}
            <div class="mt-3 rounded-xl border px-3 py-2 text-xs {{ $needsTableAssignment ? 'border-amber-200 bg-[#fffdf7] text-[#9e5c14]' : 'border-slate-200 bg-slate-50 text-[#212b3b]' }}">
                <span class="font-semibold">Arahkan tamu ke:</span>
                <span class="font-bold">{{ $tableLabel }}</span>
                @if ($needsTableAssignment)
                    <a href="#cashier-table-assign-card" class="ml-1 font-semibold underline">Tetapkan meja di panel kiri ↓</a>
                @endif
            </div>

            {{-- Panduan Singkat Kehadiran Bertahap --}}
            <details class="mt-3 rounded-xl border border-[#e0e5f0] bg-[#f8fafc] p-3 text-xs" @if($batchCount === 0 && ! $qrVerifiedForBatch) open @endif>
                <summary class="cursor-pointer text-[11px] font-semibold uppercase tracking-wide text-[#6e7a8f]">
                    Alur kehadiran bertahap (scan QR tiap kloter)
                </summary>
                <ol class="mt-2 space-y-1.5 text-[11.5px] text-slate-600 list-decimal pl-4">
                    <li>Pindai QR setiap kloter tamu yang tiba (termasuk rekan yang datang lebih dulu atau menyusul).</li>
                    <li>Masukkan <strong>hanya jumlah orang yang datang pada kloter ini</strong> (bukan total keseluruhan).</li>
                    <li>Arahkan rombongan ke meja reservasi yang tertera.</li>
                    <li>Jika kuota penuh (<strong>{{ $reservation->guest_count }}/{{ $reservation->guest_count }}</strong>), QR otomatis menolak tamu tambahan &amp; arahkan ke pemesanan biasa.</li>
                </ol>
            </details>

            {{-- Area Aksi Check-in per State --}}
            @if ($canCheckIn && ! $qrVerifiedForBatch)
                <div id="checkin-qr-gate" class="mt-4 rounded-xl border border-indigo-200 bg-[#f5f7ff] p-4">
                    <span class="cashier-pill is-navy">Kloter ke-{{ $nextBatchNumber }} · Wajib Scan QR</span>
                    <p class="mt-2 text-xs leading-relaxed text-[#212b3b]">
                        @if ($arrivedCount === 0)
                            Untuk mulai mencatat kloter pertama, pindai QR reservasi dari tamu atau rekan yang tiba lebih dulu.
                        @else
                            Sudah <strong>{{ $arrivedCount }}</strong> dari {{ $reservation->guest_count }} orang masuk. Rekan yang baru datang menyusul wajib memindai QR reservasi ini lagi untuk memastikan mereka bagian dari rombongan yang sama.
                        @endif
                    </p>
                    <button type="button"
                            data-open-qr-scanner
                            data-verify-reservation-id="{{ $reservation->reservations_id }}"
                            data-verify-reservation-label="{{ $reservation->customer_name }} ({{ $reservation->reservation_code }} · Sisa {{ $remaining }}/{{ $reservation->guest_count }} org)"
                            class="cashier-btn cashier-btn-primary cashier-btn-lg mt-3"
                            style="width:100%;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3z"/><path d="M17 17h4v4h-4z"/><path d="M21 14v.01"/><path d="M14 21v.01"/>
                        </svg>
                        <span>Pindai QR Rombongan ke-{{ $nextBatchNumber }}</span>
                    </button>
                </div>
            @elseif ($canCheckIn && $qrVerifiedForBatch)
                <form id="batch-checkin-form"
                      method="POST"
                      action="{{ route('cashier.checkin.record', $reservation) }}"
                      data-arrived-so-far="{{ $arrivedCount }}"
                      data-total-quota="{{ (int) $reservation->guest_count }}"
                      data-remaining-quota="{{ $remaining }}"
                      class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
                    @csrf
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="cashier-pill is-green">✓ QR Terverifikasi · Siap Catat Kloter ke-{{ $nextBatchNumber }}</span>
                    </div>

                    <label for="checkin-guest-input" class="mt-3 block text-xs font-semibold text-[#212b3b]">
                        Jumlah orang yang datang bersama kloter ini (sisa kuota {{ $remaining }} org)
                    </label>

                    <div class="cashier-quick-picks mt-2">
                        <button type="button" data-checkin-qty="1" class="cashier-quick-chip">+1 org</button>
                        @foreach ([2, 3, 5, 10] as $chipQty)
                            @if ($chipQty < $remaining)
                                <button type="button" data-checkin-qty="{{ $chipQty }}" class="cashier-quick-chip">+{{ $chipQty }} org</button>
                            @endif
                        @endforeach
                        <button type="button" data-checkin-qty="{{ $remaining }}" class="cashier-quick-chip">Semua sisa ({{ $remaining }} org)</button>
                    </div>

                    <div class="mt-2.5 flex flex-wrap items-center gap-2" data-stepper>
                        <button type="button" data-step-dec aria-label="{{ __('cashier.decrease') }}" class="cashier-step-btn is-minus" style="width:42px;height:40px;">−</button>
                        <input id="checkin-guest-input"
                               type="number"
                               name="guest_count_arrived"
                               min="1"
                               max="{{ $remaining }}"
                               value="{{ $initialBatchInput }}"
                               inputmode="numeric"
                               aria-describedby="checkin-live-calc checkin-overflow-alert"
                               required
                               class="cashier-input cashier-step-input"
                               style="min-height:40px !important;background:#fff;">
                        <button type="button" data-step-inc aria-label="{{ __('cashier.increase') }}" class="cashier-step-btn is-plus" style="width:42px;height:40px;">+</button>
                    </div>

                    <p id="checkin-live-calc" role="status" aria-live="polite" class="mt-2.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[11.5px] text-slate-600 tabular-nums">
                        Sudah masuk: <strong>{{ $arrivedCount }}</strong> org
                        + Datang sekarang: <strong data-calc-now>{{ $initialBatchInput }}</strong> org
                        = Total <strong data-calc-total>{{ min((int) $reservation->guest_count, $arrivedCount + $initialBatchInput) }}</strong>/{{ $reservation->guest_count }} org
                        (Sisa kuota: <strong data-calc-rem>{{ max(0, $remaining - $initialBatchInput) }}</strong> org)
                    </p>

                    <div id="checkin-overflow-alert" role="alert" hidden class="mt-2.5 rounded-xl border border-red-200 bg-[#fff0ef] p-3 text-xs text-[#ab3333]">
                        <p class="font-semibold" data-overflow-msg>
                            Sisa kuota reservasi tinggal {{ $remaining }} orang.
                        </p>
                        @if ($reservation->outlet?->code)
                            <a href="{{ route('reservasi.outlet', ['outlet' => $reservation->outlet->code]) }}"
                               target="_blank" rel="noopener"
                               class="mt-1.5 inline-block font-bold underline">
                                Arahkan kelebihan tamu ke Pemesanan Biasa ({{ $reservation->outlet->name }}) ↗
                            </a>
                        @endif
                    </div>

                    <label for="checkin-notes-input" class="mt-3 block text-[11px] font-medium text-[#6e7a8f]">
                        Catatan kloter (opsional)
                    </label>
                    <input id="checkin-notes-input"
                           type="text"
                           name="notes"
                           value="{{ old('notes') }}"
                           maxlength="255"
                           placeholder="{{ __('cashier.guest_arrival_note_placeholder') }}"
                           class="cashier-input mt-1"
                           style="background:#fff;">

                    <button type="submit" class="cashier-btn cashier-btn-primary mt-3" style="width:100%;min-height:42px;">
                        Simpan Kloter ke-{{ $nextBatchNumber }} &amp; Arahkan ke Meja
                    </button>
                </form>
            @elseif ($reservation->reservation_status === 'cancelled')
                <div class="mt-4 rounded-xl border border-red-200 bg-[#fff0ef] px-3.5 py-2.5 text-xs font-medium text-[#ab3333]">
                    Reservasi ini sudah dibatalkan. Pencatatan check-in ditutup.
                </div>
            @elseif ($reservation->reservation_status === 'no_show')
                <div class="mt-4 rounded-xl border border-red-200 bg-[#fff0ef] px-3.5 py-2.5 text-xs font-medium text-[#ab3333]">
                    Reservasi ditandai tidak hadir (No-show).
                </div>
            @elseif ($isCompleted)
                <div class="mt-4 rounded-xl border border-emerald-200 bg-[#e3f5eb] px-3.5 py-2.5 text-xs font-medium text-[#147a4f]">
                    Kunjungan selesai ({{ $arrivedCount }}/{{ $reservation->guest_count }} tamu tercatat hadir).
                </div>
                <div class="mt-3 rounded-xl border border-slate-200 bg-[#f8fafc] p-3.5 text-xs">
                    <p class="font-semibold text-[#212b3b]">Ada tamu tambahan di luar reservasi ini?</p>
                    <p class="mt-1 text-slate-600">Tersedia {{ $walkInFreeTableCount }} meja reguler kosong ({{ $walkInFreeSeatCount }} kursi).</p>
                    @if ($reservation->outlet?->code)
                        <a href="{{ route('reservasi.outlet', ['outlet' => $reservation->outlet->code]) }}"
                           target="_blank" rel="noopener"
                           class="cashier-btn cashier-btn-outline cashier-btn-sm mt-2.5" style="width:100%;">
                            Arahkan ke Pemesanan Biasa ↗
                        </a>
                    @endif
                </div>
            @elseif ($isCheckedIn || ($arrivedCount >= (int) $reservation->guest_count && (int) $reservation->guest_count > 0))
                <div class="mt-4 rounded-xl border border-emerald-200 bg-[#e3f5eb] px-3.5 py-3 text-xs font-medium text-[#147a4f]">
                    Kuota Reservasi Penuh ({{ $arrivedCount }}/{{ $reservation->guest_count }} tamu sudah hadir) · Scan QR tambahan otomatis akan ditolak.
                </div>
                <div class="mt-3 rounded-xl border border-slate-200 bg-[#f8fafc] p-3.5 text-xs">
                    <p class="font-semibold text-[#212b3b]">Ada rekan/tamu tambahan di luar kuota {{ $reservation->guest_count }} orang?</p>
                    <p class="mt-1 text-slate-600">
                        Tamu di luar jumlah reservasi tidak dapat digabung via QR ini.
                        Tersedia <strong class="tabular-nums">{{ $walkInFreeTableCount }} meja reguler</strong> ({{ $walkInFreeSeatCount }} kursi).
                    </p>
                    @if ($reservation->outlet?->code)
                        <a href="{{ route('reservasi.outlet', ['outlet' => $reservation->outlet->code]) }}"
                           target="_blank" rel="noopener"
                           class="cashier-btn cashier-btn-outline cashier-btn-sm mt-2.5" style="width:100%;">
                            Arahkan ke Pemesanan Biasa ↗
                        </a>
                    @endif
                </div>
            @elseif (! $isPaid)
                <div class="mt-4 rounded-xl border border-amber-200 bg-[#fff2db] px-3.5 py-2.5 text-xs font-medium text-[#9e5c14]">
                    Pembayaran belum diverifikasi Lunas oleh Finance. Check-in otomatis terbuka setelah pembayaran disetujui.
                </div>
            @endif

            @if (in_array($reservation->reservation_status, ['checked_in', 'partially_arrived'], true) && $arrivedCount > 0)
                <form method="POST" action="{{ route('cashier.checkin.complete', $reservation) }}" class="mt-3"
                      onsubmit="return confirm(@json(__('portal.checkout_confirm'))) ">
                    @csrf
                    <button type="submit" class="cashier-btn cashier-btn-primary" style="width:100%;">
                        {{ __('portal.checkout_label') }}
                    </button>
                </form>
            @endif

            @if ($reservation->reservation_status === 'confirmed')
                <form method="POST" action="{{ route('cashier.checkin.no-show', $reservation) }}" class="mt-2.5"
                      onsubmit="return confirm(@json(__('cashier.no_show_confirm', ['code' => $reservation->reservation_code])))">
                    @csrf
                    <button type="submit" class="cashier-btn cashier-btn-outline" style="width:100%;color:var(--red-ink);border-color:#fecaca;">
                        Tandai No-show
                    </button>
                </form>
            @endif

            {{-- Riwayat Kloter Kedatangan Kronologis --}}
            <div class="mt-4 border-t border-[#e0e5f0] pt-3.5">
                <div class="flex items-center justify-between gap-2">
                    <p class="cashier-eyebrow" style="margin:0;">Riwayat Kloter Kedatangan</p>
                    <span class="text-[11px] font-semibold text-slate-500 tabular-nums">{{ $batchCount }} kloter</span>
                </div>
                @if ($checkInsChronological->isNotEmpty())
                    <ol class="mt-2.5 space-y-2 text-xs">
                        @foreach ($checkInsChronological as $idx => $ci)
                            <li class="rounded-lg border border-slate-100 bg-[#f8fafc] px-3 py-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#21265d]">Kloter #{{ $idx + 1 }} • +{{ $ci->guest_count_arrived }} org</span>
                                    <span class="text-[11px] font-medium text-slate-500 tabular-nums">{{ $ci->checked_in_at?->format('H.i') ?? '—' }} WIB</span>
                                </div>
                                <div class="mt-0.5 flex flex-wrap items-center justify-between gap-1 text-[11px] text-slate-600">
                                    <span>Akumulasi: <strong>{{ $ci->cumulative_guest_count }}/{{ $reservation->guest_count }}</strong></span>
                                    <span translate="no">Kasir: {{ $ci->checkedInBy?->name ?? 'Kasir' }}</span>
                                </div>
                                @if ($ci->notes)
                                    <p class="mt-1 text-[11px] italic text-slate-500">"{{ $ci->notes }}"</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="mt-2 text-xs text-slate-400">Belum ada kloter kedatangan tercatat.</p>
                @endif
            </div>

            @if (! in_array($reservation->reservation_status, ['cancelled', 'completed', 'no_show'], true))
                <div class="mt-4 border-t border-[#e0e5f0] pt-3">
                    <a href="{{ route('cashier.cancellations.index', array_filter(['reservation' => $reservation->reservations_id, 'outlet' => $outletId])) }}"
                       style="font-size:12px;font-weight:600;color:var(--brand-navy);text-decoration:none;">
                        Tamu batal hadir? Ajukan pembatalan ke Manager →
                    </a>
                </div>
            @endif
        </section>

        <section class="cashier-card cashier-card-pad" style="padding:14px 18px;">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div style="width:38px;height:38px;border-radius:10px;background:var(--brand-soft);color:var(--brand-navy);display:grid;place-items:center;flex-shrink:0;">
                        @include('partials.backend-icon', ['name' => 'qr', 'class' => 'size-[18px]'])
                    </div>
                    <div class="min-w-0">
                        <h2 class="cashier-card-title" style="font-size:14.5px;">Pindai QR reservasi lain</h2>
                        <p class="cashier-card-sub" style="margin-top:1px;">Buka langsung detail tamu berikutnya.</p>
                    </div>
                </div>
                <button type="button" data-open-qr-scanner class="cashier-btn cashier-btn-soft cashier-btn-sm shrink-0">
                    Pindai
                </button>
            </div>
        </section>
    </div>
</div>
@endsection
