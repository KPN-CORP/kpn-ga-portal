{{-- Tab Penempatan: matriks OB x lantai, centang Pagi / Siang --}}
@php($SHIFT = \App\Models\OB\OB_Kerjaan::SHIFT)
@php($jamPer = $jamKerja->groupBy('shift'))
@php($punya = fn ($u, $l, $s) => $penempatan->contains(fn ($p) => $p['user_id'] === $u && $p['lantai_id'] === $l && $p['shift'] === $s))
@if($daftarOb->isEmpty() || $lantai->isEmpty())
    <div class="fd-sec"><p class="fd-mt">{{ $daftarOb->isEmpty() ? 'Belum ada akun OB. Superadmin menambahkannya di menu Akses.' : 'Belum ada lantai untuk Laporan Shift. Superadmin menambahkannya di menu Master.' }}</p></div>
@else
@php($kosong = $lantai->flatMap(fn ($l) => $tanpaKerjaan->where('lantai_id', $l->id)->map(fn ($t) => $t + ['lantai' => $l])))
@if($kosong->isNotEmpty())
    <section class="fd-sec">
        <div class="ob-warn"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i><span>OB berikut sudah ditempatkan, tetapi belum punya kerjaan di lantai itu. Daftar kerjaannya akan kosong saat mengisi Laporan Shift.</span></div>
        <div>
            @foreach($kosong as $t)
                <div class="ob-item ob-row" style="flex-wrap:wrap">
                    <div class="ob-grow" style="min-width:200px"><b>{{ $t['lantai']->nama }}</b> <span class="ob-tag ob-sh-{{ $t['shift'] }}">{{ $SHIFT[$t['shift']] }}</span>
                        <p class="fd-mt">{{ $daftarOb->whereIn('id', $t['user_ids'])->pluck('name')->implode(', ') }}</p>
                        <p class="fd-mt">{{ $t['ada'] ? 'Kerjaan di sini khusus untuk OB lain.' : 'Belum ada kerjaan aktif di lantai dan shift ini.' }}</p></div>
                    @if($t['ada'])<a class="fd-btn gh" href="{{ route('OB_kerjaan.index', ['lantai' => $t['lantai']->id]) }}"><i class="fas fa-user-plus"></i>Atur OB</a>
                    @else<a class="fd-btn gh" href="{{ route('OB_kerjaan.create', ['lantai' => $t['lantai']->id]) }}"><i class="fas fa-plus"></i>Tambah kerjaan</a>@endif
                </div>
            @endforeach
        </div>
    </section>
@endif
<form class="fd-sec" method="POST" action="{{ route('OB_izin.penempatan') }}" id="OB_penempatan">
    @csrf @method('PUT')
    <div class="ob-row" style="flex-wrap:wrap">
        <div class="ob-grow" style="min-width:240px"><h2>Penempatan lantai &amp; shift</h2>
            <p class="fd-mt">Centang <b class="ob-shtxt ob-sh-pagi">P</b> untuk shift Pagi dan <b class="ob-shtxt ob-sh-siang">S</b> untuk shift Siang. OB melihat lantainya di urutan teratas, tugas khususnya hanya ditagih di sini, dan kepatuhan per OB dihitung dari jadwal ini. OB tanpa centang dianggap bebas (semua lantai).@if($jamKerja->isNotEmpty()) Kolom <b>Jam</b> memilih jam kerja OB per shift; kosong = jam bawaan ({{ \App\Models\OB\OB_JamKerja::rentang(null, 'pagi') }} / {{ \App\Models\OB\OB_JamKerja::rentang(null, 'siang') }}).@else Jam kerja per OB bisa diatur setelah membuat jam kerja di tab <a href="{{ route('OB_izin.index', ['tab' => 'jam']) }}">Jam Kerja</a>.@endif</p></div>
        <button class="fd-btn"><i class="fas fa-floppy-disk"></i>Simpan penempatan</button>
    </div>
    <div class="ob-matrix-wrap">
        <table class="ob-tbl ob-place">
            <thead>
                <tr><th>OB</th>@if($jamKerja->isNotEmpty())@foreach($SHIFT as $s => $nama)<th>Jam {{ $nama }}</th>@endforeach @endif @foreach($lantai as $l)<th>{{ preg_replace('/^lantai\s*/i', 'Lt ', $l->nomor) }}</th>@endforeach<th>Total</th></tr>
            </thead>
            <tbody>
            @foreach($daftarOb as $u)
                @php($izinU = $izinHariIni->get($u->id))
                <tr>
                    <th scope="row"><input type="hidden" name="ob[]" value="{{ $u->id }}">{{ $u->name }}
                        @if($izinU)<span class="fd-chip ob-izin-{{ $izinU->jenis }}" title="Hari ini">{{ \App\Models\OB\OB_Izin::JENIS[$izinU->jenis] }}</span>@endif</th>
                    @if($jamKerja->isNotEmpty())
                        @foreach($SHIFT as $s => $nama)
                            <td><select class="fd-in ob-sh-{{ $s }}" name="j[{{ $u->id }}][{{ $s }}]" aria-label="Jam kerja {{ $u->name }} shift {{ $nama }}" style="min-width:170px;padding:6px 8px">
                                <option value="">Bawaan</option>
                                @foreach($jamPer->get($s, collect()) as $j)<option value="{{ $j->id }}" @selected(($jamOb[$u->id][$s]['id'] ?? null) === $j->id)>{{ $j->nama }}</option>@endforeach
                            </select></td>
                        @endforeach
                    @endif
                    @foreach($lantai as $l)
                        <td>
                            <div class="ob-ps">
                                @foreach($SHIFT as $s => $nama)
                                    <label class="ob-sh-{{ $s }}" title="{{ $u->name }} - {{ $l->nama }} shift {{ $nama }}"><input type="checkbox" name="p[{{ $u->id }}][{{ $l->id }}][]" value="{{ $s }}" @checked($punya($u->id, $l->id, $s))><span>{{ mb_substr($nama, 0, 1) }}</span></label>
                                @endforeach
                            </div>
                        </td>
                    @endforeach
                    <td class="fd-mt" data-total>{{ $penempatan->where('user_id', $u->id)->count() ?: '-' }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr><th>Jumlah OB</th>@if($jamKerja->isNotEmpty())<td></td><td></td>@endif
                    @foreach($lantai as $l)
                        <td class="fd-mt">@foreach($SHIFT as $s => $nama)<span class="ob-shtxt ob-sh-{{ $s }}">{{ mb_substr($nama, 0, 1) }} {{ $penempatan->where('lantai_id', $l->id)->where('shift', $s)->count() }}</span> @endforeach</td>
                    @endforeach
                    <td></td></tr>
            </tfoot>
        </table>
    </div>
    <p class="fd-mt">Penempatan berlaku sejak disimpan dan dipakai juga untuk menghitung KPI periode berjalan. Selama cuti, lantai OB otomatis diambil alih penggantinya (atur di tab Cuti &amp; Izin).</p>
</form>
@endif
