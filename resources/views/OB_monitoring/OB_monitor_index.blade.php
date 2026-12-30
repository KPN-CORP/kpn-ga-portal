@extends('layouts.OB_sidebar')
@php
    $SHIFT  = \App\Models\OB\OB_Kerjaan::SHIFT;
    $label  = ['terkirim' => 'Sudah lapor', 'sebagian' => 'Sebagian lapor', 'belum' => 'Belum lapor', 'mulai' => 'Belum mulai', 'kosong' => 'Tidak ada kerjaan'];
    $hariIni = $tanggal->isSameDay(\App\Models\OB\OB_Setting::tanggalKerja());
    $inisial = fn ($n) => collect(preg_split('/\s+/', trim(preg_replace('/\s*\(.*$/', '', $n ?: '-'))))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
@section('title', 'Monitor Harian')
@section('sub', $tanggal->locale('id')->isoFormat('dddd, D MMMM Y') . ($hariIni ? ' - hari ini, ' . now()->format('H:i') . (\App\Models\OB\OB_Setting::lewatTengahMalam() ? ' (lewat tengah malam, masih tanggal kerja ini)' : '') : ''))
@section('aksi')
    <form method="GET" class="ob-datebar">
        <a class="fd-btn gh" href="{{ route('OB_monitor.index', ['tanggal' => $tanggal->copy()->subDay()->toDateString()]) }}" aria-label="Hari sebelumnya"><i class="fas fa-chevron-left"></i></a>
        <input class="fd-in" type="date" name="tanggal" aria-label="Tanggal" value="{{ $tanggal->toDateString() }}" max="{{ \App\Models\OB\OB_Setting::tanggalKerja()->toDateString() }}" onchange="this.form.submit()">
        @unless($hariIni)
            <a class="fd-btn gh" href="{{ route('OB_monitor.index', ['tanggal' => $tanggal->copy()->addDay()->toDateString()]) }}" aria-label="Hari berikutnya"><i class="fas fa-chevron-right"></i></a>
            <a class="fd-btn gh" href="{{ route('OB_monitor.index') }}">Hari ini</a>
        @endunless
    </form>
@endsection
@section('content')
    {{-- Ringkasan --}}
    <div class="ob-tiles">
        <div class="ob-tile">
            <span>Lantai &amp; shift terlapor</span>
            <b>{{ $ringkas['sel'][0] }}<small>/{{ $ringkas['sel'][1] }}</small></b>
            <div class="ob-prog"><div style="width:{{ $ringkas['sel'][1] ? round($ringkas['sel'][0] / $ringkas['sel'][1] * 100) : 0 }}%"></div></div>
            <em>{{ $ringkas['mulai'] ? $ringkas['mulai'] . ' sel belum mulai, tidak dihitung' : 'yang wajib lapor sampai saat ini' }}</em>
        </div>
        <div class="ob-tile {{ $ringkas['belum'] ? 'w' : '' }}">
            <span>Belum lapor</span><b>{{ $ringkas['belum'] }}</b><em>lantai &amp; shift tanpa laporan</em>
        </div>
        @if($ringkas['kurangOb'])
            <div class="ob-tile w"><span>OB penempatan belum lapor</span><b>{{ $ringkas['kurangOb'] }}</b><em>orang &times; lantai &amp; shift</em></div>
        @endif
        <div class="ob-tile">
            <span>Laporan masuk</span><b>{{ $ringkas['laporan'] }}</b><em>dari {{ $ringkas['ob'] }} OB</em>
        </div>
        <div class="ob-tile {{ $ringkas['terlewat'] ? 'ng' : '' }}">
            <span>Penyelesaian tugas</span><b>{{ $ringkas['selesai'] === null ? '-' : $ringkas['selesai'] . '%' }}</b><em>{{ $ringkas['terlewat'] }} tugas terlewat</em>
        </div>
        @if($ringkas['menunggu'])
            <div class="ob-tile w"><span>Tugas khusus menunggu</span><b>{{ $ringkas['menunggu'] }}</b><em>petugasnya belum lapor</em></div>
        @endif
    </div>

    @php
        // Sel awal yang dibuka di panel: laporan pertama, lalu sel yang belum lengkap
        $pilihAwal = null;
        foreach (['terkirim', 'sebagian', 'belum', 'mulai'] as $cari) {
            foreach ($lantai as $l) { foreach ($SHIFT as $s => $n) { if (!$pilihAwal && ($status[$l->id][$s] === $cari || ($cari === 'terkirim' && $status[$l->id][$s] === 'sebagian'))) { $pilihAwal = $l->id . '-' . $s; } } }
        }
    @endphp
    <div class="fd-split ob-mon">
    <div class="ob-stack">
    {{-- Matriks lantai x shift --}}
    <section class="fd-sec">
        <div class="ob-row"><h2 class="ob-grow">Status per lantai <span class="fd-mt" style="font-weight:400">· klik sel untuk detail</span></h2>
            <div class="ob-legend">@foreach(['terkirim', 'sebagian', 'belum', 'mulai', 'kosong'] as $st)<span><i class="ob-dot st-{{ $st }}"></i>{{ $label[$st] }}</span>@endforeach</div>
        </div>
        <div class="ob-matrix-wrap">
            <table class="ob-matrix">
                <thead><tr><th>Lantai</th>@foreach($SHIFT as $s => $nama)<th><span class="ob-shdot ob-sh-{{ $s }}"><i class="fas {{ $s === 'pagi' ? 'fa-sun' : 'fa-cloud-sun' }}"></i></span>{{ $nama }}<small title="Jam bawaan; OB yang punya jam kerja sendiri mengikuti jamnya">{{ \App\Models\OB\OB_Setting::rentangShift($s) }}</small></th>@endforeach</tr></thead>
                <tbody>
                @foreach($lantai as $l)
                    <tr>
                        <th scope="row">{{ $l->nama }}</th>
                        @foreach($SHIFT as $s => $nama)
                            @php($st = $status[$l->id][$s])
                            @php($daftar = $laporan->get($l->id . '-' . $s, collect()))
                            @php($det = $daftar->flatMap->detail)
                            @php($tunggu = count($menunggu[$l->id][$s] ?? []))
                            @php($wajib = count($tempat[$l->id][$s] ?? []))
                            @php($absen = $kurang[$l->id][$s] ?? [])
                            <td>
                                <button type="button" class="ob-cell st-{{ $st }}" data-sel="{{ $l->id }}-{{ $s }}" @disabled($st === 'kosong') aria-label="{{ $l->nama }} shift {{ $nama }}: {{ $label[$st] }}">
                                    <b>{{ $label[$st] }}</b>
                                    @if($daftar->isNotEmpty())
                                        <span>{{ $wajib ? $daftar->whereIn('user_id', array_keys($tempat[$l->id][$s]))->count() . '/' . $wajib . ' OB sudah lapor' : $daftar->count() . ' OB sudah lapor' }} · {{ $det->count() ? round($det->where('selesai', true)->count() / $det->count() * 100) : 0 }}% selesai</span>
                                    @elseif($st === 'mulai' && $wajib)
                                        <span>{{ $wajib }} OB ditempatkan</span>
                                    @endif
                                    @if($absen)<span class="w" title="{{ implode(', ', $absen) }}">Belum: {{ \Illuminate\Support\Str::limit(implode(', ', $absen), 40) }}</span>@endif
                                    @if($det->where('selesai', false)->count())<span class="ng">{{ $det->where('selesai', false)->count() }} terlewat</span>@endif
                                    @if($tunggu)<span class="w">{{ $tunggu }} khusus menunggu</span>@endif
                                </button>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Cuti / izin pada tanggal ini --}}
    @if($izin->isNotEmpty())
        <section class="fd-sec">
            <div class="ob-row"><h2 class="ob-grow">Cuti &amp; izin <span class="fd-mt" style="font-weight:400">({{ $izin->count() }})</span></h2><a class="fd-mt" href="{{ route('OB_izin.index') }}">Kelola</a></div>
            <div class="ob-izinlist">
                @foreach($izin as $i)
                    <div class="ob-row">
                        <span class="ob-av">{{ $inisial($i->user->name ?? '-') }}</span>
                        <div class="ob-grow"><b>{{ $i->user->name ?? '-' }}</b>
                            <div class="fd-mt">{{ $i->dari->locale('id')->isoFormat('D MMM') }}{{ $i->sampai->ne($i->dari) ? ' - ' . $i->sampai->locale('id')->isoFormat('D MMM') : '' }}{{ $i->pengganti ? ' · digantikan ' . $i->pengganti->name : '' }}{{ $i->keterangan ? ' · ' . $i->keterangan : '' }}</div>
                        </div>
                        <span class="fd-chip ob-izin-{{ $i->jenis }}">{{ \App\Models\OB\OB_Izin::JENIS[$i->jenis] }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Tugas khusus yang menunggu, diringkas per orang --}}
    @php($perOrang = collect())
    @foreach($menunggu as $lid => $perShift)
        @foreach($perShift as $s => $orang)
            @foreach($orang as $nm => $tugas)
                @php($perOrang[$nm] = ($perOrang[$nm] ?? collect())->push(['lantai' => $lantai->firstWhere('id', $lid)->nama ?? '-', 'shift' => $s, 'tugas' => $tugas]))
            @endforeach
        @endforeach
    @endforeach
    @if($perOrang->isNotEmpty())
        <section class="fd-sec">
            <h2>Tugas khusus menunggu</h2>
            @foreach($perOrang->sortKeys() as $nm => $baris)
                <div class="ob-wait">
                    <span class="ob-av">{{ $inisial($nm) }}</span>
                    <div class="ob-grow"><b>{{ $nm }}</b> <span class="fd-mt">belum lapor di {{ $baris->count() }} lantai &amp; shift · {{ $baris->pluck('tugas')->flatten()->unique()->implode(', ') }}</span>
                        <div class="ob-chips">@foreach($baris as $b)<span class="fd-chip st-belum">{{ $b['lantai'] }} · {{ $SHIFT[$b['shift']] }}</span>@endforeach</div>
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    {{-- Kerja tambahan --}}
    <section class="fd-sec">
        <h2>Kerja tambahan <span class="fd-mt" style="font-weight:400">({{ $logs->count() }})</span></h2>
        @if($logs->isEmpty())
            <p class="fd-mt">Belum ada kerja tambahan pada tanggal ini.</p>
        @else
            <div class="ob-matrix-wrap">
                <table class="ob-tbl">
                    <thead><tr><th>Jam</th><th>OB</th><th>Lokasi</th><th>Uraian</th><th>Disuruh oleh</th></tr></thead>
                    <tbody>
                    @foreach($logs as $log)
                        <tr><td style="white-space:nowrap">{{ $log->jam }}</td><td>{{ $log->user->name ?? '-' }}</td><td>{{ $log->lokasi }}</td><td style="white-space:pre-line">{{ $log->uraian }}</td><td>{{ $log->disuruh_oleh }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    </div>

    {{-- Panel detail (kanan; di HP muncul dari bawah) --}}
    <aside class="fd-panel ob-panel" id="OB_panel" aria-live="polite">
        <div class="fd-empty" data-card="" @if($pilihAwal) hidden @endif><i class="fas fa-hand-pointer" style="font-size:22px;display:block;margin-bottom:8px"></i>Klik salah satu sel lantai &amp; shift untuk melihat laporannya.</div>
        @foreach($lantai as $l)
            @foreach($SHIFT as $s => $nama)
                @php($st = $status[$l->id][$s])
                @continue($st === 'kosong')
                @include('OB_monitoring.OB_monitor_panel')
            @endforeach
        @endforeach
    </aside>
    </div>
    <div class="fd-ov" id="OB_ov"></div>
@endsection

@push('scripts')
<script>
(() => {
    const panel = document.getElementById('OB_panel'), ov = document.getElementById('OB_ov');
    const mobile = () => window.matchMedia('(max-width:1023px)').matches;
    const tutup = () => { panel.classList.remove('open'); ov.classList.remove('open'); };
    function pilih(kunci, buka) {
        panel.querySelectorAll('[data-card]').forEach(c => { c.hidden = c.dataset.card !== kunci; });
        document.querySelectorAll('.ob-cell[data-sel]').forEach(b => b.classList.toggle('sel', b.dataset.sel === kunci));
        panel.scrollTop = 0;
        if (buka && mobile()) { panel.classList.add('open'); ov.classList.add('open'); }
    }
    document.querySelectorAll('.ob-cell[data-sel]').forEach(b => b.addEventListener('click', () => pilih(b.dataset.sel, true)));
    panel.addEventListener('click', e => { if (e.target.closest('.fd-x')) tutup(); });
    ov.addEventListener('click', tutup);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') tutup(); });
    @if($pilihAwal) pilih(@json($pilihAwal), false); @endif
})();
</script>
@endpush
