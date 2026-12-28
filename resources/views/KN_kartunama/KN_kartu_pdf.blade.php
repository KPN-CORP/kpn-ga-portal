<!DOCTYPE html>
<html><head><meta charset="UTF-8"><style>
@page{margin:0}body{margin:0;font-family:Helvetica,sans-serif}
.h{position:relative;width:{{ $desain['lebar'] }}mm;height:{{ $desain['tinggi'] }}mm;overflow:hidden}
.b{page-break-after:always}
.h div,.h img.l{position:absolute}.t{line-height:1.15;white-space:nowrap}
</style></head><body>
@foreach(['depan', 'belakang'] as $sisi)
<div class="h {{ $loop->first ? 'b' : '' }}">
    <img class="l" src="{{ $gambar($desain['kosong_' . $sisi]) }}" style="left:0;top:0;width:{{ $desain['lebar'] }}mm;height:{{ $desain['tinggi'] }}mm">
    @foreach($desain['fields'] as $f)
        @continue($f['sisi'] !== $sisi || empty($isi[$f['id']]))
        @php($letak = sprintf('left:%.2Fmm;top:%.2Fmm;width:%.2Fmm;', $f['x'] / 100 * $desain['lebar'], $f['y'] / 100 * $desain['tinggi'], $f['w'] / 100 * $desain['lebar']))
        @if($f['jenis'] === 'teks')
            <div class="t" style="{{ $letak }}margin-top:{{ $geser($f, $isi[$f['id']]) }}pt;font-family:{{ $huruf($f) }};font-size:{{ $ukuran($f, $isi[$f['id']]) }}pt;color:{{ $f['warna'] }};text-align:{{ $f['rata'] }};font-weight:{{ $f['tebal'] ? 'bold' : 'normal' }}">{{ $isi[$f['id']] }}</div>
        @elseif($src = $f['jenis'] === 'qr' ? $qr() : $gambar($isi[$f['id']]))
            <div style="{{ $letak }}"><img src="{{ $src }}" style="width:{{ $lebar($f, $src) }}mm"></div>
        @endif
    @endforeach
</div>
@endforeach
</body></html>
