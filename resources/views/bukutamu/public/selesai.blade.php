@extends('bukutamu.public._layout')

@section('subtitle', $info['lokasi'] ?? 'General Affairs')

@section('content')
<div class="card center">
    <div class="ico ok">&#10003;</div>
    <h2 style="margin:0 0 6px">Terima kasih, {{ $info['nama'] }}</h2>
    <p class="muted">Data kunjungan Anda{{ !empty($info['jenis']) ? ' (' . $info['jenis'] . ')' : '' }} sudah tercatat pada {{ $info['jam'] }}.<br>
        Silakan menunggu, resepsionis akan membantu Anda.</p>
</div>
@endsection
