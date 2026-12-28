@extends('layouts.KN_sidebar')
@section('title', 'Pilih Draf Kartu Nama')
@section('kembali', route('KN_pengajuan.index'))
@section('content')
    @unless($atasan)
        <div class="fd-ng" role="alert">Atasan Anda belum terdaftar di sistem, jadi pengajuan belum bisa dibuat. Hubungi admin GA supaya atasannya diatur dulu.</div>
    @endunless
    @if($draf->isEmpty())
        <div class="fd-sec"><p class="fd-empty">{{ $adaBu ? 'Belum ada draf aktif untuk BU Anda. Hubungi admin kartu nama BU Anda.' : 'BU Anda belum diatur. Hubungi admin kartu nama.' }}</p></div>
    @endif
    <div class="kn-drafs">
        @foreach($draf as $d)
            <div class="fd-sec">
                <div class="kn-contoh">
                    <img src="{{ route('KN_berkas.draf', [$d->id, 'contoh_depan']) }}?v={{ $d->versi }}" alt="Contoh {{ $d->nama }}, depan" loading="lazy">
                    <img src="{{ route('KN_berkas.draf', [$d->id, 'contoh_belakang']) }}?v={{ $d->versi }}" alt="Contoh {{ $d->nama }}, belakang" loading="lazy">
                </div>
                <div><h2>{{ $d->nama }}</h2><p class="fd-mt">{{ $d->bu?->nama_bisnis_unit }}@if($d->keterangan). {{ $d->keterangan }}@endif</p></div>
                @if($atasan)<a class="fd-btn" href="{{ route('KN_pengajuan.create', $d->id) }}">Pakai draf ini</a>@endif
            </div>
        @endforeach
    </div>
@endsection
