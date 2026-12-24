{{--
    Tombol buka/tutup panel filter (bentuk sama dengan /mailing): ikon, "Filter", jumlah filter aktif, panah.
    Pemakaian:
        <x-tombol-filter :nama="['search','dari','sampai']" />            // jumlah aktif dihitung dari query string
        <x-tombol-filter :aktif="$activeCount" />                          // atau angka langsung
        <x-tombol-filter :nama="[...]" alpine="filterOpen" />              // panel pakai Alpine (x-show="filterOpen")
    Panel tetap diatur halaman masing-masing (id="filterSection"); komponen ini hanya menyamakan tampilan
    dan menyelaraskan panah + aria-expanded dengan keadaan panel.
--}}
@props(['aktif' => null, 'nama' => [], 'panel' => 'filterSection', 'alpine' => null])
@php
    $jumlah = $aktif ?? collect($nama)->filter(fn ($n) => request()->filled($n))->count();
@endphp
<button type="button" id="toggleFilterBtn" data-tombol-filter="{{ $panel }}"
        aria-controls="{{ $panel }}" aria-expanded="false"
        @if($alpine) @click="{{ $alpine }} = !{{ $alpine }}" @endif
        {{ $attributes->merge(['class' => 'inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold border transition '
            .($jumlah > 0 ? 'bg-blue-100 border-blue-300 text-blue-700' : 'bg-gray-100 hover:bg-gray-200 border-transparent text-gray-700')]) }}>
    <i class="fas fa-sliders-h" aria-hidden="true"></i>
    <span>Filter</span>
    @if($jumlah > 0)
        <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1 rounded-full bg-blue-600 text-white text-[10px] leading-none">{{ $jumlah }}</span>
    @endif
    <i class="fas fa-chevron-down text-xs transition-transform" data-panah aria-hidden="true"></i>
</button>
@once
<script>
(function () {
    // Panah & aria-expanded mengikuti panel yang benar-benar tampil (apa pun cara halaman membuka panelnya).
    function sinkron(btn) {
        var p = document.getElementById(btn.getAttribute('data-tombol-filter'));
        var buka = !!p && getComputedStyle(p).display !== 'none';
        btn.setAttribute('aria-expanded', buka ? 'true' : 'false');
        var panah = btn.querySelector('[data-panah]');
        if (panah) panah.classList.toggle('rotate-180', buka);
    }
    function semua() { document.querySelectorAll('[data-tombol-filter]').forEach(sinkron); }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest && e.target.closest('[data-tombol-filter]');
        if (btn) setTimeout(function () { sinkron(btn); }, 30);
    });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { setTimeout(semua, 30); });
    else setTimeout(semua, 30);
})();
</script>
@endonce
