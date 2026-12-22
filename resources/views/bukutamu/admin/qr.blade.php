<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Buku Tamu - {{ $lokasi->nama }}</title>
    <link rel="shortcut icon" href="{{ asset('KPN123.png') }}" type="image/x-icon">
    <style>
        @page{size:A4;margin:0}
        *{box-sizing:border-box}
        body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#0f172a;background:#e2e8f0}
        .bar{display:flex;gap:8px;justify-content:center;padding:14px}
        .bar button{border:0;border-radius:10px;padding:10px 18px;font:inherit;font-weight:600;background:#0284c7;color:#fff;cursor:pointer}
        .sheet{width:210mm;min-height:297mm;margin:0 auto 24px;background:#fff;display:flex;flex-direction:column;align-items:center;
               justify-content:center;text-align:center;padding:20mm}
        .sheet img{width:22mm}
        h1{font-size:40pt;margin:6mm 0 2mm}
        .lok{font-size:18pt;color:#475569;margin:0 0 12mm}
        .qr{border:3px solid #0f172a;border-radius:8mm;padding:8mm}
        .qr svg{width:110mm;height:110mm;display:block}
        .cta{font-size:20pt;font-weight:700;margin:12mm 0 3mm}
        .note{font-size:12pt;color:#64748b;max-width:140mm;line-height:1.5}
        @media print{body{background:#fff}.bar{display:none}.sheet{margin:0}}
    </style>
</head>
<body>
    <div class="bar">
        <button onclick="window.print()">Cetak</button>
    </div>
    <div class="sheet">
        <img src="{{ asset('KPN123.png') }}" alt="">
        <h1>Buku Tamu</h1>
        <p class="lok">{{ $lokasi->nama }}</p>
        <div class="qr">{!! $svg !!}</div>
        <p class="cta">Scan untuk mengisi buku tamu</p>
        <p class="note">Lapor ke resepsionis terlebih dahulu, lalu arahkan kamera HP ke kode QR di atas dan isi formulir yang muncul. Tidak perlu login dan tidak perlu memasang aplikasi.</p>
    </div>
</body>
</html>
