@extends('layouts.OB_sidebar')
@section('title', 'Monitor')
@section('sub', $tanggal->locale('id')->isoFormat('dddd, D MMMM Y'))
@section('aksi')
    <form method="GET"><input class="fd-in" style="min-height:40px" type="date" name="tanggal" aria-label="Tanggal" value="{{ $tanggal->toDateString() }}" max="{{ today()->toDateString() }}" onchange="this.form.submit()"></form>
@endsection
@section('content')
    <div class="fd-strip">
        <div><span>Terkirim</span><b>{{ $ringkas['terkirim'] }}</b></div>
        <div><span>Belum kirim</span><b>{{ $ringkas['belum'] }}</b></div>
        <div><span>Tugas terlewat</span><b>{{ $ringkas['terlewat'] }}</b></div>
    </div>
    <div class="ob-kartu">
    @foreach($lantai as $l)
        <div class="fd-sec">
            <h2>{{ $l->nama }}</h2>
            @foreach(\App\Models\OB\OB_Kerjaan::SHIFT as $s => $nama)
                @php($r = $laporan->get($l->id . '-' . $s))
                <div class="ob-item">
                    <div class="ob-row">
                        <div class="ob-grow"><b>{{ $nama }}</b>@if($r)<div class="fd-mt">{{ $r->user->name ?? '-' }}, {{ $r->created_at->format('H:i') }}</div>@endif</div>
                        @if($r)
                            <span class="fd-chip">Terkirim {{ $r->detail->where('selesai', true)->count() }}/{{ $r->detail->count() }}</span>
                        @elseif(!empty($jumlah[$l->id][$s]))
                            <span class="fd-chip w">Belum kirim</span>
                        @else
                            <span class="fd-chip ob-abu">Tidak ada kerjaan</span>
                        @endif
                    </div>
                    @if($r)
                        @foreach($r->detail->where('selesai', false) as $d)
                            <div class="ob-row" style="margin-top:6px"><span class="ob-grow">{{ $d->nama_kerjaan }}</span><span class="fd-chip kadaluarsa">{{ $d->alasan }}</span></div>
                        @endforeach
                        <details style="margin-top:6px"><summary class="fd-mt">Tugas selesai ({{ $r->detail->where('selesai', true)->count() }})</summary>
                            @foreach($r->detail->where('selesai', true) as $d)<div class="fd-mt">{{ $d->nama_kerjaan }}</div>@endforeach
                        </details>
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach
    </div>
    <div class="fd-sec">
        <h2>Log suruhan ({{ $logs->count() }})</h2>
        @forelse($logs as $log)
            <div class="ob-item">
                <div class="ob-row"><b class="ob-grow">{{ $log->user->name ?? '-' }}</b><span class="fd-chip diserahkan">{{ $log->lokasi }}</span></div>
                <p style="white-space:pre-line">{{ $log->uraian }}</p>
                <p class="fd-mt">{{ $log->jam }}, disuruh oleh {{ $log->disuruh_oleh }}</p>
            </div>
        @empty
            <p class="fd-mt">Belum ada log.</p>
        @endforelse
    </div>
@endsection
