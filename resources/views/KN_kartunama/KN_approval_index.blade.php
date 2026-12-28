@extends('layouts.KN_sidebar')
@section('title', 'Persetujuan Kartu Nama')
@section('content')
    <div class="fd-sec">
        <h2>Menunggu persetujuan Anda ({{ $tunggu->count() }})</h2>
        @forelse($tunggu as $p)
            <a class="kn-item" href="{{ route('KN_pengajuan.show', $p->id) }}">
                <div class="kn-grow"><b>{{ $p->pemohon?->name ?? '-' }}</b><p class="fd-mt">{{ $p->nomor() }}, {{ $p->desain['nama'] }}, {{ $p->jumlah }} lembar, sejak {{ $p->status_at?->format('d/m/Y') }}</p></div>
                <span class="fd-btn gh">Periksa</span>
            </a>
        @empty
            <p class="fd-mt">Tidak ada yang menunggu.</p>
        @endforelse
    </div>
    @if($lain->isNotEmpty())
        <div class="fd-sec">
            <h2>Sebelumnya</h2>
            @foreach($lain as $p)
                <a class="kn-item" href="{{ route('KN_pengajuan.show', $p->id) }}">
                    <div class="kn-grow"><b>{{ $p->pemohon?->name ?? '-' }}</b><p class="fd-mt">{{ $p->nomor() }}, {{ $p->desain['nama'] }}</p></div>
                    @include('KN_kartunama.KN_status', ['status' => $p->status])
                </a>
            @endforeach
            {{ $lain->links() }}
        </div>
    @endif
@endsection
