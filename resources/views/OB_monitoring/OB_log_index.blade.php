@extends('layouts.OB_sidebar')
@section('title', 'Kerja Tambahan')
@section('content')
<div class="ob-kartu">
    <form class="fd-sec" method="POST" action="{{ route('OB_log.store') }}">
        @csrf
        <h2 style="margin:0">Isi kerja tambahan</h2>
        @include('OB_monitoring.OB_log_field', ['log' => null])
        <button class="fd-btn block">Simpan</button>
    </form>
    <div class="fd-sec">
        <form class="ob-row" method="GET">
            <h2 class="ob-grow" style="margin:0;min-width:0">Kerja tambahan saya</h2>
            <input class="fd-in" type="date" name="tanggal" value="{{ $tanggal }}" max="{{ today()->toDateString() }}" onchange="this.form.submit()" aria-label="Tanggal" style="width:auto;max-width:170px;min-width:0;margin:0">
        </form>
        @forelse($logs as $log)
            <div class="ob-item">
                <div class="ob-row"><b class="ob-grow">{{ $log->jam }}</b><span class="fd-chip diserahkan">{{ $log->lokasi }}</span></div>
                <p style="white-space:pre-line">{{ $log->uraian }}</p>
                <p class="fd-mt">Disuruh oleh {{ $log->disuruh_oleh }}</p>
                @if($log->bisaDiubah(auth()->user()))
                    <details style="margin-top:8px">
                        <summary class="fd-mt">Ubah atau isi jam selesai</summary>
                        <form class="ob-stack" method="POST" action="{{ route('OB_log.update', $log) }}" style="margin-top:10px">
                            @csrf @method('PUT')
                            @include('OB_monitoring.OB_log_field', ['log' => $log])
                            <button class="fd-btn block">Simpan perubahan</button>
                        </form>
                        <form method="POST" action="{{ route('OB_log.destroy', $log) }}" data-tanya="Hapus kerja tambahan ini?" style="margin-top:8px">
                            @csrf @method('DELETE')
                            <button class="fd-btn dng block">Hapus</button>
                        </form>
                    </details>
                @endif
            </div>
        @empty
            <p class="fd-mt" style="margin-top:12px">Belum ada kerja tambahan pada tanggal ini.</p>
        @endforelse
    </div>
</div>
@endsection
