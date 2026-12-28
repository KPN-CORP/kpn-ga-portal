@extends('layouts.OB_sidebar')
@php($JENIS = \App\Models\OB\OB_Izin::JENIS)
@section('title', 'Jadwal OB')
@section('sub', 'Penempatan lantai, jam kerja, cuti/izin, dan hari libur: dasar perhitungan Monitor & KPI')
@section('content')
    <nav class="fd-seg" aria-label="Jadwal">
        @foreach(['penempatan' => 'Penempatan', 'jam' => 'Jam Kerja', 'cuti' => 'Cuti & Izin', 'libur' => 'Hari Libur'] as $k => $n)
            <a href="{{ route('OB_izin.index', ['tab' => $k, 'bulan' => $bulan->format('Y-m')]) }}" @class(['on' => $tab === $k])>{{ $n }}</a>
        @endforeach
    </nav>

    @if($tab === 'penempatan')
        @include('OB_monitoring.OB_penempatan')
    @elseif($tab === 'jam')
        @include('OB_monitoring.OB_jam_kerja')
    @elseif($tab === 'libur')
        @include('OB_monitoring.OB_izin_libur')
    @else
    <div class="ob-kartu ob-2">
        {{-- Catat cuti/izin --}}
        <form class="fd-sec" method="POST" action="{{ route('OB_izin.store') }}">
            @csrf
            <h2>Catat cuti / izin</h2>
            <div class="ob-g2">
                <label class="fd-l">OB<select class="fd-in" name="user_id" required><option value="">Pilih OB</option>
                    @foreach($daftarOb as $u)<option value="{{ $u->id }}" @selected((int) old('user_id') === $u->id)>{{ $u->name }}</option>@endforeach
                </select></label>
                <label class="fd-l">Jenis<select class="fd-in" name="jenis">
                    @foreach($JENIS as $k => $n)<option value="{{ $k }}" @selected(old('jenis', 'cuti') === $k)>{{ $n }}</option>@endforeach
                </select></label>
            </div>
            <div class="ob-g2">
                <label class="fd-l">Dari<input class="fd-in" type="date" name="dari" required value="{{ old('dari', today()->toDateString()) }}"></label>
                <label class="fd-l">Sampai<input class="fd-in" type="date" name="sampai" required value="{{ old('sampai', today()->toDateString()) }}"></label>
            </div>
            <label class="fd-l">Pengganti tugas khusus (opsional)<select class="fd-in" name="pengganti_id"><option value="">Tidak ada</option>
                @foreach($daftarOb as $u)<option value="{{ $u->id }}" @selected((int) old('pengganti_id') === $u->id)>{{ $u->name }}</option>@endforeach
            </select></label>
            <p class="fd-mt" style="margin-top:-4px">Selama cuti, tugas khusus OB ini muncul di checklist penggantinya. Tanpa pengganti, tugas khususnya tidak ditagih.</p>
            <label class="fd-l">Keterangan (opsional)<input class="fd-in" name="keterangan" maxlength="255" value="{{ old('keterangan') }}" placeholder="Misal: cuti tahunan, surat dokter"></label>
            <button class="fd-btn block"><i class="fas fa-plus"></i>Simpan</button>
        </form>

        <section class="fd-sec">
            <h2>Cuti &amp; izin hari ini <span class="fd-mt" style="font-weight:400">({{ $izinHariIni->count() }})</span></h2>
            @forelse($izinHariIni as $i)
                <div class="ob-row ob-item">
                    <div class="ob-grow"><b>{{ $i->user->name ?? '-' }}</b>
                        <div class="fd-mt">{{ $i->dari->locale('id')->isoFormat('D MMM') }}{{ $i->sampai->ne($i->dari) ? ' - ' . $i->sampai->locale('id')->isoFormat('D MMM') : '' }}{{ $i->pengganti ? ' · digantikan ' . $i->pengganti->name : ' · tanpa pengganti' }}</div></div>
                    <span class="fd-chip ob-izin-{{ $i->jenis }}">{{ $JENIS[$i->jenis] }}</span>
                </div>
            @empty
                <p class="fd-mt">Semua OB masuk hari ini.</p>
            @endforelse
        </section>

    </div>

    {{-- Kalender bulan --}}
    <section class="fd-sec">
        <div class="ob-row">
            <a class="fd-btn gh" href="{{ route('OB_izin.index', ['bulan' => $bulan->copy()->subMonth()->format('Y-m')]) }}" aria-label="Bulan sebelumnya"><i class="fas fa-chevron-left"></i></a>
            <h2 class="ob-grow" style="text-align:center">{{ $bulan->locale('id')->isoFormat('MMMM Y') }}</h2>
            <a class="fd-btn gh" href="{{ route('OB_izin.index', ['bulan' => $bulan->copy()->addMonth()->format('Y-m')]) }}" aria-label="Bulan berikutnya"><i class="fas fa-chevron-right"></i></a>
        </div>
        <div class="ob-legend">@foreach($JENIS as $k => $n)<span><span class="fd-chip ob-izin-{{ $k }}">{{ $n }}</span></span>@endforeach<span><i class="ob-dot kurang"></i>Hari libur</span></div>
        <div class="ob-matrix-wrap">
            <div style="min-width:640px">
                <div class="ob-cal-h">@foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h)<div>{{ $h }}</div>@endforeach</div>
                <div class="ob-cal" style="margin-top:4px">
                    @foreach($hari as $h)
                        <div @class(['luar' => $h['luar'], 'libur' => $h['libur'], 'hari-ini' => $h['tanggal']->isToday()])>
                            <b>{{ $h['tanggal']->format('j') }}</b>
                            @if($h['libur'])<span style="color:var(--red)">{{ $h['libur'] }}</span>@endif
                            @foreach($h['izin']->take(3) as $i)<span class="fd-chip ob-izin-{{ $i->jenis }}" title="{{ $JENIS[$i->jenis] }}: {{ $i->user->name ?? '-' }}">{{ $i->user->name ?? '-' }}</span>@endforeach
                            @if($h['izin']->count() > 3)<span class="fd-mt">+{{ $h['izin']->count() - 3 }} lagi</span>@endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Daftar cuti bulan ini --}}
    <section class="fd-sec">
        <h2>Daftar cuti &amp; izin {{ $bulan->locale('id')->isoFormat('MMMM Y') }} <span class="fd-mt" style="font-weight:400">({{ $izinBulan->count() }})</span></h2>
        @if($izinBulan->isEmpty())
            <p class="fd-mt">Belum ada catatan bulan ini.</p>
        @else
            <div class="ob-matrix-wrap">
                <table class="ob-tbl">
                    <thead><tr><th>OB</th><th>Jenis</th><th>Tanggal</th><th>Hari</th><th>Pengganti</th><th>Keterangan</th><th></th></tr></thead>
                    <tbody>
                    @foreach($izinBulan as $i)
                        <tr>
                            <td><b>{{ $i->user->name ?? '-' }}</b></td>
                            <td><span class="fd-chip ob-izin-{{ $i->jenis }}">{{ $JENIS[$i->jenis] }}</span></td>
                            <td style="white-space:nowrap">{{ $i->dari->locale('id')->isoFormat('D MMM') }}{{ $i->sampai->ne($i->dari) ? ' - ' . $i->sampai->locale('id')->isoFormat('D MMM Y') : ' ' . $i->dari->year }}</td>
                            <td>{{ (int) $i->dari->diffInDays($i->sampai) + 1 }}</td>
                            <td>{{ $i->pengganti->name ?? '-' }}</td>
                            <td>{{ $i->keterangan ?: '-' }}</td>
                            <td style="text-align:right"><form method="POST" action="{{ route('OB_izin.destroy', $i) }}" data-tanya="Hapus catatan cuti/izin ini?">@csrf @method('DELETE')<button class="fd-btn gh" aria-label="Hapus"><i class="fas fa-trash"></i></button></form></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    @endif
@endsection
