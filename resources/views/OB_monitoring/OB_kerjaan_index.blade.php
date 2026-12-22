@extends('layouts.OB_sidebar')
@section('title', 'Setting Kerjaan')
@section('aksi')
    <a class="fd-btn" href="{{ route('OB_kerjaan.create', array_filter(['lantai' => $lantaiId])) }}"><i class="fas fa-plus"></i>Tambah kerjaan</a>
@endsection
@section('content')
    @php
        $shift = fn ($k) => $k->shift === 'keduanya' ? 'Pagi & Siang' : ucfirst($k->shift);
        $frek  = fn ($k) => $k->frekuensi === 'mingguan' ? 'Mingguan (Sabtu)' : 'Harian';
        $nomor = fn ($k) => $k->lantai->sortBy('urutan')->pluck('nomor')->implode(', ');
        $orang = fn ($k) => $k->petugas->isEmpty() ? 'Semua OB' : $k->petugas->sortBy('name')->pluck('name')->implode(', ');
    @endphp
    <nav class="fd-seg" aria-label="Lantai">
        <a href="{{ route('OB_kerjaan.index') }}" class="{{ $lantaiId ? '' : 'on' }}">Semua</a>
        @foreach($lantai as $l)<a href="{{ route('OB_kerjaan.index', ['lantai' => $l->id]) }}" class="{{ $lantaiId === $l->id ? 'on' : '' }}">{{ $l->nomor }}</a>@endforeach
    </nav>
    <details class="fd-sec">
        <summary>Salin dari lantai lain</summary>
        <form class="ob-stack" method="POST" action="{{ route('OB_kerjaan.salin') }}" style="margin-top:12px;max-width:520px">
            @csrf
            <div class="ob-g2">
                @foreach(['dari' => 'Dari', 'ke' => 'Ke'] as $f => $label)
                    <label class="fd-l">{{ $label }}<select class="fd-in" name="{{ $f }}" required><option value="">Pilih</option>
                        @foreach($lantai as $l)<option value="{{ $l->id }}" @selected($f === 'ke' && $lantaiId === $l->id)>{{ $l->nama }}</option>@endforeach
                    </select></label>
                @endforeach
            </div>
            <button class="fd-btn">Salin</button>
        </form>
    </details>
    <div class="fd-lst">
        <div class="fd-dsk">
            <table class="fd-tbl">
                <thead><tr><th>Kerjaan</th><th>Kategori</th><th>Metode</th><th>Lantai</th><th>Petugas</th><th>Shift</th><th>Frekuensi</th><th>Aktif</th></tr></thead>
                <tbody>
                @foreach($kerjaan as $k)
                    <tr style="cursor:default">
                        <td><a href="{{ route('OB_kerjaan.edit', $k) }}" style="color:inherit"><b>{{ $k->nama }}</b></a>@if($k->jenis) <span class="fd-chip diserahkan">{{ $k->jenis->nama }}</span>@endif</td>
                        <td>{{ $k->kategori->nama ?? '-' }}</td><td>{{ $k->metode->nama ?? '-' }}</td><td>{{ $nomor($k) }}</td><td>@if($k->petugas->isEmpty())<span class="fd-mt">Semua OB</span>@else{{ $orang($k) }}@endif</td><td>{{ $shift($k) }}</td><td>{{ $frek($k) }}</td>
                        <td>@include('OB_monitoring.OB_kerjaan_saklar')</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="fd-mob">
            @foreach($kerjaan as $k)
                <div class="fd-it" style="cursor:default">
                    <a class="ob-grow" href="{{ route('OB_kerjaan.edit', $k) }}" style="color:inherit"><b style="font-size:14.5px">{{ $k->nama }}</b>
                        <p class="fd-mt">{{ collect([$k->kategori?->nama, $k->metode?->nama, $shift($k), $frek($k)])->filter()->implode(', ') }}</p>
                        <p class="fd-mt">Lantai {{ $nomor($k) }}, {{ $orang($k) }}</p>
                        @if($k->jenis)<span class="fd-chip diserahkan" style="margin-top:6px">{{ $k->jenis->nama }}</span>@endif
                    </a>
                    @include('OB_monitoring.OB_kerjaan_saklar')
                </div>
            @endforeach
        </div>
        @if($kerjaan->isEmpty())<div class="fd-empty">Belum ada kerjaan. Tekan Tambah kerjaan untuk mulai mengisi.</div>@endif
    </div>
@endsection
