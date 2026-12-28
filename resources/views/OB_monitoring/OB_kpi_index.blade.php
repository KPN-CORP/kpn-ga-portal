@extends('layouts.OB_sidebar')
@php
    $bobot   = $kpi->bobot();
    $pct     = fn ($v) => $v === null ? '-' : rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',') . '%';
    $angka   = fn ($v) => $v === null ? '-' : rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',');
    $selisih = function ($a, $b) {
        if ($a === null || $b === null) return null;
        return round($a - $b, 1);
    };
    [$pred, $predKelas] = $kpi->predikat($ringkas['skor']);
    $param   = fn (array $ubah = []) => array_filter(array_merge(['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString(), 'c' => request('c')], $ubah));
    $periode = $dari->locale('id')->isoFormat('D MMM Y') . ' - ' . $sampai->locale('id')->isoFormat('D MMM Y');
    $cakupanKey = request('c') && ($lantaiId || $obId) ? request('c') : '';
    $preset = [
        'Bulan ini'  => [today()->startOfMonth(), today()],
        'Bulan lalu' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
        '7 hari'     => [today()->subDays(6), today()],
        '30 hari'    => [today()->subDays(29), today()],
    ];
    $detailInd = [
        'kepatuhan' => $ringkas['slot'] ? $ringkas['slot'][0] . ' dari ' . $ringkas['slot'][1] . ($obId ? ' jadwal penempatan dilaporkan' : ' lantai & shift ada laporannya') : ($obId ? 'OB ini belum punya penempatan (atur di Jadwal OB)' : 'Belum ada data'),
        'selesai'   => ($ringkas['tugas'] - $ringkas['terlewat']) . ' dari ' . $ringkas['tugas'] . ' tugas selesai',
        'waktu'     => $ringkas['tepat'][1] ? $ringkas['tepat'][0] . ' dari ' . $ringkas['tepat'][1] . ' laporan sebelum batas' : 'Isi batas kirim di Jadwal OB > Jam Kerja',
        'sabtu'     => 'Hari Sabtu yang laporannya sudah disubmit',
    ];
@endphp
@section('title', 'KPI Kinerja OB')
@section('sub', $cakupan . ' - ' . $periode)
@section('aksi')
    <button type="button" class="fd-btn gh ob-noprint" onclick="window.print()"><i class="fas fa-print"></i>Cetak</button>
    @if(auth()->user()->isObSuperadmin())<a class="fd-btn gh ob-noprint" href="{{ route('OB_master.index', ['tab' => 'kpi']) }}"><i class="fas fa-sliders"></i>Atur KPI</a>@endif
@endsection
@section('content')
    {{-- Filter --}}
    <form method="GET" class="fd-sec ob-filter ob-noprint">
        <div class="ob-presets">
            @foreach($preset as $nama => [$a, $b])
                <a href="{{ route('OB_kpi.index', $param(['dari' => $a->toDateString(), 'sampai' => $b->toDateString()])) }}" @class(['on' => $a->isSameDay($dari) && $b->isSameDay($sampai)])>{{ $nama }}</a>
            @endforeach
        </div>
        <div class="ob-filter-row">
            <label class="fd-l">Dari<input class="fd-in" type="date" name="dari" value="{{ $dari->toDateString() }}" max="{{ today()->toDateString() }}"></label>
            <label class="fd-l">Sampai<input class="fd-in" type="date" name="sampai" value="{{ $sampai->toDateString() }}" max="{{ today()->toDateString() }}"></label>
            <label class="fd-l">Lihat<select class="fd-in" name="c">
                <option value="">Semua lantai &amp; OB</option>
                <optgroup label="Per lantai">@foreach($kpi->lantai as $l)<option value="l{{ $l->id }}" @selected($cakupanKey === 'l' . $l->id)>{{ $l->nama }}</option>@endforeach</optgroup>
                <optgroup label="Per OB">@foreach($daftarOb as $u)<option value="o{{ $u->id }}" @selected($cakupanKey === 'o' . $u->id)>{{ $u->name }}</option>@endforeach</optgroup>
            </select></label>
            <button class="fd-btn"><i class="fas fa-filter"></i>Terapkan</button>
        </div>
    </form>

    {{-- Skor utama --}}
    <div class="ob-kpi-top">
        <section class="fd-sec ob-score">
            <div class="ob-ring k-{{ $predKelas }}" style="--p:{{ $ringkas['skor'] ?? 0 }}">
                <div><b>{{ $angka($ringkas['skor']) }}</b><small>skor KPI</small></div>
            </div>
            <div class="ob-grow">
                <span class="fd-chip k-{{ $predKelas }}">{{ $pred }}</span>
                <p class="ob-legend" style="margin:10px 0 6px"><span><i class="ob-dot baik"></i>Sesuai target &ge; {{ $kpi->setting['kpi_target'] }}</span><span><i class="ob-dot cukup"></i>Perlu perhatian &ge; {{ $kpi->setting['kpi_cukup'] }}</span><span><i class="ob-dot kurang"></i>Di bawah target</span></p>
                @php($d = $selisih($ringkas['skor'], $lalu['skor']))
                <p class="fd-mt">
                    Periode sebelumnya ({{ $sebelum->dari->locale('id')->isoFormat('D MMM') }} - {{ $sebelum->sampai->locale('id')->isoFormat('D MMM Y') }}):
                    <b>{{ $angka($lalu['skor']) }}</b>
                    @if($d !== null)<span class="ob-delta {{ $d > 0 ? 'up' : ($d < 0 ? 'dn' : '') }}"><i class="fas {{ $d > 0 ? 'fa-arrow-up' : ($d < 0 ? 'fa-arrow-down' : 'fa-minus') }}"></i>{{ $angka(abs($d)) }}</span>@endif
                </p>
                <div class="ob-mini">
                    <div><span>Laporan</span><b>{{ $ringkas['laporan'] }}</b></div>
                    <div><span>Hari lapor</span><b>{{ $ringkas['hari'] }}</b></div>
                    <div><span>Tugas terlewat</span><b>{{ $ringkas['terlewat'] }}</b></div>
                    <div title="Laporan dikirim setelah jam kerja OB-nya selesai, atau laporan Siang lewat tengah malam"><span>Lembur</span><b>{{ $ringkas['lembur'] }}</b></div>
                    @if($obId)<div><span>Hari cuti/izin</span><b>{{ $ringkas['cuti'] }}</b></div>@endif
                </div>
            </div>
        </section>

        {{-- Indikator --}}
        <div class="ob-inds">
            @foreach(\App\Support\OB\OB_Kpi::INDIKATOR as $k => $nama)
                @php($v = $ringkas['nilai'][$k])
                @php($aktif = isset($bobot[$k]))
                @php($d = $selisih($v, $lalu['nilai'][$k]))
                @continue(!$aktif)
                <div @class(['ob-ind', 'mati' => !$aktif])>
                    <div class="ob-row"><span class="ob-grow">{{ $nama }}</span><small class="ob-bb">{{ $aktif ? 'bobot ' . $bobot[$k] : 'tidak dihitung' }}</small></div>
                    <b>{{ $pct($v) }}</b>
                    <div class="ob-prog {{ $v !== null && $v < $kpi->setting['kpi_cukup'] ? 'ng' : ($v !== null && $v < $kpi->setting['kpi_target'] ? 'w' : '') }}"><div style="width:{{ $v ?? 0 }}%"></div></div>
                    <p class="fd-mt">{{ $v === null ? ($k === 'kepatuhan' && $obId ? $detailInd[$k] : 'Belum ada data pada periode ini') : $detailInd[$k] }}</p>
                    @if($d !== null)<span class="ob-delta {{ $d > 0 ? 'up' : ($d < 0 ? 'dn' : '') }}"><i class="fas {{ $d > 0 ? 'fa-arrow-up' : ($d < 0 ? 'fa-arrow-down' : 'fa-minus') }}"></i>{{ $angka(abs($d)) }} poin</span>@endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- Tren harian --}}
    @php($trenKey = $obId && !$ringkas['slot'] ? 'selesai' : 'kepatuhan')
    <section class="fd-sec">
        <div class="ob-row"><h2 class="ob-grow">Tren harian: {{ $trenKey === 'selesai' ? 'penyelesaian tugas' : 'kepatuhan lapor' }}</h2>
            <div class="ob-legend"><span><i class="ob-dot baik"></i>&ge; {{ $kpi->setting['kpi_target'] }}</span><span><i class="ob-dot cukup"></i>&ge; {{ $kpi->setting['kpi_cukup'] }}</span><span><i class="ob-dot kurang"></i>di bawah</span><span><i class="ob-dot st-kosong"></i>libur / tanpa data</span>@if($obId)<span><i class="ob-dot cuti"></i>cuti/izin</span>@endif</div>
        </div>
        <div class="ob-trend">
            @foreach($harian as $h)
                @php($v = $h[$trenKey])
                @php($kls = $h['cuti'] ? 'cuti' : ($v === null ? 'kosong' : ($v >= $kpi->setting['kpi_target'] ? 'baik' : ($v >= $kpi->setting['kpi_cukup'] ? 'cukup' : 'kurang'))))
                <div class="ob-bar {{ $kls }}" title="{{ $h['tanggal']->locale('id')->isoFormat('ddd, D MMM') }}: {{ $pct($v) }}, {{ $h['laporan'] }} laporan{{ $h['libur'] ? ' (libur: ' . $h['libur'] . ')' : ($h['kerja'] ? '' : ' (bukan hari kerja)') }}{{ $h['cuti'] ? ' (cuti/izin)' : '' }}">
                    <div style="height:{{ $v === null ? 4 : max(4, $v) }}%"></div>
                    <small>{{ $h['tanggal']->format('j') }}</small>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Perbandingan --}}
    <div class="ob-kartu ob-2">
        @foreach([['Perbandingan antar lantai', $perLantai, 'l'], [$lantaiId ? 'OB di lantai ini' : 'Perbandingan antar OB', $perOb, 'o']] as [$judul, $baris, $jenis])
            @continue($baris->isEmpty())
            <section class="fd-sec">
                <h2>{{ $obId && $jenis === 'l' ? 'Lantai yang dilaporkan' : $judul }}</h2>
                <div class="ob-matrix-wrap">
                    <table class="ob-tbl ob-rank">
                        <thead><tr><th>#</th><th>{{ $jenis === 'l' ? 'Lantai' : 'OB' }}</th>
                            <th title="Kepatuhan lapor">Patuh</th>@if($jenis === 'o' || $obId)<th title="Jumlah laporan">Lapor</th>@endif
                            <th title="Penyelesaian tugas">Selesai</th><th title="Ketepatan waktu">Tepat</th>
                            @if($jenis === 'o')<th title="Hari kerja tercatat cuti/izin">Cuti</th><th title="Laporan lembur / hari isi dua shift">Lembur</th>@endif
                            <th>Skor</th></tr></thead>
                        <tbody>
                        @foreach($baris as $i => $r)
                            @php([$pl, $pk] = $kpi->predikat($r['skor']))
                            <tr>
                                <td class="fd-mt">{{ $r['skor'] === null ? '-' : $i + 1 }}</td>
                                <td><a href="{{ route('OB_kpi.index', $param(['c' => $jenis . $r['id']])) }}"><b>{{ $r['nama'] }}</b></a></td>
                                <td>{{ $pct($r['nilai']['kepatuhan']) }}</td>@if($jenis === 'o' || $obId)<td>{{ $r['laporan'] }}</td>@endif
                                <td>{{ $pct($r['nilai']['selesai']) }}</td>
                                <td>{{ $pct($r['nilai']['waktu']) }}</td>
                                @if($jenis === 'o')
                                    <td>{{ $r['cuti'] ? $r['cuti'] . ' hr' : '-' }}</td>
                                    <td title="{{ $r['lembur'] }} laporan lembur, {{ $r['dobel'] }} hari isi dua shift">{{ ($r['lembur'] + $r['dobel']) ?: '-' }}</td>
                                @endif
                                <td><span class="fd-chip k-{{ $pk }}">{{ $angka($r['skor']) }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>

    <div class="ob-kartu ob-2">
        {{-- Kerjaan sering terlewat --}}
        <section class="fd-sec">
            <h2>Kerjaan paling sering terlewat</h2>
            @forelse($terlewat as $t)
                <div class="ob-hbar">
                    <div class="ob-row"><span class="ob-grow">{{ $t['nama'] }}</span><b>{{ $t['jumlah'] }}x</b></div>
                    <div class="ob-prog ng"><div style="width:{{ round($t['jumlah'] / max(1, $terlewat->max('jumlah')) * 100) }}%"></div></div>
                    <p class="fd-mt">{{ $t['alasan']->map(fn ($n, $a) => $a . ' (' . $n . ')')->implode(', ') }}</p>
                </div>
            @empty
                <p class="fd-mt">Tidak ada tugas terlewat pada periode ini.</p>
            @endforelse
        </section>

        {{-- Alasan --}}
        <section class="fd-sec">
            <h2>Alasan terlewat</h2>
            @forelse($alasan as $a)
                <div class="ob-row ob-item">
                    <span class="ob-grow">{{ $a['alasan'] }}</span>
                    <span class="fd-chip ob-sifat-{{ $a['sifat'] }}">{{ \App\Models\OB\OB_Master::SIFAT[$a['sifat']] }}</span>
                    <b style="min-width:32px;text-align:right">{{ $a['jumlah'] }}</b>
                </div>
            @empty
                <p class="fd-mt">Belum ada.</p>
            @endforelse
            <p class="fd-mt">Sifat alasan diatur superadmin di Master &gt; Alasan. Hanya yang "Mengurangi nilai" yang menurunkan skor penyelesaian.</p>
        </section>
    </div>

    {{-- Temuan vendor --}}
    <section class="fd-sec">
        <h2>Temuan untuk vendor <span class="fd-mt" style="font-weight:400">({{ $vendor->count() }})</span></h2>
        @if($vendor->isEmpty())
            <p class="fd-mt">Tidak ada. Tugas yang terlewat dengan alasan bersifat "Temuan vendor" (misal alat/bahan habis) akan tercatat di sini.</p>
        @else
            <div class="ob-matrix-wrap">
                <table class="ob-tbl">
                    <thead><tr><th>Tanggal</th><th>Lantai</th><th>Shift</th><th>Kerjaan</th><th>Alasan</th><th>Pelapor</th></tr></thead>
                    <tbody>
                    @foreach($vendor->take(50) as $v)
                        <tr><td style="white-space:nowrap">{{ $v['tanggal']->locale('id')->isoFormat('D MMM') }}</td><td>{{ $v['lantai'] }}</td><td>{{ \App\Models\OB\OB_Kerjaan::SHIFT[$v['shift']] }}</td><td>{{ $v['kerjaan'] }}</td><td>{{ $v['alasan'] }}</td><td>{{ $v['oleh'] }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($vendor->count() > 50)<p class="fd-mt">Menampilkan 50 terbaru.</p>@endif
        @endif
    </section>

    <details class="fd-sec">
        <summary>Cara skor dihitung</summary>
        <ul class="fd-mt" style="padding-left:18px;list-style:disc;display:grid;gap:4px">
            <li><b>Kepatuhan lapor</b> (semua / per lantai): dari semua lantai &amp; shift pada hari kerja yang punya kerjaan, berapa yang ada minimal satu laporan. <b>Per OB</b>: dari jadwal penempatannya (Jadwal OB) pada hari kerja, dikurangi hari cuti/izin, ditambah lantai rekan yang ia gantikan; berapa yang ia laporkan. Shift baru dihitung setelah batas kirim (atau jam selesai) jam kerja OB-nya lewat.</li>
            <li><b>Penyelesaian tugas</b>: tugas selesai dibanding tugas yang dihitung. Tugas terlewat dengan alasan "Tidak dihitung" atau "Temuan vendor" tidak menurunkan nilai.</li>
            <li><b>Ketepatan waktu</b>: laporan yang dikirim sebelum batas kirim jam kerja OB-nya (atau jam bawaan bila OB belum dipilihkan jam kerja). Jam kerja tanpa batas kirim tidak dihitung. Diatur di Jadwal OB &gt; Jam Kerja.</li>
            <li><b>Skor</b> = rata-rata berbobot indikator yang punya data. Bobot dan target diatur di Master &gt; KPI.</li>
            <li><b>Hari libur</b> (menu Jadwal OB) dan hari yang bukan hari kerja tidak dihitung. Hari <b>cuti/izin</b> OB tidak dihitung sebagai lalai; jumlah hari cutinya ditampilkan terpisah.</li>
            <li><b>Lembur</b>: laporan yang dikirim setelah jam selesai jam kerja OB-nya (Pagi tanpa jam kerja: setelah shift Siang mulai), atau laporan shift Siang yang dikirim lewat tengah malam (tetap tercatat di tanggal kerja sebelumnya sampai jam akhir lembur di Jadwal OB &gt; Jam Kerja). Kolom Lembur = laporan lembur + hari ia mengisi dua shift.</li>
            <li>Daftar kerjaan dan penempatan memakai setting saat ini; perubahannya di masa lalu tidak tercatat. Ubah penempatan di awal periode agar perhitungan bulan berjalan tetap tepat.</li>
        </ul>
    </details>
@endsection
