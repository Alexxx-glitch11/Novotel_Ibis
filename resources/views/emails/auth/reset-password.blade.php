<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Atur Ulang Kata Sandi</title>
</head>
<body style="margin:0;background:#f3f4f8;font-family:Arial,Helvetica,sans-serif;color:#252942;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f8;padding:24px 12px;">
    <tr><td align="center">
        <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
            <tr><td style="background:#24215f;padding:20px 28px;color:#ffffff;">
                <div style="font-size:11px;letter-spacing:1px;text-transform:uppercase;opacity:.75;">DINEA · RESERVATION MANAGEMENT</div>
                <div style="font-size:19px;font-weight:bold;margin-top:6px;">Atur Ulang Kata Sandi</div>
            </td></tr>
            <tr><td style="padding:24px 28px;font-size:14px;line-height:1.6;">
                <p style="margin:0 0 12px;">Halo <strong>{{ $user->name }}</strong>,</p>
                <p style="margin:0 0 16px;">Kami menerima permintaan pengaturan ulang kata sandi untuk akun Anda (<strong>{{ $user->email }}</strong>). Klik tombol di bawah ini untuk membuat kata sandi baru tanpa perlu memasukkan kata sandi lama:</p>
                <p style="margin:18px 0;">
                    <a href="{{ $resetUrl }}" style="display:inline-block;background:#24215f;color:#ffffff;text-decoration:none;padding:11px 22px;border-radius:8px;font-weight:bold;font-size:13px;">Buat Kata Sandi Baru</a>
                </p>
                <p style="margin:14px 0 0;font-size:12px;color:#6b7280;">Tautan ini berlaku selama <strong>{{ $expireMinutes }} menit</strong>. Apabila Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini — kata sandi akun Anda tetap aman.</p>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
