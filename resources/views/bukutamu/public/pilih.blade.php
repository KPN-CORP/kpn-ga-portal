@extends('bukutamu.public._layout')

@section('subtitle', $lokasi->nama)

@section('content')
<div class="card">
    <h2 style="margin:0 0 4px;font-size:18px">Keperluan Anda</h2>
    <p class="muted" style="margin:0 0 14px">Pilih salah satu untuk melanjutkan.</p>
    <div class="pilih">
        @foreach($terbuka as $j)
            <a href="{{ url()->current() }}?j={{ $j->id }}" class="pilih-btn">
                <b>{{ $j->nama }}</b>
                @if($j->keterangan)<span>{{ $j->keterangan }}</span>@endif
            </a>
        @endforeach
    </div>
</div>
@endsection
