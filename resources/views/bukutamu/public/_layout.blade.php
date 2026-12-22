<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title', 'Buku Tamu')</title>
    <link rel="shortcut icon" href="{{ asset('KPN123.png') }}" type="image/x-icon">
    <style>
        *{box-sizing:border-box}
        body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f1f5f9;color:#0f172a;
             min-height:100vh;display:flex;justify-content:center;padding:24px 16px}
        .wrap{width:100%;max-width:460px}
        .hd{text-align:center;margin-bottom:18px}
        .hd img{width:44px;height:44px}
        .hd h1{margin:8px 0 2px;font-size:22px}
        .hd p{margin:0;color:#64748b;font-size:14px}
        .card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:20px;box-shadow:0 1px 2px rgba(15,23,42,.04)}
        label{display:block;font-size:14px;font-weight:600;margin:14px 0 6px}
        label:first-child{margin-top:0}
        label small{font-weight:400;color:#64748b}
        input,textarea{width:100%;border:1px solid #cbd5e1;border-radius:10px;padding:11px 12px;font:inherit;font-size:16px;background:#fff}
        input:focus,textarea:focus{outline:2px solid #0ea5e9;outline-offset:0;border-color:#0ea5e9}
        textarea{min-height:84px;resize:vertical}
        .err{color:#dc2626;font-size:13px;margin-top:4px}
        .alert{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;border-radius:10px;padding:10px 12px;font-size:14px;margin-bottom:14px}
        .btn{display:block;width:100%;margin-top:20px;border:0;border-radius:12px;padding:14px;font:inherit;font-size:16px;font-weight:700;
             background:#0284c7;color:#fff;cursor:pointer}
        .btn:disabled{opacity:.6}
        .meta{display:flex;justify-content:space-between;gap:8px;font-size:12.5px;color:#64748b;margin-top:14px}
        .center{text-align:center}
        .ico{width:64px;height:64px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;font-size:32px}
        .ok{background:#dcfce7;color:#16a34a}.no{background:#fee2e2;color:#dc2626}
        .hp{position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden}
        .muted{color:#64748b;font-size:14px;line-height:1.5}
        .jenis{display:inline-block;background:#e0f2fe;color:#0369a1;border-radius:99px;padding:3px 12px;font-size:13px;font-weight:700;margin-bottom:14px}
        .pilih{display:flex;flex-direction:column;gap:10px}
        .pilih-btn{display:block;border:1px solid #cbd5e1;border-radius:12px;padding:14px 16px;text-decoration:none;color:#0f172a}
        .pilih-btn:active,.pilih-btn:hover{border-color:#0284c7;background:#f0f9ff}
        .pilih-btn b{display:block;font-size:16px}
        .pilih-btn span{display:block;font-size:13px;color:#64748b;margin-top:2px}
    </style>
</head>
<body>
<div class="wrap">
    <div class="hd">
        <img src="{{ asset('KPN123.png') }}" alt="">
        <h1>Buku Tamu</h1>
        <p>@yield('subtitle', 'General Affairs')</p>
    </div>
    @yield('content')
</div>
</body>
</html>
