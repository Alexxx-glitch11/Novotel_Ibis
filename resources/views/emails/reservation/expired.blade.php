@extends('emails.reservation.layout')

@section('title', 'Pemberitahuan Kedaluwarsa Reservasi')
@section('heading', 'Batas Waktu Pembayaran Telah Berakhir')

@section('body')
    <p style="margin:0 0 12px;padding:12px 16px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;color:#991b1b;">
        Dengan ini kami informasikan bahwa batas waktu pembayaran untuk kode reservasi <strong>{{ $reservation->reservation_code }}</strong> telah berakhir dan meja telah dilepas kembali secara otomatis.
    </p>
    <p style="margin:0;color:#475569;font-size:13px;">Mohon untuk tidak melakukan transfer atas kode reservasi ini. Apabila Bapak/Ibu masih berencana berkunjung, silakan melakukan pemesanan baru melalui tautan di bawah ini.</p>
@endsection

@section('after')
    <p style="margin:16px 0 0;color:#64748b;font-size:13px;">
        <a href="{{ route('reservasi.outlet', $reservation->outlet->code) }}" style="color:#24215f;font-weight:bold;text-decoration:underline;">Buat reservasi baru di {{ $outlet->name }}</a>
    </p>
@endsection
