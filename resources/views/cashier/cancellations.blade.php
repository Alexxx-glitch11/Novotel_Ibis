@extends('layouts.cashier')

@section('title', __('cashier.cancellations_title'))

@section('content')
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[#1e1b4b]">{{ __('cashier.cancellations_title') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('cashier.cancellation_form_help') }}</p>
        </div>
        <div class="flex items-center gap-3">
            @if (! $isCreateMode)
                <a href="{{ route('cashier.cancellations.index', array_filter(['action' => 'new', 'outlet' => $outletId])) }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-[#1f1d5c] px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#14123f] transition-colors">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    {{ __('cashier.new_cancellation') }}
                </a>
            @else
                <a href="{{ route('cashier.cancellations.index', array_filter(['outlet' => $outletId])) }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 shadow-sm transition-colors">
                    ← Kembali ke daftar permintaan
                </a>
            @endif
        </div>
    </div>

    {{-- Alert Notifikasi --}}
    @if (session('success'))
        <div class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-200">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">{{ $errors->first() }}</div>
    @endif

    {{-- 2 kolom: daftar (kiri) + detail / form (kanan) - Layout sama seperti Manager --}}
    <div class="mt-5 grid items-stretch gap-6 lg:grid-cols-[360px_minmax(0,1fr)]">

        {{-- ===== KIRI: Daftar Permintaan Pembatalan ===== --}}
        <section class="w-full rounded-2xl border border-slate-200 bg-white p-4 shadow-sm md:p-5">
            <div class="flex items-start justify-between gap-2 px-1">
                <div>
                    <h2 class="text-lg font-semibold text-[#1e1b4b]">
                        @if ($statusFilter === 'approved')
                            Telah disetujui
                        @elseif ($statusFilter === 'rejected')
                            Ditolak Manager
                        @elseif ($statusFilter === 'all')
                            Semua permintaan
                        @else
                            Menunggu keputusan
                        @endif
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $cancellations->count() }} Permintaan {{ $activeOutlet ? $activeOutlet->name : 'Semua Outlet' }}
                    </p>
                </div>
                <a href="{{ route('cashier.cancellations.index', array_filter(['action' => 'new', 'outlet' => $outletId])) }}"
                   title="{{ __('cashier.new_cancellation') }}"
                   class="inline-flex size-8 items-center justify-center rounded-lg bg-slate-100 text-slate-700 hover:bg-[#1f1d5c] hover:text-white transition-colors">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                </a>
            </div>

            {{-- Filter Status Tabs --}}
            <div class="mt-3.5 flex flex-wrap gap-1.5 border-b border-slate-100 pb-3">
                @php
                    $tabs = [
                        'pending' => ['Menunggu', $pendingCount],
                        'approved' => ['Disetujui', $approvedCount],
                        'rejected' => ['Ditolak', $rejectedCount],
                        'all' => ['Semua', $allCount],
                    ];
                @endphp
                @foreach ($tabs as $key => [$label, $count])
                    @php $isActive = $statusFilter === $key; @endphp
                    <a href="{{ route('cashier.cancellations.index', array_filter(['status' => $key, 'outlet' => $outletId])) }}"
                       class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-medium transition-colors {{ $isActive ? 'bg-[#1f1d5c] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        <span>{{ $label }}</span>
                        <span class="rounded-full px-1.5 py-0.2 text-[10px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-white text-slate-600' }}">{{ $count }}</span>
                    </a>
                @endforeach
            </div>

            {{-- Daftar Item Permintaan --}}
            <div class="mt-3">
                @forelse ($cancellations as $item)
                    @php
                        $active = ! $isCreateMode && $selectedRequest && $selectedRequest->cancellation_requests_id === $item->cancellation_requests_id;
                        $r = $item->reservation;
                        $badgeClass = match ($item->status) {
                            'approved' => 'bg-emerald-100 text-emerald-700',
                            'rejected' => 'bg-red-100 text-red-700',
                            default => 'bg-[#fdebc8] text-[#8a5a00]',
                        };
                        $badgeLabel = match ($item->status) {
                            'approved' => 'Disetujui',
                            'rejected' => 'Ditolak',
                            default => 'Menunggu',
                        };
                    @endphp
                    @if (! $loop->first && ! $active && ! (! $isCreateMode && $selectedRequest && $cancellations[$loop->index - 1]->cancellation_requests_id === $selectedRequest->cancellation_requests_id))
                        <div class="mx-3 border-t border-slate-200"></div>
                    @endif
                    <a href="{{ route('cashier.cancellations.index', array_filter(['selected' => $item->cancellation_requests_id, 'status' => $statusFilter, 'outlet' => $outletId])) }}"
                       class="block rounded-xl px-4 py-3.5 transition-colors {{ $active ? 'bg-[#e8ebfb]' : 'hover:bg-slate-50' }}">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-base font-semibold text-[#1e1b4b]">{{ $r?->customer_name }}</p>
                            <span class="shrink-0 text-xs text-slate-400">{{ $item->created_at?->format('d/m H.i') }}</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $r?->outlet?->name }} • {{ str_replace(':', '.', substr($r?->start_time ?? '', 0, 5)) }}
                        </p>
                        <div class="mt-2.5 flex items-center gap-3">
                            <span class="rounded-full px-3 py-0.5 text-xs font-medium {{ $badgeClass }}">{{ $badgeLabel }}</span>
                            <span class="truncate text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($item->reason, 26) }}</span>
                        </div>
                    </a>
                @empty
                    <div class="px-2 py-10 text-center">
                        <p class="text-xs text-slate-400">{{ __('cashier.cancellation_empty') }}</p>
                        <a href="{{ route('cashier.cancellations.index', array_filter(['action' => 'new', 'outlet' => $outletId])) }}"
                           class="mt-3 inline-block text-xs font-semibold text-[#1f1d5c] hover:underline">
                            + Ajukan pembatalan baru
                        </a>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- ===== KANAN: Detail Permintaan ATAU Form Pengajuan Baru ===== --}}
        <section class="w-full min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-6">
            @if ($isCreateMode)
                {{-- ===== TAMPILAN: Form Pengajuan Pembatalan Baru ===== --}}
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-[#1e1b4b]">{{ __('cashier.cancellation_form_title') }}</h2>
                        <p class="text-sm text-slate-500">{{ __('cashier.cancellation_form_help') }}</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-indigo-50 px-3.5 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-200">
                        Form Pengajuan
                    </span>
                </div>

                {{-- Pencarian Reservasi --}}
                <search class="mt-4">
                    <form method="GET" action="{{ route('cashier.cancellations.index') }}" class="flex flex-wrap items-center gap-2.5">
                        @if ($outletId)
                            <input type="hidden" name="outlet" value="{{ $outletId }}">
                        @endif
                        <input type="hidden" name="action" value="new">
                        <div class="relative min-w-0 flex-1">
                            <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                            <input type="search" name="q" value="{{ $queryText }}"
                                   placeholder="{{ __('cashier.search_reservation_code_example') }}"
                                   aria-label="{{ __('cashier.search_reservation_label') }}"
                                   autocorrect="off" autocapitalize="none" spellcheck="false"
                                   class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#1f1d5c] focus:outline-none focus:ring-1 focus:ring-[#1f1d5c]">
                        </div>
                        <button type="submit" class="rounded-xl bg-[#1f1d5c] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#14123f] transition-colors">
                            {{ __('cashier.search') }}
                        </button>
                        @if ($selectedReservation)
                            <span class="rounded-full bg-emerald-100 px-3.5 py-1 text-xs font-medium text-emerald-800">{{ __('cashier.found') }}</span>
                        @elseif ($queryText !== '')
                            <span class="rounded-full bg-amber-100 px-3.5 py-1 text-xs font-medium text-amber-800">{{ __('cashier.not_found') }}</span>
                        @endif
                    </form>
                </search>

                @if ($selectedReservation)
                    @php
                        $r = $selectedReservation;
                        $tables = $r->tables ?? collect();
                        $pay = $r->latestPayment;
                        $isPaid = $pay?->payment_status === 'paid';
                        $rows = [
                            'Tamu' => $r->customer_name,
                            'Kode reservasi' => $r->reservation_code,
                            'Outlet & meja' => $r->outlet?->name . ' • ' . ($tables->isNotEmpty() ? $tables->pluck('table_code')->join(', ') . ' ' . ($tables->first()?->area?->name ?? '') : 'Tanpa meja khusus'),
                            'Jadwal' => $r->reservation_date?->locale(app()->getLocale())->translatedFormat('l, d M Y') . ' • ' . str_replace(':', '.', substr($r->start_time ?? '', 0, 5)),
                            'Pembayaran' => ucfirst($pay?->payment_status ?? 'belum ada') . ' • Rp' . number_format($r->grand_total ?? 0, 0, ',', '.'),
                            'Catatan pelanggan' => $r->notes ?: '—',
                        ];
                    @endphp

                    {{-- Informasi Reservasi Terpilih --}}
                    <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#5b568b]">{{ __('cashier.selected_reservation_summary') }}</p>
                        <dl class="mt-2 divide-y divide-slate-200">
                            @foreach ($rows as $label => $value)
                                <div class="flex items-start gap-3 py-2 text-xs">
                                    <dt class="w-[140px] shrink-0 font-medium text-slate-500">{{ $label }}</dt>
                                    <dd class="min-w-0 flex-1 font-semibold text-[#1e1b4b]">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>

                    @if ($isPaid)
                        <div class="mt-3.5 rounded-lg bg-[#fdf3dd] px-4 py-3 text-xs font-medium text-[#8a5a00]">
                            Reservasi Paid: keputusan batal tidak memproses refund otomatis.
                        </div>
                    @endif

                    {{-- Formulir Alasan & Catatan Kasir --}}
                    <form method="POST" action="{{ route('cashier.cancellations.store') }}" id="cashier-cancel-form" class="mt-5 space-y-4">
                        @csrf
                        <input type="hidden" name="reservations_id" value="{{ $selectedReservation->reservations_id }}">
                        @if ($outletId)
                            <input type="hidden" name="outlet" value="{{ $outletId }}">
                        @endif

                        <div>
                            <label for="cancel-reason" class="block text-sm font-semibold text-[#1e1b4b]">{{ __('cashier.reason_required') }} <span class="text-red-500">*</span></label>
                            <textarea id="cancel-reason" name="reason" rows="3" required maxlength="1000"
                                      placeholder="{{ __('cashier.guest_reason_placeholder') }}"
                                      class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm placeholder:text-slate-400 focus:border-[#1f1d5c] focus:outline-none focus:ring-1 focus:ring-[#1f1d5c]">{{ old('reason') }}</textarea>
                        </div>

                        <div>
                            <label for="cancel-note" class="block text-sm font-semibold text-[#1e1b4b]">{{ __('cashier.manager_note_optional') }}</label>
                            <textarea id="cancel-note" name="manager_note" rows="2" maxlength="1000"
                                      placeholder="{{ __('cashier.manager_note_placeholder') }}"
                                      class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm placeholder:text-slate-400 focus:border-[#1f1d5c] focus:outline-none focus:ring-1 focus:ring-[#1f1d5c]">{{ old('manager_note') }}</textarea>
                        </div>

                        <div class="rounded-xl border border-blue-100 bg-[#f4f7ff] p-3.5 text-xs text-[#24215f] leading-relaxed">
                            <b>{{ __('cashier.operational_note') }}</b> {{ __('cashier.cancellation_workflow') }}
                        </div>

                        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 pt-2">
                            <a href="{{ route('cashier.cancellations.index', array_filter(['outlet' => $outletId])) }}"
                               class="rounded-xl border border-slate-200 bg-white px-6 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                                Batal
                            </a>
                            <button type="submit" id="submit-cancel-btn"
                                    class="rounded-xl bg-[#1f1d5c] px-8 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#14123f] transition-colors">
                                Kirim permintaan ke Manager
                            </button>
                        </div>
                    </form>
                @else
                    <div class="mt-8 rounded-xl border border-dashed border-slate-200 bg-slate-50/50 p-8 text-center">
                        <svg class="mx-auto size-9 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                        <p class="mt-3 text-sm font-semibold text-slate-700">{{ __('cashier.select_reservation_first') }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ __('cashier.reservation_search_detail_help') }}</p>
                    </div>
                @endif
            @else
                {{-- ===== TAMPILAN: Detail Permintaan Terpilih (Sama Seperti Layout Manager) ===== --}}
                @if (! $selectedRequest)
                    <div class="py-24 text-center">
                        <p class="text-sm text-slate-400">Pilih permintaan di sebelah kiri atau klik tombol di bawah untuk membuat baru.</p>
                        <a href="{{ route('cashier.cancellations.index', array_filter(['action' => 'new', 'outlet' => $outletId])) }}"
                           class="mt-4 inline-flex items-center gap-2 rounded-xl bg-[#1f1d5c] px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#14123f]">
                            + Ajukan pembatalan baru
                        </a>
                    </div>
                @else
                    @php
                        $r = $selectedRequest->reservation;
                        $tables = $r?->tables ?? collect();
                        $pay = $r?->latestPayment;
                        $isPaid = $pay?->payment_status === 'paid';
                        $statusLabel = ['pending' => 'Menunggu keputusan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$selectedRequest->status] ?? ucfirst($selectedRequest->status);
                        $statusClass = ['pending' => 'bg-[#fdebc8] text-[#8a5a00]', 'approved' => 'bg-emerald-100 text-emerald-700', 'rejected' => 'bg-red-100 text-red-700'][$selectedRequest->status] ?? 'bg-slate-100 text-slate-700';
                        $rows = [
                            'Tamu' => $r?->customer_name,
                            'Kode reservasi' => $r?->reservation_code,
                            'Outlet & meja' => $r?->outlet?->name . ' • ' . ($tables->isNotEmpty() ? $tables->pluck('table_code')->join(', ') . ' ' . ($tables->first()?->area?->name ?? '') : 'Tanpa meja khusus'),
                            'Jadwal' => $r?->reservation_date?->locale(app()->getLocale())->translatedFormat('l, d M Y') . ' • ' . str_replace(':', '.', substr($r?->start_time ?? '', 0, 5)),
                            'Pembayaran' => ucfirst($pay?->payment_status ?? 'belum ada') . ' • Rp' . number_format($r?->grand_total ?? 0, 0, ',', '.'),
                            'Catatan pelanggan' => $r?->notes ?: '—',
                            'Diajukan oleh' => 'Kasir (' . ucfirst($selectedRequest->requested_by) . ') • ' . $selectedRequest->created_at?->format('d/m/Y H.i'),
                        ];
                    @endphp

                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-semibold text-[#1e1b4b]">Detail permintaan</h2>
                            <p class="text-sm text-slate-500">{{ __('cashier.selected_reservation') }}</p>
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

                    <p class="mt-8 text-sm text-slate-600">{{ __('cashier.reason') }}</p>
                    <div class="mt-2 rounded-xl border border-slate-200 bg-white px-4 py-4 text-sm text-slate-700 whitespace-pre-line">
                        {{ $selectedRequest->reason }}
                    </div>

                    {{-- Informasi Hak Akses Kasir (Tidak untuk Menyetujui/Menolak) --}}
                    @if ($selectedRequest->status === 'pending')
                        <div class="mt-6 rounded-xl border border-amber-200 bg-[#fdf8ed] p-4 text-sm text-[#8a5a00]">
                            <div class="flex items-start gap-3">
                                <svg class="size-5 shrink-0 mt-0.5 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                                <div>
                                    <p class="font-semibold text-[#8a5a00]">{{ __('cashier.waiting_manager_decision') }}</p>
                                    <p class="mt-1 text-xs text-amber-800 leading-relaxed">
                                        Permintaan pembatalan ini telah dikirim ke Manager dan sedang menunggu persetujuan. Kasir hanya memiliki akses untuk mengirimkan permohonan pembatalan dari tamu dan tidak memiliki otorisasi untuk menyetujui atau menolak pembatalan.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="mt-6 rounded-xl bg-slate-50 px-4 py-3.5 text-xs text-slate-600 ring-1 ring-slate-200">
                            <p class="font-medium text-slate-800">
                                Diputuskan oleh <b>{{ $selectedRequest->reviewedBy?->name ?? 'Manager' }}</b>
                                pada {{ $selectedRequest->reviewed_at?->format('d/m/Y H.i') ?? '—' }}.
                            </p>
                            @if ($selectedRequest->decision_note)
                                <p class="mt-1.5 italic text-slate-700">"{{ $selectedRequest->decision_note }}"</p>
                            @endif
                        </div>
                    @endif

                    {{-- Tombol Aksi Kasir --}}
                    <div class="mt-8 flex items-center justify-between border-t border-slate-100 pt-5">
                        <span class="text-xs text-slate-400">ID Permintaan: #{{ $selectedRequest->cancellation_requests_id }}</span>
                        <a href="{{ route('cashier.cancellations.index', array_filter(['action' => 'new', 'outlet' => $outletId])) }}"
                           class="inline-flex items-center gap-2 rounded-xl bg-[#1f1d5c] px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#14123f] transition-colors">
                            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Ajukan pembatalan lain
                        </a>
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const cancelForm = document.getElementById('cashier-cancel-form');
        const submitBtn = document.getElementById('submit-cancel-btn');

        if (cancelForm && submitBtn) {
            cancelForm.addEventListener('submit', function () {
                submitBtn.disabled = true;
                submitBtn.innerText = 'Mengirim permohonan...';
            });
        }
    });
</script>
@endpush
