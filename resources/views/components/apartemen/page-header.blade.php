@props(['title', 'subtitle' => null, 'icon' => null, 'color' => 'blue'])
@php
    // Ikon default mengikuti ikon menu sidebar halaman yang sedang dibuka.
    if (!$icon) {
        $icon = match (true) {
            request()->routeIs('apartemen.admin.index')         => 'fa-inbox',
            request()->routeIs('apartemen.admin.apartemen*')    => 'fa-building',
            request()->routeIs('apartemen.admin.monitoring')    => 'fa-users',
            request()->routeIs('apartemen.admin.history')       => 'fa-history',
            request()->routeIs('apartemen.admin.access-codes*') => 'fa-qrcode',
            request()->routeIs('apartemen.admin.report')        => 'fa-file-alt',
            request()->routeIs('apartemen.admin.dashboard')     => 'fa-chart-pie',
            default                                             => 'fa-building',
        };
    }
@endphp
{{-- Header halaman seragam: kartu putih, ikon + judul di kiri, tombol aksi (slot) di kanan. --}}
<div class="ap-card ap-pagehead t-{{ $color }}">
    <div class="ap-pagehead-main">
        <span class="ap-pagehead-icon" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>
        <div class="min-w-0">
            <h1 class="ap-pagehead-title">{{ $title }}</h1>
            @if($subtitle)
                <p class="ap-pagehead-sub">{{ $subtitle }}</p>
            @endif
        </div>
    </div>
    @if(trim((string) $slot) !== '')
        <div class="ap-pagehead-actions">{{ $slot }}</div>
    @endif
</div>
