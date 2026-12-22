@php($kirim = $terkirim->get($l->id, collect()))
@php($sudah = $kirim->contains('user_id', auth()->id()))
@php($rekan = $kirim->where('user_id', '!=', auth()->id())->count())
<a @class(['selesai' => $sudah, 'milik' => $milik]) href="{{ route('OB_shift.isi', ['shift' => $shift, 'lantai' => $l->id]) }}">
    <small>Lantai</small>
    <b>{{ preg_replace('/^lantai\s*/i', '', $l->nomor) ?: $l->nomor }}</b>
    <span>@if($sudah)<i class="fas fa-check"></i> Sudah lapor @else Belum lapor @endif</span>
    @if($rekan)<span class="fd-mt">{{ $rekan }} rekan sudah lapor</span>@endif
</a>
