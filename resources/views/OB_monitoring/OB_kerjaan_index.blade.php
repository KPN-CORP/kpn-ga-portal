@extends('layouts.OB_sidebar')
@section('title', 'Setting Kerjaan')
@section('aksi')
    <a class="fd-btn" href="{{ route('OB_kerjaan.create', array_filter(['lantai' => $lantaiId])) }}"><i class="fas fa-plus"></i>Tambah kerjaan</a>
@endsection
@section('content')
    @php
        $shift = fn ($k) => $k->shift === 'keduanya' ? 'Pagi & Siang' : ucfirst($k->shift);
        $frek  = fn ($k) => \App\Models\OB\OB_Kerjaan::FREKUENSI[$k->frekuensi] ?? $k->frekuensi;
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
                        <td><a href="{{ route('OB_kerjaan.edit', $k) }}" title="Ubah kerjaan"><b>{{ $k->nama }}</b></a>@if($k->jenis) <span class="fd-chip diserahkan">{{ $k->jenis->nama }}</span>@endif</td>
                        <td>{{ $k->kategori->nama ?? '-' }}</td><td>{{ $k->metode->nama ?? '-' }}</td><td>{{ $nomor($k) }}</td><td>@if($k->petugas->isEmpty())<span class="fd-mt">Semua OB</span>@else{{ $orang($k) }}@endif<div style="margin-top:6px">@include('OB_monitoring.OB_kerjaan_tombol_ob')</div></td><td>{{ $shift($k) }}</td><td>{{ $frek($k) }}</td>
                        <td>@include('OB_monitoring.OB_kerjaan_saklar')</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="fd-mob">
            @foreach($kerjaan as $k)
                <div class="fd-it" style="cursor:default">
                    <div class="ob-grow"><a href="{{ route('OB_kerjaan.edit', $k) }}" style="display:block;color:inherit"><b style="font-size:14.5px">{{ $k->nama }}</b>
                        <p class="fd-mt">{{ collect([$k->kategori?->nama, $k->metode?->nama, $shift($k), $frek($k)])->filter()->implode(', ') }}</p>
                        <p class="fd-mt">Lantai {{ $nomor($k) }}, {{ $orang($k) }}</p>
                        @if($k->jenis)<span class="fd-chip diserahkan" style="margin-top:6px">{{ $k->jenis->nama }}</span>@endif
                    </a><div style="margin-top:8px">@include('OB_monitoring.OB_kerjaan_tombol_ob')</div></div>
                    @include('OB_monitoring.OB_kerjaan_saklar')
                </div>
            @endforeach
        </div>
        @if($kerjaan->isEmpty())<div class="fd-empty">Belum ada kerjaan. Tekan Tambah kerjaan untuk mulai mengisi.</div>@endif
    </div>

    {{-- Satu dialog untuk semua kerjaan; diisi oleh OB_script saat tombol Atur OB ditekan --}}
    <dialog class="ob-dlg" id="OB_atur" aria-labelledby="OB_atur_nama">
        <form class="ob-stack" method="POST">
            @csrf @method('PUT')
            <div><h2 id="OB_atur_nama" style="margin:0;font-size:16px;font-weight:700"></h2>
                <p class="fd-mt">Centang OB yang mengerjakan, boleh lebih dari satu. Tanpa centang, kerjaan ini berlaku untuk semua OB di lantainya.</p></div>
            <div class="ob-cek" style="max-height:45vh;overflow:auto">
                @forelse($ob as $u)<label @unless(in_array($u->id, $berakses, true)) data-lama @endunless><input type="checkbox" name="petugas[]" value="{{ $u->id }}">{{ $u->name }}</label>
                @empty<span class="fd-mt">Belum ada akun OB. Superadmin menambahkannya di menu Akses.</span>@endforelse
            </div>
            <div class="ob-row"><button class="fd-btn">Simpan</button><button type="button" class="fd-btn gh" data-tutup>Batal</button></div>
        </form>
    </dialog>
@endsection
