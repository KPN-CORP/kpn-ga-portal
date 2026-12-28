{{-- Tab Jam Kerja: jam bawaan + daftar jam kerja yang bisa dipilihkan per OB di tab Penempatan --}}
@php($SHIFT = \App\Models\OB\OB_Kerjaan::SHIFT)
@php($v = fn ($k) => old($k, $setting[$k]))
<div class="ob-kartu ob-2">
    <section class="fd-sec">
        <div><h2>Jam kerja</h2>
            <p class="fd-mt">Buat jam kerja yang dipakai tim, lalu pilihkan untuk tiap OB di tab <a href="{{ route('OB_izin.index', ['tab' => 'penempatan']) }}">Penempatan</a>. Laporan tetap dikelompokkan Pagi / Siang; jam ini menentukan kapan shift OB itu dimulai, kapan laporannya dihitung lembur, dan ketepatan waktu di KPI.</p></div>
        @forelse($jamKerja as $j)
            <details class="ob-item" @if($errors->any() && (int) old('_jam') === $j->id) open @endif>
                <summary class="ob-row" style="cursor:pointer;list-style:none">
                    <span class="fd-chip ob-sh-{{ $j->shift }}" style="background:var(--sht);color:var(--sh)">{{ $SHIFT[$j->shift] }}</span>
                    <span class="ob-grow"><b>{{ $j->nama }}</b>
                        <span class="fd-mt"> · {{ $j->mulai }} - {{ $j->selesai }}{{ $j->batas ? ' · batas kirim ' . $j->batas : '' }}</span></span>
                    <span class="fd-mt" title="OB yang memakai jam ini">{{ $j->ob_count }} OB</span>
                    <i class="fas fa-pen fd-mt" aria-hidden="true"></i>
                </summary>
                <form method="POST" action="{{ route('OB_izin.jam.update', $j->id) }}" style="margin-top:10px">
                    @csrf @method('PUT')
                    <input type="hidden" name="_jam" value="{{ $j->id }}">
                    @include('OB_monitoring.OB_jam_kerja_field', ['j' => $j])
                    <div class="ob-row">
                        <button class="fd-btn"><i class="fas fa-floppy-disk"></i>Simpan</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('OB_izin.jam.destroy', $j->id) }}" data-tanya="Hapus jam kerja {{ $j->nama }}? {{ $j->ob_count ? $j->ob_count . ' OB yang memakainya kembali ke jam bawaan.' : '' }}" style="margin-top:6px">
                    @csrf @method('DELETE')<button class="fd-btn gh"><i class="fas fa-trash"></i>Hapus</button>
                </form>
            </details>
        @empty
            <p class="fd-mt">Belum ada jam kerja. Semua OB memakai jam bawaan.</p>
        @endforelse
    </section>

    <div>
        <form class="fd-sec" method="POST" action="{{ route('OB_izin.jam.store') }}">
            @csrf
            <h2>Tambah jam kerja</h2>
            @include('OB_monitoring.OB_jam_kerja_field', ['j' => null])
            <p class="fd-mt" style="margin-top:-4px">Jam kerja Siang boleh selesai lewat tengah malam, paling lambat jam akhir lembur ({{ \App\Models\OB\OB_Setting::jamAkhirSiang() }}). Batas kirim boleh dikosongkan; bila kosong, ketepatan waktu OB dengan jam ini tidak dihitung.</p>
            <button class="fd-btn block"><i class="fas fa-plus"></i>Tambah</button>
        </form>

        <form class="fd-sec" method="POST" action="{{ route('OB_izin.jam.bawaan') }}">
            @csrf @method('PUT')
            <div><h2>Jam bawaan</h2><p class="fd-mt">Dipakai OB yang belum dipilihkan jam kerja dan sebagai judul shift di Monitor. Shift Pagi bawaan selesai saat shift Siang mulai.</p></div>
            <div class="ob-g2">
                @foreach($SHIFT as $s => $nama)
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
                <div class="ob-grow"><b>Lembur shift Siang sampai pukul (esok hari)</b><div class="fd-mt">Laporan yang diisi antara tengah malam sampai jam ini tetap tercatat di tanggal kerja kemarin. Isi 00:00 bila tidak ada lembur lewat tengah malam.</div></div>
                <input class="fd-in" type="time" name="jam_siang_akhir" required value="{{ $v('jam_siang_akhir') }}" style="width:150px;flex:none" aria-label="Akhir lembur shift Siang">
            </div>
            <button class="fd-btn block"><i class="fas fa-floppy-disk"></i>Simpan jam bawaan</button>
        </form>
    </div>
</div>
