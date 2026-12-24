@extends('layouts.app_memos')
@section('title', 'Template Memo')
@section('content')
<div class="w-full px-2 md:px-4" x-data="templateAdmin()">
    <div class="mb-6">
        <h2 class="text-2xl font-bold">Template Memo</h2>
        <p class="text-sm text-gray-500">Upload draf memo (.docx) untuk dijadikan template, lalu tentukan diberikan ke siapa. Hanya superadmin yang bisa membuat dan membagikan template.</p>
    </div>

    @if(session('success'))
        <div class="mb-4 bg-green-50 text-green-700 text-sm px-4 py-2 rounded-lg">{{ session('success') }}</div>
    @endif

    {{-- Langkah 1: upload --}}
    <div class="bg-white rounded-xl shadow-sm p-4 mb-4">
        <h3 class="font-semibold mb-2">1. Upload draf (.docx)</h3>
        <div class="flex flex-wrap gap-2 items-center">
            <input type="file" accept=".docx" x-ref="file" class="text-sm">
            <button type="button" @click="parse()" :disabled="loading" class="bg-blue-600 disabled:bg-gray-300 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm" x-text="loading ? 'Membaca...' : 'Baca Draf'"></button>
        </div>
        <p class="text-xs text-gray-400 mt-2">Sistem membaca Kepada, Dari, Perihal, paragraf pembuka, tabel rincian, rekening, dan tanda tangan. Nomor &amp; tanggal tidak diambil. Hasilnya bisa Anda koreksi sebelum disimpan.</p>
        <p x-show="error" x-text="error" class="text-sm text-red-600 mt-2"></p>
    </div>

    {{-- Langkah 2: pratinjau & koreksi --}}
    <div x-show="draft" x-cloak class="bg-white rounded-xl shadow-sm p-4 mb-4">
        <h3 class="font-semibold mb-2">2. Periksa hasil baca &amp; simpan</h3>
        <template x-if="draft">
            <div>
                <template x-for="w in draft.warnings" :key="w"><p class="text-xs text-amber-600 mb-1" x-text="'⚠️ ' + w"></p></template>
                <div class="grid md:grid-cols-2 gap-3 mt-2 text-sm">
                    <div class="md:col-span-2"><label class="text-xs text-gray-600">Nama template</label><input x-model="draft.name" maxlength="255" class="w-full border rounded p-2"></div>
                    <div><label class="text-xs text-gray-600">Kepada</label><input x-model="draft.kepada" class="w-full border rounded p-2"></div>
                    <div><label class="text-xs text-gray-600">Dari</label><input x-model="draft.dari" class="w-full border rounded p-2"></div>
                    <div class="md:col-span-2"><label class="text-xs text-gray-600">Perihal</label><input x-model="draft.perihal" class="w-full border rounded p-2"></div>
                    <div class="md:col-span-2"><label class="text-xs text-gray-600">Paragraf pembuka</label><textarea x-model="draft.paragraf_pembuka" rows="2" class="w-full border rounded p-2"></textarea></div>
                    <div class="md:col-span-2"><label class="text-xs text-gray-600">Instruksi / penutup sebelum rekening</label><textarea x-model="draft.instruksi" rows="2" class="w-full border rounded p-2"></textarea></div>
                    <div class="md:col-span-2 flex items-center gap-2"><input type="checkbox" x-model="draft.sertakan_rekening"> <span>Sertakan rekening tujuan</span></div>
                    <template x-if="draft.sertakan_rekening">
                        <div class="md:col-span-2 grid grid-cols-3 gap-2">
                            <div><label class="text-xs text-gray-600">Bank</label><input x-model="draft.bank" class="w-full border rounded p-2"></div>
                            <div><label class="text-xs text-gray-600">Atas nama</label><input x-model="draft.atas_nama" class="w-full border rounded p-2"></div>
                            <div><label class="text-xs text-gray-600">No. rekening</label><input x-model="draft.no_rek" class="w-full border rounded p-2"></div>
                        </div>
                    </template>
                    <div class="md:col-span-2"><label class="text-xs text-gray-600">Penutup sesudah rekening</label><textarea x-model="draft.penutup" rows="2" class="w-full border rounded p-2"></textarea></div>
                </div>

                <label class="flex items-center gap-2 text-sm mt-3"><input type="checkbox" x-model="draft.show_items"> <span>Pakai tabel rincian (No / Keterangan / Tagihan)</span></label>
                <p x-show="draft.show_items" class="text-xs text-gray-600 mt-1 mb-1">Rincian terbaca: <strong x-text="draft.items.length"></strong> baris
                    <span x-show="draft.dynamic_columns_definition.length"> · kolom: <span x-text="[draft.keterangan_label].concat(draft.dynamic_columns_definition).join(', ')"></span></span>
                </p>

                <p class="text-xs text-gray-600 mt-3 mb-1">Tanda tangan terbaca</p>
                <div class="space-y-2">
                    <template x-for="(sg, i) in draft.signers" :key="i">
                        <div class="grid grid-cols-12 gap-2 items-center">
                            <input x-model="sg.label" placeholder="Label" class="col-span-3 border rounded p-1 text-sm">
                            <input x-model="sg.nama" placeholder="Nama" class="col-span-4 border rounded p-1 text-sm">
                            <input x-model="sg.jabatan" placeholder="Jabatan" class="col-span-4 border rounded p-1 text-sm">
                            <button type="button" @click="draft.signers.splice(i,1)" class="col-span-1 text-red-500">✕</button>
                        </div>
                    </template>
                    <button type="button" @click="draft.signers.push({label:'',nama:'',jabatan:''})" class="text-xs text-blue-700 hover:underline">+ Tambah penandatangan</button>
                </div>

                {{-- Diberikan ke siapa --}}
                <div class="mt-4 border-t pt-3">
                    <p class="text-sm font-medium mb-2">Diberikan ke siapa?</p>
                    <label class="flex items-center gap-2 text-sm mb-2"><input type="checkbox" x-model="draft.is_global"> Semua user e-Memo</label>
                    <div class="mb-2">
                        <p class="text-xs text-gray-600 mb-1">Tim:</p>
                        <div class="flex flex-wrap gap-3">
                            @foreach($teams as $t)
                                <label class="text-sm flex items-center gap-1"><input type="checkbox" value="{{ $t->id }}" x-model.number="draft.team_ids"> {{ $t->team_name }}</label>
                            @endforeach
                            @if($teams->isEmpty())<span class="text-xs text-gray-400">Belum ada tim.</span>@endif
                        </div>
                    </div>
                    @include('Memos.Settings._user-picker', ['model' => 'draft'])
                </div>

                <div class="flex gap-2 mt-4">
                    <button type="button" @click="save()" :disabled="saving" class="bg-green-600 hover:bg-green-700 disabled:bg-gray-300 text-white px-4 py-2 rounded-lg text-sm" x-text="saving ? 'Menyimpan...' : 'Simpan sebagai Template'"></button>
                    <button type="button" @click="draft = null" class="text-sm text-gray-500 hover:underline">Batal</button>
                </div>
            </div>
        </template>
    </div>

    {{-- Daftar template --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b text-sm font-semibold">Template tersimpan <span class="text-xs text-gray-400 font-normal">({{ $templates->count() }}/{{ $maxTotal }})</span></div>
        <div class="divide-y">
            @forelse($templates as $t)
                <div class="p-4" x-data="{ open: false }">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="text-sm font-medium">{{ $t->name }}</p>
                            <p class="text-xs text-gray-500">{{ $t->perihal }}</p>
                            <p class="text-xs text-gray-400 mt-1">
                                @if($t->is_global) <span class="bg-green-100 text-green-700 px-2 py-0.5 rounded-full">Semua user</span> @endif
                                @foreach($t->assignments as $a)
                                    <span class="bg-blue-50 text-blue-700 px-2 py-0.5 rounded-full">{{ $a->team_id ? 'Tim: ' . optional($a->team)->team_name : 'User: ' . optional($a->user)->name }}</span>
                                @endforeach
                                @if(!$t->is_global && $t->assignments->isEmpty() && !$t->team_id) <span class="text-amber-600">Belum diberikan ke siapa pun</span> @endif
                                @if($t->team_id) <span class="text-gray-500">Template lama tim: {{ optional($t->team)->team_name }}</span> @endif
                                @if($t->source_file) · dari {{ $t->source_file }} @endif
                            </p>
                        </div>
                        <div class="flex gap-3 text-xs shrink-0">
                            <button type="button" @click="open = !open" class="text-blue-600 hover:underline">Atur pembagian</button>
                            <form method="POST" action="{{ route('memo-templates.destroy', $t) }}" onsubmit="return confirm('Hapus template ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-500 hover:underline">Hapus</button>
                            </form>
                        </div>
                    </div>

                    <form x-show="open" x-cloak method="POST" action="{{ route('memo-templates.assign', $t) }}" class="mt-3 bg-gray-50 rounded-lg p-3"
                          x-data="assignRow(@js($t->is_global), @js($t->assignments->pluck('team_id')->filter()->values()), @js($t->assignments->filter(fn($a) => $a->user_id)->map(fn($a) => ['id' => $a->user_id, 'name' => optional($a->user)->name])->values()))">
                        @csrf
                        <label class="flex items-center gap-2 text-sm mb-2"><input type="checkbox" name="is_global" value="1" x-model="is_global"> Semua user e-Memo</label>
                        <div class="flex flex-wrap gap-3 mb-2">
                            @foreach($teams as $tm)
                                <label class="text-sm flex items-center gap-1"><input type="checkbox" name="team_ids[]" value="{{ $tm->id }}" x-model.number="team_ids"> {{ $tm->team_name }}</label>
                            @endforeach
                        </div>
                        @include('Memos.Settings._user-picker', ['model' => 'self', 'formPost' => true])
                        <button class="mt-3 bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg text-xs">Simpan pembagian</button>
                    </form>
                </div>
            @empty
                <p class="p-4 text-sm text-gray-400 italic">Belum ada template. Upload draf .docx di atas.</p>
            @endforelse
        </div>
    </div>
</div>

<script>
const csrf = '{{ csrf_token() }}';

function userSearch() {
    return {
        q: '', results: [], timer: null,
        search() {
            clearTimeout(this.timer);
            if (this.q.trim().length < 2) { this.results = []; return; }
            this.timer = setTimeout(async () => {
                const r = await fetch('{{ route("memo-settings.users") }}?q=' + encodeURIComponent(this.q), { headers: { 'Accept': 'application/json' } });
                this.results = r.ok ? await r.json() : [];
            }, 250);
        },
    };
}

function assignRow(isGlobal, teamIds, users) {
    return { is_global: !!isGlobal, team_ids: teamIds.map(Number), users: users, ...userSearch() ,
        pick(u) { if (!this.users.find(x => x.id === u.id)) this.users.push({ id: u.id, name: u.name }); this.q = ''; this.results = []; },
        unpick(i) { this.users.splice(i, 1); } };
}

function templateAdmin() {
    return {
        loading: false, saving: false, error: '', draft: null,
        ...userSearch(),
        get users() { return this.draft ? this.draft.users : []; },
        pick(u) { if (!this.draft.users.find(x => x.id === u.id)) this.draft.users.push({ id: u.id, name: u.name }); this.q = ''; this.results = []; },
        unpick(i) { this.draft.users.splice(i, 1); },
        async parse() {
            this.error = '';
            const f = this.$refs.file.files[0];
            if (!f) { this.error = 'Pilih file .docx dulu.'; return; }
            this.loading = true;
            try {
                const fd = new FormData(); fd.append('file', f);
                const r = await fetch('{{ route("memo-templates.parse") }}', { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
                const d = await r.json();
                if (!r.ok || !d.success) { this.error = d.message || (d.errors ? Object.values(d.errors)[0][0] : 'Gagal membaca file.'); return; }
                this.draft = { ...d.parsed, is_global: false, team_ids: [], users: [] };
            } catch (e) { this.error = 'Gagal membaca file.'; }
            finally { this.loading = false; }
        },
        async save() {
            if (!this.draft.name.trim()) { alert('Nama template wajib diisi.'); return; }
            this.saving = true;
            try {
                const d = this.draft, fd = new FormData();
                ['name','kepada','dari','perihal','paragraf_pembuka','instruksi','penutup','bank','atas_nama','no_rek','keterangan_label','source_file']
                    .forEach(k => fd.append(k, d[k] || ''));
                fd.append('sertakan_rekening', d.sertakan_rekening ? '1' : '0');
                fd.append('dynamic_columns', JSON.stringify(d.dynamic_columns_definition || []));
                fd.append('items', JSON.stringify(d.items || []));
                fd.append('show_items', d.show_items ? '1' : '0');
                fd.append('signers', JSON.stringify(d.signers || []));
                fd.append('is_global', d.is_global ? '1' : '0');
                fd.append('assign', '1');
                d.team_ids.forEach(id => fd.append('team_ids[]', id));
                d.users.forEach(u => fd.append('user_ids[]', u.id));
                const r = await fetch('{{ route("memo-templates.store") }}', { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
                const res = await r.json();
                if (!r.ok || !res.success) { alert(res.message || 'Gagal menyimpan template.'); return; }
                location.reload();
            } finally { this.saving = false; }
        },
    };
}
</script>
@endsection
