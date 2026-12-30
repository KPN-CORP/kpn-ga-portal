{{--
    Pilihan barang yang bisa dicari. Dipakai di dalam x-data yang menyediakan:
    item.id_barang, index, cari(id), label(b), saring(q), boleh(b) = barang boleh dipilih.
    $nama: ekspresi Alpine untuk nama field, mis. "'id_barang'".
    Opsional: $kelas (class tambahan kotak cari), $label, $petunjuk (placeholder), $idInput & $nilai (id dan nilai awal input hidden),
    $pesan (ekspresi Alpine untuk teks saat daftar kosong).
--}}
<div class="relative" x-data="{ buka: false, q: '', aktif: 0 }">
    <input type="hidden" @isset($idInput) id="{{ $idInput }}" @endisset value="{{ $nilai ?? '' }}" :name="{!! $nama !!}" :value="item.id_barang">
    <input type="text" autocomplete="off" required role="combobox" aria-label="{{ $label ?? 'Barang' }}" aria-autocomplete="list"
           :aria-expanded="buka" :aria-controls="'daftar-barang-' + index"
           :aria-activedescendant="buka && saring(q).length ? 'barang-' + index + '-' + aktif : null"
           :value="buka ? q : label(cari(item.id_barang))"
           :placeholder="label(cari(item.id_barang)) || '{{ $petunjuk ?? 'Cari nama atau kode barang...' }}'"
           class="w-full border rounded-lg px-3 py-2 {{ $kelas ?? '' }}"
           @focus="buka = true; q = ''; aktif = 0"
           @click="buka = true"
           @input="q = $event.target.value; buka = true; aktif = 0"
           @blur="buka = false; q = ''"
           @keydown.escape="if (buka) { $event.stopPropagation(); buka = false; q = ''; }"
           @keydown.arrow-down.prevent="if (!buka) buka = true; else aktif = Math.min(aktif + 1, saring(q).length - 1); $nextTick(() => document.getElementById('barang-' + index + '-' + aktif)?.scrollIntoView({ block: 'nearest' }))"
           @keydown.arrow-up.prevent="aktif = Math.max(aktif - 1, 0); $nextTick(() => document.getElementById('barang-' + index + '-' + aktif)?.scrollIntoView({ block: 'nearest' }))"
           @keydown.enter.prevent="if (buka && saring(q)[aktif] && boleh(saring(q)[aktif])) { item.id_barang = saring(q)[aktif].id; buka = false; q = ''; }">
    {{-- mousedown.prevent: kursor tetap di kotak cari, jadi daftar tidak tertutup sebelum klik terbaca --}}
    <div x-show="buka" x-cloak style="display: none; max-height: 15rem;" @mousedown.prevent role="listbox" :id="'daftar-barang-' + index"
         class="absolute z-20 mt-1 w-full overflow-y-auto bg-white border rounded-lg shadow-lg">
        <template x-for="(b, i) in (buka ? saring(q) : [])" :key="b.id">
            <div role="option" :id="'barang-' + index + '-' + i" :aria-selected="b.id == item.id_barang" :aria-disabled="!boleh(b)"
                 class="px-3 py-2 text-sm border-b"
                 :class="[i === aktif ? 'bg-blue-50' : '', boleh(b) ? 'cursor-pointer' : 'text-gray-400 cursor-not-allowed', b.id == item.id_barang ? 'font-semibold' : '']"
                 @mousemove="aktif = i"
                 @click="if (boleh(b)) { item.id_barang = b.id; buka = false; q = ''; }"
                 x-text="label(b)"></div>
        </template>
        <div x-show="saring(q).length === 0" class="px-3 py-2 text-sm text-gray-500" @isset($pesan) x-text="{!! $pesan !!}" @endisset>{{ $label ?? 'Barang' }} tidak ditemukan</div>
    </div>
</div>
