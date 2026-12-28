@extends('layouts.KN_sidebar')
@section('title', 'Proses Pengajuan Kartu Nama')
@section('content')
    @if($unit->isEmpty())<div class="fd-cal">Anda admin, tetapi belum memegang BU. Minta superadmin kartu nama mengaturnya di menu Akses.</div>@endif
    <nav class="fd-seg" aria-label="Kelompok status">
        @foreach($tabs as $k => $label)
            <a class="{{ $k === $tab ? 'on' : '' }}" href="{{ route('KN_proses.index', array_filter(['tab' => $k, 'bu' => request('bu'), 'q' => $cari])) }}">{{ $label }}<small>{{ $jumlah[$k] }}</small></a>
        @endforeach
    </nav>
    <form class="fd-bar" method="GET">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <label class="fd-srch"><i class="fas fa-search"></i><input name="q" value="{{ $cari }}" placeholder="Cari nama atau nomor" aria-label="Cari nama atau nomor"></label>
        @if($unit->count() > 1)
            <select class="fd-in" name="bu" style="width:auto" aria-label="Bisnis unit"><option value="">Semua BU</option>
                @foreach($unit as $id => $nama)<option value="{{ $id }}" @selected(request('bu') == $id)>{{ $nama }}</option>@endforeach
            </select>
        @endif
        <button class="fd-btn" style="min-height:46px">Cari</button>
    </form>
    <div class="fd-sec">
        @forelse($daftar as $p)
            @php($hari = (int) $p->status_at?->diffInDays(now()))
            <a class="kn-item" href="{{ route('KN_pengajuan.show', $p->id) }}">
                <div class="kn-grow"><b>{{ $p->pemohon?->name ?? '-' }}</b>
                    <p class="fd-mt">{{ $p->nomor() }}, {{ $p->bu?->nama_bisnis_unit }}, {{ $p->desain['nama'] }}, {{ $p->jumlah }} lembar
                        @if($p->status === 'menunggu_l1'), di {{ $p->approver?->name }}@endif</p></div>
                @if($tab !== 'arsip' && $hari >= 3)<span class="fd-chip kadaluarsa">{{ $hari }} hari</span>@endif
                @include('KN_kartunama.KN_status', ['status' => $p->status])
            </a>
        @empty
            <p class="fd-empty">Tidak ada pengajuan di kelompok ini.</p>
        @endforelse
        {{ $daftar->links() }}
    </div>
@endsection
