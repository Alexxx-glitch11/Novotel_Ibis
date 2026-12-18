@php
    $logoPath = public_path('images/dinea-logo-white.png');
    $logoSrc = null;
    if (is_file($logoPath)) {
        if (isset($message) && method_exists($message, 'embed')) {
            $logoSrc = $message->embed($logoPath);
        } else {
            $logoSrc = asset('images/dinea-logo-white.png');
        }
    }
@endphp
<tr>
    <td style="background:#24215f;padding:24px 30px;color:#ffffff;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
            <tr>
                @if ($logoSrc)
                    <td style="width:66px;vertical-align:middle;padding-right:16px;">
                        <img src="{{ $logoSrc }}" alt="DINEA" width="54" height="45" style="display:block;height:45px;width:auto;border:0;outline:none;text-decoration:none;">
                    </td>
                @endif
                <td style="vertical-align:middle;">
                    <div style="font-size:11px;letter-spacing:1.3px;text-transform:uppercase;color:#c7d2fe;">{{ $eyebrow }}</div>
                    <div style="font-size:20px;font-weight:bold;line-height:1.3;margin-top:4px;color:#ffffff;">{{ $heading }}</div>
                </td>
            </tr>
        </table>
    </td>
</tr>
