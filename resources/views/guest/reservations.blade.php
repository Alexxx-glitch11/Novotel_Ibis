@extends('layouts.app')

@section('title', __('history.title'))

@push('styles')
<style>
    dialog.guest-detail-dialog {
        width: min(94vw, 680px);
        max-height: 90vh;
        margin: auto;
        padding: 0;
        border: 0;
        border-radius: 1rem;
        background: #ffffff;
        box-shadow: 0 25px 50px -12px rgba(15, 23, 42, .35);
        overflow: hidden;
    }
    dialog.guest-detail-dialog[open] {
        display: flex;
        flex-direction: column;
    }
    dialog.guest-detail-dialog:modal {
        overscroll-behavior: contain;
    }
    dialog.guest-detail-dialog::backdrop {
        overflow: hidden;
        overscroll-behavior: contain;
        background: rgba(15, 23, 42, .55);
        backdrop-filter: blur(4px);
    }
</style>
@endpush

@section('content')
<div class="mx-auto w-full max-w-6xl px-4 py-8 md:py-12">
    <h1 class="text-3xl font-bold tracking-tight text-[#14123f] md:text-4xl">{{ __('history.title') }}</h1>
    <p class="mt-1 text-slate-600">{{ __('history.subtitle') }}</p>

    @if (session('success'))
        <div class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-200">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mt-5 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">{{ session('error') }}</div>
    @endif

    @if (! $verified)

        @if ($otpEmail)
            {{-- ===== Langkah 2: masukkan kode 6 digit ===== --}}
            <section class="mt-8 max-w-xl rounded-2xl bg-white p-6 ring-1 ring-slate-200 md:p-8">
                <h2 class="text-xl font-bold">{{ __('history.otp_title') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('history.otp_sent_to', ['email' => $otpEmail]) }}</p>

                <form method="POST" action="{{ route('guest.otp.verify') }}" class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="otp" class="block text-xs font-semibold text-slate-600">{{ __('history.otp_label') }}</label>
                        <input id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus
                               class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-center text-2xl tracking-[.5em] focus:border-[#1f1d5c] focus:ring-2 focus:ring-[#1f1d5c]/20 focus:outline-none">
                    </div>
                    @error('otp') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror

                    <button type="submit" class="w-full rounded-lg bg-[#1f1d5c] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#14123f]">{{ __('history.otp_btn') }}</button>
                </form>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-sm">
                    <form method="POST" action="{{ route('guest.otp.send') }}">
                        @csrf
                        <input type="hidden" name="email" value="{{ session('guest_otp_email') }}">
                        <button type="submit" class="font-medium text-[#1f1d5c] hover:underline">{{ __('history.otp_resend') }}</button>
                    </form>
                    <form method="POST" action="{{ route('guest.forget') }}">
                        @csrf
                        <button type="submit" class="text-slate-500 hover:underline">{{ __('history.otp_other') }}</button>
                    </form>
                </div>
                <p class="mt-4 text-xs text-slate-500">{{ __('history.otp_hint') }}</p>
            </section>
        @else
            {{-- ===== Langkah 1: masukkan email ===== --}}
            <section class="mt-8 max-w-xl rounded-2xl bg-white p-6 ring-1 ring-slate-200 md:p-8">
                <h2 class="text-xl font-bold">{{ __('history.lookup_title') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('history.lookup_sub') }}</p>

                <form method="POST" action="{{ route('guest.otp.send') }}" class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-600">{{ __('history.email_label') }}</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="100" autocomplete="email"
                               placeholder="{{ __('history.email_ph') }}"
                               class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1f1d5c] focus:ring-2 focus:ring-[#1f1d5c]/20 focus:outline-none">
                    </div>
                    @error('email') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror

                    <button type="submit" class="w-full rounded-lg bg-[#1f1d5c] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#14123f]">{{ __('history.send_code_btn') }}</button>
                </form>

                {{-- Cara alternatif: kode reservasi + email atau nomor telepon --}}
                <details class="mt-6 border-t border-slate-100 pt-4" @if ($errors->has('code') || $errors->has('contact')) open @endif>
                    <summary class="cursor-pointer text-sm font-medium text-[#1f1d5c]">{{ __('history.use_code') }}</summary>

                    <form method="POST" action="{{ route('guest.lookup') }}" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="code" class="block text-xs font-semibold text-slate-600">{{ __('history.code_label') }}</label>
                            <input id="code" name="code" value="{{ old('code') }}" required maxlength="32" autocomplete="off"
                                   placeholder="{{ __('history.code_ph') }}"
                                   class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm uppercase placeholder:normal-case focus:border-[#1f1d5c] focus:ring-2 focus:ring-[#1f1d5c]/20 focus:outline-none">
                        </div>
                        <div>
                            <label for="contact" class="block text-xs font-semibold text-slate-600">{{ __('history.contact_label') }}</label>
                            <input id="contact" name="contact" value="{{ old('contact') }}" required maxlength="100" autocomplete="off"
                                   placeholder="{{ __('history.contact_ph') }}"
                                   class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-[#1f1d5c] focus:ring-2 focus:ring-[#1f1d5c]/20 focus:outline-none">
                        </div>
                        @error('code')    <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                        @error('contact') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror

                        <button type="submit" class="w-full rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">{{ __('history.lookup_btn') }}</button>
                    </form>
                    <p class="mt-3 text-xs text-slate-500">{{ __('history.lookup_hint') }}</p>
                </details>
            </section>
        @endif

    @else

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white px-4 py-3 ring-1 ring-slate-200">
            <div class="flex min-w-0 items-center gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-indigo-50 text-[#1f1d5c]" aria-hidden="true">
                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                </span>
                <p class="min-w-0 text-sm text-slate-500">
                    {{ __('history.viewing_as') }}
                    <span class="block truncate font-semibold text-slate-900 sm:inline">{{ $maskedEmail }}</span>
                </p>
            </div>

            <form method="POST" action="{{ route('guest.forget') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                    {{ __('history.sign_out') }}
                </button>
            </form>
        </div>

        {{-- ===== Reservasi aktif ===== --}}
        <h2 class="mt-8 text-lg font-bold">{{ __('history.active_title') }}</h2>

        @forelse ($active as $r)
            @php
                $latest      = $r->cancellationRequests->first();
                $isPending   = $latest?->status === 'pending';
                $latestPay   = $r->latestPayment;
                $payRejected = $latestPay?->payment_status === 'rejected';
                $detailUrl   = route('reservasi.confirmation', [$r->outlet->code, $r->reservation_code]);
            @endphp

            <article class="mt-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200 md:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold">{{ $r->outlet->name }}</h3>
                        <p class="mt-1 font-mono text-sm font-semibold text-[#1f1d5c]">{{ $r->reservation_code }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @include('guest._badge', ['status' => $r->reservation_status])
                        @if ($payRejected)
                            <span class="inline-flex items-center rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700 ring-1 ring-red-200">
                                {{ app()->getLocale() === 'en' ? 'Proof Rejected — Re-upload Needed' : 'Bukti Ditolak — Perlu Unggah Ulang' }}
                            </span>
                        @endif
                        @if ($isPending)
                            @include('guest._badge', ['status' => 'pending_review'])
                        @endif
                    </div>
                </div>

                <div class="mt-5 grid gap-5 border-t border-slate-100 pt-5 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_.8fr_1fr_auto] lg:items-start">
                    <div>
                        <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">{{ __('history.when_label') }}</p>
                        <p class="mt-1 text-sm font-medium">{{ $r->when_label }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">{{ __('history.table_area') }}</p>
                        <p class="mt-1 text-sm font-medium">{{ $r->tables_label }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">{{ __('history.guests') }}</p>
                        <p class="mt-1 text-sm font-medium">{{ $r->guest_count }} {{ __('history.guests_unit') }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">{{ __('history.total') }}</p>
                        <p class="mt-1 text-sm font-medium">{{ $r->total_label }}</p>
                    </div>

                    <div class="flex flex-col gap-2 sm:col-span-2 lg:col-span-1 lg:min-w-48">
                        @if ($r->can_download_qr)
                            <a href="{{ $r->qr_download_url }}"
                               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1f1d5c] px-4 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-[#14123f]">
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                {{ __('history.btn_download_qr') }}
                            </a>
                        @elseif ($r->reservation_status === 'pending_payment')
                            <a href="{{ $detailUrl }}"
                               class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1f1d5c] px-4 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-[#14123f]">
                                {{ __('history.btn_pay_now') }}
                            </a>
                        @endif

                        <button type="button"
                                data-open-reservation-detail="{{ $r->reservations_id }}"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-50 px-4 py-2.5 text-center text-sm font-semibold text-[#1f1d5c] transition hover:bg-indigo-100">
                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            {{ __('history.btn_detail') }}
                        </button>

                        @if ($isPending)
                            <a href="{{ route('guest.cancel.status', $r->reservation_code) }}" class="rounded-lg bg-amber-50 px-4 py-2.5 text-center text-sm font-semibold text-amber-800 transition hover:bg-amber-100">{{ __('history.btn_status') }}</a>
                        @elseif ($r->can_cancel)
                            <a href="{{ route('guest.cancel.create', $r->reservation_code) }}" class="rounded-lg bg-red-50 px-4 py-2.5 text-center text-sm font-semibold text-red-700 transition hover:bg-red-100">{{ __('history.btn_cancel') }}</a>
                        @endif

                        @if ($latest && ! $isPending)
                            <a href="{{ route('guest.cancel.status', $r->reservation_code) }}" class="text-center text-xs text-slate-500 underline-offset-2 hover:underline">{{ __('history.btn_last') }}</a>
                        @endif
                    </div>
                </div>

                @if ($payRejected)
                    <div class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-xs text-red-800 ring-1 ring-red-200" role="alert">
                        <p class="font-semibold">
                            {{ app()->getLocale() === 'en' ? 'Payment proof rejected by Finance' : 'Bukti pembayaran ditolak oleh Finance' }}@if ($latestPay?->rejection_reason): {{ $latestPay->rejection_reason }}@endif
                        </p>
                        <p class="mt-1">{{ app()->getLocale() === 'en' ? 'Click "' . __('history.btn_pay_now') . '" to re-upload a valid transfer receipt.' : 'Klik "' . __('history.btn_pay_now') . '" untuk mengunggah ulang bukti transfer yang valid.' }}</p>
                    </div>
                @endif

                @if ($isPending)
                    <p class="mt-4 text-xs text-slate-500">{{ __('history.pending_note') }}</p>
                @elseif ($r->can_cancel)
                    <p class="mt-4 text-xs text-slate-500">{{ __('history.cancel_note') }}</p>
                @endif
            </article>
        @empty
            <div class="mt-4 rounded-2xl bg-white p-6 text-sm text-slate-500 ring-1 ring-slate-200">
                {{ __('history.no_active') }}
                <a href="{{ route('home') }}#pilih-restoran" class="ml-1 font-semibold text-[#1f1d5c] hover:underline">{{ __('history.make_one') }}</a>
            </div>
        @endforelse

        {{-- ===== Riwayat ===== --}}
        <section class="mt-8 rounded-2xl bg-white p-5 ring-1 ring-slate-200 md:p-6">
            <h2 class="text-lg font-bold">{{ __('history.history_title') }}</h2>
            <p class="text-sm text-slate-500">{{ __('history.history_sub') }}</p>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[740px] text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                        <tr>
                            <th scope="col" class="rounded-l-lg px-4 py-3">{{ __('history.col_code') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('history.col_date') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('history.col_table') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('history.col_status') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('history.col_total') }}</th>
                            <th scope="col" class="rounded-r-lg px-4 py-3 text-right">{{ __('history.col_action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($history as $h)
                            <tr>
                                <td class="px-4 py-4">
                                    <p class="font-mono text-xs font-semibold text-[#1f1d5c]">{{ $h->reservation_code }}</p>
                                    <p>{{ $h->outlet->name }}</p>
                                </td>
                                <td class="px-4 py-4">{{ $h->when_short }}</td>
                                <td class="px-4 py-4">{{ $h->tables_label }} • {{ $h->guest_count }} {{ __('history.guests_unit') }}</td>
                                <td class="px-4 py-4">@include('guest._badge', ['status' => $h->reservation_status])</td>
                                <td class="px-4 py-4">{{ $h->reservation_status === 'completed' ? $h->total_label : '—' }}</td>
                                <td class="px-4 py-4 text-right">
                                    <button type="button"
                                            data-open-reservation-detail="{{ $h->reservations_id }}"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-[#1f1d5c] transition hover:bg-indigo-50">
                                        {{ __('history.btn_detail') }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">{{ __('history.no_history') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <p class="mt-6 text-xs text-slate-500">{{ __('history.footer_note') }}</p>

        {{-- ===== Template Detail Reservasi (di-render server-side aman, dimuat ke <dialog>) ===== --}}
        @php
            $money = fn ($amount) => 'Rp' . number_format((float) $amount, 0, ',', '.');
            $fmtRate = fn ($rate) => rtrim(rtrim(number_format((float) $rate, 2, ',', '.'), '0'), ',');
            $allReservations = $active->concat($history);
        @endphp

        @foreach ($allReservations as $item)
            @php
                $itemDetailUrl = route('reservasi.confirmation', [$item->outlet->code, $item->reservation_code]);
                $itemPayment = $item->latestPayment;
                $itemPayStatus = $itemPayment?->payment_status ?? 'unpaid';
                $itemCanUpload = $item->reservation_status === 'pending_payment'
                    && in_array($itemPayStatus, ['unpaid', 'rejected'], true)
                    && (! $item->payment_due_at || $item->payment_due_at->isFuture());
                $itemEventPkg = (float) ($item->event_package_total ?? 0);
            @endphp
            <template id="reservation-detail-tpl-{{ $item->reservations_id }}">
                <header class="flex items-start justify-between gap-4 bg-[#1f1d5c] px-5 py-4 text-white sm:px-6 sm:py-5">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold tracking-wider text-indigo-200 uppercase">{{ __('history.detail_modal_title') }}</p>
                        <h1 id="guest-detail-heading" class="mt-1 truncate text-lg font-bold">{{ $item->outlet->name }}</h1>
                        <div class="mt-1.5 flex flex-wrap items-center gap-2">
                            <span class="font-mono text-sm font-semibold text-white/95">{{ $item->reservation_code }}</span>
                            <button type="button"
                                    data-copy-code="{{ $item->reservation_code }}"
                                    data-copy-label="{{ __('history.detail_copy_code') }}"
                                    data-copied-label="{{ __('history.detail_copied') }}"
                                    class="rounded-md bg-white/15 px-2.5 py-0.5 text-[11px] font-semibold text-white transition hover:bg-white/25">
                                {{ __('history.detail_copy_code') }}
                            </button>
                        </div>
                    </div>
                    <form method="dialog" class="shrink-0">
                        <button type="submit" aria-label="{{ __('history.detail_close') }}"
                                class="grid size-8 place-items-center rounded-lg bg-white/15 text-sm font-semibold text-white transition hover:bg-white/25">✕</button>
                    </form>
                </header>

                <div class="flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
                    {{-- Status badge bar --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-4 py-3 ring-1 ring-slate-200/80">
                        <span class="text-xs font-semibold text-slate-500">{{ __('history.res_status') }}</span>
                        <div class="flex flex-wrap items-center gap-2">
                            @include('guest._badge', ['status' => $item->reservation_status])
                            @if ($item->cancellationRequests->first()?->status === 'pending')
                                @include('guest._badge', ['status' => 'pending_review'])
                            @endif
                        </div>
                    </div>

                    {{-- QR Code Check-in (langsung tampil & bisa diunduh bila aktif) --}}
                    @if ($item->can_download_qr && $item->qr_data_uri)
                        <section class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 sm:p-5">
                            <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-center">
                                <div class="shrink-0 overflow-hidden rounded-xl shadow-sm ring-1 ring-slate-200">
                                    <img src="{{ $item->qr_data_uri }}"
                                         alt="QR Code {{ $item->reservation_code }}"
                                         width="176" height="176"
                                         class="block size-44">
                                </div>
                                <div class="min-w-0 flex-1 text-center sm:text-left">
                                    <p class="text-xs font-bold tracking-wider text-emerald-800 uppercase">{{ __('history.detail_qr_title') }}</p>
                                    <p class="mt-1 font-mono text-base font-bold text-[#14123f]">{{ $item->reservation_code }}</p>
                                    <p class="mt-1.5 text-xs leading-relaxed text-slate-600">{{ __('history.detail_qr_hint') }}</p>
                                    <a href="{{ $item->qr_download_url }}"
                                       class="mt-3 inline-flex items-center justify-center gap-2 rounded-lg bg-[#1f1d5c] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#14123f]">
                                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                        {{ __('history.btn_download_qr') }}
                                    </a>
                                </div>
                            </div>
                        </section>
                    @elseif ($item->reservation_status === 'pending_payment')
                        <section class="rounded-xl border border-amber-200 bg-amber-50/70 p-4">
                            <p class="text-xs font-bold text-amber-900">{{ __('history.detail_qr_locked_title') }}</p>
                            <p class="mt-1 text-xs leading-relaxed text-amber-800">{{ __('history.detail_qr_locked_body') }}</p>
                            @if ($itemCanUpload)
                                <a href="{{ $itemDetailUrl }}"
                                   class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-[#1f1d5c] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#14123f]">
                                    {{ __('history.btn_pay_now') }} →
                                </a>
                            @endif
                        </section>
                    @endif

                    {{-- Informasi Tamu & Kunjungan --}}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <section class="rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200/80">
                            <h2 class="text-[11px] font-bold tracking-wider text-slate-500 uppercase">{{ __('history.detail_customer_info') }}</h2>
                            <dl class="mt-2.5 space-y-1.5 text-xs">
                                <div>
                                    <dt class="text-slate-400">{{ __('history.guest_name') }}</dt>
                                    <dd class="font-semibold text-slate-900">{{ $item->customer_name }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Email</dt>
                                    <dd class="break-all font-medium text-slate-700">{{ $item->customer_email }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">{{ app()->getLocale() === 'en' ? 'Phone' : 'Telepon' }}</dt>
                                    <dd class="font-medium text-slate-700">{{ $item->customer_phone }}</dd>
                                </div>
                            </dl>
                        </section>

                        <section class="rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200/80">
                            <h2 class="text-[11px] font-bold tracking-wider text-slate-500 uppercase">{{ __('history.detail_visit_info') }}</h2>
                            <dl class="mt-2.5 space-y-1.5 text-xs">
                                @if ($item->eventContent)
                                    <div>
                                        <dt class="text-slate-400">{{ __('history.detail_event') }}</dt>
                                        <dd class="font-semibold text-[#1f1d5c]">{{ $item->eventContent->title }}</dd>
                                    </div>
                                @endif
                                <div>
                                    <dt class="text-slate-400">{{ __('history.when_label') }}</dt>
                                    <dd class="font-semibold text-slate-900">{{ $item->date_full_label }} • {{ $item->time_range_label }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">{{ __('history.table_area') }}</dt>
                                    <dd class="font-medium text-slate-700">{{ $item->tables_label }} • {{ $item->guest_count }} {{ __('history.guests_unit') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">{{ __('history.detail_payment_status') }}</dt>
                                    <dd class="font-medium text-slate-800">{{ $item->payment_status_label }}</dd>
                                </div>
                            </dl>
                        </section>
                    </div>

                    @if ($itemPayStatus === 'rejected' && $itemPayment?->rejection_reason)
                        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-800">
                            <span class="font-semibold">{{ app()->getLocale() === 'en' ? 'Rejection note:' : 'Catatan penolakan Finance:' }}</span>
                            {{ $itemPayment->rejection_reason }}
                        </div>
                    @endif

                    {{-- Rincian Pesanan & Biaya --}}
                    <section class="rounded-xl border border-slate-200 p-4">
                        <h2 class="text-xs font-bold tracking-wider text-slate-700 uppercase">{{ __('history.detail_order_items') }}</h2>
                        <div class="mt-3 divide-y divide-slate-100 text-xs">
                            @if ($itemEventPkg > 0)
                                <div class="flex items-center justify-between gap-3 py-2">
                                    <span class="font-medium text-[#1f1d5c]">
                                        {{ __('history.event_package_prefix') }}: {{ $item->eventContent?->title ?? 'Event' }} × {{ $item->guest_count }}
                                    </span>
                                    <span class="shrink-0 font-semibold text-slate-800">{{ $money($itemEventPkg) }}</span>
                                </div>
                            @endif

                            @forelse ($item->items as $menuItem)
                                <div class="flex items-center justify-between gap-3 py-2">
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-800">{{ $menuItem->item_name_snapshot }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $money($menuItem->unit_price_snapshot) }} × {{ $menuItem->quantity }}</p>
                                    </div>
                                    <span class="shrink-0 font-semibold text-slate-800">{{ $money($menuItem->line_total) }}</span>
                                </div>
                            @empty
                                @if ($itemEventPkg <= 0)
                                    <p class="py-2 text-slate-400">{{ __('ui.no_menu_ordered') }}</p>
                                @endif
                            @endforelse
                        </div>

                        <dl class="mt-3 space-y-1.5 border-t border-slate-200 pt-3 text-xs text-slate-600">
                            <div class="flex justify-between gap-3">
                                <dt>{{ __('ui.menu_subtotal') }}</dt>
                                <dd class="font-medium text-slate-800">{{ $money($item->subtotal) }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt>{{ __('ui.service_charge', ['rate' => $fmtRate($item->service_rate_percent)]) }}</dt>
                                <dd class="font-medium text-slate-800">{{ $money($item->service_amount) }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt>{{ __('ui.tax', ['rate' => $fmtRate($item->tax_rate_percent)]) }}</dt>
                                <dd class="font-medium text-slate-800">{{ $money($item->tax_amount) }}</dd>
                            </div>
                            <div class="flex justify-between gap-3 border-t border-slate-200 pt-2 text-sm font-bold text-[#14123f]">
                                <dt>{{ __('ui.total_payment') }}</dt>
                                <dd>{{ $money($item->grand_total) }}</dd>
                            </div>
                        </dl>
                    </section>

                    {{-- Catatan Tambahan --}}
                    <section>
                        <h2 class="text-[11px] font-bold tracking-wider text-slate-500 uppercase">{{ __('history.detail_notes') }}</h2>
                        <p class="mt-1.5 rounded-xl bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-600 ring-1 ring-slate-200/80">
                            {{ $item->notes ?: __('history.detail_no_notes') }}
                        </p>
                    </section>
                </div>

                <footer class="flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-200 bg-slate-50 px-5 py-3.5 sm:px-6">
                    @if ($item->can_download_qr)
                        <a href="{{ $item->qr_download_url }}"
                           class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1f1d5c] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#14123f]">
                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            {{ __('history.btn_download_qr') }}
                        </a>
                    @elseif ($itemCanUpload)
                        <a href="{{ $itemDetailUrl }}"
                           class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1f1d5c] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#14123f]">
                            {{ __('history.btn_pay_now') }}
                        </a>
                    @endif
                    <form method="dialog">
                        <button type="submit" autofocus
                                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                            {{ __('history.detail_close') }}
                        </button>
                    </form>
                </footer>
            </template>
        @endforeach

        <dialog id="guest-reservation-detail-dialog" closedby="any" aria-labelledby="guest-detail-heading" class="guest-detail-dialog"></dialog>

    @endif
</div>
@endsection

@push('scripts')
<script>
(() => {
    const dialog = document.getElementById('guest-reservation-detail-dialog');
    if (!dialog) return;

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-open-reservation-detail]');
        if (trigger) {
            const id = trigger.getAttribute('data-open-reservation-detail');
            const tpl = document.getElementById('reservation-detail-tpl-' + id);
            if (!tpl) return;
            dialog.replaceChildren(tpl.content.cloneNode(true));
            dialog.showModal();
            return;
        }

        const copyBtn = event.target.closest('[data-copy-code]');
        if (copyBtn) {
            const code = copyBtn.getAttribute('data-copy-code') || '';
            const origLabel = copyBtn.getAttribute('data-copy-label') || 'Salin kode';
            const copiedLabel = copyBtn.getAttribute('data-copied-label') || 'Tersalin';
            if (navigator.clipboard && code) {
                navigator.clipboard.writeText(code).then(() => {
                    copyBtn.textContent = copiedLabel;
                    setTimeout(() => { copyBtn.textContent = origLabel; }, 1800);
                }).catch(() => {});
            }
        }
    });

    dialog.addEventListener('close', () => {
        dialog.returnValue = '';
    });

    // Fallback light-dismiss untuk browser yang belum mendukung <dialog closedby="any">
    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const outside = (e) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        let pressedOutside = false;
        dialog.addEventListener('pointerdown', (e) => { pressedOutside = outside(e); });
        dialog.addEventListener('pointerup', (e) => { if (pressedOutside && outside(e)) dialog.close(); });
    }
})();
</script>
@endpush