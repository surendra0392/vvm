<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>We've Received Your Enquiry | Visual Vibe Media</title>
</head>
<body style="margin:0;padding:0;background-color:#FAF8F3;font-family:Arial,Helvetica,sans-serif;color:#0E0E0E;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background-color:#FAF8F3;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" cellpadding="0" cellspacing="0" width="600" style="max-width:600px;width:100%;background-color:#FFFFFF;border:1px solid #E9D8B4;">
                    <tr>
                        <td style="background-color:#0E0E0E;padding:28px 32px;border-bottom:3px solid #D9B978;">
                            <p style="margin:0;font-size:11px;letter-spacing:2.4px;text-transform:uppercase;color:#D9B978;font-weight:700;">VISUAL VIBE MEDIA</p>
                            <h1 style="margin:10px 0 0;font-size:22px;line-height:1.3;color:#FAF8F3;font-weight:700;">We've Received Your Enquiry</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;font-size:15px;line-height:1.65;color:#242424;">
                            <p style="margin:0 0 16px;">Hello {{ $recipientName }},</p>
                            <p style="margin:0 0 16px;">Thank you for reaching out to Visual Vibe Media. Your enquiry has been received. Our team will review the information you provided and contact you using your preferred contact details.</p>
                            <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:24px 0;background-color:#FAF8F3;border:1px solid #D9B978;">
                                <tr>
                                    <td style="padding:18px 20px;">
                                        <p style="margin:0;font-size:11px;letter-spacing:1.8px;text-transform:uppercase;color:#71511D;font-weight:700;">ENQUIRY REFERENCE</p>
                                        <p style="margin:6px 0 0;font-size:20px;font-weight:700;letter-spacing:0.8px;color:#0E0E0E;">{{ $reference }}</p>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 16px;font-size:14px;color:#44403C;">If you need to share additional information, please quote this reference when contacting us at <a href="mailto:{{ $companyEmail }}" style="color:#71511D;text-decoration:underline;">{{ $companyEmail }}</a>.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#0E0E0E;padding:20px 32px;color:#A6A6A6;font-size:12px;line-height:1.6;">
                            <p style="margin:0;color:#FAF8F3;font-weight:700;">Visual Vibe Media</p>
                            <p style="margin:4px 0 0;color:#D9B978;">{{ $tagline }}</p>
                            <p style="margin:8px 0 0;">{{ $companyEmail }} &middot; <a href="{{ $websiteUrl }}" style="color:#A6A6A6;text-decoration:underline;">{{ $websiteUrl }}</a></p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
