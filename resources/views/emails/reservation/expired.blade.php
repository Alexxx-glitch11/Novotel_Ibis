@extends('emails.reservation.layout')

@section('title', 'Reservasi kedaluwarsa')
@section('heading', 'Batas waktu pembayaran berakhir')

@section('body')
    <p style="margin:0 0 12px;padding:12px 16px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;color:#991b1b;">
        Batas waktu pembayaran untuk kode <strong>{{ $reservation->reservation_code }}</strong> telah berakhir dan meja telah dilepas.
    </p>
    <p style="margin:0;color:#4b5563;font-size:13px;">Mohon jangan melakukan transfer untuk kode ini dan silakan buat reservasi baru apabila Anda masih berencana berkunjung.</p>
@endsection

@section('after')
    <p style="margin:0;color:#6b7280;font-size:13px;">
        <a href="{{ route('reservasi.outlet', $reservation->outlet->code) }}" style="color:#24215f;font-weight:bold;">Buat reservasi baru</a>
    </p>
@endsection
