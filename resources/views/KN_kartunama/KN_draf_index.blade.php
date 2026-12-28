@extends('layouts.KN_sidebar')
@section('title', 'Draf & Contoh Kartu Nama')
@section('aksi')<a class="fd-btn" href="{{ route('KN_draf.create') }}"><i class="fas fa-plus"></i>Tambah draf</a>@endsection
@section('content')
    @forelse($draf as $bu => $isi)
        <h2 style="margin:4px 0 0;font-size:16px;font-weight:700">{{ $bu }}</h2>
        <div class="kn-drafs">
            @foreach($isi as $d)
                <div class="fd-sec">
                    <div class="kn-contoh">
                        @foreach(['contoh_depan', 'contoh_belakang'] as $k)
                            @if($d->$k)<img src="{{ route('KN_berkas.draf', [$d->id, $k]) }}?v={{ $d->versi }}" alt="Contoh {{ $d->nama }}" loading="lazy">
                            @else<div class="fd-ph" style="height:auto;aspect-ratio:90/55;font-size:12px">Belum ada contoh</div>@endif
                        @endforeach
                    </div>
                    <div class="kn-row"><div class="kn-grow"><h2>{{ $d->nama }}</h2><p class="fd-mt">{{ count($d->fields ?? []) }} field @if($d->keterangan), {{ $d->keterangan }}@endif</p></div>
                        <span class="fd-chip {{ ['aktif' => '', 'draf' => 'w', 'nonaktif' => 'kn-abu'][$d->status] }}">{{ ['aktif' => 'Aktif', 'draf' => 'Belum aktif', 'nonaktif' => 'Nonaktif'][$d->status] }}</span></div>
                    <div class="kn-row">
                        <a class="fd-btn gh" href="{{ route('KN_draf.edit', $d->id) }}">Ubah</a>
                        @include('KN_kartunama.KN_draf_status')
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="fd-sec"><p class="fd-empty">Belum ada draf. Siapkan gambar contoh dan desain kosong (depan dan belakang), lalu tekan "Tambah draf".</p></div>
    @endforelse
@endsection
