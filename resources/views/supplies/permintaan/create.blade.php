@extends('layouts.app_supplies_sidebar')
@section('title', 'Form Permintaan Supplies')

@section('content')
@php
    // Isian dikembalikan kalau pengajuan gagal, supaya user tidak mengetik ulang.
    $itemsAwal = collect(old('items', [[]]))->map(fn ($i) => [
        'id_barang'  => $i['id_barang'] ?? '',
        'jumlah'     => $i['jumlah'] ?? '',
        'keterangan' => $i['keterangan'] ?? '',
    ])->values();
@endphp
<div class="max-w-3xl mx-auto">
    <h2 class="text-xl font-semibold mb-1">Form Permintaan Supplies (Max 5 Item)</h2>
    <p class="text-sm text-gray-500 mb-4">Barang yang sama untuk lantai yang sama baru bisa diajukan lagi setelah jeda {{ $jedaMenit }} menit.</p>
    <div class="bg-white rounded-xl border p-6">
        <form method="POST" action="{{ route('supplies.permintaan.store') }}" id="multiRequestForm">
            @csrf
            <div class="mb-4">
                <label for="lantai" class="block text-sm font-medium mb-1">Untuk Lantai</label>
                <select id="lantai" name="lantai" class="w-full border rounded-lg px-3 py-2" required>
                    <option value="">-- Pilih --</option>
                    @foreach($lantai as $l)
                    <option value="{{ $l }}" @selected(old('lantai') === $l)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div x-data="{
                items: {{ Js::from($itemsAwal) }},
                maxItems: 5,
                barangList: {{ Js::from($barang->map(fn($b) => ['id' => $b->id, 'nama' => $b->nama_barang, 'kode' => $b->kode_barang, 'satuan' => $b->satuan, 'stok' => (float) $b->stok_sum_jumlah])) }},
                cari(id) { return this.barangList.find(b => b.id == id); },
                label(b) { return b ? b.kode + ' - ' + b.nama + (b.stok > 0 ? ' (sisa ' + this.angka(b.stok) + ' ' + (b.satuan || '') + ')' : ' (stok habis)') : ''; },
                saring(q) {
                    const kata = q.toLowerCase().split(/\s+/).filter(Boolean);
                    return this.barangList.filter(b => kata.every(k => (b.kode + ' ' + b.nama).toLowerCase().includes(k)));
                },
                angka(n) { return Number(n).toLocaleString('id-ID'); },
                removeItem(index) { this.items.splice(index, 1); },
                addItem() { if(this.items.length < this.maxItems) this.items.push({ id_barang: '', jumlah: '', keterangan: '' }); }
            }">
                <template x-for="(item, index) in items" :key="index">
                    <div class="border rounded-lg p-4 mb-4 relative">
                        <button type="button" x-show="items.length > 1" @click="removeItem(index)" class="absolute top-2 right-2 text-red-500 hover:text-red-700 text-xl leading-5">&times;</button>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium mb-1">Barang</label>
                                <div class="relative" x-data="{ buka: false, q: '', aktif: 0 }">
                                    <input type="hidden" :name="'items['+index+'][id_barang]'" :value="item.id_barang">
                                    <input type="text" autocomplete="off" required role="combobox" aria-label="Barang" aria-autocomplete="list"
                                           :aria-expanded="buka" :aria-controls="'daftar-barang-' + index"
                                           :aria-activedescendant="buka && saring(q).length ? 'barang-' + index + '-' + aktif : null"
                                           :value="buka ? q : label(cari(item.id_barang))"
                                           :placeholder="label(cari(item.id_barang)) || 'Cari nama atau kode barang...'"
                                           class="w-full border rounded-lg px-3 py-2"
                                           @focus="buka = true; q = ''; aktif = 0"
                                           @click="buka = true"
                                           @input="q = $event.target.value; buka = true; aktif = 0"
                                           @blur="buka = false; q = ''"
                                           @keydown.escape="buka = false; q = ''"
                                           @keydown.arrow-down.prevent="if (!buka) buka = true; else aktif = Math.min(aktif + 1, saring(q).length - 1); $nextTick(() => document.getElementById('barang-' + index + '-' + aktif)?.scrollIntoView({ block: 'nearest' }))"
                                           @keydown.arrow-up.prevent="aktif = Math.max(aktif - 1, 0); $nextTick(() => document.getElementById('barang-' + index + '-' + aktif)?.scrollIntoView({ block: 'nearest' }))"
                                           @keydown.enter.prevent="if (buka && saring(q)[aktif]?.stok > 0) { item.id_barang = saring(q)[aktif].id; buka = false; q = ''; }">
                                    {{-- mousedown.prevent: kursor tetap di kotak cari, jadi daftar tidak tertutup sebelum klik terbaca --}}
                                    <div x-show="buka" x-cloak style="display: none; max-height: 15rem;" @mousedown.prevent role="listbox" :id="'daftar-barang-' + index"
                                         class="absolute z-20 mt-1 w-full overflow-y-auto bg-white border rounded-lg shadow-lg">
                                        <template x-for="(b, i) in saring(q)" :key="b.id">
                                            <div role="option" :id="'barang-' + index + '-' + i" :aria-selected="b.id == item.id_barang" :aria-disabled="b.stok <= 0"
                                                 class="px-3 py-2 text-sm border-b"
                                                 :class="[i === aktif ? 'bg-blue-50' : '', b.stok > 0 ? 'cursor-pointer' : 'text-gray-400 cursor-not-allowed', b.id == item.id_barang ? 'font-semibold' : '']"
                                                 @mousemove="aktif = i"
                                                 @click="if (b.stok > 0) { item.id_barang = b.id; buka = false; q = ''; }"
                                                 x-text="label(b)"></div>
                                        </template>
                                        <div x-show="saring(q).length === 0" class="px-3 py-2 text-sm text-gray-500">Barang tidak ditemukan</div>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1">Jumlah</label>
                                <input type="number" step="0.01" min="0.01" :max="cari(item.id_barang)?.stok" x-model="item.jumlah" :name="'items['+index+'][jumlah]'" class="w-full border rounded-lg px-3 py-2" required>
                                <template x-if="cari(item.id_barang)">
                                    <p class="text-xs mt-1" :class="Number(item.jumlah) > cari(item.id_barang).stok ? 'text-red-600' : 'text-gray-500'"
                                       x-text="'Sisa stok: ' + angka(cari(item.id_barang).stok) + ' ' + (cari(item.id_barang).satuan || '')"></p>
                                </template>
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1">Keterangan</label>
                                <textarea x-model="item.keterangan" :name="'items['+index+'][keterangan]'" rows="1" class="w-full border rounded-lg px-3 py-2"></textarea>
                            </div>
                        </div>
                    </div>
                </template>
                <div class="flex justify-between mt-2">
                    <button type="button" @click="addItem" x-show="items.length < maxItems" class="bg-blue-100 text-blue-700 px-3 py-1 rounded-lg text-sm hover:bg-blue-200">+ Tambah Barang (max 5)</button>
                    <div class="text-xs text-gray-500" x-text="items.length + ' dari ' + maxItems + ' item'"></div>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-4">
                <a href="{{ route('supplies.permintaan.index') }}" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</a>
                <button type="submit" id="btnAjukan" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Ajukan Semua</button>
            </div>
        </form>
    </div>
</div>
<script>
    (function () {
        var form = document.getElementById('multiRequestForm');
        var btn  = document.getElementById('btnAjukan');

        form.addEventListener('submit', function (e) {
            if (btn.dataset.submitted === '1') { e.preventDefault(); return; }
            btn.dataset.submitted = '1';
            btn.disabled = true;
            btn.classList.add('opacity-60', 'cursor-not-allowed');
            btn.textContent = 'Mengajukan...';
        });

        // Tombol dipulihkan kalau user kembali ke halaman ini lewat tombol Back.
        window.addEventListener('pageshow', function () {
            btn.dataset.submitted = '0';
            btn.disabled = false;
            btn.classList.remove('opacity-60', 'cursor-not-allowed');
            btn.textContent = 'Ajukan Semua';
        });
    })();
</script>
@endsection