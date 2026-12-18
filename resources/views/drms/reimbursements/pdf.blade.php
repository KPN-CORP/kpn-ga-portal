<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $reimb->reimburse_no }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: 'Helvetica', Arial, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0; }
        h2 { font-size: 12px; margin: 16px 0 4px; }
        .muted { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; }
        .grid th, .grid td { border: 1px solid #d1d5db; padding: 5px 6px; text-align: left; vertical-align: top; }
        .grid th { background: #f3f4f6; font-size: 10px; text-transform: uppercase; }
        .grid tfoot td { font-weight: bold; background: #f9fafb; }
        .r { text-align: right !important; }
        .c { text-align: center !important; }
        .head td { padding: 1px 0; vertical-align: top; }
        .banner { margin: 10px 0; padding: 6px 8px; border: 1px solid #f59e0b; background: #fffbeb; color: #92400e; font-weight: bold; text-align: center; }
        .summary { width: 45%; margin-left: auto; margin-top: 12px; }
        .summary td { padding: 3px 6px; }
        .summary .total td { border-top: 2px solid #111827; font-weight: bold; font-size: 12px; }
        .sign { margin-top: 28px; }
        .sign td { width: 33%; text-align: center; vertical-align: top; padding: 0 8px; }
        .sign .line { margin-top: 52px; border-top: 1px solid #374151; padding-top: 3px; }
    </style>
</head>
<body>
@php
    $fmt = fn ($n) => number_format((float) $n, 0, ',', '.');
    $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $expenses = $items->where('source_type', 'expense')->values();
    $fuels = $items->where('source_type', 'fuel')->values();
    $byCat = $items->groupBy('category')->map->sum('amount');
    $catLabels = \App\Models\Drms\ReimbursementItem::CATEGORIES;
    $logo = public_path('KPN123.png');
@endphp

<table class="head">
    <tr>
        <td style="width:60%">
            @if(is_file($logo))<img src="{{ $logo }}" style="height:28px; margin-bottom:4px;"><br>@endif
            <h1>Pengajuan Reimburse Driver</h1>
            <span class="muted">{{ $reimb->reimburse_no }}</span>
        </td>
        <td style="width:40%">
            <table class="head">
                <tr><td style="width:80px">Status</td><td>: <b>{{ $reimb->status_label }}</b></td></tr>
                <tr><td>Diajukan</td><td>: {{ $reimb->submitted_at?->translatedFormat('d M Y H:i') }}</td></tr>
                @if($reimb->reviewed_at)
                <tr><td>Disetujui</td><td>: {{ $reimb->reviewed_at->translatedFormat('d M Y H:i') }}</td></tr>
                @endif
                <tr><td>Dicetak</td><td>: {{ now()->translatedFormat('d M Y H:i') }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="head" style="margin-top:10px">
    <tr><td style="width:110px">Nama Driver</td><td>: {{ optional($reimb->driver)->name ?? '-' }}{{ optional($reimb->driver)->phone ? ' (' . $reimb->driver->phone . ')' : '' }}</td></tr>
    <tr><td>Business Unit</td><td>: {{ optional($reimb->businessUnit)->nama_bisnis_unit ?? '-' }}</td></tr>
    <tr><td>Periode</td><td>: {{ $reimb->period_start?->translatedFormat('d M Y') }} – {{ $reimb->period_end?->translatedFormat('d M Y') }}</td></tr>
    @if($reimb->notes)<tr><td>Catatan driver</td><td>: {{ $reimb->notes }}</td></tr>@endif
</table>

@if($reimb->status === 'submitted')
    <div class="banner">MENUNGGU PERSETUJUAN ADMIN — belum final</div>
@endif

@if($expenses->isNotEmpty())
<h2>A. Pengeluaran (Tol, Parkir, Cuci, Lainnya)</h2>
<table class="grid">
    <thead>
        <tr>
            <th class="c" style="width:22px">No</th>
            <th style="width:62px">Tanggal</th>
            <th style="width:62px">Kategori</th>
            <th>Keterangan</th>
            <th style="width:120px">Perjalanan</th>
            <th class="r" style="width:80px">Nominal (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($expenses as $i => $it)
        <tr>
            <td class="c">{{ $i + 1 }}</td>
            <td>{{ $it->item_date->format('d/m/Y') }}</td>
            <td>{{ $it->category_label }}</td>
            <td>{{ $it->description ?: '-' }}</td>
            <td>{{ $it->request ? '#' . $it->request->request_no : '-' }}</td>
            <td class="r">{{ $fmt($it->amount) }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr><td colspan="5" class="r">Subtotal Pengeluaran</td><td class="r">{{ $fmt($expenses->sum('amount')) }}</td></tr>
    </tfoot>
</table>
@endif

@if($fuels->isNotEmpty())
<h2>{{ $expenses->isNotEmpty() ? 'B' : 'A' }}. BBM / Charging</h2>
<table class="grid">
    <thead>
        <tr>
            <th class="c" style="width:22px">No</th>
            <th style="width:62px">Tanggal</th>
            <th style="width:62px">Jenis</th>
            <th>Kendaraan</th>
            <th class="r" style="width:60px">Jumlah</th>
            <th class="r" style="width:70px">Harga/Unit</th>
            <th class="r" style="width:80px">Nominal (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($fuels as $i => $it)
        <tr>
            <td class="c">{{ $i + 1 }}</td>
            <td>{{ $it->item_date->format('d/m/Y') }}</td>
            <td>{{ $it->category_label }}</td>
            <td>{{ $it->vehicle ? trim($it->vehicle->type . ' ' . $it->vehicle->plate_number) : ($it->description ?: '-') }}</td>
            <td class="r">{{ $it->quantity ? $qty($it->quantity) . ' ' . $it->unit_label : '-' }}</td>
            <td class="r">{{ $it->unit_price ? $fmt($it->unit_price) : '-' }}</td>
            <td class="r">{{ $fmt($it->amount) }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr><td colspan="6" class="r">Subtotal BBM / Charging</td><td class="r">{{ $fmt($fuels->sum('amount')) }}</td></tr>
    </tfoot>
</table>
@endif

<table class="summary">
    @foreach($catLabels as $key => $label)
        @if(($byCat[$key] ?? 0) > 0)
            <tr><td>{{ $label }}</td><td class="r">Rp {{ $fmt($byCat[$key]) }}</td></tr>
        @endif
    @endforeach
    <tr class="total">
        <td>{{ $reimb->status === 'approved' ? 'Total Disetujui' : 'Total Diajukan' }}</td>
        <td class="r">Rp {{ $fmt($items->sum('amount')) }}</td>
    </tr>
</table>

@if($rejectedCount > 0)
    <p class="muted" style="margin-top:6px">* {{ $rejectedCount }} item ditolak admin dan tidak dicantumkan.</p>
@endif
@if($reimb->admin_notes)
    <p style="margin-top:4px">Catatan admin: {{ $reimb->admin_notes }}</p>
@endif

<table class="sign">
    <tr>
        <td>Diajukan oleh,<div class="line">{{ optional($reimb->driver)->name ?? '-' }}<br><span class="muted">Driver</span></div></td>
        <td>Disetujui oleh,<div class="line">{{ $reimb->status === 'approved' ? (optional($reimb->reviewer)->name ?? '-') : '' }}&nbsp;<br><span class="muted">Admin DRMS</span></div></td>
        <td>Diketahui oleh,<div class="line">&nbsp;<br><span class="muted">Finance</span></div></td>
    </tr>
</table>
</body>
</html>
