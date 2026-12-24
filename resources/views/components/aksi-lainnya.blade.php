{{--
    Tombol "⋯" berisi aksi yang jarang dipakai, supaya baris tabel tidak penuh tombol berwarna.
    Menu melayang (position: fixed) sehingga tidak terpotong oleh pembungkus tabel yang overflow-hidden / bisa digeser.
    Isi slot dengan tombol/link/form biasa; beri class "aksi-item" agar gayanya seragam. Contoh:
        <x-aksi-lainnya>
            <button type="button" class="aksi-item" @click="openForwardModal(12)">Forward</button>
        </x-aksi-lainnya>
    Atribut perilaku (@click, onsubmit, dll) di dalam slot tetap jalan: menu tidak dipindah dari tempatnya di DOM.
--}}
@props(['label' => 'Aksi lainnya'])
<div class="relative inline-flex" style="align-self:stretch" x-data="{
        buka: false,
        gaya: '',
        toggle(e) {
            if (this.buka) { this.buka = false; return; }
            // html { zoom: .8 } di desktop: koordinat layar dibagi zoom supaya pas dengan px CSS
            const z = parseFloat(getComputedStyle(document.documentElement).zoom) || 1;
            const r = e.currentTarget.getBoundingClientRect();
            const lebar = 208;
            const vw = document.documentElement.clientWidth / z;
            let kiri = r.right / z - lebar;                       // rata kanan dengan tombol, tidak keluar layar
            kiri = Math.max(8, Math.min(kiri, vw - lebar - 8));
            this.gaya = `top:${r.bottom / z + 4}px;left:${kiri}px;width:${lebar}px;z-index:45`;
            this.buka = true;
        }
     }"
     @click.outside="buka = false" @keydown.escape.window="buka = false"
     @scroll.window.capture="buka = false" @resize.window="buka = false">
    <button type="button" @click="toggle($event)" :aria-expanded="buka.toString()" aria-haspopup="menu" title="{{ $label }}"
            class="inline-flex items-center px-2 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-600 hover:bg-gray-50">
        <i class="fas fa-ellipsis" aria-hidden="true"></i><span class="sr-only">{{ $label }}</span>
    </button>
    <div x-show="buka" x-cloak x-transition.opacity.duration.100ms role="menu" :style="gaya"
         class="fixed bg-white border border-gray-200 rounded-lg shadow-lg py-1 text-left" @click="buka = false">
        {{ $slot }}
    </div>
</div>
@once
    <style>
        [x-cloak] { display: none !important; }
        .aksi-item { display: block; width: 100%; text-align: left; padding: .5rem .75rem; font-size: .75rem; line-height: 1rem; color: #374151; background: transparent; }
        .aksi-item:hover { background: #f9fafb; }
        .aksi-item.aksi-bahaya { color: #dc2626; }
    </style>
@endonce
