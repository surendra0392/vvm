<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Visual Vibe Media Mail Verification</title>
</head>
<body style="margin:0;padding:24px;background-color:#FAF8F3;color:#0E0E0E;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #E5DFD2;">
        <tr>
            <td style="background:#0E0E0E;padding:20px 24px;color:#D9B978;font-weight:bold;letter-spacing:0.12em;font-size:13px;">
                VISUAL VIBE MEDIA — SYSTEM VERIFICATION
            </td>
        </tr>
        <tr>
            <td style="padding:24px;font-size:14px;line-height:1.6;">
                <p style="margin:0 0 12px;">This is an authorized mail transport verification message triggered from the Visual Vibe Media administration panel.</p>
                <p style="margin:0 0 8px;"><strong>Triggered by:</strong> {{ $triggeredByName }}</p>
                <p style="margin:0 0 8px;"><strong>Time (IST):</strong> {{ $triggeredAtIst }}</p>
                <p style="margin:0 0 8px;"><strong>Mail Driver:</strong> {{ $mailerDriver }}</p>
                <p style="margin:16px 0 0;color:#555555;font-size:12px;">No customer, enquiry, or confidential project data is contained in this verification message.</p>
            </td>
        </tr>
    </table>
</body>
</html>
