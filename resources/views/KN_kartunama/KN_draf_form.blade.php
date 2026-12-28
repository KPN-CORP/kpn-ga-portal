@extends('layouts.KN_sidebar')
@section('title', $draf->exists ? $draf->nama : 'Tambah Draf')
@section('kembali', route('KN_draf.index'))
@push('styles')<style>@media(min-width:1280px){html{zoom:1!important}}</style>@endpush
@if($draf->exists) @section('aksi') @include('KN_kartunama.KN_draf_status', ['d' => $draf]) @endsection @endif
@section('content')
    @if($draf->exists)
        @if($draf->status !== 'aktif' && $draf->kekurangan())<div class="fd-cal">Sebelum diaktifkan, lengkapi: {{ implode(', ', $draf->kekurangan()) }}.</div>@endif
        <form class="kn-bagi" id="KN_editor" method="POST" action="{{ route('KN_draf.field', $draf->id) }}">@csrf @method('PUT')
            <input type="hidden" name="fields" id="KN_fields">
            <div class="fd-sec">
                <h2>Field dan posisinya</h2>
                <p class="fd-mt">Tambah field, lalu geser di atas kartu. Tarik bulatan di sudut untuk besar kecil, dan kotak kecil di kanan atas untuk lebar ruang teks. Panah keyboard untuk geser halus.</p>
                <div class="kn-sisi" style="grid-template-columns:minmax(0,1fr)">
                    <figure><div class="kn-kartu kn-edit" data-sisi="depan" aria-label="Kartu depan"></div><figcaption>Depan</figcaption></figure>
                    <figure><div class="kn-kartu kn-edit" data-sisi="belakang" aria-label="Kartu belakang"></div><figcaption>Belakang</figcaption></figure>
                </div>
            </div>
            <div class="fd-sec kn-tempel">
                <div class="kn-row">
                    <button type="button" class="fd-btn gh" data-tambah="teks"><i class="fas fa-font"></i>Teks</button>
                    <button type="button" class="fd-btn gh" data-tambah="gambar"><i class="fas fa-image"></i>Unggah gambar</button>
                    <button type="button" class="fd-btn gh" data-tambah="qr"><i class="fas fa-qrcode"></i>QR kontak</button>
                </div>
                <p class="fd-mt" id="KN_kosong">Belum ada field. Tekan salah satu tombol di atas.</p>
                <div class="kn-fl" id="KN_daftar"></div>
                <div class="kn-stack" id="KN_panel" hidden>
                    <label class="fd-l">Nama field<input class="fd-in" data-k="label" maxlength="40"></label>
                    <div class="kn-g2">
                        <label class="fd-l">Letak<select class="fd-in" data-k="sisi"><option value="depan">Depan</option><option value="belakang">Belakang</option></select></label>
                        <label class="fd-l">Lebar (%)<input class="fd-in" type="number" data-k="w" min="3" max="100" step="any"></label>
                    </div>
                    <div class="kn-stack" data-hanya="teks">
                        <label class="fd-l">Jenis huruf<select class="fd-in" data-k="font">@foreach(\App\Support\KN\KN_Desain::FONT as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></label>
                        <div class="kn-g2">
                            <label class="fd-l">Ukuran (pt)<input class="fd-in" type="number" data-k="ukuran" min="4" max="40" step="any"></label>
                            <label class="fd-l">Warna<input class="fd-in" type="color" data-k="warna" style="padding:4px"></label>
                            <label class="fd-l">Perataan<select class="fd-in" data-k="rata"><option value="left">Kiri</option><option value="center">Tengah</option><option value="right">Kanan</option></select></label>
                            <label class="kn-cek" style="align-self:end;min-height:48px"><input type="checkbox" data-k="tebal">Tebal</label>
                        </div>
                        <label class="fd-l">Isi awal<select class="fd-in" data-k="sumber">@foreach(\App\Support\KN\KN_Desain::SUMBER as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></label>
                        <label class="fd-l">Isi QR<select class="fd-in" data-k="kontak">@foreach(\App\Support\KN\KN_Desain::KONTAK as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></label>
                    </div>
                    <label class="kn-cek" data-hanya="teks gambar"><input type="checkbox" data-k="wajib">Wajib diisi pemohon</label>
                    <p class="fd-mt" data-hanya="gambar">Pemohon mengunggah gambarnya sendiri, misalnya barcode.</p>
                    <p class="fd-mt" data-hanya="qr">Dibuat otomatis dari field teks yang punya pilihan "Isi QR". Lebar cetaknya sebaiknya minimal 20 mm. Pemohon bisa memilih tanpa QR.</p>
                    <button type="button" class="fd-btn dng" id="KN_hapus">Hapus field ini</button>
                </div>
                <p class="fd-cal" id="KN_belum" hidden>Ada perubahan yang belum disimpan.</p>
                <button class="fd-btn">Simpan field</button>
            </div>
        </form>
        <script type="application/json" id="KN_data">@json($kartu, JSON_HEX_TAG | JSON_HEX_AMP)</script>
    @endif

    <form class="fd-sec" method="POST" enctype="multipart/form-data" action="{{ $draf->exists ? route('KN_draf.update', $draf->id) : route('KN_draf.store') }}">
        @csrf @if($draf->exists) @method('PUT') @endif
        <h2>Data dan gambar draf</h2>
        <div class="fd-fm">
            <label class="fd-l">Nama draf <em>*</em><input class="fd-in" name="nama" maxlength="80" value="{{ old('nama', $draf->nama) }}" required placeholder="Misalnya: Standar"></label>
            <label class="fd-l">Bisnis unit <em>*</em><select class="fd-in" name="bisnis_unit_id" required>
                @foreach($unit as $id => $nama)<option value="{{ $id }}" @selected(old('bisnis_unit_id', $draf->bisnis_unit_id) == $id)>{{ $nama }}</option>@endforeach
            </select></label>
            <label class="fd-l full">Keterangan untuk pemohon<input class="fd-in" name="keterangan" maxlength="200" value="{{ old('keterangan', $draf->keterangan) }}" placeholder="Misalnya: untuk semua karyawan"></label>
            <label class="fd-l">Lebar kartu (mm) <em>*</em><input class="fd-in" type="number" step="0.1" min="40" max="120" name="lebar_mm" value="{{ old('lebar_mm', $draf->lebar_mm) }}" required></label>
            <label class="fd-l">Tinggi kartu (mm) <em>*</em><input class="fd-in" type="number" step="0.1" min="30" max="120" name="tinggi_mm" value="{{ old('tinggi_mm', $draf->tinggi_mm) }}" required></label>
            <p class="fd-mt full"><b>Contoh jadi</b> dilihat pemohon saat memilih. <b>Desain kosong</b> tanpa nama atau kontak, karena akan diisi data pemohon. PNG atau JPG, maksimal 10 MB. Untuk kartu 90 × 55 mm, minimal 1063 × 650 piksel.</p>
            @foreach(\App\Models\KN\KN_Draf::GAMBAR as $kolom => $label)
                <div>
                    <label class="fd-l">{{ $label }}<input class="fd-in" type="file" name="{{ $kolom }}" accept="image/png,image/jpeg"></label>
                    @if($draf->$kolom)<p class="fd-mt" style="margin-top:6px">Sudah ada, <a href="{{ route('KN_berkas.draf', [$draf->id, $kolom]) }}?v={{ $draf->versi }}" target="_blank" style="color:var(--pri);font-weight:600">lihat</a>. Kosongkan bila tidak diganti.</p>@endif
                    @error($kolom)<p class="fd-err">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        <button class="fd-btn block">{{ $draf->exists ? 'Simpan data dan gambar' : 'Simpan, lanjut buat field' }}</button>
    </form>
@endsection
