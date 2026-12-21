@extends('layouts.OB_sidebar')
@section('title', 'Laporan Shift')
@section('sub', now()->locale('id')->isoFormat('dddd, D MMMM Y'))
@section('content')
    <div class="fd-sec">
        <h2>Pilih shift</h2>
        <div class="fd-seg">
            @foreach(\App\Models\OB\OB_Kerjaan::SHIFT as $k => $nama)
                <a href="{{ route('OB_shift.index', ['shift' => $k]) }}" @class(['on' => $shift === $k])>{{ $nama }}</a>
            @endforeach
        </div>
    </div>
    <div class="fd-sec">
        <h2>Pilih lantai</h2>
        @if($lantai->isEmpty())
            <p class="fd-mt">Belum ada lantai. Minta superadmin menambahkannya di menu Master.</p>
        @endif
        <div class="ob-lantai">
            @foreach($lantai as $l)
                @php($kirim = $terkirim->get($l->id))
                <a class="ob-pilih {{ $kirim ? 'selesai' : '' }}" href="{{ route('OB_shift.isi', ['shift' => $shift, 'lantai' => $l->id]) }}">
                    {{ $l->nama }}
                    <span class="fd-mt">{{ $kirim ? 'Terkirim: ' . ($kirim->user->name ?? '-') : 'Belum dikirim' }}</span>
                </a>
            @endforeach
        </div>
    </div>
@endsection
