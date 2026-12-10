@extends('emails.reservation.layout')

@section('title', 'Reservasi terkonfirmasi')
@section('heading', 'Reservasi Anda terkonfirmasi')

@section('body')
    <p style="margin:0 0 12px;">Pembayaran Anda telah <strong>dikonfirmasi oleh Finance</strong>. Meja Anda resmi dipesan dan tidak akan dilepas.</p>
    <p style="margin:0;color:#6b7280;font-size:13px;">Tunjukkan kode QR reservasi kepada Kasir saat kedatangan. QR dapat dilihat dan diunduh dari halaman reservasi Anda.</p>
@endsection
