<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $headline }} · KayXchange</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f2;font-family:Arial,Helvetica,sans-serif;color:#17211b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f1f5f2;padding:32px 12px;">
        <tr><td align="center">
            <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background:#ffffff;border:1px solid #dce7df;border-radius:18px;overflow:hidden;">
                <tr><td style="padding:22px 30px;background:#07130c;border-bottom:4px solid #42d875;">
                    <div style="font-size:22px;line-height:1.2;font-weight:800;letter-spacing:-.4px;color:#ffffff;">Kay<span style="color:#42d875;">X</span>change</div>
                    <div style="margin-top:5px;font-size:12px;letter-spacing:1.2px;text-transform:uppercase;color:#b7c7bc;">Crypto deposit update</div>
                </td></tr>
                <tr><td style="padding:30px;">
                    <div style="display:inline-block;margin-bottom:14px;padding:6px 11px;border:1px solid #c9efd5;border-radius:20px;background:#effbf2;color:#18703a;font-size:12px;font-weight:700;">{{ $status }}</div>
                    <h1 style="margin:0 0 10px;font-size:24px;line-height:1.3;color:#17211b;">{{ $headline }}</h1>
                    <p style="margin:0 0 22px;font-size:15px;line-height:1.65;color:#536158;">Hi {{ $userName }},<br>{{ $intro }}</p>

                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #e1e9e3;border-radius:12px;background:#f8fbf8;">
                        <tr><td style="padding:13px 16px;border-bottom:1px solid #e1e9e3;font-size:13px;color:#68766d;">Deposit reference</td><td align="right" style="padding:13px 16px;border-bottom:1px solid #e1e9e3;font-size:14px;font-weight:700;color:#17211b;">{{ $reference }}</td></tr>
                        <tr><td style="padding:13px 16px;border-bottom:1px solid #e1e9e3;font-size:13px;color:#68766d;">Crypto received</td><td align="right" style="padding:13px 16px;border-bottom:1px solid #e1e9e3;font-size:14px;font-weight:700;color:#17211b;">{{ number_format((float) $receivedAmount, 8, '.', '') }} {{ strtoupper($coin) }}</td></tr>
                        @if($creditedNgn !== null)
                            <tr><td style="padding:15px 16px;font-size:13px;color:#68766d;">Naira credited</td><td align="right" style="padding:15px 16px;font-size:20px;font-weight:800;color:#14833c;">₦{{ number_format((float) $creditedNgn, 2, '.', ',') }}</td></tr>
                        @elseif($creditedCrypto !== null)
                            <tr><td style="padding:15px 16px;font-size:13px;color:#68766d;">Crypto credited</td><td align="right" style="padding:15px 16px;font-size:18px;font-weight:800;color:#14833c;">{{ number_format((float) $creditedCrypto, 8, '.', '') }} {{ strtoupper($coin) }}</td></tr>
                        @endif
                    </table>

                    <p style="margin:22px 0;font-size:14px;line-height:1.65;color:#536158;">Sign in to your KayXchange dashboard to view the deposit status and your updated balance.</p>
                    <table role="presentation" cellspacing="0" cellpadding="0" border="0"><tr><td style="border-radius:9px;background:#19a84b;">
                        <a href="{{ $dashboardUrl }}" style="display:inline-block;padding:13px 20px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;">Open dashboard</a>
                    </td></tr></table>
                </td></tr>
                <tr><td style="padding:17px 30px;background:#f8fbf8;border-top:1px solid #e7eee9;font-size:12px;line-height:1.6;color:#718078;">
                    KayXchange · Crypto deposit notification<br>If you have questions about this deposit, contact KayXchange support and include the reference above.
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
