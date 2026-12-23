@extends('layouts.OB_sidebar')
@section('title', 'Laporan Sabtu')
@section('content')
    <form class="fd-sec" method="POST" action="{{ route('OB_sabtu.store') }}">
        @csrf
        <h2 style="margin:0">Buat laporan</h2>
        <div class="ob-g2">
            <label class="fd-l">Tanggal<input class="fd-in" type="date" name="tanggal" required max="{{ today()->toDateString() }}" value="{{ old('tanggal', $tanggal->toDateString()) }}"></label>
            <label class="fd-l">Area<select class="fd-in" name="area" required>@foreach($area as $a)<option @selected(old('area') === $a->nama)>{{ $a->nama }}</option>@endforeach</select></label>
        </div>
        <button class="fd-btn block">Mulai isi</button>
    </form>
    <details class="fd-sec ob-ident" @if(!$vendor['vendor_nama'] || $errors->hasAny(array_keys($vendor))) open @endif>
        <summary><b>Identitas di PDF</b> <span class="fd-mt">{{ $vendor['vendor_nama'] ?: 'belum diisi' }}{{ $vendor['vendor_gm'] ? ' · GM ' . $vendor['vendor_gm'] : '' }}</span></summary>
        <form class="ob-stack" method="POST" action="{{ route('OB_sabtu.identitas') }}" style="margin-top:12px">
            @csrf @method('PUT')
            <p class="fd-mt" style="margin:0">Dicetak di sampul dan tanda tangan PDF. Area dan tanggal diambil dari tiap laporan.</p>
            @php($vv = fn ($k) => old($k, $vendor[$k]))
            <label class="fd-l">Judul sampul (nama perusahaan)<input class="fd-in" name="vendor_nama" maxlength="100" placeholder="PT MAHA SAMAGATA LESTARI" value="{{ $vv('vendor_nama') }}"></label>
            <div class="ob-g2">
                <label class="fd-l">General Manager<input class="fd-in" name="vendor_gm" maxlength="100" placeholder="kosong = tidak dicetak" value="{{ $vv('vendor_gm') }}"></label>
                <label class="fd-l">Operation Manager<input class="fd-in" name="vendor_om" maxlength="100" placeholder="kosong = tidak dicetak" value="{{ $vv('vendor_om') }}"></label>
            </div>
            <label class="fd-l"><span>Supervisor <small class="fd-mt">nama bawaan saat membuat laporan baru; tetap bisa diubah per laporan</small></span><input class="fd-in" name="vendor_supervisor" maxlength="100" placeholder="kosong = nama akun yang membuat" value="{{ $vv('vendor_supervisor') }}"></label>
            <label class="fd-l"><span>Dilaporkan oleh <small class="fd-mt">juga nama di tanda tangan</small></span><input class="fd-in" name="vendor_pelapor" maxlength="100" placeholder="kosong = sama dengan supervisor laporan" value="{{ $vv('vendor_pelapor') }}"></label>
            <label class="fd-l">Jabatan di tanda tangan<input class="fd-in" name="vendor_jabatan" maxlength="150" placeholder="kosong = Supervisor - {judul sampul}" value="{{ $vv('vendor_jabatan') }}"></label>

            <div class="ob-vprev">
                <b>Contoh di PDF</b>
                <div>{{ $vv('vendor_nama') ?: '(judul sampul kosong)' }}</div>
                <div>General Manager : {{ $vv('vendor_gm') ?: '-' }} &nbsp;·&nbsp; Operation Manager : {{ $vv('vendor_om') ?: '-' }}</div>
                <div>Supervisor : {{ $vv('vendor_supervisor') ?: auth()->user()->name }} &nbsp;·&nbsp; Dilaporkan Oleh : {{ $vv('vendor_pelapor') ?: ($vv('vendor_supervisor') ?: auth()->user()->name) }}</div>
                <div>Tanda tangan: {{ $vv('vendor_pelapor') ?: ($vv('vendor_supervisor') ?: auth()->user()->name) }} / {{ $vv('vendor_jabatan') ?: 'Supervisor' . ($vv('vendor_nama') ? ' - ' . $vv('vendor_nama') : '') }}</div>
            </div>
            <button class="fd-btn block">Simpan identitas</button>
        </form>
    </details>
    <div class="fd-lst">
        <div class="fd-dsk">
            <table class="fd-tbl">
                <thead><tr><th>Tanggal</th><th>Area</th><th>Supervisor</th><th>Pekerjaan</th><th>Status</th></tr></thead>
                <tbody>
                @foreach($laporan as $l)
                    <tr onclick="location.href='{{ route('OB_sabtu.edit', $l) }}'">
                        <td><a href="{{ route('OB_sabtu.edit', $l) }}" style="color:inherit"><b>{{ $l->tanggal->locale('id')->isoFormat('dddd, D MMMM Y') }}</b></a></td>
                        <td>{{ $l->area }}</td><td>{{ $l->nama_supervisor }}</td><td>{{ $l->pekerjaan_count }}</td>
                        <td>@include('OB_monitoring.OB_sabtu_status')</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="fd-mob">
            @foreach($laporan as $l)
                <a class="fd-it" href="{{ route('OB_sabtu.edit', $l) }}" style="color:inherit">
                    <div class="ob-grow"><b style="font-size:14.5px">{{ $l->tanggal->locale('id')->isoFormat('dddd, D MMMM Y') }}</b>
                        <p class="fd-mt">{{ $l->area }}, {{ $l->nama_supervisor }}, {{ $l->pekerjaan_count }} pekerjaan</p>
                        <div style="margin-top:6px">@include('OB_monitoring.OB_sabtu_status')</div></div>
                    <i class="fas fa-chevron-right" style="color:var(--mut)"></i>
                </a>
            @endforeach
        </div>
        @if($laporan->isEmpty())<div class="fd-empty">Belum ada laporan.</div>@endif
        @if($laporan->hasPages())<div class="fd-pg">{{ $laporan->links() }}</div>@endif
    </div>
@endsection
