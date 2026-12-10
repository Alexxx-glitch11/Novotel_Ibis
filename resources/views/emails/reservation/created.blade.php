@extends('emails.reservation.layout')

@section('title', 'Segera lakukan pembayaran')
@section('heading', 'Segera lakukan pembayaran')

@section('body')
    <p style="margin:0 0 12px;">Reservasi Anda sudah tercatat dan <strong>mejanya kami tahan untuk Anda</strong>. Agar tetap aman, mohon transfer dan kirim bukti pembayaran sebelum:</p>
    <p style="margin:0 0 12px;padding:12px 16px;background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;color:#9a3412;font-weight:bold;">
        {{ $displayDueText }}
    </p>
    <p style="margin:0;color:#6b7280;font-size:13px;">Bila bukti pembayaran belum terkirim sampai batas waktu tersebut, reservasi otomatis dibatalkan dan meja kembali tersedia untuk tamu lain.</p>
@endsection

@section('after')
    @if (count($banks) > 0)
        <p style="margin:18px 0 6px;font-weight:bold;">Transfer ke salah satu rekening resmi:</p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;">
            @foreach ($banks as $bank)
                <tr><td style="padding:8px 12px;border:1px solid #e5e7eb;border-radius:6px;">
                    <strong>{{ $bank['bank_name'] }}</strong><br>
                    <span style="font-family:monospace;font-size:15px;">{{ $bank['account_number'] }}</span><br>
                    <span style="color:#6b7280;">a.n. {{ $bank['account_holder'] }}</span>
                </td></tr>
                <tr><td style="height:6px;"></td></tr>
            @endforeach
        </table>
    @endif
@endsection
