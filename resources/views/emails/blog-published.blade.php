<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:28px 14px;background:#0b1013;color:#e9f1ed;font-family:Arial,Helvetica,sans-serif">
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:620px;margin:0 auto;background:#121a18;border:1px solid #26352e;border-radius:18px;overflow:hidden">
    @if($coverUrl)
    <tr><td><a href="{{ $url }}"><img src="{{ $coverUrl }}" alt="Cover image for {{ $title }}" width="620" style="display:block;width:100%;height:auto;max-height:300px;object-fit:cover;border:0"></a></td></tr>
    @endif
    <tr><td style="padding:28px 26px 24px">
        <p style="margin:0 0 18px;color:#52df83;font-size:13px;font-weight:700;letter-spacing:2px;text-transform:uppercase">KayXchange Journal</p>
        @if($subscriberName)<p style="margin:0 0 12px;color:#a7b8ae;font-size:14px">Hello {{ $subscriberName }},</p>@endif
        <h1 style="margin:0 0 14px;color:#f5faf7;font-size:25px;line-height:1.25">{{ $title }}</h1>
        <p style="margin:0 0 24px;color:#bac8c0;font-size:15px;line-height:1.75">{{ $excerpt }}</p>
        <a href="{{ $url }}" style="display:inline-block;padding:13px 20px;border-radius:10px;background:#39d674;color:#07130b;text-decoration:none;font-size:14px;font-weight:700">Read the article</a>
        <p style="margin:26px 0 0;color:#829189;font-size:12px;line-height:1.6">You received this because you subscribed to KayXchange updates. <a href="{{ $unsubscribeUrl }}" style="color:#a9b9b0">Unsubscribe</a></p>
    </td></tr>
</table>
</body>
</html>
