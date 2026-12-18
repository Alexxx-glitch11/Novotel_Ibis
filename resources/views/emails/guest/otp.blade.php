<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode Verifikasi Akses Reservasi</title>
</head>
<body style="margin:0;background:#f3f4f8;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f8;padding:28px 12px;">
    <tr><td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
            @include('emails.partials.brand-header', [
                'eyebrow' => 'DINEA · NOVOTEL & IBIS YOGYAKARTA INTERNATIONAL AIRPORT',
                'heading' => 'Kode Verifikasi Akses Reservasi',
            ])
            <tr><td style="padding:28px 30px;font-size:14px;line-height:1.65;color:#334155;">
                <p style="margin:0 0 14px;color:#0f172a;">Yth. Bapak/Ibu,</p>
                <p style="margin:0 0 18px;">
                    Kami menerima permintaan akses ke halaman <strong>Reservasi Saya</strong> untuk alamat email <strong>{{ $email }}</strong>. Silakan masukkan kode verifikasi (OTP) berikut pada halaman verifikasi untuk melihat dan mengelola riwayat reservasi Anda:
                </p>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0;">
                    <tr><td align="center" style="background:#f8f9fc;border:1px solid #cbd5e1;border-radius:10px;padding:22px 16px;">
                        <div style="font-size:11px;font-weight:bold;letter-spacing:1.2px;text-transform:uppercase;color:#64748b;margin-bottom:8px;">Kode Verifikasi 6 Digit</div>
                        <div style="font-family:'Courier New',Courier,monospace;font-size:34px;font-weight:bold;letter-spacing:10px;color:#24215f;padding-left:10px;">{{ $code }}</div>
                    </td></tr>
                </table>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:18px 0 0;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;">
                    <tr><td style="padding:12px 16px;font-size:13px;line-height:1.6;color:#92400e;">
                        <strong>Informasi Keamanan:</strong> Kode verifikasi ini berlaku selama <strong>{{ $minutes }} menit</strong>. Demi keamanan data reservasi Anda, mohon tidak membagikan kode ini kepada pihak mana pun. Apabila Bapak/Ibu tidak mengajukan permintaan ini, silakan abaikan email ini.
                    </td></tr>
                </table>

                <p style="margin:24px 0 0;color:#334155;">
                    Hormat kami,<br>
                    <strong style="color:#0f172a;">Novotel &amp; Ibis Yogyakarta International Airport</strong>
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
