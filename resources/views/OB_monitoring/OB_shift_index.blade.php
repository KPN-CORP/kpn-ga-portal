@extends('layouts.OB_sidebar')
@section('title', 'Laporan Shift')
@section('sub', $tanggal->locale('id')->isoFormat('dddd, D MMMM Y'))
@section('content')
<div class="fd-wide">
    @if(\App\Models\OB\OB_Setting::lewatTengahMalam())
        <div class="ob-rekan"><i class="fas fa-moon"></i><span>Lewat tengah malam: laporan tetap dicatat untuk <b>{{ $tanggal->locale('id')->isoFormat('dddd, D MMM') }}, shift Siang</b> (lembur).</span></div>
    @endif
    @if($izinSaya)
        <div class="ob-warn"><i class="fas fa-plane-departure"></i><span class="ob-grow">Anda tercatat <b>{{ \App\Models\OB\OB_Izin::JENIS[$izinSaya->jenis] }}</b> {{ $izinSaya->dari->locale('id')->isoFormat('D MMM') }}{{ $izinSaya->sampai->ne($izinSaya->dari) ? ' - ' . $izinSaya->sampai->locale('id')->isoFormat('D MMM') : '' }}. Bila Anda tetap bekerja, laporan tetap bisa dikirim.</span></div>
    @endif
    @if($gantikan->isNotEmpty())
        <div class="ob-rekan"><i class="fas fa-people-arrows"></i><span>Hari ini Anda menggantikan <b>{{ $gantikan->implode(', ') }}</b>. Tugas khususnya ikut muncul di checklist Anda.</span></div>
    @endif
    {{-- Langkah 1: shift. Shift yang sedang berjalan ditandai supaya OB tidak salah pilih. --}}
    <section class="fd-sec">
        <div class="ob-step"><span>1</span><div><h2>Pilih shift</h2><p class="fd-mt">Sekarang pukul {{ now()->format('H:i') }}, waktunya shift <b>{{ \App\Models\OB\OB_Kerjaan::SHIFT[$sekarang] }}</b>.</p></div></div>
        <div class="ob-shiftpick">
            @foreach(\App\Models\OB\OB_Kerjaan::SHIFT as $k => $nama)
                <a href="{{ route('OB_shift.index', ['shift' => $k]) }}" @class(['ob-sh-' . $k, 'on' => $shift === $k]) aria-current="{{ $shift === $k ? 'true' : 'false' }}">
                    <i class="fas {{ $k === 'pagi' ? 'fa-sun' : 'fa-cloud-sun' }}"></i>
                    <span class="ob-grow"><b>Shift {{ $nama }}</b><small>{{ \App\Models\OB\OB_JamKerja::rentang(auth()->id(), $k) }}</small></span>
                    @if($k === $sekarang)<em>Sekarang</em>@endif
                    @if(($sayaKirim[$k] ?? 0) > 0)<small class="ob-cnt" title="Laporan Anda hari ini">{{ $sayaKirim[$k] }} sudah lapor</small>@endif
                    <i class="fas fa-circle-check ob-on"></i>
                </a>
            @endforeach
        </div>
        @if($lembur)
            <div class="ob-rekan"><i class="fas fa-moon"></i><span>Lembur shift {{ \App\Models\OB\OB_Kerjaan::SHIFT[$shift] }}? Laporannya masih bisa dikirim sampai pukul {{ \App\Models\OB\OB_Setting::jamAkhirSiang() }} besok pagi.</span></div>
        @elseif($shift !== $sekarang)
            <div class="ob-warn"><i class="fas fa-triangle-exclamation"></i><span class="ob-grow">Anda membuka shift <b>{{ \App\Models\OB\OB_Kerjaan::SHIFT[$shift] }}</b>, padahal sekarang waktunya shift {{ \App\Models\OB\OB_Kerjaan::SHIFT[$sekarang] }}.</span><a href="{{ route('OB_shift.index', ['shift' => $sekarang]) }}">Pindah</a></div>
        @endif
    </section>

    {{-- Langkah 2: lantai --}}
    <section class="fd-sec ob-sh-{{ $shift }}">
        <div class="ob-step"><span>2</span><div><h2>Pilih lantai <span class="ob-tag">Shift {{ \App\Models\OB\OB_Kerjaan::SHIFT[$shift] }}</span></h2><p class="fd-mt">Ketuk lantai tempat Anda bertugas.</p></div></div>
        @if($lantai->isEmpty())
            <p class="fd-mt">Belum ada lantai. Minta superadmin menambahkannya di menu Master.</p>
        @endif
        @php($saya = $lantai->whereIn('id', $lantaiSaya))
        @php($lain = $lantai->whereNotIn('id', $lantaiSaya))
        @if($punyaPenempatan && $saya->isEmpty())
            <div class="ob-warn"><i class="fas fa-circle-info"></i><span class="ob-grow">Anda tidak ditempatkan di shift {{ \App\Models\OB\OB_Kerjaan::SHIFT[$shift] }}. Penempatan Anda: shift {{ $shiftSaya->map(fn ($x) => \App\Models\OB\OB_Kerjaan::SHIFT[$x])->implode(' & ') }}.</span></div>
        @endif
        @if($saya->isNotEmpty())
            <p class="ob-sublbl"><i class="fas fa-location-dot"></i> Lantai Anda</p>
            <div class="ob-flr">@foreach($saya as $l)@include('OB_monitoring.OB_shift_lantai', ['milik' => true])@endforeach</div>
            @if($lain->isNotEmpty())
                <details class="ob-lain"><summary>Lantai lain ({{ $lain->count() }}) <span class="fd-mt">- bila membantu di lantai lain</span></summary>
                    <div class="ob-flr" style="margin-top:10px">@foreach($lain as $l)@include('OB_monitoring.OB_shift_lantai', ['milik' => false])@endforeach</div>
                </details>
            @endif
        @else
            <div class="ob-flr">@foreach($lantai as $l)@include('OB_monitoring.OB_shift_lantai', ['milik' => false])@endforeach</div>
        @endif
    </section>
</div>
@endsection
