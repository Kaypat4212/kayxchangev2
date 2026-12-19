<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="{{ $siteFaviconMime ?? 'image/png' }}" href="{{ $siteFaviconUrl ?? asset('Assests/favicon.png') }}">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Access Denied — KayXchange</title>
<style>
body{margin:0;padding:0;background:#0d1117;color:#e4e8f0;font-family:'Segoe UI',Arial,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;}
.wrap{text-align:center;padding:40px 24px;}
.icon{font-size:4rem;margin-bottom:16px;}
h1{font-size:1.5rem;font-weight:800;color:#ef4444;margin-bottom:8px;}
p{color:#7a8599;font-size:.9rem;max-width:380px;margin:0 auto 24px;}
a{display:inline-block;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);color:#e4e8f0;border-radius:10px;padding:10px 22px;text-decoration:none;font-size:.85rem;}
</style>
</head>
<body>
<div class="wrap">
    <div class="icon">🚫</div>
    <h1>Access Denied</h1>
    <p>Your access to KayXchange has been restricted. If you believe this is an error, please contact support.</p>
    <a href="mailto:support@tradewithkay.com">Contact Support</a>
</div>
</body>
</html>
