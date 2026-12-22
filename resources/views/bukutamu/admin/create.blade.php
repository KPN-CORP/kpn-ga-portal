@extends('layouts.bukutamu_sidebar')

@section('title', 'Input Tamu - Buku Tamu')
@section('app_name', 'Buku Tamu')

@push('styles')
@include('bukutamu.admin._styles')
<style>
.bt-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px 16px;max-width:820px}
.bt-form label{display:flex;flex-direction:column;gap:5px;font-size:13px;font-weight:600;color:#334155}
.bt-form label small{font-weight:400;color:var(--mut)}
.bt-form .full{grid-column:1/-1}
.bt-form .bt-in{width:100%}
.bt-form .err{color:#dc2626;font-size:12.5px;font-weight:400}
.bt-form [hidden]{display:none}
</style>
@endpush

@push('scripts')
<script>
(function () {
    // Label, teks bantu, tampil & wajib tiap isian mengikuti jenis kunjungan yang dipilih.
    var atur = @json($jenis->mapWithKeys(fn ($j) => [$j->id => $j->semuaIsian()]));
    var pilih = document.getElementById('btJenis');
    if (!pilih) return;
    function terapkan() {
        var a = atur[pilih.value] || {};
        Object.keys(a).forEach(function (k) {
            var w = document.querySelector('[data-isian="' + k + '"]');
            if (!w) return;
            var f = a[k], inp = w.querySelector('input,textarea');
            w.hidden = !f.tampil;
            inp.disabled = !f.tampil;
            inp.required = !!f.wajib;
            w.querySelector('[data-label]').textContent = f.label;
            w.querySelector('[data-bantu]').textContent = f.bantu ? f.bantu : (f.wajib || k === 'jumlah_orang' ? '' : 'opsional');
        });
    }
    pilih.addEventListener('change', terapkan);
    terapkan();
})();
</script>
@endpush

@section('content')
<div class="bt">
    <div class="bt-hd">
        <div>
            <h1>Input Tamu</h1>
            <p>Untuk tamu yang tidak mengisi lewat QR. Dicatat atas nama {{ auth()->user()->username }}, dan tidak dihitung ke batas harian QR.</p>
        </div>
        <a href="{{ route('bukutamu.index') }}" class="bt-btn"><i class="fas fa-arrow-left"></i> Daftar Tamu</a>
    </div>

    @if(session('success'))<div class="bt-flash">{{ session('success') }}</div>@endif

    <div class="bt-card">
        @if($lokasi->isEmpty())
            <div class="bt-empty">Belum ada lokasi. <a href="{{ route('bukutamu.lokasi') }}">Tambahkan lokasi</a> dulu.</div>
        @elseif($jenis->isEmpty())
            <div class="bt-empty">Belum ada jenis kunjungan aktif. <a href="{{ route('bukutamu.jenis') }}">Atur jenis kunjungan</a> dulu.</div>
        @else
        <form method="POST" action="{{ route('bukutamu.store') }}" class="bt-form">
            @csrf
            <label>Jenis kunjungan
                <select name="jenis_id" id="btJenis" class="bt-in" required>
                    @foreach($jenis as $j)
                        <option value="{{ $j->id }}" @selected((string) old('jenis_id') === (string) $j->id)>{{ $j->nama }}</option>
                    @endforeach
                </select>
                @error('jenis_id')<span class="err">{{ $message }}</span>@enderror
            </label>
            <label>Lokasi
                <select name="lokasi_id" class="bt-in" required>
                    @foreach($lokasi as $l)
                        <option value="{{ $l->id }}" @selected((string) old('lokasi_id') === (string) $l->id)>{{ $l->nama }}{{ $l->is_active ? '' : ' (QR nonaktif)' }}</option>
                    @endforeach
                </select>
                @error('lokasi_id')<span class="err">{{ $message }}</span>@enderror
            </label>
            <label>Jam masuk <small>ubah kalau tamu datang lebih awal</small>
                <input type="datetime-local" name="jam_masuk" value="{{ old('jam_masuk', now()->format('Y-m-d\TH:i')) }}"
                       min="{{ now()->subDays(\App\Http\Controllers\BukuTamu\AdminController::JAM_MASUK_MAKS_HARI)->format('Y-m-d\TH:i') }}"
                       max="{{ now()->format('Y-m-d\TH:i') }}" class="bt-in" required>
                @error('jam_masuk')<span class="err">{{ $message }}</span>@enderror
            </label>
            <label>Nama lengkap
                <input name="nama" value="{{ old('nama') }}" maxlength="100" class="bt-in" required autofocus>
                @error('nama')<span class="err">{{ $message }}</span>@enderror
            </label>
            <label data-isian="instansi"><span><span data-label>Instansi / perusahaan</span> <small data-bantu></small></span>
                <input name="instansi" value="{{ old('instansi') }}" maxlength="150" class="bt-in" required>
                @error('instansi')<span class="err">{{ $message }}</span>@enderror
            </label>
            <label>Nomor HP
                <input name="no_hp" value="{{ old('no_hp') }}" maxlength="20" inputmode="tel" class="bt-in" required>
                @error('no_hp')<span class="err">{{ $message }}</span>@enderror
            </label>
            <label data-isian="bertemu"><span><span data-label>Bertemu dengan</span> <small data-bantu>nama karyawan / divisi</small></span>
                <input name="bertemu" value="{{ old('bertemu') }}" maxlength="100" class="bt-in" required>
                @error('bertemu')<span class="err">{{ $message }}</span>@enderror
            </label>
            <label class="full" data-isian="keperluan"><span><span data-label>Keperluan</span> <small data-bantu></small></span>
                <textarea name="keperluan" maxlength="500" rows="3" class="bt-in" required>{{ old('keperluan') }}</textarea>
                @error('keperluan')<span class="err">{{ $message }}</span>@enderror
            </label>
            <label data-isian="jumlah_orang"><span><span data-label>Jumlah orang</span> <small data-bantu>termasuk tamu ini</small></span>
                <input name="jumlah_orang" type="number" min="1" max="50" value="{{ old('jumlah_orang', 1) }}" class="bt-in" required>
                @error('jumlah_orang')<span class="err">{{ $message }}</span>@enderror
            </label>
            <div class="full" style="display:flex;gap:8px;flex-wrap:wrap">
                <button class="bt-btn pri"><i class="fas fa-check"></i> Simpan</button>
                <button class="bt-btn" name="lagi" value="1"><i class="fas fa-plus"></i> Simpan &amp; input lagi</button>
            </div>
        </form>
        @endif
    </div>
</div>
@endsection
