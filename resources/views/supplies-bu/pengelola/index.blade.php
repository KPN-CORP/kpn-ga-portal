@extends('layouts.app_supplies_bu_sidebar')
@php $admin = $jenis === 'admin'; $judul = $admin ? 'Admin Area' : 'Superadmin Unit'; @endphp
@section('title', $judul)

@section('content')
@include('partials.drawer')
<div class="space-y-6 text-sm text-gray-800 font-sans" x-data="{ tambah: {{ $errors->any() ? 'true' : 'false' }}, nama: '', calon: {{ Js::from($bolehUbah ? $calon->map(fn ($c) => ['id' => $c->id, 'teks' => $c->name . ' - ' . $c->email]) : []) }} }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold text-gray-800">{{ $judul }}</h2>
            <p class="text-xs text-gray-500 mt-1">{{ $admin
                ? 'Admin memproses permintaan dan stok di areanya. Area tanpa admin ditangani superadmin bisnis unit.'
                : 'Superadmin mengatur barang, admin area, dan semua area di bisnis unitnya.' }}</p>
        </div>
        @if($bolehUbah)
        <button type="button" @click="tambah = true" class="inline-flex items-center justify-center px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">+ Tunjuk {{ $judul }}</button>
        @endif
    </div>
    @include('supplies-bu._pesan')

    <div class="bg-white border rounded-xl overflow-x-auto">
        <table class="w-full text-sm min-w-[640px]">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">Bisnis Unit</th>
                    @if($admin)<th class="px-4 py-3 text-left">Area</th>@endif
                    <th class="px-4 py-3 text-left">Nama</th>
                    <th class="px-4 py-3 text-left">Email</th>
                    <th class="px-4 py-3 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($baris as $b)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3">{{ $b->unit }}</td>
                    @if($admin)<td class="px-4 py-3">{{ $b->area }}</td>@endif
                    <td class="px-4 py-3">{{ $b->name }}</td>
                    <td class="px-4 py-3">{{ $b->email }}</td>
                    <td class="px-4 py-3">
                        @if($bolehUbah && (! $admin || $sasaran->has($b->id_area_kerja)))
                        <form method="POST" action="{{ route('supplies-bu.pengelola.destroy', [$jenis, $b->id]) }}" onsubmit="return confirm('Cabut penunjukan ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-red-300 text-red-600 hover:bg-red-50">Cabut</button>
                        </form>
                        @else - @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="{{ $admin ? 5 : 4 }}" class="py-10 text-center text-gray-500">Belum ada yang ditunjuk</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($bolehUbah)
    <div x-show="tambah" style="display:none" class="fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50 pd" x-cloak>
        <div class="bg-white rounded-lg p-6 w-full max-w-md pd-box">
            <h3 class="text-lg font-semibold mb-4">Tunjuk {{ $judul }}</h3>
            <form method="POST" action="{{ route('supplies-bu.pengelola.store', $jenis) }}">
                @csrf
                <div class="mb-4">
                    <label for="nama" class="block text-sm font-medium text-gray-600 mb-1">Nama</label>
                    <input type="text" id="nama" list="daftar-calon" x-model="nama" autocomplete="off" required placeholder="Ketik nama atau email" class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
                    <datalist id="daftar-calon"><template x-for="c in calon" :key="c.id"><option :value="c.teks"></option></template></datalist>
                    <input type="hidden" name="id_user" :value="calon.find(c => c.teks === nama)?.id ?? ''">
                    <p class="text-xs text-red-600 mt-1" x-show="nama && !calon.some(c => c.teks === nama)">Pilih nama dari daftar yang muncul.</p>
                </div>
                <div class="mb-4" x-data="{ cari: '' }">
                    <label for="cari" class="block text-sm font-medium text-gray-600 mb-1">{{ $admin ? 'Area (boleh lebih dari satu)' : 'Bisnis Unit' }}</label>
                    @if($sasaran->count() > 8)
                    <input type="text" id="cari" x-model="cari" placeholder="Cari area" class="w-full border rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 mb-2">
                    @endif
                    <div class="border rounded-lg max-h-64 overflow-y-auto divide-y">
                        @foreach($sasaran as $id => $teks)
                        <label class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-gray-50" x-show="{{ Js::from(mb_strtolower($teks)) }}.includes(cari.toLowerCase())">
                            <input type="checkbox" name="sasaran[]" value="{{ $id }}" class="rounded border-gray-300"> {{ $teks }}
                        </label>
                        @endforeach
                    </div>
                </div>
                <div class="flex justify-end gap-2 mt-4">
                    <button data-pd-close type="button" @click="tambah = false" class="px-4 py-2 bg-gray-200 rounded-lg">Batal</button>
                    <button type="submit" :disabled="!calon.some(c => c.teks === nama)" class="px-4 py-2 bg-blue-600 text-white rounded-lg disabled:opacity-50">Simpan</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection
