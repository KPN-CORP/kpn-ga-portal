@php($v = fn ($f, $d = '') => $log ? $log->$f : old($f, $d))
<label class="fd-l">Tanggal kerja<input class="fd-in" type="date" name="tanggal" required max="{{ today()->toDateString() }}" value="{{ $log ? $log->tanggal->toDateString() : old('tanggal', \App\Models\OB\OB_Setting::tanggalKerja()->toDateString()) }}"></label>
<div class="ob-g2">
    <label class="fd-l">Jam mulai<input class="fd-in" type="time" name="jam_mulai" required value="{{ substr($v('jam_mulai', now()->format('H:i')), 0, 5) }}"></label>
    <label class="fd-l">Jam selesai (opsional)<input class="fd-in" type="time" name="jam_selesai" value="{{ substr((string) $v('jam_selesai'), 0, 5) }}"></label>
</div>
<p class="fd-mt" style="margin-top:-4px">Lembur lewat tengah malam: isi tanggal kerja hari mulainya, misal mulai 22:00 selesai 01:30.</p>
<div class="ob-g2">
    <label class="fd-l">Disuruh oleh<input class="fd-in" name="disuruh_oleh" required maxlength="100" value="{{ $v('disuruh_oleh') }}"></label>
    <label class="fd-l">Lantai/lokasi<input class="fd-in" name="lokasi" required maxlength="100" value="{{ $v('lokasi') }}"></label>
</div>
<label class="fd-l">Uraian pekerjaan<textarea class="fd-in" name="uraian" required maxlength="2000">{{ $v('uraian') }}</textarea></label>
