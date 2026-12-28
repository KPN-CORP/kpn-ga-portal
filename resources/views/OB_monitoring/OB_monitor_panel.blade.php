{{-- Isi panel detail satu sel lantai x shift (Monitor Harian) --}}
@php
    $daftar = $laporan->get($l->id . '-' . $s, collect());
    $wajibOb = $tempat[$l->id][$s] ?? [];
    $kirimId = $daftar->pluck('user_id')->all();
    $tunggu = $menunggu[$l->id][$s] ?? [];
    $det = $daftar->flatMap->detail;
@endphp
<article class="ob-det" data-card="{{ $l->id }}-{{ $s }}" hidden>
    <button class="fd-x" type="button" aria-label="Tutup"><i class="fas fa-times"></i></button>
    <div class="ob-ctx ob-sh-{{ $s }}" style="padding:12px 14px">
        <i class="fas {{ $s === 'pagi' ? 'fa-sun' : 'fa-cloud-sun' }}"></i>
        <div class="ob-grow"><small>Shift {{ $nama }}</small><b>{{ $l->nama }}</b></div>
        <span class="fd-chip st-{{ $st }}" style="background:#fff">{{ $label[$st] }}</span>
    </div>

    <div class="ob-mini" style="margin:2px 0 0">
        <div><span>Laporan</span><b>{{ $daftar->count() }}{{ $wajibOb ? '/' . count($wajibOb) : '' }}</b></div>
        <div><span>Tugas selesai</span><b>{{ $det->count() ? round($det->where('selesai', true)->count() / $det->count() * 100) . '%' : '-' }}</b></div>
        <div><span>Terlewat</span><b @class(['ob-ngtxt' => $det->where('selesai', false)->count()])>{{ $det->where('selesai', false)->count() }}</b></div>
    </div>

    @if($wajibOb)
        <div>
            <h3 class="ob-ph3">OB ditempatkan</h3>
            @foreach($wajibOb as $uid => $nm)
                <div class="ob-task">
                    <span class="ob-av" style="width:28px;height:28px;font-size:11px">{{ $inisial($nm) }}</span>
                    <span class="ob-grow">{{ $nm }}<small class="fd-mt" style="display:block">{{ \App\Models\OB\OB_JamKerja::rentang((int) $uid, $s) }}</small></span>
                    @if(in_array($uid, $kirimId))<span class="fd-chip st-terkirim"><i class="fas fa-check"></i> Sudah lapor</span>
                    @elseif(isset($kurang[$l->id][$s][$uid]))<span class="fd-chip st-belum">Belum lapor</span>
                    @else<span class="fd-chip st-mulai">Belum mulai</span>@endif
                </div>
            @endforeach
        </div>
    @endif

    @foreach($tunggu as $orang => $tugas)
        <div class="ob-warn"><i class="fas fa-user-clock"></i><span class="ob-grow"><b>{{ $orang }}</b> belum lapor tugas khusus: {{ implode(', ', $tugas) }}</span></div>
    @endforeach

    <div>
        <h3 class="ob-ph3">Laporan masuk</h3>
        @forelse($daftar as $r)
            @php($ok = $r->detail->where('selesai', true)->count())
            @php($lewat = $r->detail->where('selesai', false))
            <div class="ob-rep">
                <div class="ob-row">
                    <span class="ob-av">{{ $inisial($r->user->name ?? '-') }}</span>
                    <div class="ob-grow"><b>{{ $r->user->name ?? '-' }}</b>@if($wajibOb && !isset($wajibOb[$r->user_id])) <span class="fd-chip ob-abu" title="Bukan penempatannya">bantu</span>@endif @if($izin->has($r->user_id)) <span class="fd-chip ob-izin-{{ $izin[$r->user_id]->jenis }}">tercatat {{ strtolower(\App\Models\OB\OB_Izin::JENIS[$izin[$r->user_id]->jenis]) }}</span>@endif
                        <div class="fd-mt">Dikirim {{ $r->lewatTengahMalam() ? $r->created_at->locale('id')->isoFormat('D MMM') . ' ' : '' }}{{ $r->created_at->format('H:i') }}@if($r->lembur()) <span class="fd-chip ob-lembur"><i class="fas fa-moon"></i> lembur</span>@endif</div></div>
                    <b class="ob-pct">{{ $ok }}/{{ $r->detail->count() }}</b>
                </div>
                <div class="ob-prog {{ $lewat->count() ? 'ng' : '' }}"><div style="width:{{ $r->detail->count() ? round($ok / $r->detail->count() * 100) : 0 }}%"></div></div>
                @foreach($lewat as $d)
                    <div class="ob-task"><i class="fas fa-circle-xmark ng"></i><span class="ob-grow">{{ $d->nama_kerjaan }}</span><span class="fd-chip kadaluarsa">{{ $d->alasan }}</span></div>
                @endforeach
                @if($ok)
                    <details><summary class="fd-mt">Lihat {{ $ok }} tugas selesai</summary>
                        @foreach($r->detail->where('selesai', true) as $d)<div class="ob-task"><i class="fas fa-circle-check ok"></i><span class="ob-grow">{{ $d->nama_kerjaan }}</span></div>@endforeach
                    </details>
                @endif
            </div>
        @empty
            <p class="fd-mt">{{ $st === 'mulai' ? 'Shift belum dimulai.' : 'Belum ada OB yang mengirim laporan.' }}</p>
        @endforelse
    </div>
</article>
