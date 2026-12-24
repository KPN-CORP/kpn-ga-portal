@php
    // Format mengikuti Laporan Pekerjaan Mingguan vendor (sampul, Weekly Report, A-B, pekerjaan, rencana, C dokumentasi).
    $tgl = $sabtu->tanggal->locale('id')->isoFormat('dddd, D MMMM Y');
    $besok = $sabtu->tanggal->copy()->addDay()->locale('id')->isoFormat('D MMMM Y');
    $vendorNama = trim($vendor['vendor_nama'] ?? '');
    $pelapor = trim($vendor['vendor_pelapor'] ?? '') ?: $sabtu->nama_supervisor;
    $jabatan = trim($vendor['vendor_jabatan'] ?? '') ?: 'Supervisor' . ($vendorNama ? ' - ' . $vendorNama : '');
    // Ukuran dihitung sendiri supaya foto tegak maupun mendatar tidak gepeng di dompdf
    $gambar = function ($path, $maxW, $maxH) {
        $file = $path ? storage_path('app/private/' . $path) : null;
        $info = $file && is_file($file) ? @getimagesize($file) : false;
        if (!$info) return '<span class="kosong">Tidak ada foto</span>';
        $s = min($maxW / $info[0], $maxH / $info[1]);
        return '<img src="' . e($file) . '" width="' . (int) ($info[0] * $s) . '" height="' . (int) ($info[1] * $s) . '">';
    };
    // "Shampoing karpet" + "sisi timur" + "Lantai 46" -> "Shampoing karpet sisi timur lantai 46"
    $judul = function ($p) {
        $t = trim($p->nama);
        if ($p->jenis_id && $p->lokasi && stripos($t, $p->lokasi) === false) $t .= ' ' . trim($p->lokasi);
        if (stripos($t, 'lantai') === false) $t .= $p->lantai ? ' ' . mb_strtolower($p->lantai->nama) : ' all lantai';
        return $t;
    };
    $rencana = array_filter(array_map('trim', explode("\n", (string) $sabtu->rencana)));
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Pekerjaan Mingguan {{ $sabtu->tanggal->format('d-m-Y') }}</title>
    <style>
        @page { margin: 40px 48px; }
        body { font-family: "Times New Roman", Times, serif; font-size: 12px; color: #000; }
        table { width: 100%; border-collapse: collapse; }
        .cover { page-break-after: always; text-align: center; padding-top: 250px; }
        .cover h1 { font-size: 26px; margin: 0 0 70px; font-family: Helvetica, Arial, sans-serif; }
        .cover h2 { font-size: 20px; margin: 0 0 12px; font-family: Helvetica, Arial, sans-serif; }
        .cover .bingkai { width: 78%; margin: 0 auto; border: 4px double #000; padding: 22px 18px 40px; text-align: left; }
        .cover td { padding: 4px 0; font-family: Helvetica, Arial, sans-serif; font-weight: bold; font-size: 12px; }
        .wr { text-align: center; font-size: 15px; font-weight: bold; margin: 0 0 18px; }
        .info td { padding: 1px 0; font-size: 12px; }
        .judul { background: #f00; color: #3d0000; font-family: Helvetica, Arial, sans-serif; font-weight: bold; font-size: 11.5px; padding: 6px 12px; border: 1px solid #000; }
        .kotak { border: 1px solid #000; border-top: 0; padding: 10px 24px 16px; margin-bottom: 18px; }
        .kotak ol { margin: 0; padding-left: 22px; } .kotak li { margin-bottom: 2px; }
        .mp b { display: block; margin: 6px 0 2px; }
        .mp div { margin-left: 22px; font-family: Helvetica, Arial, sans-serif; }
        .foto { margin-bottom: 0; page-break-inside: avoid; }
        .foto td, .foto th { border: 1px solid #000; text-align: center; padding: 5px; }
        .foto th { font-family: Helvetica, Arial, sans-serif; font-size: 11.5px; }
        .foto .nama { text-align: left; font-weight: normal; padding: 5px 10px; }
        .brief td { border: 1px solid #000; text-align: center; padding: 8px; vertical-align: top; }
        .kosong { color: #94a3b8; }
        .ttd { margin-top: 60px; page-break-inside: avoid; }
    </style>
</head>
<body>
    <div class="cover">
        @if($vendorNama)<h1>{{ $vendorNama }}</h1>@endif
        <h2>Laporan Pekerjaan Mingguan</h2>
        <div class="bingkai">
            <table>
                <tr><td style="width:44%">Area</td><td>: {{ $sabtu->area }}</td></tr>
                @if(!empty($vendor['vendor_gm']))<tr><td>General Manager</td><td>: {{ $vendor['vendor_gm'] }}</td></tr>@endif
                @if(!empty($vendor['vendor_om']))<tr><td>Operation Manager</td><td>: {{ $vendor['vendor_om'] }}</td></tr>@endif
                <tr><td>Supervisor</td><td>: {{ $sabtu->nama_supervisor }}</td></tr>
                <tr><td>Tanggal</td><td>: {{ $tgl }}</td></tr>
                <tr><td>Dilaporkan Oleh</td><td>: {{ $pelapor }}</td></tr>
            </table>
        </div>
    </div>

    <div class="wr">Weekly Report</div>
    <table class="info" style="width:60%;margin-bottom:4px">
        <tr><td style="width:150px">Area</td><td>: {{ $sabtu->area }}</td></tr>
        <tr><td>Hari / Tanggal</td><td>: {{ $tgl }}</td></tr>
    </table>

    <div class="judul">A.&nbsp;&nbsp; Laporan Kehadiran Man Power</div>
    <div class="kotak mp">
        <b>1.&nbsp; Shift 1</b>
        <div>&bull;&nbsp; {{ $sabtu->nama_supervisor }} [Supervisor]</div>
        <div>&bull;&nbsp; {{ $sabtu->mp_shift1 }} MP [Service Operator]</div>
        <b style="margin-top:16px">2.&nbsp; Shift 2</b>
        <div>&bull;&nbsp; {{ $sabtu->mp_shift2 }} MP [Service Operator]</div>
    </div>

    <div class="judul">B.&nbsp;&nbsp; Dokumentasi Briefing</div>
    <table class="brief" style="margin-bottom:18px">
        <tr>
            <td style="width:50%">Shift Pagi<br><br>{!! $gambar($sabtu->foto_pagi, 290, 220) !!}</td>
            <td style="width:50%">Shift Siang<br><br>{!! $gambar($sabtu->foto_siang, 290, 220) !!}</td>
        </tr>
    </table>

    <div style="page-break-before: always"></div>
    <div class="judul">Pekerjaan yang dilakukan hari ini :</div>
    <div class="kotak">@if($sabtu->pekerjaan->isNotEmpty())<ol>
        @foreach($sabtu->pekerjaan as $p)<li>{{ $judul($p) }}</li>@endforeach
    </ol>@else - @endif</div>

    <div class="judul">Rencana pekerjaan tanggal {{ $besok }} :</div>
    <div class="kotak">@if($rencana)<ol>@foreach($rencana as $r)<li>{{ $r }}</li>@endforeach</ol>@else - @endif</div>

    @if($sabtu->pekerjaan->isNotEmpty())
        <div style="page-break-before: always"></div>
        <div class="judul">C.&nbsp;&nbsp; Dokumentasi Pekerjaan</div>
        @foreach($sabtu->pekerjaan as $p)
            <table class="foto">
                <tr><td colspan="3" class="nama">{{ $loop->iteration }}.&nbsp; {{ $judul($p) }}</td></tr>
                <tr><th style="width:33.3%">Before</th><th style="width:33.3%">Progress</th><th style="width:33.3%">After</th></tr>
                <tr>@foreach(['foto_before', 'foto_progress', 'foto_after'] as $f)<td>{!! $gambar($p->$f, 205, 190) !!}</td>@endforeach</tr>
            </table>
        @endforeach
    @endif

    <div class="ttd">Dibuat Oleh,<br><br><br><br>{{ $pelapor }}<br>{{ $jabatan }}</div>
</body>
</html>
