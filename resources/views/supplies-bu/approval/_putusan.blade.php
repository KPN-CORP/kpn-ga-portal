{{-- Panel Setujui & Tolak untuk Approval L1 dan Approval Admin. $url: alamat dasar aksinya, $catatan: tampilkan catatan admin --}}
<div x-show="setuju" style="display:none" class="fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50 p-4 pd" x-cloak>
    <div class="bg-white rounded-lg p-6 w-full max-w-md pd-box">
        <h3 class="text-lg font-semibold mb-4">Setujui Permintaan</h3>
        <template x-if="setuju">
            <form method="POST" :action="'{{ $url }}/' + setuju.id + '/approve'" @submit="kirim = true">
                @csrf
                <p class="text-sm text-gray-600 mb-3"><span class="font-semibold" x-text="setuju.barang"></span>, diminta <span x-text="setuju.pemohon"></span></p>
                <p class="text-sm text-gray-600 mb-3" x-show="setuju.stok !== undefined">Stok di <span x-text="setuju.area"></span>:
                    <span class="font-semibold" :class="setuju.stok < setuju.jumlah ? 'text-red-600' : 'text-green-600'" x-text="setuju.stok + ' ' + setuju.satuan"></span></p>
                <div class="mb-4">
                    <label for="jumlah_setuju" class="block text-sm font-medium text-gray-600 mb-1">Jumlah Disetujui</label>
                    <input type="number" step="0.01" min="0.01" :max="setuju.jumlah" name="jumlah_setuju" id="jumlah_setuju" :value="setuju.jumlah" required
                           class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                    <p class="text-xs text-gray-500 mt-1">Boleh dikurangi, maksimal <span x-text="setuju.jumlah + ' ' + setuju.satuan"></span>.</p>
                </div>
                @if($catatan ?? false)
                <div class="mb-4">
                    <label for="catatan" class="block text-sm font-medium text-gray-600 mb-1">Catatan (opsional)</label>
                    <textarea name="catatan" id="catatan" rows="2" maxlength="500" class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                @endif
                <div class="mt-6 flex justify-end gap-2">
                    <button data-pd-close type="button" @click="setuju = null" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                    <button type="submit" :disabled="kirim" class="px-4 py-2 bg-green-600 text-white rounded-lg disabled:opacity-50">Setujui</button>
                </div>
            </form>
        </template>
    </div>
</div>

<div x-show="tolak" style="display:none" class="fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50 p-4 pd" x-cloak>
    <div class="bg-white rounded-lg p-6 w-full max-w-md pd-box">
        <h3 class="text-lg font-semibold mb-4">Tolak Permintaan</h3>
        <template x-if="tolak">
            <form method="POST" :action="'{{ $url }}/' + tolak.id + '/reject'" @submit="kirim = true">
                @csrf
                <p class="text-sm text-gray-600 mb-3"><span class="font-semibold" x-text="tolak.barang"></span>, diminta <span x-text="tolak.pemohon"></span></p>
                <div class="mb-4">
                    <label for="alasan" class="block text-sm font-medium text-gray-600 mb-1">Alasan Penolakan</label>
                    <textarea name="alasan" id="alasan" rows="3" maxlength="500" required class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button data-pd-close type="button" @click="tolak = null" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                    <button type="submit" :disabled="kirim" class="px-4 py-2 bg-red-600 text-white rounded-lg disabled:opacity-50">Tolak</button>
                </div>
            </form>
        </template>
    </div>
</div>
