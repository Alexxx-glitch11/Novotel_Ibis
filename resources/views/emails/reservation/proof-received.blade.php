@extends('emails.reservation.layout')

@section('title', 'Konfirmasi Penerimaan Bukti Pembayaran')
@section('heading', 'Bukti Pembayaran Telah Diterima')

@section('body')
    <p style="margin:0 0 12px;">Terima kasih. Bukti pembayaran untuk reservasi Anda telah kami terima dan saat ini sedang dalam proses verifikasi oleh tim Finance kami.</p>
    <p style="margin:0 0 12px;">Selama proses verifikasi berlangsung, <strong>meja Anda tetap kami tahan</strong> hingga pembayaran selesai dikonfirmasi, paling lambat sampai dengan:</p>
    <p style="margin:0 0 12px;padding:12px 16px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;color:#1e40af;font-weight:bold;">
        {{ $dueText }}
    </p>
    <p style="margin:0;color:#64748b;font-size:13px;">Kami akan segera mengirimkan email konfirmasi beserta tiket QR setelah verifikasi disetujui. Apabila diperlukan penyesuaian bukti transfer, Bapak/Ibu dapat mengunggah ulang melalui halaman reservasi.</p>
@endsection
