<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $typeLabel }} — {{ $reference }}</title>
</head>
<body style="margin:0;padding:0;background-color:#FAF8F3;font-family:Arial,Helvetica,sans-serif;color:#0E0E0E;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background-color:#FAF8F3;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" cellpadding="0" cellspacing="0" width="600" style="max-width:600px;width:100%;background-color:#FFFFFF;border:1px solid #E9D8B4;">
                    <tr>
                        <td style="background-color:#0E0E0E;padding:24px 28px;border-bottom:3px solid #D9B978;">
                            <p style="margin:0;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#D9B978;font-weight:700;">INTERNAL CRM NOTIFICATION</p>
                            <h1 style="margin:8px 0 0;font-size:20px;color:#FAF8F3;font-weight:700;">{{ $typeLabel }}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;font-size:14px;line-height:1.65;color:#242424;">
                            <p style="margin:0 0 16px;">A new public enquiry has been recorded in the Visual Vibe Media CRM.</p>
                            <table role="presentation" cellpadding="6" cellspacing="0" width="100%" style="margin:0 0 22px;border-collapse:collapse;border:1px solid #E9D8B4;background-color:#FAF8F3;">
                                <tr>
                                    <td style="font-weight:700;color:#71511D;width:170px;border-bottom:1px solid #E9D8B4;">Reference</td>
                                    <td style="color:#0E0E0E;font-weight:700;border-bottom:1px solid #E9D8B4;">{{ $reference }}</td>
                                </tr>
                                <tr>
                                    <td style="font-weight:700;color:#71511D;border-bottom:1px solid #E9D8B4;">Classification</td>
                                    <td style="color:#0E0E0E;border-bottom:1px solid #E9D8B4;">{{ $typeLabel }}</td>
                                </tr>
                                @if ($serviceName)
                                <tr>
                                    <td style="font-weight:700;color:#71511D;border-bottom:1px solid #E9D8B4;">Primary Service</td>
                                    <td style="color:#0E0E0E;border-bottom:1px solid #E9D8B4;">{{ $serviceName }}</td>
                                </tr>
                                @endif
                                @if ($industryName)
                                <tr>
                                    <td style="font-weight:700;color:#71511D;border-bottom:1px solid #E9D8B4;">Industry</td>
                                    <td style="color:#0E0E0E;border-bottom:1px solid #E9D8B4;">{{ $industryName }}</td>
                                </tr>
                                @endif
                                <tr>
                                    <td style="font-weight:700;color:#71511D;">Submitted</td>
                                    <td style="color:#0E0E0E;">{{ $submittedAtIst }}</td>
                                </tr>
                            </table>
                            <p style="margin:0 0 18px;">
                                <a href="{{ $adminUrl }}" style="display:inline-block;padding:12px 22px;background-color:#D9B978;color:#0E0E0E;font-weight:700;text-decoration:none;font-size:13px;">Review Enquiry in Admin CRM</a>
                            </p>
                            <p style="margin:0;font-size:12px;color:#59554D;">Personal contact details and confidential campaign requirements remain protected inside the authenticated administration panel.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
