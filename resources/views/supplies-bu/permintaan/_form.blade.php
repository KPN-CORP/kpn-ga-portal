    {{-- MODAL CREATE (drawer di desktop, bottom-sheet di HP) --}}
    <div x-show="createModalOpen" x-cloak style="display:none"
         x-transition.opacity.duration.150ms
         @keydown.escape.window="createModalOpen = false"
         x-effect="document.body.style.overflow = createModalOpen ? 'hidden' : ''"
         class="fixed inset-0 z-[70] flex items-end sm:items-stretch sm:justify-end bg-slate-900/40">
        <div class="absolute inset-0" @click="createModalOpen = false"></div>

        <form method="POST" action="{{ route('supplies-bu.permintaan.store') }}"
              x-data="requestForm({{ Js::from($barang->map(fn($b) => [
                  'id'     => $b->id,
                  'kode'   => $b->kode_barang,
                  'nama'   => $b->nama_barang,
                  'satuan' => $b->satuan,
                  'stok'   => (float) $b->tersedia,
                  'gambar' => $b->gambar_url,
                  'deskripsi' => \Illuminate\Support\Str::limit((string) $b->deskripsi, 90),
              ])->values()) }})"
              @submit="if (submitting || !siap) { $event.preventDefault(); return; } submitting = true;"
              class="relative flex flex-col w-full sm:max-w-lg max-h-[92%] sm:max-h-full sm:h-full bg-white rounded-t-2xl sm:rounded-none shadow-2xl">
            @csrf
            <input type="hidden" name="submission_token" :value="submitToken">

            {{-- HEADER --}}
            <div class="flex items-start justify-between gap-4 px-5 pt-5 pb-4 border-b soft-border-bottom">
                <div>
                    <h3 class="text-lg font-semibold text-slate-800">Buat Permintaan</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        <span x-text="items.length"></span> dari <span x-text="max"></span> barang
                    </p>
                </div>
                <button type="button" @click="createModalOpen = false"
                        class="h-8 w-8 -mr-1 rounded-full text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition"
                        aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            {{-- DAFTAR BARANG --}}
            <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-5 py-4 space-y-3 bg-slate-50/60">
                <template x-for="(item, i) in items" :key="i">
                    <div class="bg-white border soft-border rounded-xl soft-shadow">

                        {{-- Barang terpilih --}}
                        <div x-show="item.id_barang && picking !== i" class="flex items-center gap-3 p-3">
                            <template x-if="barang(item.id_barang)?.gambar">
                                <img :src="barang(item.id_barang).gambar" :alt="barang(item.id_barang).nama"
                                     class="h-16 w-16 rounded-lg object-cover bg-slate-100 shrink-0">
                            </template>
                            <template x-if="!barang(item.id_barang)?.gambar">
                                <div class="h-16 w-16 rounded-lg flex items-center justify-center shrink-0 text-lg font-semibold"
                                     :style="gayaInisial(barang(item.id_barang))" x-text="inisial(barang(item.id_barang))"></div>
                            </template>
                            <div class="min-w-0 flex-1">
                                <div class="font-semibold text-slate-800 leading-snug" x-text="barang(item.id_barang)?.nama"></div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    <span x-text="barang(item.id_barang)?.kode"></span>
                                    &middot; tersedia <span x-text="barang(item.id_barang)?.stok"></span> <span x-text="barang(item.id_barang)?.satuan"></span>
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5 line-clamp-2" x-show="barang(item.id_barang)?.deskripsi"
                                     x-text="barang(item.id_barang)?.deskripsi"></div>
                                <button type="button" @click="picking = i; search = ''"
                                        class="text-xs font-medium text-blue-600 hover:text-blue-700 mt-1">Ganti barang</button>
                            </div>
                            <button type="button" x-show="items.length > 1" @click="hapus(i)"
                                    class="h-8 w-8 rounded-full text-slate-300 hover:bg-red-50 hover:text-red-500 transition self-start"
                                    aria-label="Hapus barang">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </div>

                        {{-- Pemilih barang --}}
                        <div x-show="!item.id_barang || picking === i" class="p-3">
                            <div class="relative">
                                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                <input type="text" x-model="search" placeholder="Cari nama atau kode barang"
                                       :id="'cari-' + i"
                                       x-effect="if (picking === i) $nextTick(() => $el.focus())"
                                       class="w-full border rounded-lg pl-9 pr-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            </div>
                            <div class="mt-2 max-h-64 overflow-y-auto -mx-1">
                                <template x-for="b in hasilCari" :key="b.id">
                                    <button type="button" @click="pilih(i, b)" :disabled="dipakaiDiTempatLain(b.id, i)"
                                            class="w-full flex items-center gap-3 px-1 py-2 rounded-lg text-left hover:bg-blue-50 disabled:opacity-40 disabled:hover:bg-transparent">
                                        <template x-if="b.gambar">
                                            <img :src="b.gambar" :alt="b.nama" loading="lazy"
                                                 class="h-11 w-11 rounded-md object-cover bg-slate-100 shrink-0">
                                        </template>
                                        <template x-if="!b.gambar">
                                            <div class="h-11 w-11 rounded-md flex items-center justify-center shrink-0 text-sm font-semibold"
                                                 :style="gayaInisial(b)" x-text="inisial(b)"></div>
                                        </template>
                                        <div class="min-w-0">
                                            <div class="text-sm font-medium text-slate-800 truncate" x-text="b.nama"></div>
                                            <div class="text-xs text-slate-500">
                                                <span x-text="b.kode"></span>
                                                &middot; tersedia <span x-text="b.stok"></span> <span x-text="b.satuan"></span>
                                                <span x-show="dipakaiDiTempatLain(b.id, i)"> &middot; sudah ditambahkan</span>
                                            </div>
                                            <div class="text-xs text-slate-400 truncate" x-show="b.deskripsi" x-text="b.deskripsi"></div>
                                        </div>
                                    </button>
                                </template>
                                <div x-show="hasilCari.length === 0" class="px-1 py-6 text-center text-sm text-slate-500">
                                    Tidak ada barang dengan kata kunci itu.
                                </div>
                            </div>
                            <button type="button" x-show="item.id_barang" @click="picking = null"
                                    class="mt-2 text-xs text-slate-500 hover:text-slate-700">Batal ganti</button>
                        </div>

                        {{-- Jumlah dan alasan (muncul setelah barang dipilih) --}}
                        <div x-show="item.id_barang && picking !== i" class="px-3 pb-3 space-y-3 border-t soft-border-top pt-3">
                            <input type="hidden" :name="'items['+i+'][id_barang]'" :value="item.id_barang">

                            <div class="flex items-center justify-between gap-3">
                                <label class="text-sm font-medium text-slate-600">Jumlah</label>
                                <div class="inline-flex items-center border rounded-lg overflow-hidden">
                                    <button type="button" @click="ubahJumlah(i, -1)"
                                            class="h-9 w-9 text-slate-600 hover:bg-slate-100" aria-label="Kurangi">
                                        <i class="fa-solid fa-minus text-xs"></i>
                                    </button>
                                    <input type="number" step="0.01" min="0.01" :max="barang(item.id_barang)?.stok" x-model="item.jumlah"
                                           :name="'items['+i+'][jumlah]'" required
                                           class="h-9 w-16 text-center text-sm font-semibold border-x focus:outline-none focus:bg-blue-50">
                                    <button type="button" @click="ubahJumlah(i, 1)"
                                            class="h-9 w-9 text-slate-600 hover:bg-slate-100" aria-label="Tambah">
                                        <i class="fa-solid fa-plus text-xs"></i>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-600 mb-1">
                                    Alasan <span class="text-red-500">*</span>
                                </label>
                                <div class="flex flex-wrap gap-1.5 mb-2">
                                    <template x-for="r in reasons" :key="r">
                                        <button type="button" @click="item.keterangan = r"
                                                :class="item.keterangan === r ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 hover:bg-slate-50'"
                                                class="px-2.5 py-1 rounded-full border text-xs transition" x-text="r"></button>
                                    </template>
                                </div>
                                <textarea x-model="item.keterangan" :name="'items['+i+'][keterangan]'" rows="2" required
                                          placeholder="Tulis alasan singkat"
                                          class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"></textarea>
                            </div>
                        </div>
                    </div>
                </template>

                <button type="button" @click="tambah()" x-show="items.length < max"
                        class="w-full py-3 rounded-xl border-2 border-dashed border-slate-300 text-sm font-medium text-slate-500 hover:border-blue-400 hover:text-blue-600 hover:bg-blue-50/40 transition">
                    <i class="fa-solid fa-plus mr-1"></i> Tambah barang
                </button>
                <p x-show="items.length >= max" class="text-center text-xs text-slate-500">
                    Maksimal 5 barang dalam satu permintaan.
                </p>
            </div>

            {{-- FOOTER --}}
            <div class="flex items-center justify-end gap-2 px-5 pt-4 pb-[max(1rem,env(safe-area-inset-bottom))] border-t soft-border-top bg-white">
                <button type="button" @click="createModalOpen = false"
                        class="px-4 py-2 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-100 transition">Batal</button>
                <button type="submit" :disabled="submitting || !siap"
                        class="px-5 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    <span x-show="!submitting">Ajukan <span x-text="items.length"></span> barang</span>
                    <span x-show="submitting" style="display:none">Mengirim...</span>
                </button>
            </div>
        </form>
    </div>
