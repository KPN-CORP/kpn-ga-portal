@extends('layouts.OB_sidebar')
@php($namaShift = \App\Models\OB\OB_Kerjaan::SHIFT[$shift])
@section('title', 'Laporan Shift')
@section('sub', $tanggal->locale('id')->isoFormat('dddd, D MMMM Y') . ' - ' . auth()->user()->name)
@section('kembali', route('OB_shift.index', ['shift' => $shift]))
@section('content')
<div class="fd-wide">
    {{-- Konteks selalu terlihat: OB tahu persis lantai & shift yang sedang diisi --}}
    <div class="ob-ctx ob-sh-{{ $shift }}">
        <i class="fas {{ $shift === 'pagi' ? 'fa-sun' : 'fa-cloud-sun' }}"></i>
        <div class="ob-grow"><small>Shift {{ $namaShift }}</small><b>{{ $lantai->nama }}</b></div>
        @unless($laporan)<a href="{{ route('OB_shift.index', ['shift' => $shift]) }}">Ganti</a>@endunless
    </div>

    @if(\App\Models\OB\OB_Setting::lewatTengahMalam())
        <div class="ob-rekan"><i class="fas fa-moon"></i><span>Lewat tengah malam: laporan tetap dicatat untuk <b>{{ $tanggal->locale('id')->isoFormat('dddd, D MMM') }}, shift Siang</b> (lembur).</span></div>
    @endif
    @if($izinSaya)
        <div class="ob-warn"><i class="fas fa-plane-departure"></i><span class="ob-grow">Anda tercatat <b>{{ \App\Models\OB\OB_Izin::JENIS[$izinSaya->jenis] }}</b> {{ $izinSaya->dari->locale('id')->isoFormat('D MMM') }}{{ $izinSaya->sampai->ne($izinSaya->dari) ? ' - ' . $izinSaya->sampai->locale('id')->isoFormat('D MMM') : '' }}. Bila Anda tetap bekerja, laporan tetap bisa dikirim.</span></div>
    @endif
    @if($gantikan->isNotEmpty())
        <div class="ob-rekan"><i class="fas fa-people-arrows"></i><span>Hari ini Anda menggantikan <b>{{ $gantikan->implode(', ') }}</b>. Tugas khususnya ikut muncul di checklist Anda.</span></div>
    @endif
    @if($bukanLantaiSaya && !$laporan)
        <div class="ob-warn"><i class="fas fa-location-dot"></i><span class="ob-grow"><b>{{ $lantai->nama }} shift {{ $namaShift }}</b> bukan lantai penempatan Anda. Lanjutkan bila Anda memang membantu di sini.</span><a href="{{ route('OB_shift.index', ['shift' => $shift]) }}">Kembali</a></div>
    @endif
    @if($lembur && !$laporan)
        <div class="ob-rekan"><i class="fas fa-moon"></i><span>Lembur shift {{ $namaShift }}: laporan ini tetap tercatat sebagai shift {{ $namaShift }} hari ini.</span></div>
    @elseif($shift !== $sekarang && !$laporan)
        <div class="ob-warn"><i class="fas fa-triangle-exclamation"></i><span class="ob-grow">Sekarang waktunya shift <b>{{ \App\Models\OB\OB_Kerjaan::SHIFT[$sekarang] }}</b>. Pastikan Anda memang mengisi shift {{ $namaShift }}.</span><a href="{{ route('OB_shift.isi', ['shift' => $sekarang, 'lantai' => $lantai->id]) }}">Pindah</a></div>
    @endif

    @if($rekan->isNotEmpty())
        <div class="ob-rekan"><i class="fas fa-users"></i><span>Rekan yang sudah lapor di lantai ini: {{ $rekan->map(fn ($r) => ($r->user->name ?? '-') . ' (' . $r->created_at->format('H:i') . ')')->implode(', ') }}</span></div>
    @endif

    @if($laporan)
        @php($ok = $laporan->detail->where('selesai', true)->count())
        <div class="fd-sec">
            <div class="ob-done"><i class="fas fa-circle-check"></i><div class="ob-grow"><b>Laporan Anda sudah masuk</b><div class="fd-mt">Pukul {{ $laporan->created_at->format('H:i') }}. Laporan terkunci dan tidak bisa diubah.</div></div></div>
            <div class="ob-prog"><div style="width:{{ $laporan->detail->count() ? round($ok / $laporan->detail->count() * 100) : 0 }}%"></div></div>
            <p class="fd-mt">{{ $ok }} dari {{ $laporan->detail->count() }} tugas selesai</p>
        </div>
        <div class="fd-sec">
            @foreach($laporan->detail as $d)
                <div class="ob-task">
                    <i class="fas {{ $d->selesai ? 'fa-circle-check ok' : 'fa-circle-xmark ng' }}"></i>
                    <div class="ob-grow">{{ $d->nama_kerjaan }}@if($d->alasan)<div class="fd-mt">Terlewat: {{ $d->alasan }}</div>@endif</div>
                </div>
            @endforeach
        </div>
        <a class="fd-btn gh block" href="{{ route('OB_shift.index', ['shift' => $shift]) }}"><i class="fas fa-chevron-left"></i>Kembali ke daftar lantai</a>
    @elseif($kerjaan->isEmpty())
        <div class="fd-sec"><p class="fd-mt">Belum ada kerjaan untuk Anda di lantai dan shift ini. Hubungi supervisor.</p></div>
    @else
        <form id="OB_form_shift" class="ob-stack" method="POST" action="{{ route('OB_shift.store') }}" data-lantai="{{ $lantai->nama }}" data-shift="{{ $namaShift }}">
            @csrf
            <input type="hidden" name="shift" value="{{ $shift }}">
            <input type="hidden" name="lantai" value="{{ $lantai->id }}">
            <input type="hidden" name="tanggal" value="{{ $tanggal->toDateString() }}">
            <div class="fd-sec ob-sticky">
                <div class="ob-row">
                    <div class="ob-grow"><b id="OB_jumlah"></b> <span class="fd-mt">tugas selesai</span></div>
                    <button type="button" class="fd-btn gh" id="OB_semua"><i class="fas fa-check-double"></i>Semua selesai</button>
                </div>
                <div class="ob-prog"><div id="OB_prog"></div></div>
            </div>
            @foreach($kerjaan->groupBy(fn ($k) => $k->kategori->nama ?? 'Lainnya') as $kategori => $daftar)
                <div class="fd-sec">
                    <h2>{{ $kategori }}</h2>
                    @foreach($daftar as $k)
                        <div class="ob-item">
                            <label class="ob-row" style="cursor:pointer">
                                <div class="ob-grow">{{ $k->nama }}@if($k->petugas->contains('id', auth()->id())) <span class="fd-chip diserahkan">Tugas khusus</span>@elseif($k->petugas->isNotEmpty()) <span class="fd-chip w">Menggantikan {{ $k->petugas->pluck('name')->implode(', ') }}</span>@endif
                                    @if($k->metode)<div class="fd-mt">{{ $k->metode->nama }}</div>@endif</div>
                                <span class="sw"><input type="checkbox" name="selesai[{{ $k->id }}]" value="1" data-saklar="{{ $k->id }}" data-nama="{{ $k->nama }}" aria-label="{{ $k->nama }}" @checked(old('selesai.' . $k->id))><span></span></span>
                            </label>
                            <div id="alasan-{{ $k->id }}">
                                <select class="fd-in" style="margin-top:8px" name="alasan[{{ $k->id }}]" aria-label="Alasan {{ $k->nama }}">
                                    <option value="">Kenapa belum selesai? Pilih alasan</option>
                                    @foreach($alasan as $a)<option @selected(old('alasan.' . $k->id) === $a->nama)>{{ $a->nama }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
            <button type="button" class="fd-btn block ob-kirim" id="OB_kirim"><i class="fas fa-paper-plane"></i>Kirim laporan</button>
        </form>

        <dialog id="OB_dlg" class="ob-dlg">
            <div class="ob-ctx ob-sh-{{ $shift }}">
                <i class="fas {{ $shift === 'pagi' ? 'fa-sun' : 'fa-cloud-sun' }}"></i>
                <div class="ob-grow"><small>Shift {{ $namaShift }}</small><b>{{ $lantai->nama }}</b></div>
            </div>
            <p style="margin:14px 0 4px;font-weight:600">Kirim laporan ini?</p>
            <p class="fd-mt">Periksa lantai dan shift di atas. Setelah dikirim, laporan tidak bisa diubah.</p>
            <div class="ob-dlg-sum"><div><span>Selesai</span><b id="OB_d_ok"></b></div><div><span>Terlewat</span><b id="OB_d_ng"></b></div></div>
            <ul id="OB_d_list" class="ob-dlg-list"></ul>
            <div class="ob-g2" style="margin-top:14px">
                <button type="button" class="fd-btn gh" id="OB_batal">Periksa lagi</button>
                <button type="button" class="fd-btn" id="OB_ya"><i class="fas fa-paper-plane"></i>Ya, kirim</button>
            </div>
        </dialog>
    @endif
</div>
@endsection
