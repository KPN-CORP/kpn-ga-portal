@php
    $tgl = $sabtu->tanggal->locale('id')->isoFormat('dddd, D MMMM Y');
    // Ukuran dihitung sendiri supaya foto tegak maupun mendatar tidak gepeng di dompdf
    $gambar = function ($path, $maxW, $maxH) {
        $file = $path ? storage_path('app/private/' . $path) : null;
        $info = $file && is_file($file) ? @getimagesize($file) : false;
        if (!$info) return '<span class="kosong">Tidak ada foto</span>';
        $s = min($maxW / $info[0], $maxH / $info[1]);
        return '<img src="' . e($file) . '" width="' . (int) ($info[0] * $s) . '" height="' . (int) ($info[1] * $s) . '">';
    };
    $rencana = array_filter(array_map('trim', explode("\n", (string) $sabtu->rencana)));
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Pekerjaan Mingguan {{ $sabtu->tanggal->format('d-m-Y') }}</title>
    <style>
        @page { margin: 36px 40px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; }
        .cover { page-break-after: always; text-align: center; padding-top: 230px; }
        .cover h1 { font-size: 27px; margin: 14px 0 4px; color: #0E1B18; }
        .cover h2 { font-size: 17px; margin: 0 0 34px; font-weight: normal; color: #0B6B57; }
        .cover table { width: 74%; margin: 0 auto; border: 2px solid #0B6B57; text-align: left; font-size: 13px; }
        .cover td { padding: 9px 16px; }
        .judul { background: #0B6B57; color: #fff; font-weight: bold; font-size: 12px; padding: 7px 10px; }
        .kotak { border: 1px solid #94a3b8; padding: 9px 12px; margin-bottom: 14px; }
        .kotak ol { margin: 0; padding-left: 22px; } .kotak li { margin-bottom: 3px; }
        .foto { margin-bottom: 12px; page-break-inside: avoid; }
        .foto td, .foto th { border: 1px solid #94a3b8; text-align: center; padding: 5px; }
        .foto .nama { text-align: left; font-weight: bold; background: #DDF1EB; }
        .kosong { color: #94a3b8; }
        .ttd { margin-top: 30px; page-break-inside: avoid; }
    </style>
</head>
<body>
    <div class="cover">
        <img src="{{ public_path('KPN123.png') }}" height="64">
        <h1>Laporan Pekerjaan Mingguan</h1>
        <h2>Monitoring Office Boy</h2>
        <table>
            <tr><td style="width:120px">Area</td><td>: <b>{{ $sabtu->area }}</b></td></tr>
            <tr><td>Supervisor</td><td>: <b>{{ $sabtu->nama_supervisor }}</b></td></tr>
            <tr><td>Tanggal</td><td>: <b>{{ $tgl }}</b></td></tr>
        </table>
    </div>

    <div class="judul">A. Kehadiran Man Power</div>
    <div class="kotak">Supervisor: {{ $sabtu->nama_supervisor }}<br>Shift 1: <b>{{ $sabtu->mp_shift1 }}</b> orang<br>Shift 2: <b>{{ $sabtu->mp_shift2 }}</b> orang</div>

    <div class="judul">B. Dokumentasi Briefing</div>
    <table class="foto">
        <tr><th style="width:50%">Pagi</th><th style="width:50%">Siang</th></tr>
        <tr><td>{!! $gambar($sabtu->foto_pagi, 300, 210) !!}</td><td>{!! $gambar($sabtu->foto_siang, 300, 210) !!}</td></tr>
    </table>

    <div class="judul">C. Pekerjaan yang Dilakukan</div>
    <div class="kotak"><ol>
        @foreach($sabtu->pekerjaan as $p)<li>{{ $p->nama }} ({{ $p->nama_lantai }}{{ $p->jenis_id && $p->lokasi ? ', ' . $p->lokasi : '' }})@if($p->jenis) - {{ $p->jenis->nama }}@endif</li>@endforeach
    </ol></div>

    <div class="judul">D. Rencana Pekerjaan Berikutnya</div>
    <div class="kotak">@if($rencana)<ol>@foreach($rencana as $r)<li>{{ $r }}</li>@endforeach</ol>@else - @endif</div>

    <div class="judul" style="page-break-before: always; margin-bottom: 8px">E. Dokumentasi Pekerjaan</div>
    @foreach($sabtu->pekerjaan as $p)
        <table class="foto">
            <tr><td colspan="3" class="nama">{{ $loop->iteration }}. {{ $p->nama }} - {{ $p->nama_lantai }}</td></tr>
            <tr><th style="width:33.3%">Before</th><th style="width:33.3%">Progress</th><th style="width:33.3%">After</th></tr>
            <tr>@foreach(['foto_before', 'foto_progress', 'foto_after'] as $f)<td>{!! $gambar($p->$f, 205, 190) !!}</td>@endforeach</tr>
        </table>
    @endforeach

    <div class="ttd">Dibuat oleh,<br><br><br><br><br><b>{{ $sabtu->nama_supervisor }}</b><br>Supervisor</div>
</body>
</html>
