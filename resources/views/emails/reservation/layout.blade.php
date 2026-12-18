<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
</head>
<body style="margin:0;background:#f3f4f8;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f8;padding:28px 12px;">
    <tr><td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
            @include('emails.partials.brand-header', [
                'eyebrow' => 'DINEA · ' . strtoupper($outlet->name),
                'heading' => trim($__env->yieldContent('heading')),
            ])
            <tr><td style="padding:28px 30px;font-size:14px;line-height:1.65;color:#334155;">
                <p style="margin:0 0 14px;color:#0f172a;">Yth. Bapak/Ibu <strong>{{ $reservation->customer_name }}</strong>,</p>
                @yield('body')

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:20px;background:#f8f9fc;border:1px solid #e2e8f0;border-radius:10px;font-size:13px;">
                    <tr><td style="padding:14px 18px;">
                        <div style="font-size:11px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#64748b;margin-bottom:8px;">Rincian Reservasi</div>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;color:#1e293b;">
                            <tr><td style="color:#64748b;padding:5px 0;width:40%;border-bottom:1px solid #e2e8f0;">Kode Reservasi</td><td style="font-weight:bold;font-family:'Courier New',Courier,monospace;color:#24215f;padding:5px 0;border-bottom:1px solid #e2e8f0;">{{ $reservation->reservation_code }}</td></tr>
                            <tr><td style="color:#64748b;padding:5px 0;border-bottom:1px solid #e2e8f0;">Restoran / Outlet</td><td style="padding:5px 0;border-bottom:1px solid #e2e8f0;">{{ $outlet->name }}</td></tr>
                            <tr><td style="color:#64748b;padding:5px 0;border-bottom:1px solid #e2e8f0;">Jadwal Kunjungan</td><td style="padding:5px 0;border-bottom:1px solid #e2e8f0;">{{ $dateText }} &middot; {{ $timeText }}</td></tr>
                            <tr><td style="color:#64748b;padding:5px 0;border-bottom:1px solid #e2e8f0;">Jumlah Tamu</td><td style="padding:5px 0;border-bottom:1px solid #e2e8f0;">{{ $reservation->guest_count }} orang</td></tr>
                            @if ($reservation->eventContent)
                                <tr><td style="color:#64748b;padding:5px 0;border-bottom:1px solid #e2e8f0;">Acara / Event</td><td style="padding:5px 0;border-bottom:1px solid #e2e8f0;">{{ $reservation->eventContent->title }}</td></tr>
                            @endif
                            <tr><td style="color:#64748b;padding:5px 0;vertical-align:top;border-bottom:1px solid #e2e8f0;">Meja / Kursi</td><td style="padding:5px 0;border-bottom:1px solid #e2e8f0;">{{ $tableText }}</td></tr>
                            <tr><td style="color:#64748b;padding:6px 0 2px;">Total Pembayaran</td><td style="font-weight:bold;color:#0f172a;padding:6px 0 2px;">{{ $money($reservation->grand_total) }}</td></tr>
                        </table>
                    </td></tr>
                </table>

                @yield('after')

                <p style="margin:24px 0 0;">
                    <a href="{{ $ctaUrl }}" style="display:inline-block;background:#24215f;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:8px;font-weight:bold;font-size:13px;">{{ $ctaLabel }}</a>
                </p>
                <p style="margin:16px 0 0;font-size:12px;color:#64748b;line-height:1.6;">{{ $ctaFootnote }}</p>

                <p style="margin:24px 0 0;color:#334155;">
                    Hormat kami,<br>
                    <strong style="color:#0f172a;">{{ $outlet->name }} &mdash; Novotel &amp; Ibis Yogyakarta International Airport</strong>
                </p>
            </td></tr>
            <tr><td style="padding:14px 30px;background:#f8f9fc;border-top:1px solid #e2e8f0;font-size:11px;color:#64748b;text-align:center;">
                Email ini dikirim secara otomatis oleh sistem reservasi Novotel &amp; Ibis Yogyakarta International Airport (DINEA). Mohon tidak membalas email ini secara langsung.
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
