@extends('layouts.app_supplies_bu_sidebar')
@section('title', 'Dashboard Grafik')

@section('content')
@php $total = $batang->sum('jumlah'); $maks = max(1, $batang->max('jumlah')); @endphp
<style>
    /* Model sama dengan Grafik E-Supplies GA: grafik di kiri, detail di panel kanan */
    .gb-baris { display: grid; grid-template-columns: min(35%, 220px) minmax(0, 1fr); align-items: center; gap: .75rem; width: 100%; padding: .5rem; border-radius: .5rem; text-align: left; }
    .gb-baris:hover, .gb-baris[aria-pressed="true"] { background: #eff6ff; }
    .gb-baris:focus-visible { outline: 2px solid #2563eb; outline-offset: 1px; }
    .gb-jalur { display: flex; align-items: center; gap: .5rem; }
    .gb-batang { height: 20px; min-width: 4px; border-radius: 0 4px 4px 0; background: #2563eb; }
    .gb-ada-pilihan .gb-baris:not([aria-pressed="true"]) .gb-batang { background: #93c5fd; }
    #gbPanel { width: 420px; flex-shrink: 0; position: sticky; top: 1rem; max-height: calc(100vh - 2rem); display: flex; flex-direction: column; }
    @media (min-width: 1280px) { #gbPanel { max-height: calc(125vh - 2rem); } } /* layout memakai html { zoom: .8 } */
    @media (max-width: 1023px) {
        #gbPanel { position: fixed; left: 0; right: 0; bottom: 0; top: auto; width: 100%; max-height: 75vh; z-index: 55; border-radius: 18px 18px 0 0; box-shadow: 0 -12px 40px rgba(15,23,42,.25); }
    }
</style>
<div class="space-y-6 text-sm text-gray-800 font-sans" x-data="grafikArea()" @keydown.escape.window="tutup()">
    <h2 class="text-xl font-semibold text-gray-800">Dashboard Grafik</h2>
    @include('supplies-bu._pesan')

    <div class="bg-white border rounded-xl p-4">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            @if($unit->count() > 1)
            <div>
                <label for="gbUnit" class="text-xs sm:text-sm font-medium text-gray-600">Bisnis Unit</label>
                <select id="gbUnit" name="unit" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Bisnis Unit</option>
                    @foreach($unit as $id => $nama)<option value="{{ $id }}" @selected(request('unit') == $id)>{{ $nama }}</option>@endforeach
                </select>
            </div>
            @endif
            <div>
                <label for="gbDari" class="text-xs sm:text-sm font-medium text-gray-600">Dari Tanggal</label>
                <input id="gbDari" type="date" name="dari" value="{{ $dari }}" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="gbSampai" class="text-xs sm:text-sm font-medium text-gray-600">Sampai Tanggal</label>
                <input id="gbSampai" type="date" name="sampai" value="{{ $sampai }}" class="mt-1 w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">Terapkan</button>
                <a href="{{ route('supplies-bu.laporan.grafik') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-300 text-center">Reset</a>
            </div>
        </form>
    </div>

    <div class="flex gap-4 items-start">
        <div class="flex-1 min-w-0 bg-white border rounded-xl p-4">
            <h3 class="text-base font-semibold text-gray-900">Permintaan per area</h3>
            <p class="text-xs text-gray-500 mb-4">
                {{ number_format($total, 0, ',', '.') }} permintaan, tidak termasuk yang dibatalkan.
                @if($batang->isNotEmpty())Klik area untuk melihat daftarnya.@endif
            </p>
            <div :class="pilih && 'gb-ada-pilihan'">
                @forelse($batang as $b)
                <button type="button" class="gb-baris" @click="buka({{ Js::from($b) }})" :aria-pressed="pilih?.id === {{ $b['id'] }} ? 'true' : 'false'" aria-pressed="false">
                    <span class="text-sm text-gray-700 break-words">{{ $b['nama'] }}</span>
                    <span class="gb-jalur">
                        {{-- 3.5rem disisakan untuk angka di ujung batang --}}
                        <span class="gb-batang" style="width: calc((100% - 3.5rem) * {{ round($b['jumlah'] / $maks, 4) }})"></span>
                        <span class="text-sm font-semibold text-gray-900">{{ number_format($b['jumlah'], 0, ',', '.') }}</span>
                    </span>
                </button>
                @empty
                <p class="py-10 text-center text-gray-500">Belum ada permintaan di periode ini.</p>
                @endforelse
            </div>
            @if($kosong > 0 && $batang->isNotEmpty())<p class="text-xs text-gray-500 mt-4">{{ $kosong }} area lain belum ada permintaan di periode ini.</p>@endif
        </div>

        <template x-if="pilih">
            <aside id="gbPanel" aria-label="Daftar permintaan area" class="bg-white border rounded-xl overflow-hidden">
                <div class="flex items-start justify-between gap-3 p-4 border-b">
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold text-gray-900 break-words" x-text="pilih.nama"></h3>
                        <p class="text-xs text-gray-500" x-text="angka(pilih.jumlah) + ' permintaan'"></p>
                    </div>
                    <button type="button" @click="tutup()" class="w-8 h-8 rounded-md text-gray-400 hover:bg-gray-100 text-xl leading-none" aria-label="Tutup">&times;</button>
                </div>
                <div class="p-4 overflow-y-auto flex-1 min-h-0">
                    <p x-show="muat" class="py-10 text-center text-gray-500">Memuat...</p>
                    <div x-show="gagal" class="py-10 text-center">
                        <p class="text-red-600 mb-3">Daftar gagal dimuat.</p>
                        <button type="button" @click="buka(pilih)" class="px-4 py-2 bg-gray-200 rounded-lg text-sm">Coba lagi</button>
                    </div>
                    <template x-if="data">
                        <div>
                            <div class="flex flex-wrap gap-2 mb-3">
                                <template x-for="[kunci, label, warna] in STATUS.filter(s => data.status[s[0]])" :key="kunci">
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold" :class="warna" x-text="label + ' ' + angka(data.status[kunci])"></span>
                                </template>
                            </div>
                            <input type="search" x-model="cari" placeholder="Cari pemohon atau barang" aria-label="Cari pemohon atau barang" class="w-full border rounded-lg px-3 py-2 text-sm mb-2">
                            <div class="divide-y">
                                <template x-for="p in tampil()" :key="p.id">
                                    <div class="py-3">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-semibold text-gray-900" x-text="p.pemohon"></span>
                                            <span class="px-2 py-1 rounded-full text-xs font-semibold whitespace-nowrap" :class="p.warna" x-text="p.label"></span>
                                        </div>
                                        <p class="text-gray-700" x-text="p.barang + ', ' + angka(p.jumlah) + ' ' + p.satuan + (p.jumlah != p.diminta ? ' (diminta ' + angka(p.diminta) + ')' : '')"></p>
                                        <p class="text-xs text-gray-500" x-text="p.keterangan"></p>
                                        <p class="text-xs text-red-600" x-show="p.alasan_tolak" x-text="'Ditolak: ' + p.alasan_tolak"></p>
                                        <p class="text-xs text-gray-500" x-text="p.no + ', ' + p.tanggal"></p>
                                    </div>
                                </template>
                            </div>
                            <p x-show="!tampil().length" class="py-10 text-center text-gray-500">Tidak ada yang cocok.</p>
                            <p x-show="data.daftar.length < pilih.jumlah" class="text-xs text-gray-500 mt-3"><span x-text="'Menampilkan ' + data.daftar.length + ' terbaru.'"></span> Selengkapnya ada di menu Laporan.</p>
                        </div>
                    </template>
                </div>
            </aside>
        </template>
    </div>
</div>

<script>
function grafikArea() {
    const ALAMAT = {{ Js::from(route('supplies-bu.laporan.grafik.area', ['id' => '__ID__', 'dari' => $dari, 'sampai' => $sampai])) }};
    return {
        STATUS: {{ Js::from(collect(\App\Models\SuppliesBu\Permintaan::STATUS)->map(fn ($l, $k) => [$k, $l, \App\Models\SuppliesBu\Permintaan::WARNA[$k]])->values()) }},
        pilih: null, data: null, muat: false, gagal: false, cari: '',
        angka: n => Number(n).toLocaleString('id-ID'),
        async buka(area) {
            this.pilih = area; this.data = null; this.cari = ''; this.gagal = false; this.muat = true;
            // Area lain bisa diklik sebelum jawaban datang: hanya jawaban untuk area terakhir yang dipakai
            const masih = () => this.pilih === kini;
            const kini = this.pilih;
            try {
                const r = await fetch(ALAMAT.replace('__ID__', area.id), { headers: { Accept: 'application/json' } });
                if (!r.ok) throw new Error(r.status);
                const isi = await r.json();
                if (masih()) this.data = isi;
            } catch (e) {
                if (masih()) this.gagal = true;
            }
            if (masih()) this.muat = false;
        },
        tutup() { this.pilih = this.data = null; },
        tampil() {
            const q = this.cari.trim().toLowerCase();
            return this.data.daftar.filter(p => !q || (p.pemohon + ' ' + p.barang).toLowerCase().includes(q));
        },
    };
}
</script>
@endsection
