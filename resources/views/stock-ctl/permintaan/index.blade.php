@extends('layouts.app_stock_sidebar')
@section('title', 'Request')

@section('content')
<style>[x-cloak]{display:none !important}</style>
<div class="space-y-6 text-sm text-gray-800 font-sans" x-data="permintaanModal()">
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 px-2 sm:px-0">
        <div>
            <h2 class="text-lg sm:text-xl font-semibold text-gray-800">Request</h2>
            <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                Personal Requests
            </span>
        </div>

        <div class="flex gap-2 w-full sm:w-auto">
            <button @click="openCreateModal()"
                    class="flex-1 sm:flex-none inline-flex items-center justify-center px-3 sm:px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700 transition">
                + Buat Permintaan
            </button>

            <button id="toggleFilterBtn"
                class="flex-1 sm:flex-none px-3 sm:px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-200 transition">
                Filters
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="px-4 py-3 rounded-lg bg-green-50 border border-green-200 text-green-800 text-sm">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="px-4 py-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">{{ $errors->first() }}</div>
    @endif

    {{-- TOMBOL FILTER STATUS --}}
    @php
        // Status aktif: jika tidak ada parameter status, default 'disetujui'
        $activeStatus = request('status', 'disetujui');
    @endphp

    <div class="flex flex-wrap gap-2 px-2 sm:px-0">
        {{-- Tombol Pending L1 --}}
        <a href="{{ route('stock-ctl.permintaan.index', array_merge(request()->except('status'), ['status' => 'pending_l1'])) }}"
           class="px-4 py-2 rounded-lg text-sm font-semibold transition
                  {{ $activeStatus == 'pending_l1' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
            Pending L1
        </a>

        {{-- Tombol Pending Admin --}}
        <a href="{{ route('stock-ctl.permintaan.index', array_merge(request()->except('status'), ['status' => 'pending_admin'])) }}"
           class="px-4 py-2 rounded-lg text-sm font-semibold transition
                  {{ $activeStatus == 'pending_admin' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
            Pending Admin
        </a>

        {{-- Tombol Disetujui --}}
        <a href="{{ route('stock-ctl.permintaan.index', array_merge(request()->except('status'), ['status' => 'disetujui'])) }}"
           class="px-4 py-2 rounded-lg text-sm font-semibold transition
                  {{ $activeStatus == 'disetujui' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
            Disetujui
        </a>

        {{-- Tombol Ditolak --}}
        <a href="{{ route('stock-ctl.permintaan.index', array_merge(request()->except('status'), ['status' => 'ditolak'])) }}"
           class="px-4 py-2 rounded-lg text-sm font-semibold transition
                  {{ $activeStatus == 'ditolak' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
            Ditolak
        </a>

        {{-- Tombol Dibatalkan --}}
        <a href="{{ route('stock-ctl.permintaan.index', array_merge(request()->except('status'), ['status' => 'dibatalkan'])) }}"
           class="px-4 py-2 rounded-lg text-sm font-semibold transition
                  {{ $activeStatus == 'dibatalkan' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }}">
            Dibatalkan
        </a>
    </div>

    {{-- FILTER LANJUTAN (pencarian, tanggal, dll) --}}
    <div id="filterSection" class="bg-white border rounded-xl p-3 sm:p-4 hidden">
        <form method="GET" action="{{ route('stock-ctl.permintaan.index') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div>
                <label class="text-xs sm:text-sm font-medium text-gray-600">Search</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Cari barang"
                       class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="text-xs sm:text-sm font-medium text-gray-600">Status</label>
                <select name="status"
                        class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Status</option>
                    <option value="pending_l1" {{ request('status')=='pending_l1'?'selected':'' }}>Pending L1</option>
                    <option value="pending_admin" {{ request('status')=='pending_admin'?'selected':'' }}>Pending Admin</option>
                    <option value="disetujui" {{ request('status')=='disetujui'?'selected':'' }}>Disetujui</option>
                    <option value="ditolak" {{ request('status')=='ditolak'?'selected':'' }}>Ditolak</option>
                    <option value="dibatalkan" {{ request('status')=='dibatalkan'?'selected':'' }}>Dibatalkan</option>
                </select>
            </div>
            <div>
                <label class="text-xs sm:text-sm font-medium text-gray-600">Dari Tanggal</label>
                <input type="date" name="dari" value="{{ request('dari') }}"
                       class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="text-xs sm:text-sm font-medium text-gray-600">Sampai Tanggal</label>
                <input type="date" name="sampai" value="{{ request('sampai') }}"
                       class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="lg:col-span-4 flex flex-col sm:flex-row gap-2 justify-end">
                <button type="submit"
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">
                    Apply
                </button>
                <a href="{{ route('stock-ctl.permintaan.index') }}"
                   class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-300 text-center">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- TABLE --}}
    <div class="bg-white border rounded-xl overflow-x-auto shadow-sm">
        <table data-server class="w-full text-sm min-w-[640px]">
            <thead class="bg-gray-50 text-gray-600 text-xs sm:text-sm">
                <tr>
                    <th data-sort="nomor" class="px-2 sm:px-4 py-3 text-left">No.</th>
                    <th data-sort="tanggal" class="px-2 sm:px-4 py-3 text-left">Tanggal</th>
                    <th data-sort="barang" class="px-2 sm:px-4 py-3 text-left">Barang</th>
                    <th data-sort="jumlah" class="px-2 sm:px-4 py-3 text-left hidden sm:table-cell">Jumlah</th>
                    <th data-sort="status" class="px-2 sm:px-4 py-3 text-left">Status</th>
                    <th class="px-2 sm:px-4 py-3 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($permintaan as $item)
                <tr class="hover:bg-gray-50">
                    <td class="px-2 sm:px-4 py-3 font-mono text-xs sm:text-sm">{{ $item->no_tampil }}</td>
                    <td class="px-2 sm:px-4 py-3 text-xs sm:text-sm whitespace-nowrap">
                        {{ \Carbon\Carbon::parse($item->tanggal_permintaan)->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                    </td>
                    <td class="px-2 sm:px-4 py-3">
                        <div class="font-medium text-xs sm:text-sm">{{ $item->barang->nama_barang ?? '-' }}</div>
                        <div class="text-xs text-gray-500 sm:hidden">
                            {{ number_format($item->jumlah) }} {{ $item->barang->satuan ?? '' }}
                        </div>
                    </td>
                    <td class="px-2 sm:px-4 py-3 hidden sm:table-cell text-xs sm:text-sm">
                        {{ number_format($item->jumlah) }} {{ $item->barang->satuan ?? '' }}
                    </td>
                    <td class="px-2 sm:px-4 py-3">
                        @php
                            $statusColors = [
                                'pending_l1' => 'bg-yellow-100 text-yellow-800',
                                'pending_admin' => 'bg-orange-100 text-orange-800',
                                'disetujui' => 'bg-green-100 text-green-800',
                                'ditolak' => 'bg-red-100 text-red-800',
                                'dibatalkan' => 'bg-gray-200 text-gray-700'
                            ];
                            $statusLabels = [
                                'pending_l1' => 'Pending L1',
                                'pending_admin' => 'Pending Admin',
                                'disetujui' => 'Disetujui',
                                'ditolak' => 'Ditolak',
                                'dibatalkan' => 'Dibatalkan'
                            ];
                        @endphp
                        <span class="px-2 py-1 rounded-full text-xs font-semibold whitespace-nowrap {{ $statusColors[$item->status] ?? 'bg-gray-100 text-gray-800' }}">
                            {{ $statusLabels[$item->status] ?? ucfirst($item->status) }}
                        </span>
                    </td>
                    <td class="px-2 sm:px-4 py-3">
                        <button @click="openDetailModal({{ $item->toJson() }})" 
                                class="text-blue-600 font-semibold hover:underline text-xs sm:text-sm">
                            Detail
                        </button>
                        @if($item->status === 'pending_l1' && $item->id_user_pemohon === auth()->id())
                            <button type="button" @click="openCancelModal({{ $item->id_permintaan }}, '{{ $item->no_tampil }}')"
                                    class="ml-3 text-red-600 font-semibold hover:underline text-xs sm:text-sm">
                                Batalkan
                            </button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="py-10 text-center text-gray-500 text-sm">
                        @if(request()->hasAny(['search', 'status', 'dari', 'sampai']))
                            Data tidak ditemukan
                        @else
                            Belum ada permintaan
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($permintaan->hasPages())
        <div class="mt-4 px-2 sm:px-0">{{ $permintaan->links() }}</div>
    @endif

    {{-- MODAL CREATE (drawer di desktop, bottom-sheet di HP) --}}
    <div x-show="createModalOpen" x-cloak style="display:none"
         x-transition.opacity.duration.150ms
         @keydown.escape.window="createModalOpen = false"
         x-effect="document.body.style.overflow = createModalOpen ? 'hidden' : ''"
         class="fixed inset-0 z-[70] flex items-end sm:items-stretch sm:justify-end bg-slate-900/40">
        <div class="absolute inset-0" @click="createModalOpen = false"></div>

        <form method="POST" action="{{ route('stock-ctl.permintaan.store') }}"
              x-data="requestForm({{ Js::from($barang->map(fn($b) => [
                  'id'     => $b->id_barang,
                  'kode'   => $b->kode_barang,
                  'nama'   => $b->nama_barang,
                  'satuan' => $b->satuan,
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
                                    <span x-show="barang(item.id_barang)?.satuan"> &middot; per <span x-text="barang(item.id_barang)?.satuan"></span></span>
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
                                    <input type="number" step="0.01" min="0.01" x-model="item.jumlah"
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

    {{-- MODAL DETAIL --}}
    <div x-show="detailModalOpen" style="display:none" class="fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50 p-4" x-cloak>
        <div class="bg-white rounded-lg p-4 sm:p-6 w-full max-w-md max-h-[90vh] overflow-y-auto">
            <h3 class="text-base sm:text-lg font-semibold mb-4">Request Details</h3>
            <table class="w-full text-xs sm:text-sm">
                <tr><td class="py-2 text-gray-600 w-1/3">No. Permintaan</td><td class="py-2 font-medium"><span x-text="detailItem.no_tampil"></span></td></tr>
                <tr><td class="py-2 text-gray-600">Tanggal</td><td class="py-2 font-medium" x-text="detailItem.tanggal_permintaan ? new Date(detailItem.tanggal_permintaan).toLocaleString('id-ID',{day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'}) : '-'"></td></tr>
                <tr><td class="py-2 text-gray-600">Pemohon</td><td class="py-2 font-medium" x-text="detailItem.pemohon?.name ?? '-'"></td></tr>
                <template x-if="detailItem.pemohon?.profil?.unit">
                    <tr><td class="py-2 text-gray-600">Unit</td><td class="py-2 font-medium" x-text="detailItem.pemohon.profil.unit.split(' (')[0]"></td></tr>
                </template>
                <tr><td class="py-2 text-gray-600">Barang</td><td class="py-2 font-medium" x-text="(detailItem.barang?.nama_barang ?? '') + ' (' + (detailItem.barang?.kode_barang ?? '') + ')'"></td></tr>
                <tr><td class="py-2 text-gray-600">Jumlah</td><td class="py-2 font-medium" x-text="(detailItem.jumlah ?? '') + ' ' + (detailItem.barang?.satuan ?? '')"></td></tr>
                <tr><td class="py-2 text-gray-600">Alasan</td><td class="py-2 font-medium" x-text="detailItem.keterangan ?? '-'"></td></tr>
                <tr><td class="py-2 text-gray-600">Status</td>
                    <td class="py-2">
                        <span class="px-2 py-1 rounded-full text-xs font-semibold" :class="{
                            'bg-yellow-100 text-yellow-800': detailItem.status == 'pending_l1',
                            'bg-orange-100 text-orange-800': detailItem.status == 'pending_admin',
                            'bg-green-100 text-green-800': detailItem.status == 'disetujui',
                            'bg-red-100 text-red-800': detailItem.status == 'ditolak',
                            'bg-gray-200 text-gray-700': detailItem.status == 'dibatalkan'
                        }">
                            <span x-show="detailItem.status == 'pending_l1'">Pending L1 (<span x-text="detailItem.approver_name || '-'"></span>)</span>
                            <span x-show="detailItem.status == 'pending_admin'">Pending Admin</span>
                            <span x-show="detailItem.status == 'disetujui'">Disetujui</span>
                            <span x-show="detailItem.status == 'ditolak'">Ditolak</span>
                            <span x-show="detailItem.status == 'dibatalkan'">Dibatalkan</span>
                        </span>
                    </td>
                </tr>
                <template x-if="detailItem.status == 'pending_l1'">
                    <tr><td class="py-2 text-gray-600">Menunggu Approval Atasan</td><td class="py-2 font-medium" x-text="detailItem.approver_name || '-'"></td></tr>
                </template>
                <template x-if="detailItem.approved_l1_by">
                    <tr><td class="py-2 text-gray-600">Approval L1</td><td class="py-2 font-medium"><span x-text="detailItem.approver_l1_name || 'User ' + detailItem.approved_l1_by"></span><span x-show="detailItem.approved_l1_at" class="text-gray-500 text-xs ml-1">(<span x-text="new Date(detailItem.approved_l1_at).toLocaleString('id-ID',{day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'})"></span>)</span></td></tr>
                </template>
                <template x-if="detailItem.approved_admin_by">
                    <tr><td class="py-2 text-gray-600">Approval Admin</td><td class="py-2 font-medium"><span x-text="detailItem.approver_admin_name || 'User ' + detailItem.approved_admin_by"></span><span x-show="detailItem.approved_admin_at" class="text-gray-500 text-xs ml-1">(<span x-text="new Date(detailItem.approved_admin_at).toLocaleString('id-ID',{day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'})"></span>)</span></td></tr>
                </template>
                <template x-if="detailItem.status == 'ditolak'">
                    <tr><td class="py-2 text-gray-600">Alasan Penolakan</td><td class="py-2 font-medium text-red-600" x-text="detailItem.alasan_tolak ?? '-'"></td></tr>
                </template>
            </table>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button"
                        x-show="detailItem.status == 'pending_l1' && detailItem.id_user_pemohon == authId"
                        @click="detailModalOpen = false; openCancelModal(detailItem.id_permintaan, detailItem.no_tampil)"
                        class="px-4 py-2 bg-red-50 text-red-600 border border-red-200 rounded-lg text-sm hover:bg-red-100">Batalkan Permintaan</button>
                <button type="button" @click="detailModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg text-sm">Tutup</button>
            </div>
        </div>
    </div>

    {{-- MODAL KONFIRMASI BATALKAN --}}
    <div x-show="cancelModalOpen" style="display:none" class="fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50 p-4" x-cloak>
        <div class="bg-white rounded-lg p-4 sm:p-6 w-full max-w-sm">
            <h3 class="text-base sm:text-lg font-semibold mb-2">Batalkan permintaan?</h3>
            <p class="text-sm text-gray-600">
                Permintaan <span class="font-mono font-semibold"><span x-text="cancelNo"></span></span>
                akan dibatalkan dan tidak lagi muncul di daftar approval atasan. Tindakan ini tidak dapat diurungkan.
            </p>
            <form method="POST" :action="cancelUrl.replace('__ID__', cancelId)" class="mt-5 flex justify-end gap-2">
                @csrf
                <button type="button" @click="cancelModalOpen = false" class="px-4 py-2 bg-gray-200 rounded-lg text-sm">Kembali</button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm hover:bg-red-700">Ya, Batalkan</button>
            </form>
        </div>
    </div>
</div>

<script>
function requestForm(list) {
    return {
        barangList: list,
        max: 5,
        items: [{ id_barang: '', jumlah: 1, keterangan: '' }],
        picking: 0,            // kartu yang sedang memilih barang
        search: '',
        reasons: ['Stok habis', 'Rusak / perlu ganti', 'Kebutuhan baru'],
        get hasilCari() {
            const t = this.search.trim().toLowerCase();
            const rows = t === '' ? this.barangList
                : this.barangList.filter(b => b.nama.toLowerCase().includes(t) || String(b.kode || '').toLowerCase().includes(t));
            return rows.slice(0, 50);
        },
        get siap() {
            return this.items.length > 0 && this.items.every(it =>
                it.id_barang && parseFloat(it.jumlah) > 0 && String(it.keterangan).trim() !== '');
        },
        barang(id) { return this.barangList.find(b => b.id == id) || null; },
        // placeholder bila barang belum punya foto: 2 huruf awal nama, warna tetap per barang
        inisial(b) {
            if (!b) return '';
            const kata = String(b.nama).trim().split(/\s+/);
            return ((kata[0] || '').charAt(0) + (kata[1] || '').charAt(0)).toUpperCase();
        },
        gayaInisial(b) {
            const h = b ? (Number(b.id) * 47) % 360 : 0;
            return `background:hsl(${h} 70% 92%);color:hsl(${h} 45% 32%)`;
        },
        dipakaiDiTempatLain(id, i) { return this.items.some((it, k) => k !== i && it.id_barang == id); },
        pilih(i, b) { this.items[i].id_barang = b.id; this.picking = null; this.search = ''; },
        tambah() {
            if (this.items.length >= this.max) return;
            this.items.push({ id_barang: '', jumlah: 1, keterangan: '' });
            this.picking = this.items.length - 1;
            this.search = '';
        },
        hapus(i) { this.items.splice(i, 1); this.picking = null; },
        ubahJumlah(i, d) {
            const v = (parseFloat(this.items[i].jumlah) || 0) + d;
            this.items[i].jumlah = Math.max(1, Math.round(v * 100) / 100);
        }
    }
}
function permintaanModal() {
    return {
        createModalOpen: false,
        detailModalOpen: false,
        detailItem: {},
        cancelModalOpen: false,
        cancelId: null,
        cancelNo: '',
        authId: {{ (int) auth()->id() }},
        cancelUrl: '{{ url('stock-ctl/permintaan/__ID__/batalkan') }}',
        openCancelModal(id, no) { this.cancelId = id; this.cancelNo = no || ''; this.cancelModalOpen = true; },
        submitting: false,
        submitToken: '',
        newToken() {
            return (window.crypto && crypto.randomUUID) ? crypto.randomUUID()
                 : Date.now().toString(36) + Math.random().toString(36).slice(2);
        },
        init() {
            this.submitToken = this.newToken();
            // tombol "Back" browser (bfcache) tidak boleh meninggalkan form dalam keadaan terkunci
            window.addEventListener('pageshow', () => { this.submitting = false; this.submitToken = this.newToken(); });
        },
        openCreateModal() { this.submitting = false; this.createModalOpen = true; },
        openDetailModal(item) { this.detailItem = item; this.detailModalOpen = true; }
    }
}
document.getElementById('toggleFilterBtn')?.addEventListener('click', () => {
    document.getElementById('filterSection').classList.toggle('hidden')
})
</script>
@endsection