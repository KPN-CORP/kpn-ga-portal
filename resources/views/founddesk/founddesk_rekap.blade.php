@extends('layouts.app-sidebar')

@section('title', 'Rekap Barang Temuan')

@section('sidebar_navigation')
@include('founddesk.founddesk_sidebar')
@endsection

@push('styles')
@include('founddesk.founddesk_styles')
@endpush

@section('content')
@php
    $fmt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->locale('id')->translatedFormat('d M') : '-';
    $blocks = [
        ['Per lokasi', 'Lokasi', $rekap['by_location']],
        ['Per kategori', 'Kategori', $rekap['by_category']],
    ];
@endphp
<div class="fd">
    @include('founddesk.founddesk_flash')

    <div class="fd-hd">
        <h1>Rekap bulanan</h1>
        <button class="fd-btn gh fd-noprint" type="button" onclick="window.print()"><i class="fas fa-print"></i>Cetak</button>
        <a class="fd-btn fd-noprint" href="{{ route('founddesk.rekap.export', request()->query()) }}"><i class="fas fa-download"></i>Unduh CSV</a>
    </div>

    <form method="GET" action="{{ route('founddesk.rekap') }}" class="fd-g3 fd-noprint" id="fdRekapForm">
        <select class="fd-in" name="month" aria-label="Bulan">
            @foreach($months as $ym => $label)<option value="{{ $ym }}" @selected($rekap['month'] === $ym)>{{ $label }}</option>@endforeach
        </select>
        <select class="fd-in" name="location_id" aria-label="Lokasi">
            <option value="">Semua lokasi</option>
            @foreach($locations as $l)<option value="{{ $l->id }}" @selected(request('location_id') == $l->id)>{{ $l->name }}</option>@endforeach
        </select>
        <select class="fd-in" name="category_id" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
    </form>

    <div class="fd-strip n4">
        <div><span>Ditemukan</span><b>{{ $rekap['total'] }}</b></div>
        <div><span>Diserahkan</span><b>{{ $rekap['handed'] }}</b></div>
        <div><span>Masih tersimpan</span><b>{{ $rekap['stored'] }}</b></div>
        <div><span>Lewat {{ \App\Http\Controllers\Founddesk\FounddeskController::STORAGE_LIMIT_DAYS }} hari</span><b style="color:var(--amb)">{{ $rekap['overdue'] }}</b></div>
    </div>

    <div class="fd-g2">
        @foreach($blocks as [$title, $head, $rows])
        <div class="fd-card">
            <h3>{{ $title }}</h3>
            <table class="fd-tbl">
                <thead><tr><th>{{ $head }}</th><th>Proporsi</th><th>Temuan</th><th>Serah</th><th>Simpan</th></tr></thead>
                <tbody>
                @forelse($rows as $r)
                    <tr style="cursor:default">
                        <td>{{ $r['name'] }}</td>
                        <td style="min-width:110px"><div class="fd-bar2"><i style="width:{{ $r['total'] ? $r['handed'] / $r['total'] * 100 : 0 }}%"></i><u style="width:{{ $r['total'] ? $r['stored'] / $r['total'] * 100 : 0 }}%"></u></div></td>
                        <td>{{ $r['total'] }}</td><td>{{ $r['handed'] }}</td><td>{{ $r['stored'] }}</td>
                    </tr>
                @empty
                    <tr style="cursor:default"><td colspan="5" class="fd-mt" style="text-align:center">Tidak ada data pada bulan ini.</td></tr>
                @endforelse
                    <tr style="cursor:default"><td><b>Total</b></td><td></td><td><b>{{ $rekap['total'] }}</b></td><td><b>{{ $rekap['handed'] }}</b></td><td><b>{{ $rekap['stored'] }}</b></td></tr>
                </tbody>
            </table>
        </div>
        @endforeach
    </div>

    <div class="fd-card">
        <h3>Penyerahan bulan ini</h3>
        <table class="fd-tbl">
            <thead><tr><th>Kode</th><th>Barang</th><th>Diserahkan</th><th>Penerima</th><th>Petugas</th></tr></thead>
            <tbody>
            @forelse($rekap['dispositions'] as $d)
                <tr onclick="location.href='{{ route('founddesk.disposition.show', $d->id) }}'">
                    <td>{{ $d->item->item_code ?? '-' }}</td><td>{{ $d->item->name ?? '-' }}</td>
                    <td>{{ $fmt($d->disposition_date) }}</td><td>{{ $d->recipient_name }}</td><td>{{ $d->creator->name ?? '-' }}</td>
                </tr>
            @empty
                <tr style="cursor:default"><td colspan="5" class="fd-mt" style="text-align:center">Belum ada penyerahan pada bulan ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('#fdRekapForm select').forEach(s => s.addEventListener('change', () => document.getElementById('fdRekapForm').submit()));
</script>
@endpush
