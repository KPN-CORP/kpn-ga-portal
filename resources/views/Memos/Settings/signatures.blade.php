@extends('layouts.app_memos')
@section('title', 'Tanda Tangan Saya')
@section('content')
<div class="w-full px-2 md:px-4" x-data="signatureSettings(@js($presets), {{ $maxSigners }})">
    <div class="mb-6">
        <h2 class="text-2xl font-bold">Tanda Tangan Saya</h2>
        <p class="text-sm text-gray-500">Buat set tanda tangan sendiri (mis. <em>Dibuat / Diketahui / Disetujui</em>), lalu pilih saat membuat memo. Set bertanda "utama" otomatis terpilih di memo baru.</p>
    </div>

    @if(session('success'))
        <div class="mb-4 bg-green-50 text-green-700 text-sm px-4 py-2 rounded-lg">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 bg-red-50 text-red-700 text-sm px-4 py-2 rounded-lg">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 bg-red-50 text-red-700 text-sm px-4 py-2 rounded-lg">{{ $errors->first() }}</div>
    @endif

    <div class="grid md:grid-cols-2 gap-4">
        {{-- Form buat / ubah --}}
        <div class="bg-white rounded-xl shadow-sm p-4">
            <h3 class="font-semibold mb-3" x-text="editId ? 'Ubah Set Tanda Tangan' : 'Buat Set Tanda Tangan Baru'"></h3>
            <form method="POST" :action="editId ? '{{ url('memo-settings/signatures') }}/' + editId : '{{ route('memo-settings.signatures.store') }}'">
                @csrf
                <template x-if="editId"><input type="hidden" name="_method" value="PUT"></template>

                <label class="text-xs text-gray-600">Nama set</label>
                <input name="name" x-model="name" required maxlength="120" placeholder="mis. Pengajuan CA (3 tanda tangan)" class="w-full border rounded-lg p-2 text-sm mb-3">

                <div class="space-y-2">
                    <template x-for="(sg, i) in signers" :key="i">
                        <div class="grid grid-cols-12 gap-2 items-center">
                            <input :name="'signers[' + i + '][label]'" x-model="sg.label" placeholder="Label" maxlength="60" class="col-span-12 sm:col-span-3 border rounded p-1 text-sm">
                            <input :name="'signers[' + i + '][nama]'" x-model="sg.nama" :required="i === 0" placeholder="Nama" maxlength="150" class="col-span-12 sm:col-span-4 border rounded p-1 text-sm">
                            <input :name="'signers[' + i + '][jabatan]'" x-model="sg.jabatan" placeholder="Jabatan" maxlength="150" class="col-span-10 sm:col-span-4 border rounded p-1 text-sm">
                            <button type="button" @click="remove(i)" x-show="signers.length > 1" class="col-span-2 sm:col-span-1 text-red-500 hover:text-red-700" title="Hapus">✕</button>
                        </div>
                    </template>
                </div>
                <button type="button" @click="add()" x-show="signers.length < maxSigners" class="mt-2 text-xs text-blue-700 hover:underline">+ Tambah penandatangan</button>

                <label class="flex items-center gap-2 text-sm mt-3">
                    <input type="checkbox" name="is_default" value="1" x-model="isDefault"> Jadikan set utama
                </label>

                <div class="flex gap-2 mt-4">
                    <button class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm" x-text="editId ? 'Simpan Perubahan' : 'Buat Set'"></button>
                    <button type="button" x-show="editId" @click="reset()" class="text-sm text-gray-500 hover:underline">Batal</button>
                </div>
            </form>
        </div>

        {{-- Daftar milik saya --}}
        <div class="bg-white rounded-xl shadow-sm p-4">
            <h3 class="font-semibold mb-3">Set Saya <span class="text-xs text-gray-400 font-normal">({{ $presets->count() }}/{{ $max }})</span></h3>
            <div class="divide-y">
                @forelse($presets as $p)
                    <div class="py-3">
                        <div class="flex justify-between items-start gap-2">
                            <div>
                                <p class="text-sm font-medium">{{ $p->name }}
                                    @if($p->is_default)<span class="ml-1 text-[10px] bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full">utama</span>@endif
                                </p>
                                <p class="text-xs text-gray-500 mt-1">
                                    @foreach($p->signers as $sg)
                                        <span class="inline-block mr-2">{{ $sg['label'] ? $sg['label'] . ': ' : '' }}<strong>{{ $sg['nama'] }}</strong>{{ $sg['jabatan'] ? ' (' . $sg['jabatan'] . ')' : '' }}</span>
                                    @endforeach
                                </p>
                            </div>
                            <div class="flex gap-3 shrink-0 text-xs">
                                <button type="button" @click="edit({{ $p->id }})" class="text-blue-600 hover:underline">Ubah</button>
                                <form method="POST" action="{{ route('memo-settings.signatures.destroy', $p) }}" onsubmit="return confirm('Hapus set tanda tangan ini? Memo yang sudah dibuat tidak terpengaruh.')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-500 hover:underline">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-400 italic">Belum ada set tanda tangan. Buat yang pertama di sebelah kiri.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script>
function signatureSettings(presets, maxSigners) {
    const blank = () => [{ label: 'Dibuat', nama: '', jabatan: '' }];
    return {
        presets, maxSigners,
        editId: null, name: '', isDefault: false, signers: blank(),
        add() { if (this.signers.length < this.maxSigners) this.signers.push({ label: '', nama: '', jabatan: '' }); },
        remove(i) { this.signers.splice(i, 1); },
        edit(id) {
            const p = this.presets.find(x => x.id === id);
            if (!p) return;
            this.editId = id; this.name = p.name; this.isDefault = !!p.is_default;
            this.signers = (p.signers || []).map(s => ({ label: s.label || '', nama: s.nama || '', jabatan: s.jabatan || '' }));
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        reset() { this.editId = null; this.name = ''; this.isDefault = false; this.signers = blank(); },
    };
}
</script>
@endsection
