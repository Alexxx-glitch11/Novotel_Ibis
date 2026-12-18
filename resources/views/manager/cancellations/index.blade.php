@extends('layouts.manager')

@section('title', __('manager.cancel_title'))

@section('content')
    @php
        $tz = config('reservation.timezone', 'Asia/Jakarta');
        $statusTabs = [
            'pending' => [
                'label' => 'Menunggu',
                'count' => $statusCounts['pending'] ?? 0,
                'activeBadge' => 'bg-amber-100 text-amber-800',
                'idleBadge' => ($statusCounts['pending'] ?? 0) > 0 ? 'bg-amber-100/90 text-amber-800' : 'bg-slate-200/80 text-slate-600',
            ],
            'approved' => [
                'label' => 'Disetujui',
                'count' => $statusCounts['approved'] ?? 0,
                'activeBadge' => 'bg-emerald-100 text-emerald-800',
                'idleBadge' => 'bg-slate-200/80 text-slate-600',
            ],
            'rejected' => [
                'label' => 'Ditolak',
                'count' => $statusCounts['rejected'] ?? 0,
                'activeBadge' => 'bg-rose-100 text-rose-800',
                'idleBadge' => 'bg-slate-200/80 text-slate-600',
            ],
            'all' => [
                'label' => 'Semua',
                'count' => $statusCounts['all'] ?? 0,
                'activeBadge' => 'bg-indigo-100 text-[#21265d]',
                'idleBadge' => 'bg-slate-200/80 text-slate-600',
            ],
        ];
        $baseQuery = array_filter([
            'outlet' => $selectedOutletId > 0 ? $selectedOutletId : null,
            'q' => $searchQuery !== '' ? $searchQuery : null,
        ]);
        $hasActiveFilter = $selectedOutletId > 0 || $searchQuery !== '';

        $statusPillMap = [
            'pending' => ['label' => __('manager.cancel_status_pending'), 'short' => 'Menunggu', 'cls' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200/80'],
            'approved' => ['label' => __('manager.cancel_status_approved'), 'short' => 'Disetujui', 'cls' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/80'],
            'rejected' => ['label' => __('manager.cancel_status_rejected'), 'short' => 'Ditolak', 'cls' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200/80'],
        ];
        $listHeading = match ($statusFilter) {
            'approved' => 'Pembatalan Disetujui',
            'rejected' => 'Permintaan Ditolak',
            'all' => 'Semua Permintaan',
            default => __('manager.cancel_waiting_title'),
        };
    @endphp

    <div class="w-full space-y-4">
        {{-- Header Halaman --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-2xl font-bold tracking-tight text-[#14123f] md:text-[26px]">{{ __('manager.cancel_title') }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">{{ __('manager.cancel_queue_subtitle') }}</p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <span class="inline-flex items-center gap-2 rounded-xl border {{ $pendingCount > 0 ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-emerald-200 bg-emerald-50 text-emerald-800' }} px-3.5 py-2 text-xs font-semibold">
                    <span class="size-2 rounded-full {{ $pendingCount > 0 ? 'bg-amber-500' : 'bg-emerald-500' }}"></span>
                    {{ $pendingCount > 0 ? $pendingCount . ' menunggu keputusan' : 'Semua antrean selesai' }}
                </span>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">{{ $errors->first() }}</div>
        @endif

        {{-- Bar Tab Status + Pencarian & Filter Outlet Terpadu --}}
        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-2xs xl:flex-row xl:items-center xl:justify-between">
            <div class="flex flex-wrap items-center gap-1 rounded-xl bg-slate-100 p-1" role="tablist" aria-label="Filter status pembatalan">
                @foreach ($statusTabs as $tabKey => $tab)
                    @php $isTabActive = $statusFilter === $tabKey; @endphp
                    <a href="{{ route('manager.cancellations.index', array_merge($baseQuery, ['status' => $tabKey])) }}"
                       role="tab" aria-selected="{{ $isTabActive ? 'true' : 'false' }}"
                       class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition sm:text-sm {{ $isTabActive ? 'bg-white text-[#14123f] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        <span>{{ $tab['label'] }}</span>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $isTabActive ? $tab['activeBadge'] : $tab['idleBadge'] }}">{{ $tab['count'] }}</span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('manager.cancellations.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <div class="relative min-w-[200px] flex-1 sm:w-60 sm:flex-none">
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="8" /><path d="m21 21-4.35-4.35" />
                    </svg>
                    <input type="search" name="q" value="{{ $searchQuery }}"
                           placeholder="Cari tamu atau kode..."
                           aria-label="Cari nama tamu atau kode reservasi"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50 py-1.5 pr-3 pl-8 text-xs text-slate-800 placeholder:text-slate-400 focus:border-[#21265d] focus:bg-white focus:outline-none">
                </div>

                @if ($outlets->count() > 1)
                    <select name="outlet" aria-label="Filter outlet" onchange="this.form.submit()"
                            class="min-h-8 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 focus:border-[#21265d] focus:outline-none">
                        <option value="0">Semua outlet</option>
                        @foreach ($outlets as $outlet)
                            <option value="{{ $outlet->outlets_id }}" @selected($selectedOutletId === (int) $outlet->outlets_id)>{{ $outlet->name }}</option>
                        @endforeach
                    </select>
                @endif

                <button type="submit"
                        class="rounded-lg bg-[#21265d] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#14123f]">
                    Cari
                </button>
                @if ($hasActiveFilter)
                    <a href="{{ route('manager.cancellations.index', ['status' => $statusFilter]) }}"
                       class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Workspace 2 Kolom Seimbang: Kiri (5 kol) Antrean, Kanan (7 kol) Detail & Keputusan --}}
        <div class="grid items-start gap-5 lg:grid-cols-12">
            {{-- ===== KIRI: Daftar Permintaan ===== --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs sm:p-5 lg:col-span-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-[#14123f]">{{ $listHeading }}</h2>
                        <p class="text-xs text-slate-500">Pilih permintaan untuk meninjau detail &amp; mengambil keputusan.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 tabular-nums">
                        {{ $cancellations->count() }} data
                    </span>
                </div>

                <div class="mt-3.5 max-h-[640px] space-y-2 overflow-y-auto pr-0.5">
                    @forelse ($cancellations as $item)
                        @php
                            $active = $selectedRequest && $selectedRequest->cancellation_requests_id === $item->cancellation_requests_id;
                            $r = $item->reservation;
                            $pill = $statusPillMap[$item->status] ?? $statusPillMap['pending'];
                            $sourceLabel = strtolower((string) $item->requested_by) === 'cashier' ? 'Kasir' : 'Pelanggan';
                            $submittedAt = $item->created_at?->copy()->setTimezone($tz)->locale(app()->getLocale())->translatedFormat('d M, H:i');
                            $timeLabel = $r?->start_time ? substr($r->start_time, 0, 5) : '—';
                        @endphp
                        <a href="{{ route('manager.cancellations.index', array_merge($baseQuery, ['status' => $statusFilter, 'selected' => $item->cancellation_requests_id])) }}"
                           class="block rounded-xl border p-3.5 transition {{ $active ? 'border-[#21265d]/40 bg-indigo-50/45 ring-1 ring-[#21265d]/15' : 'border-slate-200/80 bg-white hover:border-slate-300 hover:bg-slate-50/70' }}">
                            <div class="flex items-start justify-between gap-2">
                                <p class="truncate text-sm font-bold text-[#14123f]">{{ $r?->customer_name ?? 'Tamu' }}</p>
                                <span class="shrink-0 text-[11px] font-medium text-slate-400 tabular-nums">{{ $submittedAt }}</span>
                            </div>

                            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-700">{{ $r?->reservation_code }}</span>
                                <span>·</span>
                                <span class="truncate">{{ $r?->outlet?->name }}</span>
                                <span>·</span>
                                <span class="tabular-nums">{{ $timeLabel }} WIB</span>
                            </div>

                            <div class="mt-2.5 flex items-center justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-1.5">
                                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $pill['cls'] }}">
                                        {{ $pill['short'] }}
                                    </span>
                                    <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                        via {{ $sourceLabel }}
                                    </span>
                                </div>
                                <span class="truncate text-[11px] text-slate-500">{{ \Illuminate\Support\Str::limit($item->reason, 30) }}</span>
                            </div>
                        </a>
                    @empty
                        <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 px-6 py-14 text-center">
                            <span class="grid size-10 place-items-center rounded-full bg-slate-100 text-slate-400">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                            <p class="mt-3 text-sm font-semibold text-slate-700">Tidak ada permintaan di kategori ini</p>
                            <p class="mt-1 max-w-xs text-xs text-slate-400">
                                {{ $statusFilter === 'pending' ? 'Semua permintaan pembatalan sudah diproses.' : 'Belum ada riwayat permintaan yang sesuai dengan filter saat ini.' }}
                            </p>
                            @if ($statusFilter !== 'all' && ($statusCounts['all'] ?? 0) > 0)
                                <a href="{{ route('manager.cancellations.index', array_merge($baseQuery, ['status' => 'all'])) }}"
                                   class="mt-3 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#21265d] hover:bg-slate-50">
                                    Lihat semua riwayat ({{ $statusCounts['all'] }})
                                </a>
                            @endif
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- ===== KANAN: Detail Permintaan & Keputusan ===== --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6 lg:col-span-7">
                @if (! $selectedRequest)
                    <div class="flex min-h-[380px] flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 px-6 py-16 text-center">
                        <p class="text-sm font-semibold text-slate-600">{{ __('manager.cancel_select_prompt') }}</p>
                        <p class="mt-1 max-w-sm text-xs text-slate-400">Detail tamu, status pembayaran, alasan pembatalan, dan tombol keputusan akan tampil di panel ini.</p>
                    </div>
                @else
                    @php
                        $r = $selectedRequest->reservation;
                        $tables = $r?->tables ?? collect();
                        $pay = $r?->latestPayment;
                        $isPaid = $pay?->payment_status === 'paid';
                        $pill = $statusPillMap[$selectedRequest->status] ?? $statusPillMap['pending'];
                        $paymentMeta = match ($pay?->payment_status) {
                            'paid' => ['label' => __('manager.pay_status_paid'), 'cls' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70'],
                            'pending_verification' => ['label' => __('manager.pay_status_pending_verification'), 'cls' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200/70'],
                            'rejected' => ['label' => __('manager.pay_status_rejected'), 'cls' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200/70'],
                            default => ['label' => __('manager.pay_status_unpaid'), 'cls' => 'bg-slate-100 text-slate-600'],
                        };
                        $tableSummary = $tables->isNotEmpty()
                            ? $tables->pluck('table_code')->join(', ') . ($tables->first()?->area?->name ? ' (' . $tables->first()->area->name . ')' : '')
                            : 'Tanpa meja khusus';
                        $sourceLabel = strtolower((string) $selectedRequest->requested_by) === 'cashier' ? 'Kasir Outlet' : 'Pelanggan (Mandiri)';
                        $submittedFull = $selectedRequest->created_at?->copy()->setTimezone($tz)->locale(app()->getLocale())->translatedFormat('d M Y, H:i') . ' WIB';
                        $reviewedFull = $selectedRequest->reviewed_at?->copy()->setTimezone($tz)->locale(app()->getLocale())->translatedFormat('d M Y, H:i') . ' WIB';
                        $visitDate = $r?->reservation_date?->locale(app()->getLocale())->translatedFormat('l, d M Y') ?? '—';
                        $visitTime = $r?->start_time ? substr($r->start_time, 0, 5) . ' WIB' : '—';
                    @endphp

                    {{-- Header Detail --}}
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold text-[#14123f]">{{ $r?->customer_name ?? 'Tamu' }}</h2>
                                <span class="rounded-full px-3 py-0.5 text-xs font-semibold {{ $pill['cls'] }}">{{ $pill['label'] }}</span>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <span class="rounded bg-slate-100 px-2 py-0.5 font-mono font-semibold text-slate-700">{{ $r?->reservation_code }}</span>
                                <span>·</span>
                                <span>Diajukan {{ $submittedFull }}</span>
                            </div>
                        </div>

                        @if ($r)
                            <a href="{{ route('manager.reservations.show', $r) }}"
                               class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#21265d] transition hover:bg-indigo-50">
                                Lihat Reservasi ↗
                            </a>
                        @endif
                    </div>

                    {{-- Ringkasan Konteks Reservasi (Grid 2 Kolom Ringkas) --}}
                    <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl bg-slate-50/80 p-3.5 ring-1 ring-slate-200/70">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ __('manager.cancel_outlet_table_label') }}</dt>
                            <dd class="mt-1 text-sm font-semibold text-[#14123f]">{{ $r?->outlet?->name ?? '—' }}</dd>
                            <dd class="mt-0.5 text-xs text-slate-500">Meja: {{ $tableSummary }}</dd>
                        </div>

                        <div class="rounded-xl bg-slate-50/80 p-3.5 ring-1 ring-slate-200/70">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ __('manager.cancel_schedule_label') }}</dt>
                            <dd class="mt-1 text-sm font-semibold text-[#14123f]">{{ $visitDate }}</dd>
                            <dd class="mt-0.5 text-xs text-slate-500">{{ $visitTime }} · {{ (int) ($r?->guest_count ?? 0) }} tamu</dd>
                        </div>

                        <div class="rounded-xl bg-slate-50/80 p-3.5 ring-1 ring-slate-200/70">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ __('manager.cancel_payment_label') }}</dt>
                            <dd class="mt-1 flex flex-wrap items-center gap-2">
                                <span class="text-sm font-bold text-[#14123f] tabular-nums">Rp{{ number_format((float) ($r?->grand_total ?? 0), 0, ',', '.') }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $paymentMeta['cls'] }}">{{ $paymentMeta['label'] }}</span>
                            </dd>
                        </div>

                        <div class="rounded-xl bg-slate-50/80 p-3.5 ring-1 ring-slate-200/70">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Sumber &amp; Kontak Tamu</dt>
                            <dd class="mt-1 text-sm font-semibold text-[#14123f]">{{ $sourceLabel }}</dd>
                            <dd class="mt-0.5 truncate text-xs text-slate-500">{{ $r?->customer_phone ?: '—' }} @if($r?->customer_email) · {{ $r->customer_email }} @endif</dd>
                        </div>
                    </dl>

                    @if (filled($r?->notes))
                        <div class="mt-3 rounded-xl border border-slate-200/80 bg-white px-3.5 py-2.5 text-xs text-slate-600">
                            <span class="font-semibold text-slate-700">{{ __('manager.cancel_customer_note_label') }}:</span>
                            {{ $r->notes }}
                        </div>
                    @endif

                    {{-- Alasan Pembatalan --}}
                    <div class="mt-4 rounded-xl border border-indigo-200/70 bg-indigo-50/35 p-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-[#21265d]">{{ __('manager.cancel_reason_label') }}</p>
                        <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $selectedRequest->reason }}</p>
                    </div>

                    @if ($isPaid && $selectedRequest->status === 'pending')
                        <div class="mt-4 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50/90 px-4 py-3 text-xs font-medium text-amber-900">
                            <svg class="mt-0.5 size-4 shrink-0 text-amber-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 6a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 6zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                            </svg>
                            <span>{{ __('manager.paid_cancel_no_refund') }}</span>
                        </div>
                    @endif

                    {{-- Panel Keputusan --}}
                    @if ($selectedRequest->status === 'pending')
                        <form method="POST" id="decision-form" action="{{ route('manager.cancellations.approve', $selectedRequest) }}" class="mt-5 border-t border-slate-100 pt-5">
                            @csrf
                            @if ($selectedOutletId > 0)
                                <input type="hidden" name="outlet" value="{{ $selectedOutletId }}">
                            @endif

                            <div class="flex items-center justify-between gap-2">
                                <label for="decision-note" class="text-sm font-bold text-[#14123f]">{{ __('manager.cancel_decision_note_required') }}</label>
                                <span class="text-[11px] text-slate-400">Wajib diisi bila menolak</span>
                            </div>
                            <textarea id="decision-note" name="decision_note" rows="3" maxlength="1000"
                                      placeholder="{{ __('manager.cancel_decision_note_placeholder') }}"
                                      class="mt-2 block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#21265d] focus:ring-2 focus:ring-[#21265d]/15 focus:outline-none">{{ old('decision_note') }}</textarea>
                            <p id="decision-note-error" class="mt-1.5 hidden text-xs font-semibold text-rose-600">
                                Mohon isi catatan keputusan terlebih dahulu sebelum menolak permintaan pembatalan.
                            </p>

                            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                <button type="submit"
                                        formaction="{{ route('manager.cancellations.reject', $selectedRequest) }}"
                                        onclick="return confirmReject()"
                                        class="flex flex-col items-center justify-center rounded-xl border border-rose-200 bg-rose-50/70 px-4 py-3 text-center transition hover:bg-rose-100/80">
                                    <span class="text-sm font-bold text-rose-700">Tolak Permintaan</span>
                                    <span class="mt-0.5 text-[11px] font-medium text-rose-600/80">Reservasi tetap aktif seperti semula</span>
                                </button>
                                <button type="submit"
                                        onclick="return confirm('Setujui pembatalan ini? Reservasi akan dibatalkan, meja dilepas, dan QR tiket dinonaktifkan.')"
                                        class="flex flex-col items-center justify-center rounded-xl bg-[#21265d] px-4 py-3 text-center text-white shadow-xs transition hover:bg-[#14123f]">
                                    <span class="text-sm font-bold">Setujui Pembatalan</span>
                                    <span class="mt-0.5 text-[11px] font-medium text-indigo-100/90">Batalkan reservasi &amp; lepas meja otomatis</span>
                                </button>
                            </div>
                        </form>
                    @else
                        @php $isApproved = $selectedRequest->status === 'approved'; @endphp
                        <div class="mt-5 rounded-xl border {{ $isApproved ? 'border-emerald-200 bg-emerald-50/70 text-emerald-900' : 'border-rose-200 bg-rose-50/70 text-rose-900' }} p-4 text-xs">
                            <p class="font-bold">
                                {{ $isApproved ? 'Pembatalan Disetujui' : 'Permintaan Ditolak' }}
                            </p>
                            <p class="mt-1 opacity-90">
                                {{ __('manager.cancel_decided_by') }} <strong>{{ $selectedRequest->reviewedBy?->name ?? __('portal.manager_role') }}</strong>
                                pada {{ $reviewedFull }}.
                            </p>
                            @if ($selectedRequest->decision_note)
                                <div class="mt-2.5 rounded-lg bg-white/80 px-3 py-2 text-xs text-slate-700 ring-1 {{ $isApproved ? 'ring-emerald-200/70' : 'ring-rose-200/70' }}">
                                    <span class="font-semibold text-slate-500">Catatan keputusan:</span>
                                    "{{ $selectedRequest->decision_note }}"
                                </div>
                            @endif
                        </div>
                    @endif
                @endif
            </section>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function confirmReject() {
        const note = document.getElementById('decision-note');
        const err = document.getElementById('decision-note-error');
        if (!note.value.trim()) {
            if (err) err.classList.remove('hidden');
            note.classList.add('border-rose-400', 'ring-2', 'ring-rose-200');
            note.focus();
            return false;
        }
        if (err) err.classList.add('hidden');
        note.classList.remove('border-rose-400', 'ring-2', 'ring-rose-200');
        return confirm('Tolak permintaan pembatalan ini? Reservasi tetap aktif.');
    }

    document.getElementById('decision-note')?.addEventListener('input', function () {
        if (this.value.trim()) {
            document.getElementById('decision-note-error')?.classList.add('hidden');
            this.classList.remove('border-rose-400', 'ring-2', 'ring-rose-200');
        }
    });
</script>
@endpush
