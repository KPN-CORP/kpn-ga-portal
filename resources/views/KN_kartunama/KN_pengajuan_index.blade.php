@extends('layouts.KN_sidebar')
@section('title', 'Pengajuan Kartu Nama Saya')
@section('aksi')<a class="fd-btn" href="{{ route('KN_pengajuan.pilih') }}"><i class="fas fa-plus"></i>Ajukan kartu nama</a>@endsection
@section('content')
    <div class="fd-sec">
        @forelse($daftar as $p)
            <a class="kn-item" href="{{ route('KN_pengajuan.show', $p->id) }}">
                <div class="kn-grow"><b>{{ $p->nomor() }}, {{ $p->desain['nama'] }}</b>
                    <p class="fd-mt">{{ $p->jumlah }} lembar, diajukan {{ $p->created_at->format('d/m/Y') }}
                        @if($p->status === 'menunggu_l1'), ke {{ $p->approver?->name }}@endif
                        @if($p->status === 'siap'), ambil di {{ $p->lokasi_ambil }}@endif</p>
                </div>
                @include('KN_kartunama.KN_status', ['status' => $p->status])
            </a>
        @empty
            <p class="fd-empty">Belum ada pengajuan. Tekan "Ajukan kartu nama" untuk memulai.</p>
        @endforelse
        {{ $daftar->links() }}
    </div>
@endsection
