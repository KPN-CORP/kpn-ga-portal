{{-- Baris kecil di kartu biaya: perubahan dibanding periode sebelumnya. Sengaja abu-abu semua. --}}
@if($comparison && $comparison['has_data'])
@php
    $item = $comparison['items'][$key];
    $percent = $item['percent'] === null ? null : (int) round($item['percent']);
@endphp
<p class="mt-1 text-xs text-gray-400">
    @if($percent === null)
        Sebelumnya Rp 0
    @else
        {{ $percent > 0 ? '↑ ' : ($percent < 0 ? '↓ ' : '') }}{{ $percent === 0 ? 'Tetap' : number_format(abs($percent), 0, ',', '.') . '%' }}
        dari Rp {{ number_format($item['prev'], 0, ',', '.') }}
    @endif
</p>
@endif
