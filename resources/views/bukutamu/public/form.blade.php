@extends('bukutamu.public._layout')

@section('subtitle', $lokasi->nama)

@section('content')
<div class="card">
    <div class="jenis">{{ $jenis->nama }}</div>

    @if(session('bukutamu_ulang'))
        <div class="alert">{{ session('bukutamu_ulang') }}</div>
    @elseif($errors->any())
        <div class="alert">Periksa kembali isian yang ditandai.</div>
    @endif

    <form method="POST" action="{{ route('bukutamu.public.store', $token->token) }}" onsubmit="this.querySelector('button').disabled=true">
        @csrf

        {{-- Jebakan bot: tidak terlihat dan tidak bisa difokus manusia. --}}
        <div class="hp" aria-hidden="true">
            <label for="{{ $honeypot }}">Jangan diisi</label>
            <input id="{{ $honeypot }}" name="{{ $honeypot }}" type="text" value="" tabindex="-1" autocomplete="off">
        </div>

        <label for="nama">Nama lengkap</label>
        <input id="nama" name="nama" value="{{ old('nama') }}" maxlength="100" autocomplete="name" required>
        @error('nama')<div class="err">{{ $message }}</div>@enderror

        @php($f = $jenis->isian('instansi'))
        @if($f['tampil'])
            <label for="instansi">{{ $f['label'] }} @if($f['bantu'])<small>({{ $f['bantu'] }})</small>@endif @unless($f['wajib'])<small>(opsional)</small>@endunless</label>
            <input id="instansi" name="instansi" value="{{ old('instansi') }}" maxlength="150" autocomplete="organization" @required($f['wajib'])>
            @error('instansi')<div class="err">{{ $message }}</div>@enderror
        @endif

        <label for="no_hp">Nomor HP</label>
        <input id="no_hp" name="no_hp" value="{{ old('no_hp') }}" maxlength="20" inputmode="tel" autocomplete="tel" required>
        @error('no_hp')<div class="err">{{ $message }}</div>@enderror

        @php($f = $jenis->isian('bertemu'))
        @if($f['tampil'])
            <label for="bertemu">{{ $f['label'] }} @if($f['bantu'])<small>({{ $f['bantu'] }})</small>@endif @unless($f['wajib'])<small>(opsional)</small>@endunless</label>
            <input id="bertemu" name="bertemu" value="{{ old('bertemu') }}" maxlength="100" @required($f['wajib'])>
            @error('bertemu')<div class="err">{{ $message }}</div>@enderror
        @endif

        @php($f = $jenis->isian('keperluan'))
        @if($f['tampil'])
            <label for="keperluan">{{ $f['label'] }} @if($f['bantu'])<small>({{ $f['bantu'] }})</small>@endif @unless($f['wajib'])<small>(opsional)</small>@endunless</label>
            <textarea id="keperluan" name="keperluan" maxlength="500" @required($f['wajib'])>{{ old('keperluan') }}</textarea>
            @error('keperluan')<div class="err">{{ $message }}</div>@enderror
        @endif

        @php($f = $jenis->isian('jumlah_orang'))
        @if($f['tampil'])
            <label for="jumlah_orang">{{ $f['label'] }} @if($f['bantu'])<small>({{ $f['bantu'] }})</small>@endif</label>
            <input id="jumlah_orang" name="jumlah_orang" type="number" min="1" max="50" value="{{ old('jumlah_orang', 1) }}" inputmode="numeric" @required($f['wajib'])>
            @error('jumlah_orang')<div class="err">{{ $message }}</div>@enderror
        @endif

        <button type="submit" class="btn">Kirim</button>

        <div class="meta">
            <span>Link ini hanya untuk sekali isi</span>
            <span>Berlaku s.d. {{ $token->expires_at->format('H:i') }}</span>
        </div>
    </form>
</div>
@endsection
