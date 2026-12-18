<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengaturan Ulang Kata Sandi</title>
</head>
<body style="margin:0;background:#f3f4f8;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f8;padding:28px 12px;">
    <tr><td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
            @include('emails.partials.brand-header', [
                'eyebrow' => 'DINEA · NOVOTEL & IBIS YOGYAKARTA INTERNATIONAL AIRPORT',
                'heading' => 'Permintaan Pengaturan Ulang Kata Sandi',
            ])
            <tr><td style="padding:28px 30px;font-size:14px;line-height:1.65;color:#334155;">
                <p style="margin:0 0 14px;color:#0f172a;">Yth. Bapak/Ibu <strong>{{ $user->name }}</strong>,</p>
                <p style="margin:0 0 18px;">Kami menerima permintaan pengaturan ulang kata sandi untuk akun portal Anda (<strong>{{ $user->email }}</strong>). Silakan klik tombol di bawah ini untuk menetapkan kata sandi baru secara aman:</p>
                <p style="margin:20px 0;">
                    <a href="{{ $resetUrl }}" style="display:inline-block;background:#24215f;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:bold;font-size:13px;">Atur Ulang Kata Sandi</a>
                </p>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:18px 0 0;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;">
                    <tr><td style="padding:12px 16px;font-size:13px;line-height:1.6;color:#92400e;">
                        <strong>Informasi Keamanan:</strong> Tautan ini berlaku selama <strong>{{ $expireMinutes }} menit</strong>. Apabila Bapak/Ibu tidak mengajukan permintaan ini, silakan abaikan email ini karena kata sandi akun Anda tidak mengalami perubahan.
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
