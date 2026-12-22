@extends('layouts.OB_sidebar')
@section('title', $kerjaan->exists ? 'Ubah Kerjaan' : 'Tambah Kerjaan')
@section('kembali', route('OB_kerjaan.index'))
@section('content')
<div class="fd-wide">
    @php($pilih = array_map('intval', (array) old('lantai', $dipilih)))
    @php($pilihOb = array_map('intval', (array) (old('_token') ? old('petugas', []) : $petugas)))
    <form class="fd-sec" method="POST" action="{{ $kerjaan->exists ? route('OB_kerjaan.update', $kerjaan) : route('OB_kerjaan.store') }}">
        @csrf
        @if($kerjaan->exists) @method('PUT') @endif
        <label class="fd-l">Nama kerjaan<input class="fd-in" name="nama" required maxlength="150" value="{{ old('nama', $kerjaan->nama) }}"></label>
        <div class="ob-g2">
            @foreach([['kategori_id', 'Kategori', $kategori], ['metode_id', 'Metode', $metode]] as [$f, $label, $opsi])
                <label class="fd-l">{{ $label }}<select class="fd-in" name="{{ $f }}"><option value="">Tidak ada</option>
                    @foreach($opsi as $o)<option value="{{ $o->id }}" @selected(old($f, $kerjaan->$f) == $o->id)>{{ $o->nama }}</option>@endforeach
                </select></label>
            @endforeach
        </div>
        <div>
            <label class="fd-l">Lantai</label>
            <div class="ob-cek">
                @forelse($lantai as $l)<label><input type="checkbox" name="lantai[]" value="{{ $l->id }}" @checked(in_array($l->id, $pilih, true))>{{ $l->nomor }}</label>
                @empty<span class="fd-mt">Belum ada lantai. Superadmin menambahkannya di menu Master.</span>@endforelse
            </div>
        </div>
        <div>
            <label class="fd-l">Petugas khusus</label>
            <p class="fd-mt" style="margin:-2px 0 8px">Kosongkan bila kerjaan ini untuk semua OB di lantai tersebut. Bila dipilih, hanya OB yang dicentang yang melihatnya di Laporan Shift.</p>
            <div class="ob-cek">
                @forelse($ob as $u)<label><input type="checkbox" name="petugas[]" value="{{ $u->id }}" @checked(in_array($u->id, $pilihOb, true))>{{ $u->name }}</label>
                @empty<span class="fd-mt">Belum ada akun OB. Tambahkan di menu Akses.</span>@endforelse
            </div>
        </div>
        <div class="ob-g2">
            <label class="fd-l">Shift<select class="fd-in" name="shift">
                @foreach(['keduanya' => 'Pagi & Siang', 'pagi' => 'Pagi', 'siang' => 'Siang'] as $k => $n)<option value="{{ $k }}" @selected(old('shift', $kerjaan->shift) === $k)>{{ $n }}</option>@endforeach
            </select></label>
            <label class="fd-l">Frekuensi<select class="fd-in" name="frekuensi">
                @foreach(['harian' => 'Harian', 'mingguan' => 'Mingguan (Sabtu)'] as $k => $n)<option value="{{ $k }}" @selected(old('frekuensi', $kerjaan->frekuensi) === $k)>{{ $n }}</option>@endforeach
            </select></label>
        </div>
        <label class="fd-l">Jenis khusus<select class="fd-in" name="jenis_id"><option value="">Tidak ada</option>
            @foreach($jenis as $o)<option value="{{ $o->id }}" @selected(old('jenis_id', $kerjaan->jenis_id) == $o->id)>{{ $o->nama }}</option>@endforeach
        </select></label>
        <div class="ob-row"><b class="ob-grow">Aktif</b><label class="sw"><input type="checkbox" name="aktif" value="1" aria-label="Aktif" @checked(old('_token') ? old('aktif') : $kerjaan->aktif)><span></span></label></div>
        <button class="fd-btn block">Simpan</button>
        @unless($kerjaan->exists)<button class="fd-btn gh block" name="lagi" value="1">Simpan & tambah lagi</button>@endunless
    </form>
    @if($kerjaan->exists)
        <form method="POST" action="{{ route('OB_kerjaan.destroy', $kerjaan) }}" data-tanya="Hapus kerjaan ini dari semua lantai? Riwayat laporan tetap ada.">
            @csrf @method('DELETE')
            <button class="fd-btn dng block">Hapus kerjaan</button>
        </form>
    @endif
</div>
@endsection
