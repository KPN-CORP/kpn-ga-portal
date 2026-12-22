@extends('layouts.bukutamu_sidebar')

@section('title', 'Jenis Kunjungan - Buku Tamu')
@section('app_name', 'Buku Tamu')

@push('styles')
@include('bukutamu.admin._styles')
<style>
.bt-jgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(420px,1fr));gap:16px}
@media(max-width:520px){.bt-jgrid{grid-template-columns:1fr}}
.bt-jcard{display:flex;flex-direction:column;gap:12px}
.bt-jcard.off{opacity:.7}
.bt-jtop{display:grid;grid-template-columns:1fr 90px;gap:10px}
.bt-jtop label,.bt-jket{display:flex;flex-direction:column;gap:4px;font-size:12px;color:var(--mut)}
.bt-jtop .bt-in,.bt-jket .bt-in{width:100%}
.bt-isi{width:100%;border-collapse:collapse;font-size:13px}
.bt-isi th{text-align:left;font-size:11.5px;font-weight:600;color:var(--mut);text-transform:uppercase;padding:6px 4px;border-bottom:1px solid var(--ln)}
.bt-isi td{padding:6px 4px;border-bottom:1px solid var(--ln);vertical-align:middle}
.bt-isi .bt-in{width:100%;min-height:34px;font-size:13px;padding:0 8px}
.bt-isi td.c{text-align:center;width:52px}
.bt-isi input[type=checkbox]{width:18px;height:18px;accent-color:var(--ac)}
.bt-isi tr.mati .bt-in{opacity:.45}
.bt-isi .tetap{color:var(--mut)}
.bt-jfoot{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.bt-jfoot .sp{flex:1}
.bt-note{font-size:12.5px;color:var(--mut)}
.bt-jket small{font-size:11.5px}
</style>
@endpush

@push('scripts')
<script>
// Isian disembunyikan: kotak "Wajib" dimatikan dan barisnya diredupkan.
document.querySelectorAll('.bt-isi [data-tampil]').forEach(function (cb) {
    function atur() {
        var tr = cb.closest('tr'), wajib = tr.querySelector('[data-wajib]');
        tr.classList.toggle('mati', !cb.checked);
        if (wajib) { wajib.disabled = !cb.checked; if (!cb.checked) wajib.checked = false; }
    }
    cb.addEventListener('change', atur); atur();
});
</script>
@endpush

@php
    $isianBaris = function ($j, string $awalan) {
        return collect(\App\Models\BukuTamu\BukuTamuJenis::ISIAN)->keys()->map(fn ($k) => [
            'k' => $k,
            'f' => $j ? $j->isian($k) : \App\Models\BukuTamu\BukuTamuJenis::ISIAN[$k],
            'n' => $awalan . "[$k]",
        ]);
    };
@endphp

@section('content')
<div class="bt">
    <div class="bt-hd">
        <div>
            <h1>Jenis Kunjungan</h1>
            <p>Pisahkan tamu, interview, dan lainnya. Tiap jenis punya label isian sendiri, dan QR-nya dibuka terpisah dari halaman Daftar Tamu.</p>
        </div>
    </div>

    @include('bukutamu.admin._flash')

    <div class="bt-jgrid">
        @foreach($jenis as $j)
            <div class="bt-card bt-jcard {{ $j->is_active ? '' : 'off' }}">
                <form method="POST" action="{{ route('bukutamu.jenis.update', $j) }}" class="bt-jcard" style="gap:12px">
                    @csrf @method('PUT')
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                        <b style="font-size:16px">{{ $j->nama }}</b>
                        <span>
                            @if($j->is_active)<span class="bt-pill in">Aktif</span>@else<span class="bt-pill off">Nonaktif</span>@endif
                            <span class="bt-note">· {{ $j->tamu_count }} data</span>
                        </span>
                    </div>
                    <div class="bt-jtop">
                        <label>Nama jenis<input name="nama" value="{{ $j->nama }}" maxlength="60" class="bt-in" required></label>
                        <label>Urutan<input name="urutan" type="number" min="0" max="999" value="{{ $j->urutan }}" class="bt-in"></label>
                    </div>
                    <label class="bt-jket">Keterangan <small>tampil di pilihan tamu kalau lebih dari satu jenis dibuka</small>
                        <input name="keterangan" value="{{ $j->keterangan }}" maxlength="255" class="bt-in">
                    </label>
                    @include('bukutamu.admin._jenis_isian', ['baris' => $isianBaris($j, 'isian')])
                    <div class="bt-jfoot">
                        <button class="bt-btn sm pri"><i class="fas fa-check"></i> Simpan</button>
                        <span class="sp"></span>
                    </div>
                </form>
                <div class="bt-jfoot" style="margin-top:-6px">
                    <form method="POST" action="{{ route('bukutamu.jenis.toggle', $j) }}">
                        @csrf @method('PATCH')
                        <button class="bt-btn sm">{{ $j->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                    @if($j->tamu_count === 0)
                        <form method="POST" action="{{ route('bukutamu.jenis.destroy', $j) }}">
                            @csrf @method('DELETE')
                            <button class="bt-btn sm" data-msg="Hapus jenis {{ $j->nama }}?" onclick="return confirm(this.dataset.msg)"><i class="fas fa-trash"></i> Hapus</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach

        <div class="bt-card bt-jcard" style="border-style:dashed">
            <form method="POST" action="{{ route('bukutamu.jenis.store') }}" class="bt-jcard" style="gap:12px">
                @csrf
                <b style="font-size:16px"><i class="fas fa-plus"></i> Jenis baru</b>
                <div class="bt-jtop">
                    <label>Nama jenis<input name="nama" value="{{ old('nama') }}" maxlength="60" placeholder="mis. Vendor, Kurir, Training" class="bt-in" required></label>
                    <label>Urutan<input name="urutan" type="number" min="0" max="999" value="{{ old('urutan', $jenis->max('urutan') + 1) }}" class="bt-in"></label>
                </div>
                <label class="bt-jket">Keterangan<input name="keterangan" value="{{ old('keterangan') }}" maxlength="255" placeholder="opsional" class="bt-in"></label>
                @include('bukutamu.admin._jenis_isian', ['baris' => $isianBaris(null, 'isian')])
                <div class="bt-jfoot"><button class="bt-btn sm pri"><i class="fas fa-plus"></i> Tambah jenis</button></div>
            </form>
        </div>
    </div>

    <p class="bt-note" style="margin-top:14px">Nama lengkap dan nomor HP selalu wajib di semua jenis. Isian yang tidak ditampilkan tidak muncul di form tamu.</p>
</div>
@endsection
