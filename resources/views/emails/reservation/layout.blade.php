<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
</head>
<body style="margin:0;background:#f3f4f8;font-family:Arial,Helvetica,sans-serif;color:#252942;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f8;padding:24px 12px;">
    <tr><td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
            <tr><td style="background:#24215f;padding:22px 28px;color:#ffffff;">
                <div style="font-size:12px;letter-spacing:1px;text-transform:uppercase;opacity:.75;">{{ $outlet->name }}</div>
                <div style="font-size:20px;font-weight:bold;margin-top:6px;">@yield('heading')</div>
            </td></tr>
            <tr><td style="padding:24px 28px;font-size:14px;line-height:1.6;">
                <p style="margin:0 0 14px;">Halo <strong>{{ $reservation->customer_name }}</strong>,</p>
                @yield('body')

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;background:#f8f9fc;border-radius:8px;padding:14px 16px;font-size:13px;">
                    <tr><td style="color:#6b7280;padding:3px 0;width:38%;">Kode reservasi</td><td style="font-weight:bold;font-family:monospace;">{{ $reservation->reservation_code }}</td></tr>
                    <tr><td style="color:#6b7280;padding:3px 0;">Jadwal</td><td>{{ $dateText }} · {{ $timeText }}</td></tr>
                    <tr><td style="color:#6b7280;padding:3px 0;">Tamu</td><td>{{ $reservation->guest_count }} orang</td></tr>
                    @if ($reservation->eventContent)
                        <tr><td style="color:#6b7280;padding:3px 0;">Event</td><td>{{ $reservation->eventContent->title }}</td></tr>
                    @endif
                    <tr><td style="color:#6b7280;padding:3px 0;vertical-align:top;">Meja / kursi</td><td>{{ $tableText }}</td></tr>
                    <tr><td style="color:#6b7280;padding:3px 0;">Total pembayaran</td><td style="font-weight:bold;">{{ $money($reservation->grand_total) }}</td></tr>
                </table>

                @yield('after')

                <p style="margin:22px 0 0;">
                    <a href="{{ $ctaUrl }}" style="display:inline-block;background:#24215f;color:#ffffff;text-decoration:none;padding:11px 20px;border-radius:8px;font-weight:bold;font-size:13px;">{{ $ctaLabel }}</a>
                </p>
                <p style="margin:18px 0 0;font-size:12px;color:#6b7280;">{{ $ctaFootnote }}</p>
            </td></tr>
            <tr><td style="padding:14px 28px;background:#f8f9fc;font-size:11px;color:#9ca3af;text-align:center;">
                Email otomatis dari sistem reservasi {{ $outlet->name }}. Mohon tidak membalas email ini.
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
