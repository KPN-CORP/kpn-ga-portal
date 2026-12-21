@php
    $n = "pekerjaan[{$p->id}]";
    $v = fn ($f) => old("pekerjaan.{$p->id}.{$f}", str_starts_with($f, 'jam_') ? substr((string) $p->$f, 0, 5) : $p->$f);
@endphp
<div class="fd-sec" data-baris>
    <div class="ob-row">
        <b class="ob-grow">Pekerjaan <span data-nomor></span></b>
        @if($p->sync_status === 'berhasil')<span class="fd-chip">Masuk GA Report</span>
        @elseif($p->sync_status === 'gagal')<span class="fd-chip kadaluarsa">Sinkron gagal</span>@endif
        <button type="button" class="fd-btn dng" data-hapus="{{ route('OB_sabtu.pekerjaan.destroy', [$sabtu, $p]) }}" aria-label="Hapus pekerjaan"><i class="fas fa-trash"></i></button>
    </div>
    @if($p->sync_status === 'gagal')<div class="fd-err">{{ $p->sync_pesan }}</div>@endif
    <label class="fd-l">Nama pekerjaan<input class="fd-in" name="{{ $n }}[nama]" maxlength="200" list="OB_saran" autocomplete="off" data-nama value="{{ $v('nama') }}"></label>
    <div class="ob-g2">
        <label class="fd-l">Lantai<select class="fd-in" name="{{ $n }}[lantai_id]"><option value="">Semua lantai</option>
            @foreach($lantai as $l)<option value="{{ $l->id }}" @selected($v('lantai_id') == $l->id)>{{ $l->nama }}</option>@endforeach
        </select></label>
        <label class="fd-l">Jenis<select class="fd-in" name="{{ $n }}[jenis_id]" data-jenis><option value="">Umum</option>
            @foreach($jenis as $j)<option value="{{ $j->id }}" @selected($v('jenis_id') == $j->id)>{{ $j->nama }}</option>@endforeach
        </select></label>
    </div>
    <div class="ob-stack" data-khusus @unless($v('jenis_id')) hidden @endunless>
        <label class="fd-l">Area (untuk GA Report)<input class="fd-in" name="{{ $n }}[lokasi]" maxlength="100" placeholder="Contoh: Sisi timur" value="{{ $v('lokasi') }}"></label>
        <div class="ob-g2">
            <label class="fd-l">Jam mulai<input class="fd-in" type="time" name="{{ $n }}[jam_mulai]" value="{{ $v('jam_mulai') }}"></label>
            <label class="fd-l">Jam selesai<input class="fd-in" type="time" name="{{ $n }}[jam_selesai]" value="{{ $v('jam_selesai') }}"></label>
        </div>
    </div>
    <div class="ob-g3">
        @foreach(['before' => 'Before', 'progress' => 'Progress', 'after' => 'After'] as $slot => $label)
            @include('OB_monitoring.OB_sabtu_foto', ['slot' => $slot, 'label' => $label, 'path' => $p->{'foto_' . $slot}, 'pekerjaanId' => $p->id])
        @endforeach
    </div>
</div>
