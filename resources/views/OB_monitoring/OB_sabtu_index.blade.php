@extends('layouts.OB_sidebar')
@section('title', 'Laporan Sabtu')
@section('content')
    <form class="fd-sec" method="POST" action="{{ route('OB_sabtu.store') }}">
        @csrf
        <h2 style="margin:0">Buat laporan</h2>
        <div class="ob-g2">
            <label class="fd-l">Tanggal<input class="fd-in" type="date" name="tanggal" required max="{{ today()->toDateString() }}" value="{{ old('tanggal', $tanggal->toDateString()) }}"></label>
            <label class="fd-l">Area<select class="fd-in" name="area" required>@foreach($area as $a)<option @selected(old('area') === $a->nama)>{{ $a->nama }}</option>@endforeach</select></label>
        </div>
        <button class="fd-btn block">Mulai isi</button>
    </form>
    <div class="fd-lst">
        <div class="fd-dsk">
            <table class="fd-tbl">
                <thead><tr><th>Tanggal</th><th>Area</th><th>Supervisor</th><th>Pekerjaan</th><th>Status</th></tr></thead>
                <tbody>
                @foreach($laporan as $l)
                    <tr onclick="location.href='{{ route('OB_sabtu.edit', $l) }}'">
                        <td><a href="{{ route('OB_sabtu.edit', $l) }}" style="color:inherit"><b>{{ $l->tanggal->locale('id')->isoFormat('dddd, D MMMM Y') }}</b></a></td>
                        <td>{{ $l->area }}</td><td>{{ $l->nama_supervisor }}</td><td>{{ $l->pekerjaan_count }}</td>
                        <td>@include('OB_monitoring.OB_sabtu_status')</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="fd-mob">
            @foreach($laporan as $l)
                <a class="fd-it" href="{{ route('OB_sabtu.edit', $l) }}" style="color:inherit">
                    <div class="ob-grow"><b style="font-size:14.5px">{{ $l->tanggal->locale('id')->isoFormat('dddd, D MMMM Y') }}</b>
                        <p class="fd-mt">{{ $l->area }}, {{ $l->nama_supervisor }}, {{ $l->pekerjaan_count }} pekerjaan</p>
                        <div style="margin-top:6px">@include('OB_monitoring.OB_sabtu_status')</div></div>
                    <i class="fas fa-chevron-right" style="color:var(--mut)"></i>
                </a>
            @endforeach
        </div>
        @if($laporan->isEmpty())<div class="fd-empty">Belum ada laporan.</div>@endif
        @if($laporan->hasPages())<div class="fd-pg">{{ $laporan->links() }}</div>@endif
    </div>
@endsection
