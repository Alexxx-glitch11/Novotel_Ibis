@extends('emails.reservation.layout')

@section('title', 'Bukti pembayaran diterima')
@section('heading', 'Bukti pembayaran diterima')

@section('body')
    <p style="margin:0 0 12px;">Terima kasih, bukti pembayaran Anda sudah kami terima dan sedang diperiksa oleh tim Finance.</p>
    <p style="margin:0 0 12px;">Selama proses verifikasi, <strong>meja Anda tetap kami tahan</strong> sampai pembayaran dikonfirmasi, paling lama hingga:</p>
    <p style="margin:0 0 12px;padding:12px 16px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;color:#1e40af;font-weight:bold;">
        {{ $dueText }}
    </p>
    <p style="margin:0;color:#6b7280;font-size:13px;">Anda akan menerima email konfirmasi begitu pembayaran disetujui. Bila bukti ditolak, Anda dapat mengunggah ulang dari halaman reservasi.</p>
@endsection
