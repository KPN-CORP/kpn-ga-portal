{{-- Satu kotak foto: $slot, $label, $path, $pekerjaanId (null untuk foto briefing) --}}
@php($url = \App\Http\Controllers\OB\OB_SabtuController::urlFoto($path))
<div>
    <div class="foto" data-slot="{{ $slot }}" @if($pekerjaanId) data-pekerjaan="{{ $pekerjaanId }}" @endif>
        <span><i class="fas fa-camera"></i><br>{{ $label }}</span>
        <img @if($url) src="{{ $url }}" @else hidden @endif alt="Foto {{ $label }}" loading="lazy">
        <input type="file" accept="image/*" aria-label="Foto {{ $label }}">
        <button type="button" class="x" aria-label="Hapus foto {{ $label }}" @unless($url) hidden @endunless><i class="fas fa-xmark"></i></button>
    </div>
    <div class="fd-mt" style="text-align:center;margin-top:4px">{{ $label }}</div>
</div>
