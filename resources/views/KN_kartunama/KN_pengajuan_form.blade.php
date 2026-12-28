@extends('layouts.KN_sidebar')
@section('title', $p ? 'Perbaiki ' . $p->nomor() : 'Isi Data Kartu Nama')
@section('sub', 'Draf ' . $desain['nama'])
@section('kembali', $p ? route('KN_pengajuan.show', $p->id) : route('KN_pengajuan.pilih'))
@section('content')
    @php
        $lama = $isi;
        foreach ($desain['fields'] as $f) {
            if ($f['jenis'] !== 'gambar') {
                $isi[$f['id']] = old('isi.' . $f['id'], session()->hasOldInput() ? null : ($isi[$f['id']] ?? ''));
            }
        }
    @endphp
    @if($p?->alasan)<div class="fd-cal"><b>Yang perlu diperbaiki:</b> {{ $p->alasan }}</div>@endif
    <form class="kn-bagi isi" id="KN_form" method="POST" action="{{ $aksi }}" enctype="multipart/form-data" data-qr="{{ route('KN_pengajuan.qr') }}">
        @csrf @if($p) @method('PUT') @else <input type="hidden" name="versi" value="{{ $versi }}"> @endif
        <div class="fd-sec">
            @foreach($desain['fields'] as $f)
                @php($id = $f['id'])
                @if($f['jenis'] === 'teks')
                    <label class="fd-l">{{ $f['label'] }}@if($f['wajib']) <em>*</em>@endif
                        <input class="fd-in @error("isi.$id") bad @enderror" name="isi[{{ $id }}]" data-field="{{ $id }}" value="{{ $isi[$id] }}" maxlength="80" @if($f['kontak'] === 'EMAIL') type="email" @endif @required($f['wajib'])>
                    </label>
                @elseif($f['jenis'] === 'gambar')
                    <label class="fd-l">{{ $f['label'] }}@if($f['wajib']) <em>*</em>@else <span class="fd-mt">(opsional)</span>@endif
                        <input class="fd-in" type="file" name="isi[{{ $id }}]" data-field="{{ $id }}" accept="image/png,image/jpeg" @required($f['wajib'] && empty($lama[$id]))>
                    </label>
                    <p class="fd-mt">PNG atau JPG, maksimal 4 MB.@if(!empty($lama[$id])) Kosongkan bila tidak diganti.@endif</p>
                    @if(!empty($lama[$id]) && !$f['wajib'])<label class="kn-cek"><input type="checkbox" name="hapus[{{ $id }}]" value="1" data-hapus="{{ $id }}">Hapus gambar ini</label>@endif
                @else
                    <label class="kn-cek"><input type="checkbox" name="isi[{{ $id }}]" value="1" data-field="{{ $id }}" @checked($isi[$id])>Pakai {{ $f['label'] }}</label>
                    <p class="fd-mt">Dibuat otomatis dari data di atas. Bila dipindai, HP menawarkan simpan kontak.</p>
                @endif
                @error("isi.$id")<p class="fd-err">{{ $message }}</p>@enderror
            @endforeach
            <label class="fd-l">Jumlah lembar <em>*</em><input class="fd-in" type="number" name="jumlah" min="1" max="5000" value="{{ old('jumlah', $p?->jumlah ?? 100) }}" required></label>
            <label class="fd-l">Catatan <span class="fd-mt">(opsional)</span><textarea class="fd-in" name="catatan" maxlength="500">{{ old('catatan', $p?->catatan) }}</textarea></label>
            <p class="fd-mt">Atasan yang menyetujui: <b>{{ $atasan?->name ?? 'belum terdaftar' }}</b></p>
            <button class="fd-btn block" data-tanya="Kirim pengajuan? Pastikan ejaan di kartu sudah benar.">Kirim ke atasan</button>
        </div>
        <div class="fd-sec kn-tempel">
            <h2>Pratinjau kartu</h2>
            <div class="kn-sisi">
                <figure><div class="kn-kartu" data-sisi="depan"></div><figcaption>Depan</figcaption></figure>
                <figure><div class="kn-kartu" data-sisi="belakang"></div><figcaption>Belakang</figcaption></figure>
            </div>
        </div>
    </form>
    <script type="application/json" id="KN_data">@json(\App\Support\KN\KN_Desain::layar($desain, $isi, $url), JSON_HEX_TAG | JSON_HEX_AMP)</script>
@endsection
