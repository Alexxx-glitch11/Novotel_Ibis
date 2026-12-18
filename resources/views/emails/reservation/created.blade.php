@extends('emails.reservation.layout')

@section('title', 'Instruksi Pembayaran Reservasi')
@section('heading', 'Instruksi Pembayaran Reservasi')

@section('body')
    <p style="margin:0 0 12px;">Terima kasih telah melakukan pemesanan di <strong>{{ $outlet->name }}</strong>. Permintaan reservasi Anda telah tercatat dan <strong>meja Anda saat ini kami tahan sementara</strong>. Mohon berkenan menyelesaikan pembayaran serta mengunggah bukti transfer sebelum batas waktu berikut:</p>
    <p style="margin:0 0 12px;padding:12px 16px;background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;color:#9a3412;font-weight:bold;">
        {{ $displayDueText }}
    </p>
    <p style="margin:0;color:#64748b;font-size:13px;">Apabila bukti pembayaran belum diterima hingga batas waktu tersebut, reservasi akan dibatalkan secara otomatis dan meja akan tersedia kembali bagi tamu lainnya.</p>
@endsection

@section('after')
    @if (count($banks) > 0)
        <p style="margin:20px 0 8px;font-weight:bold;color:#0f172a;">Rekening Resmi Tujuan Transfer:</p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;">
            @foreach ($banks as $bank)
                <tr><td style="padding:10px 14px;border:1px solid #e2e8f0;border-radius:8px;background:#ffffff;">
                    <strong style="color:#0f172a;">{{ $bank['bank_name'] }}</strong><br>
                    <span style="font-family:'Courier New',Courier,monospace;font-size:15px;font-weight:bold;color:#24215f;">{{ $bank['account_number'] }}</span><br>
                    <span style="color:#64748b;">a.n. {{ $bank['account_holder'] }}</span>
                </td></tr>
                <tr><td style="height:8px;"></td></tr>
            @endforeach
        </table>
    @endif
@endsection
