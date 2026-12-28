{{-- Isian satu jam kerja; $j null = form tambah. old() hanya dipakai di form yang terakhir dikirim. --}}
@php($pakaiOld = $j ? (int) old('_jam') === $j->id : !old('_jam'))
@php($n = fn ($k, $d = null) => $pakaiOld ? old($k, $j?->$k ?? $d) : ($j?->$k ?? $d))
<div class="ob-g2">
    <label class="fd-l">Nama<input class="fd-in" name="nama" required maxlength="50" value="{{ $n('nama') }}" placeholder="Misal: Pagi 07-15"></label>
    <label class="fd-l">Kelompok shift<select class="fd-in" name="shift">
        @foreach(\App\Models\OB\OB_Kerjaan::SHIFT as $s => $nama)<option value="{{ $s }}" @selected($n('shift', 'pagi') === $s)>{{ $nama }}</option>@endforeach
    </select></label>
</div>
<div class="ob-g2" style="grid-template-columns:1fr 1fr 1fr">
    <label class="fd-l">Mulai<input class="fd-in" type="time" name="mulai" required value="{{ $n('mulai') }}"></label>
    <label class="fd-l">Selesai<input class="fd-in" type="time" name="selesai" required value="{{ $n('selesai') }}"></label>
    <label class="fd-l">Batas kirim<input class="fd-in" type="time" name="batas" value="{{ $n('batas') }}"></label>
</div>
