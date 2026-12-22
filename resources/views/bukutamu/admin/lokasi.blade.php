@extends('layouts.bukutamu_sidebar')

@section('title', 'Lokasi & QR - Buku Tamu')
@section('app_name', 'Buku Tamu')

@push('styles')
@include('bukutamu.admin._styles')
@endpush

@section('content')
<div class="bt">
    <div class="bt-hd">
        <div>
            <h1>Lokasi &amp; QR</h1>
            <p>Satu QR cetak per lokasi. QR hanya menerima isian selama dibuka dari halaman <a href="{{ route('bukutamu.index') }}">Daftar Tamu</a> ({{ \App\Models\BukuTamu\BukuTamuBuka::MENIT }} menit). Setiap scan membuat link baru yang hanya bisa dipakai sekali, di HP yang scan.</p>
        </div>
    </div>

    @include('bukutamu.admin._flash')

    <div class="bt-card" style="margin-bottom:16px">
        <form method="POST" action="{{ route('bukutamu.lokasi.store') }}" class="bt-f" style="margin:0">
            @csrf
            <label>Nama lokasi<input name="nama" value="{{ old('nama') }}" maxlength="100" placeholder="mis. Resepsionis Lt. 1" class="bt-in" required></label>
            <label>Batas tamu/hari<input name="batas_harian" type="number" min="1" max="5000" value="{{ old('batas_harian', \App\Models\BukuTamu\BukuTamuLokasi::BATAS_HARIAN_DEFAULT) }}" class="bt-in" style="width:130px" required></label>
            <label style="flex:1;min-width:220px">Keterangan<input name="keterangan" value="{{ old('keterangan') }}" maxlength="255" placeholder="opsional" class="bt-in"></label>
            <button class="bt-btn pri"><i class="fas fa-plus"></i> Tambah lokasi</button>
        </form>
    </div>

    <div class="bt-card">
        <div class="bt-scroll">
            <table class="bt-tbl">
                <thead>
                    <tr><th>Lokasi</th><th>Link QR</th><th>Hari ini / batas</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                @forelse($lokasi as $l)
                    <tr>
                        <td><b>{{ $l->nama }}</b>@if($l->keterangan)<small>{{ $l->keterangan }}</small>@endif</td>
                        <td><span class="bt-code">{{ $l->urlScan() }}</span></td>
                        <td style="white-space:nowrap">
                            @php $n = $hariIni[$l->id] ?? 0; @endphp
                            <form method="POST" action="{{ route('bukutamu.lokasi.batas', $l) }}" style="display:flex;gap:6px;align-items:center">
                                @csrf @method('PATCH')
                                <b style="{{ $n >= $l->batas_harian ? 'color:#b91c1c' : '' }}">{{ $n }}</b> /
                                <input name="batas_harian" type="number" min="1" max="5000" value="{{ $l->batas_harian }}" class="bt-in" style="width:90px;min-height:32px" aria-label="Batas harian {{ $l->nama }}">
                                <button class="bt-btn sm">Simpan</button>
                            </form>
                        </td>
                        <td>
                            @if($l->is_active)<span class="bt-pill in">Aktif</span>@else<span class="bt-pill off">Nonaktif</span>@endif
                        </td>
                        <td>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end">
                                <a href="{{ route('bukutamu.lokasi.qr', $l) }}" target="_blank" class="bt-btn sm pri"><i class="fas fa-print"></i> Cetak QR</a>
                                <form method="POST" action="{{ route('bukutamu.lokasi.toggle', $l) }}">
                                    @csrf @method('PATCH')
                                    <button class="bt-btn sm">{{ $l->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <form method="POST" action="{{ route('bukutamu.lokasi.kode-baru', $l) }}">
                                    @csrf @method('PATCH')
                                    <button class="bt-btn sm" data-msg="Buat ulang QR {{ $l->nama }}? QR lama yang sudah tercetak tidak akan berlaku lagi." onclick="return confirm(this.dataset.msg)">Buat ulang QR</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="bt-empty">Belum ada lokasi. Tambahkan lokasi lalu cetak QR-nya.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
