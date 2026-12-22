@extends('layouts.OB_sidebar')
@section('title', 'Data Master')
@section('content')
    <div class="fd-seg">
        @foreach($jenis + ['kpi' => 'KPI & Jam Shift', 'ga' => 'GA Report'] as $k => $n)<a href="{{ route('OB_master.index', ['tab' => $k]) }}" @class(['on' => $tab === $k])>{{ $n }}</a>@endforeach
    </div>
    @if($tab === 'kpi')
        @php($v = fn ($k) => old($k, $kpi[$k]))
        @php($hari = array_map('intval', (array) old('kpi_hari', explode(',', $kpi['kpi_hari']))))
        <form class="fd-wide" method="POST" action="{{ route('OB_master.kpi') }}">
            @csrf @method('PUT')
            <div class="fd-sec">
                <div><h2>Jam shift</h2><p class="fd-mt">Dipakai untuk menandai shift yang sedang berjalan di HP OB, status "Belum mulai" di Monitor, dan ketepatan waktu. Batas kirim boleh dikosongkan; bila kosong, ketepatan waktu shift itu tidak dihitung.</p></div>
                <div class="ob-g2">
                    @foreach(\App\Models\OB\OB_Kerjaan::SHIFT as $s => $nama)
                        <div class="ob-shiftset ob-sh-{{ $s }}">
                            <b><i class="fas {{ $s === 'pagi' ? 'fa-sun' : 'fa-cloud-sun' }}"></i> Shift {{ $nama }}</b>
                            <div class="ob-g2">
                                <label class="fd-l">Mulai<input class="fd-in" type="time" name="jam_{{ $s }}_mulai" required value="{{ $v('jam_' . $s . '_mulai') }}"></label>
                                <label class="fd-l">Batas kirim<input class="fd-in" type="time" name="jam_{{ $s }}_batas" value="{{ $v('jam_' . $s . '_batas') }}"></label>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="ob-row ob-bobot">
                    <div class="ob-grow"><b>Lembur shift Siang sampai pukul (esok hari)</b><div class="fd-mt">Laporan dan log yang diisi antara tengah malam sampai jam ini tetap tercatat di tanggal kerja kemarin, shift Siang. Isi 00:00 bila tidak ada lembur lewat tengah malam.</div></div>
                    <input class="fd-in" type="time" name="jam_siang_akhir" required value="{{ $v('jam_siang_akhir') }}" style="width:130px" aria-label="Akhir lembur shift Siang">
                </div>
            </div>
            <div class="fd-sec">
                <div><h2>Hari kerja</h2><p class="fd-mt">Hanya hari yang dicentang yang dihitung untuk kepatuhan lapor. Tanggal libur nasional diatur di menu Jadwal OB.</p></div>
                <div class="ob-cek">
                    @foreach([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'] as $i => $n)
                        <label><input type="checkbox" name="kpi_hari[]" value="{{ $i }}" @checked(in_array($i, $hari, true))>{{ $n }}</label>
                    @endforeach
                </div>
            </div>
            <div class="fd-sec">
                <div><h2>Bobot indikator</h2><p class="fd-mt">Isi 0 untuk mematikan indikator. Total tidak harus 100: skor dihitung sebanding dengan bobot. Indikator yang belum punya data pada suatu periode tidak ikut dihitung, bobotnya dibagi ke indikator lain.</p></div>
                @foreach([
                    'kpi_bobot_kepatuhan' => ['Kepatuhan lapor', 'Lantai + shift pada hari kerja yang punya minimal satu laporan.'],
                    'kpi_bobot_selesai'   => ['Penyelesaian tugas', 'Tugas selesai dibanding tugas yang dihitung (lihat sifat alasan di tab Alasan).'],
                    'kpi_bobot_waktu'     => ['Ketepatan waktu', 'Laporan dikirim sebelum batas kirim shift.'],
                    'kpi_bobot_sabtu'     => ['Laporan Sabtu', 'Hari Sabtu kerja yang Laporan Sabtunya sudah disubmit.'],
                ] as $k => [$label, $ket])
                    <div class="ob-row ob-bobot">
                        <div class="ob-grow"><b>{{ $label }}</b><div class="fd-mt">{{ $ket }}</div></div>
                        <input class="fd-in" type="number" name="{{ $k }}" min="0" max="100" required value="{{ $v($k) }}" aria-label="Bobot {{ $label }}">
                    </div>
                @endforeach
            </div>
            <div class="fd-sec">
                <div><h2>Target</h2><p class="fd-mt">Predikat skor KPI. Sesuaikan dengan SLA di kontrak vendor.</p></div>
                <div class="ob-g2">
                    <label class="fd-l"><span><span class="ob-dot baik"></span>Sesuai target, minimal</span><input class="fd-in" type="number" name="kpi_target" min="1" max="100" required value="{{ $v('kpi_target') }}"></label>
                    <label class="fd-l"><span><span class="ob-dot cukup"></span>Perlu perhatian, minimal</span><input class="fd-in" type="number" name="kpi_cukup" min="0" max="100" required value="{{ $v('kpi_cukup') }}"></label>
                </div>
                <p class="fd-mt"><span class="ob-dot kurang"></span>Di bawah angka "perlu perhatian" = Di bawah target.</p>
            </div>
            <button class="fd-btn block">Simpan pengaturan</button>
        </form>
    @elseif($tab === 'ga')
        <form class="fd-sec" method="POST" action="{{ route('OB_master.ga-kategori') }}">
            @csrf @method('PUT')
            <label class="fd-l">Kategori GA Report tujuan<select class="fd-in" name="kategori" required><option value="">Pilih</option>
                @foreach($kategoriGa as $k)<option value="{{ $k->id }}" @selected($gaDipilih === $k->id)>{{ $k->name }}</option>@endforeach
            </select></label>
            <p class="fd-mt">Pekerjaan Laporan Sabtu yang punya jenis khusus masuk ke kategori ini.</p>
            <button class="fd-btn block">Simpan</button>
        </form>
    @else
        @php($lantai = $tab === 'lantai')
        <form class="fd-sec" method="POST" action="{{ route('OB_master.store') }}">
            @csrf
            <input type="hidden" name="jenis" value="{{ $tab }}">
            <label class="fd-l">{{ $lantai ? 'Nomor atau nama lantai' : 'Tambah ' . strtolower($jenis[$tab]) }}<input class="fd-in" name="nama" required maxlength="{{ $lantai ? 20 : 100 }}" value="{{ old('nama') }}"></label>
            @if($lantai)<label class="ob-row fd-mt"><input type="checkbox" name="untuk_shift" value="1" checked>Dipakai di Laporan Shift</label>@endif
            @if($tab === 'alasan')@include('OB_monitoring.OB_master_sifat', ['nilai' => old('sifat', 'kurangi')])@endif
            <button class="fd-btn block"><i class="fas fa-plus"></i>Tambah</button>
        </form>
        <div class="fd-sec">
            @forelse($data as $d)
                <details class="ob-item">
                    <summary>{{ $d->nama }}
                        @unless($d->aktif)<span class="fd-chip ob-abu">Nonaktif</span>@endunless
                        @if($lantai && !$d->untuk_shift)<span class="fd-chip diserahkan">Khusus Sabtu</span>@endif
                        @if($tab === 'alasan')<span class="fd-chip ob-sifat-{{ $d->sifat ?: 'kurangi' }}">{{ \App\Models\OB\OB_Master::SIFAT[$d->sifat ?: 'kurangi'] ?? '' }}</span>@endif
                    </summary>
                    <form class="ob-stack" method="POST" action="{{ route('OB_master.update', [$tab, $d->id]) }}" style="margin-top:10px">
                        @csrf @method('PUT')
                        <div class="ob-g2">
                            <label class="fd-l">Nama<input class="fd-in" name="nama" required maxlength="{{ $lantai ? 20 : 100 }}" value="{{ $lantai ? $d->nomor : $d->nama }}"></label>
                            <label class="fd-l">Urutan<input class="fd-in" type="number" name="urutan" min="0" max="9999" value="{{ $d->urutan }}"></label>
                        </div>
                        @if($lantai)<label class="ob-row fd-mt"><input type="checkbox" name="untuk_shift" value="1" @checked($d->untuk_shift)>Dipakai di Laporan Shift</label>@endif
                        @if($tab === 'alasan')@include('OB_monitoring.OB_master_sifat', ['nilai' => $d->sifat ?: 'kurangi'])@endif
                        <div class="ob-row"><b class="ob-grow">Aktif</b><label class="sw"><input type="checkbox" name="aktif" value="1" aria-label="Aktif" @checked($d->aktif)><span></span></label></div>
                        <button class="fd-btn block">Simpan</button>
                    </form>
                    <form method="POST" action="{{ route('OB_master.destroy', [$tab, $d->id]) }}" data-tanya="Hapus data ini?" style="margin-top:8px">
                        @csrf @method('DELETE')
                        <button class="fd-btn dng block">Hapus</button>
                    </form>
                </details>
            @empty
                <p class="fd-mt">Belum ada data.</p>
            @endforelse
        </div>
    @endif
@endsection
