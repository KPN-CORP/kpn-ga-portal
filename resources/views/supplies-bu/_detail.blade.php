{{-- Panel detail permintaan. Induk Alpine menyediakan: detail (hasil Permintaan::ringkas()) --}}
<div x-show="detail" style="display:none" class="fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50 p-4 pd" x-cloak>
    <div class="bg-white rounded-lg p-4 sm:p-6 w-full max-w-md max-h-[90vh] overflow-y-auto pd-box">
        <h3 class="text-base sm:text-lg font-semibold mb-4">Detail Permintaan</h3>
        <template x-if="detail">
            <table class="w-full text-xs sm:text-sm">
                <template x-for="[nama, isi] in [
                    ['No. Permintaan', detail.no], ['Tanggal', detail.tanggal], ['Pemohon', detail.pemohon], ['Area', detail.area],
                    ['Barang', detail.barang], ['Diminta', detail.diminta + ' ' + detail.satuan],
                    ['Jumlah berlaku', detail.jumlah != detail.diminta ? detail.jumlah + ' ' + detail.satuan : null],
                    ['Alasan', detail.keterangan], ['Status', detail.label],
                    ['Menunggu atasan', detail.status == 'pending_l1' ? detail.atasan : null],
                    ['Approval L1', detail.l1], ['Approval Admin', detail.admin], ['Catatan admin', detail.catatan],
                    ['Ditolak oleh', detail.penolak], ['Alasan penolakan', detail.alasan_tolak]
                ].filter(b => b[1])" :key="nama">
                    <tr>
                        <td class="py-2 text-gray-600 w-1/3" x-text="nama"></td>
                        <td class="py-2 font-medium" :class="nama == 'Alasan penolakan' && 'text-red-600'" x-text="isi"></td>
                    </tr>
                </template>
            </table>
        </template>
        <div class="mt-6 flex justify-end gap-2">
            <button data-pd-close type="button" @click="detail = null" class="px-4 py-2 bg-gray-200 rounded-lg text-sm">Tutup</button>
        </div>
    </div>
</div>
