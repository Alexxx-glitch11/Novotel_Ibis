@extends('emails.reservation.layout')

@section('title', 'Konfirmasi Reservasi')
@section('heading', 'Reservasi Anda Telah Terkonfirmasi')

@section('body')
    @if ((float) $reservation->grand_total > 0)
        <p style="margin:0 0 12px;">Dengan senang hati kami informasikan bahwa pembayaran Anda telah <strong>diverifikasi oleh tim Finance</strong>. Reservasi dan meja Anda kini telah resmi terkonfirmasi.</p>
    @else
        <p style="margin:0 0 12px;">Dengan senang hati kami informasikan bahwa reservasi Anda di <strong>{{ $outlet->name }}</strong> telah <strong>resmi terkonfirmasi</strong>.</p>
    @endif
    <p style="margin:0;color:#64748b;font-size:13px;">Mohon berkenan menunjukkan kode QR reservasi (terlampir atau melalui halaman reservasi) kepada petugas Kasir saat kedatangan untuk proses check-in.</p>
@endsection
