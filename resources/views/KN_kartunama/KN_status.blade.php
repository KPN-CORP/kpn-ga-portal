@php([$knLabel, $knKelas] = \App\Models\KN\KN_Pengajuan::STATUS[$status])
<span class="fd-chip {{ $knKelas }}">{{ $knLabel }}</span>
