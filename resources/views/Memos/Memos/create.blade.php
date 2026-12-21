@extends('layouts.app_memos')
@section('title', isset($memo) ? ($memo->status === 'submitted' ? 'Revisi Memo' : 'Edit Draft Memo') : 'Buat Memo Baru')
@section('content')
<div x-data="memoCreator()" x-init="init()" class="w-full px-2 md:px-4">
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <!-- Panel Form -->
        <div class="memo-form space-y-4 min-w-0">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-800">{{ isset($memo) ? ($memo->status === 'submitted' ? 'Revisi Memo ' . $memo->memo_number : 'Edit Draft Memo') : 'Buat Memo Baru' }}</h2>
                <a href="{{ route('memos.index') }}" class="text-sm text-gray-500 hover:text-gray-700"><i class="fas fa-arrow-left"></i> Kembali ke daftar</a>
            </div>

            <!-- 1. Template -->
            <section class="memo-card" x-data="{ tools: false }">
                <header class="memo-card-head">
                    <span class="memo-step">1</span>
                    <div class="flex-1">
                        <h3>Mulai dari template <span class="memo-opt">opsional</span></h3>
                        <p>Pilih template supaya isian terisi otomatis, lalu ubah seperlunya.</p>
                    </div>
                    <span class="text-xs text-gray-400" x-text="templates.length + ' template'"></span>
                </header>
                <div class="memo-card-body">
                    <div class="flex gap-2">
                        <select x-model="selectedTemplateId" class="inp flex-1 bg-white">
                            <option value="">Tanpa template (isi sendiri)</option>
                            <template x-for="t in templates" :key="t.id">
                                <option :value="t.id" x-text="(t.team ? (t.name + ' — ' + t.team.team_name) : t.name) + (t.is_personal ? ' (pribadi)' : '')"></option>
                            </template>
                        </select>
                        <button type="button" @click="loadTemplate" :disabled="!selectedTemplateId" class="btn-primary disabled:opacity-40">Pakai</button>
                    </div>
                    <p class="text-xs text-amber-600 mt-2" x-show="selectedTemplateId" x-cloak>Menekan “Pakai” akan mengganti isian di bawah dengan isi template.</p>
                    @php $memoSuper = auth()->user()->isMemoSuperadmin(); @endphp
                    <button type="button" @click="tools = !tools" class="mt-3 text-xs text-gray-500 hover:text-gray-700">
                        <i class="fas" :class="tools ? 'fa-chevron-down' : 'fa-chevron-right'"></i> {{ $memoSuper ? 'Kelola template (superadmin)' : 'Kelola template saya' }}
                    </button>
                    <div x-show="tools" x-cloak class="mt-2">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="saveAsTemplate" class="btn-ghost">Simpan sebagai template baru</button>
                            <button type="button" @click="updateTemplate" x-show="selectedTemplate && selectedTemplate.can_edit" class="btn-ghost">Timpa template terpilih</button>
                            <button type="button" @click="deleteTemplate" x-show="selectedTemplate && selectedTemplate.can_edit" class="btn-ghost text-red-600">Hapus template</button>
                            @if($memoSuper)
                            <a href="{{ route('memo-settings.templates') }}" class="btn-ghost">Upload .docx / atur pembagian</a>
                            @endif
                        </div>
                        @unless($memoSuper)
                        <p class="text-xs text-gray-500 mt-2">
                            Template pribadi hanya terlihat oleh Anda (<span x-text="personalCount"></span>/<span x-text="personalMax"></span>).
                            <span x-show="selectedTemplate && !selectedTemplate.can_edit">Template terpilih dibagikan superadmin, jadi tidak bisa diubah. Simpan sebagai template baru untuk membuat versi Anda sendiri.</span>
                        </p>
                        @endunless
                    </div>
                </div>
            </section>

            <!-- 2. Data memo -->
            <section class="memo-card">
                <header class="memo-card-head">
                    <span class="memo-step">2</span>
                    <div><h3>Data memo</h3><p>Siapa yang dituju dan tentang apa.</p></div>
                </header>
                <div class="memo-card-body space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div><label class="lbl">Kepada</label><input type="text" x-model="form.kepada" class="inp"></div>
                        <div><label class="lbl">Dari</label><input type="text" x-model="form.dari" class="inp"></div>
                    </div>
                    <div><label class="lbl">Perihal</label><input type="text" x-model="form.perihal" class="inp"></div>
                </div>
            </section>

            <!-- 3. Isi memo -->
            <section class="memo-card">
                <header class="memo-card-head">
                    <span class="memo-step">3</span>
                    <div><h3>Isi memo</h3><p>Kalimat pembuka, rincian pembayaran, dan penutup.</p></div>
                </header>
                <div class="memo-card-body space-y-5">
                    <div>
                        <label class="lbl">Kalimat pembuka <span class="memo-opt">opsional</span></label>
                        <textarea x-model="form.paragraf_pembuka" rows="3" class="inp" :placeholder="defaultParagrafPembuka()"></textarea>
                        <p class="hint">Kosongkan untuk memakai kalimat baku. Tekan Enter untuk baris baru.</p>
                    </div>

                    <div>
                        <label class="lbl">Rincian pembayaran</label>
                        <!-- Rincian Dinamis -->
            <div>
                <div class="flex justify-between items-center mb-2">
                    <span class="text-sm font-medium text-gray-700">Tabel rincian</span>
                    <button type="button" x-show="form.show_items" @click="addColumn" class="text-xs bg-gray-100 hover:bg-gray-200 px-3 py-1 rounded transition">➕ Tambah Kolom</button>
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-700 mb-2">
                    <input type="checkbox" x-model="form.show_items" @change="generatePreview()" class="rounded">
                    Pakai tabel rincian <span class="text-gray-400">(No / Keterangan / Tagihan)</span>
                </label>
                <p x-show="!form.show_items" x-cloak class="text-xs text-gray-500 bg-gray-50 border rounded-lg p-2">Memo ini tampil tanpa tabel. Tulis kebutuhan dana di kolom “Kalimat pembuka” di atas.</p>
                <div x-show="form.show_items">
                <div class="overflow-x-auto border rounded-lg">
                    <table class="min-w-full text-sm table-fixed">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="p-2 w-10">No</th>
                                <th class="p-2">
                                    <input type="text" x-model="keteranganLabel" class="w-full text-center border-none bg-transparent focus:ring-0 font-medium" placeholder="Keterangan">
                                </th>
                                <template x-for="(col, idx) in dynamicCols" :key="idx">
                                    <th class="p-2">
                                        <input type="text" x-model="col.name" class="w-full text-center border-none bg-transparent focus:ring-0" placeholder="Kolom">
                                        <button @click="removeColumn(idx)" class="text-red-500 ml-1 hover:text-red-700">✖</button>
                                        <label class="flex items-center justify-center gap-1 text-[10px] text-gray-400 mt-1 cursor-pointer font-normal" title="Ikutkan nilai kolom ini ke dalam Tagihan (Rp) — bisa dicentang di beberapa kolom sekaligus, nilainya akan dijumlah jadi Tagihan tiap baris.">
                                            <input type="checkbox" class="scale-75" :checked="tagihanSourceIndices.includes(idx)" @change="toggleTagihanSource(idx)">
                                            + Tagihan
                                        </label>
                                    </th>
                                </template>
                                <th class="p-2 w-36 text-right">
                                    Tagihan (Rp)
                                    <span x-show="tagihanSourceIndices.length > 0" class="block text-[10px] font-normal text-gray-400" x-text="'(otomatis: ' + tagihanSourceIndices.map(i => dynamicCols[i] ? dynamicCols[i].name : '').join(' + ') + ')'"></span>
                                </th>
                                <th class="p-2 w-8"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(row, idx) in rows" :key="idx">
                                <tr>
                                    <td class="p-2 text-center text-gray-500" x-text="idx + 1"></td>
                                    <td class="p-2"><textarea x-model="row.keterangan" rows="1" @input="$el.style.height='auto'; $el.style.height=$el.scrollHeight+'px'" x-init="$nextTick(() => { $el.style.height='auto'; $el.style.height=$el.scrollHeight+'px' })" class="w-full p-1 border rounded resize-none overflow-hidden align-top" :placeholder="keteranganLabel"></textarea></td>
                                    <template x-for="(col, cidx) in dynamicCols" :key="cidx">
                                        <td class="p-2"><textarea x-model="row.dynamic[cidx]" rows="1" @input="onDynamicInput(row, cidx); $el.style.height='auto'; $el.style.height=$el.scrollHeight+'px'" x-init="$nextTick(() => { $el.style.height='auto'; $el.style.height=$el.scrollHeight+'px' })" class="w-full p-1 border rounded resize-none overflow-hidden align-top" :placeholder="col.name"></textarea></td>
                                    </template>
                                    <td class="p-2">
                                        <input type="text" inputmode="decimal" x-model="row.tagihanDisplay"
                                               @input="onTagihanInput(row, $event)"
                                               @blur="row.tagihanDisplay = formatRupiah(row.tagihan)"
                                               :readonly="tagihanSourceIndices.length > 0"
                                               :class="tagihanSourceIndices.length > 0 ? 'bg-gray-100 text-gray-500' : ''"
                                               class="w-full p-1 border rounded text-right" placeholder="0">
                                    </td>
                                    <td class="p-2 text-center"><button @click="removeRow(idx)" class="text-red-500 hover:text-red-700">✖</button></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <button @click="addRow" class="mt-2 text-sm bg-gray-100 hover:bg-gray-200 px-3 py-1 rounded w-full transition">+ Tambah Baris</button>
                <div class="text-right font-bold mt-2" x-text="'Total: Rp ' + formatRupiah(total)"></div>
                </div>
            </div>
                    </div>

                    <div>
                        <label class="lbl">Kalimat penutup / instruksi</label>
                        <textarea x-model="form.instruksi" rows="3" class="inp"></textarea>
                        <p class="hint">Contoh: “Demikian atas perhatiannya, kami ucapkan terima kasih.”</p>
                    </div>
                </div>
            </section>

            <!-- 4. Rekening -->
            <section class="memo-card">
                <header class="memo-card-head">
                    <span class="memo-step">4</span>
                    <div class="flex-1"><h3>Rekening tujuan</h3><p>Tampil di memo bila diaktifkan.</p></div>
                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" x-model="form.sertakan_rekening" class="rounded"> Sertakan
                    </label>
                </header>
                <div class="memo-card-body" x-show="form.sertakan_rekening" x-cloak>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div><label class="lbl">Bank</label><input x-model="form.bank" class="inp"></div>
                        <div><label class="lbl">Atas nama</label><input x-model="form.atas_nama" class="inp"></div>
                        <div><label class="lbl">No. rekening</label><input x-model="form.no_rek" class="inp"></div>
                    </div>
                </div>
            </section>

            <!-- 5. Tanda tangan -->
            <section class="memo-card">
                <header class="memo-card-head">
                    <span class="memo-step">5</span>
                    <div class="flex-1"><h3>Tanda tangan</h3><p>Otomatis memakai Admin Tim. Ubah hanya bila perlu.</p></div>
                    <a href="{{ route('memo-settings.signatures') }}" target="_blank" class="text-xs text-blue-700 hover:underline">Kelola set tanda tangan</a>
                </header>
                <div class="memo-card-body space-y-3">
                    <div class="flex flex-wrap gap-2">
                        <select x-model="signerPresetId" @change="applyPreset()" class="inp flex-1 min-w-[200px] bg-white">
                            <option value="">Pilih set tanda tangan saya…</option>
                            <template x-for="p in signaturePresets" :key="p.id">
                                <option :value="p.id" x-text="p.name + (p.is_default ? ' (utama)' : '')"></option>
                            </template>
                        </select>
                        <button type="button" @click="useAutoSigner()" class="btn-ghost">Kembali ke Admin Tim</button>
                    </div>

                    <!-- Mode otomatis -->
                    <div x-show="signers.length === 0" class="rounded-lg bg-blue-50 border border-blue-100 px-3 py-2 text-sm">
                        <div class="text-xs text-blue-700 mb-0.5">Admin Tim (otomatis)</div>
                        <div class="font-medium text-gray-800" x-text="signer.penandatangan || '-'"></div>
                        <div class="text-gray-600" x-text="signer.jabatan || '-'"></div>
                    </div>
                    @if(empty($signer['jabatan']))
                        <p x-show="signers.length === 0" class="text-xs text-amber-600">Jabatan admin belum diatur. Hubungi superadmin untuk melengkapinya di menu Tim, atau pilih set tanda tangan sendiri.</p>
                    @endif

                    <!-- Mode multi tanda tangan -->
                    <div x-show="signers.length > 0" class="space-y-2">
                        <div class="hidden sm:grid grid-cols-12 gap-2 text-xs text-gray-500 px-0.5">
                            <span class="col-span-3">Label</span><span class="col-span-4">Nama</span><span class="col-span-4">Jabatan</span>
                        </div>
                        <template x-for="(sg, i) in signers" :key="i">
                            <div class="grid grid-cols-12 gap-2 items-center">
                                <input x-model="sg.label" @input="generatePreview()" placeholder="Dibuat" maxlength="60" class="inp col-span-12 sm:col-span-3">
                                <input x-model="sg.nama" @input="generatePreview()" placeholder="Nama" maxlength="150" class="inp col-span-12 sm:col-span-4">
                                <input x-model="sg.jabatan" @input="generatePreview()" placeholder="Jabatan" maxlength="150" class="inp col-span-10 sm:col-span-4">
                                <button type="button" @click="removeSigner(i)" class="col-span-2 sm:col-span-1 text-red-500 hover:text-red-700" title="Hapus">✕</button>
                            </div>
                        </template>
                    </div>
                    <button type="button" @click="addSigner()" x-show="signers.length < {{ \App\Models\Memos\MemoSignaturePreset::MAX_SIGNERS }}" class="text-xs text-blue-700 hover:underline">+ Tambah penandatangan</button>
                    <p class="hint">Dengan lebih dari satu penandatangan, tanda tangan tampil berkolom (Dibuat / Diketahui / Disetujui).</p>
                </div>
            </section>

            <!-- 6. Tampilan & lampiran -->
            <section class="memo-card">
                <header class="memo-card-head">
                    <span class="memo-step">6</span>
                    <div><h3>Tampilan &amp; lampiran</h3><p>Pengaturan akhir sebelum disimpan.</p></div>
                </header>
                <div class="memo-card-body space-y-3">
                    <label class="flex items-center gap-2 text-sm text-gray-700" x-show="form.show_items">
                        <input type="checkbox" x-model="form.show_total" class="rounded"> Tampilkan baris TOTAL di tabel rincian
                    </label>
                    <label class="flex flex-wrap items-center gap-x-2 text-sm text-gray-700">
                        <input type="checkbox" x-model="form.show_letterhead" class="rounded"> Tampilkan letterhead tim di kop memo
                        @if($teamLetterhead)
                            <span class="text-xs text-gray-400">(“{{ $teamLetterhead }}”)</span>
                        @else
                            <span class="text-xs text-amber-500">(Anda belum terdaftar di tim, jadi tidak ada letterhead)</span>
                        @endif
                    </label>

                    @if(config('memo.reminder'))
                    <div class="pt-2 border-t">
                        <label class="lbl" for="remind_from">Ingatkan saya <span class="memo-opt">opsional</span></label>
                        <div class="flex flex-wrap items-center gap-2 text-sm text-gray-700">
                            <span>dari</span>
                            <input type="date" id="remind_from" x-model="form.remind_from" class="inp" style="width:170px">
                            <span>sampai</span>
                            <input type="date" id="remind_until" x-model="form.remind_until" :min="form.remind_from" class="inp" style="width:170px" aria-label="Ingatkan sampai tanggal">
                        </div>
                        <p class="hint">Selama rentang ini, hanya Anda yang menerima email (tiap hari jam 08:00) dan notifikasi di sidebar. Kosongkan kalau tidak perlu. Berlaku setelah memo disubmit.</p>
                    </div>
                    @endif

                    <div class="pt-2 border-t">
                        <label class="lbl">Lampiran <span class="memo-opt">PDF / gambar</span></label>
                        <input type="file" multiple accept=".pdf,.jpg,.jpeg,.png" @change="handleAttachments" class="w-full text-sm">
                        <div x-show="attachments.length" class="text-xs text-gray-500 mt-1" x-text="attachments.length + ' file baru siap diupload'"></div>

                        @if(isset($memo) && $memo->attachments->count())
                        <ul class="mt-2 space-y-1">
                            @foreach($memo->attachments as $att)
                            <li class="flex justify-between items-center text-xs bg-gray-50 rounded p-2">
                                <a href="{{ route('memos.attachments.download', $att) }}" target="_blank" class="text-blue-600 flex items-center gap-1">
                                    <i class="fa {{ str_contains($att->mime_type,'pdf') ? 'fa-file-pdf' : 'fa-file-image' }}"></i>
                                    {{ $att->original_name }}
                                </a>
                                <form action="{{ route('memos.attachments.destroy', $att) }}" method="POST" onsubmit="return confirm('Hapus lampiran ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                    </div>
                </div>
            </section>

            <!-- Tombol aksi (menempel di bawah layar) -->
            <div class="sticky bottom-0 z-10 -mx-1 px-1 pb-2 pt-3 bg-gradient-to-t from-gray-50 via-gray-50 to-transparent">
                <div class="bg-white border rounded-xl shadow-md p-3">
                    @if(isset($memo) && $memo->status === 'submitted')
                        <button @click="saveMemo('submitted')" class="btn-primary w-full py-2.5">Simpan revisi</button>
                        <p class="text-xs text-gray-400 text-center mt-2">Nomor &amp; status tetap ({{ $memo->memo_number }}). Versi sebelumnya masuk Riwayat Revisi.</p>
                    @else
                        <div class="flex gap-3">
                            <button @click="saveMemo('draft')" class="flex-1 bg-gray-100 text-gray-800 py-2.5 rounded-lg hover:bg-gray-200 transition text-sm font-medium">Simpan draf</button>
                            <button @click="saveMemo('submitted')" class="flex-1 btn-primary py-2.5">Simpan &amp; submit</button>
                        </div>
                        <p class="text-xs text-gray-400 text-center mt-2">Nomor memo dibuat saat submit. Draf dihapus otomatis setelah {{ \App\Models\Memos\Memos::DRAFT_TTL_DAYS }} hari tanpa pembaruan.</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Preview Panel -->
        <div id="printMemoArea" class="bg-white rounded-xl shadow-sm p-5 sticky top-6">
            <div class="flex justify-between items-center border-b pb-2 mb-4">
                <h2 class="text-xl font-bold">📄 Preview Memo</h2>
                <button id="printPreviewBtn" class="bg-gray-800 text-white px-3 py-1 rounded text-sm no-print hover:bg-gray-700 transition">🖨️ Cetak</button>
            </div>
            <div x-html="previewHtml" class="font-serif text-sm preview-content"></div>
        </div>
    </div>

    <!-- Tanda Informasi Mengambang -->
    <div class="fixed bottom-6 right-6 z-50 no-print" x-data="{ infoOpen: false }">
        <button @click="infoOpen = !infoOpen"
                class="w-12 h-12 rounded-full bg-blue-600 text-white shadow-lg flex items-center justify-center hover:bg-blue-700 transition text-lg font-bold"
                title="Info & Cara Pakai">
            <span x-show="!infoOpen">ℹ️</span>
            <span x-show="infoOpen">✖</span>
        </button>

        <div x-show="infoOpen"
             x-transition
             @click.away="infoOpen = false"
             class="absolute bottom-16 right-0 w-80 bg-white rounded-xl shadow-2xl border p-4 text-sm text-gray-700"
             style="display: none;">
            <h3 class="font-bold text-gray-800 mb-2">ℹ️ Info &amp; Cara Pakai</h3>
            <p class="mb-2">
                <strong>Keterangan</strong>: kolom ini diisi dengan nama/deskripsi tiap item rincian
                (misalnya "Sewa Kendaraan" atau "Konsumsi Rapat"). Label kolom ini bisa diganti
                sesuai kebutuhan — cukup klik langsung teks <em>"Keterangan"</em> di header tabel
                lalu ketik nama baru.
            </p>
            <p class="mb-2">
                <strong>Tambah Kolom</strong>: klik tombol "➕ Tambah Kolom" untuk menambah kolom
                data lain di tabel rincian (contoh: Tanggal, Qty, Satuan). Nama kolom baru juga
                bisa diubah dengan mengklik langsung teks di headernya.
            </p>
            <p>
                Klik ikon ✖ pada header untuk menghapus kolom tambahan yang tidak diperlukan.
                Perubahan pada kolom akan langsung terlihat di panel Preview di sebelah kanan.
            </p>
            <p>
                <strong>Tagihan</strong>: ketik langsung dengan format Indonesia (titik ribuan, koma
                desimal). Kalau ada sen/desimal, selalu ketik 2 digit di belakang koma supaya gak
                ambigu — contoh <em>34,30</em> (tiga puluh sen), BUKAN <em>34,3</em> yang menurut
                aturan desimal berarti sama juga dengan 34,30 (bukan 3 sen).
            </p>
        </div>
    </div>
</div>

<style>
    .memo-form .memo-card { background:#fff; border:1px solid #e5e7eb; border-radius:14px; box-shadow:0 1px 2px rgba(0,0,0,.04); }
    .memo-form .memo-card-head { display:flex; align-items:center; gap:12px; padding:14px 18px; border-bottom:1px solid #f1f5f9; }
    .memo-form .memo-card-head h3 { font-size:15px; font-weight:600; color:#1f2937; line-height:1.2; }
    .memo-form .memo-card-head p { font-size:12px; color:#6b7280; margin-top:2px; }
    .memo-form .memo-card-body { padding:16px 18px; }
    .memo-form .memo-step { flex:none; width:26px; height:26px; border-radius:999px; background:#2563eb; color:#fff; font-size:13px; font-weight:600; display:flex; align-items:center; justify-content:center; }
    .memo-form .memo-opt { font-size:11px; font-weight:400; color:#9ca3af; margin-left:4px; }
    .memo-form .lbl { display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:4px; }
    .memo-form .hint { font-size:12px; color:#9ca3af; margin-top:4px; }
    .memo-form .inp { width:100%; border:1px solid #d1d5db; border-radius:8px; padding:8px 10px; font-size:14px; }
    .memo-form .inp:focus { outline:none; border-color:#3b82f6; box-shadow:0 0 0 3px rgba(59,130,246,.15); }
    .memo-form .btn-primary { background:#2563eb; color:#fff; padding:8px 16px; border-radius:8px; font-size:14px; font-weight:500; transition:background .15s; }
    .memo-form .btn-primary:hover { background:#1d4ed8; }
    .memo-form .btn-ghost { background:#fff; border:1px solid #e5e7eb; color:#374151; padding:5px 10px; border-radius:8px; font-size:12px; }
    .memo-form .btn-ghost:hover { background:#f9fafb; }
    /* Border tabel rincian di panel Preview — sebelumnya tabel cuma punya
       border luar (class Tailwind "border"), sel th/td nya polos tanpa
       garis sehingga tampilan berantakan. Disamakan dengan versi cetak. */
    .preview-content table { width: 100%; border-collapse: collapse; margin: 10px 0; }
    .preview-content th, .preview-content td { border: 1px solid #000; padding: 6px; text-align: left; vertical-align: top; }
    .preview-content th { background: #f9fafb; }
    .preview-content .text-right { text-align: right; }
    .preview-content .text-center { text-align: center; }
    .preview-content .font-bold { font-weight: bold; }
    .preview-content .border-l-4 { border-left: 4px solid #2563eb; padding-left: 12px; }
</style>

<script>
@php
    // @json(...) Blade directive memotong argumennya pakai explode(',', ...) untuk parameter
    // opsional (json options/depth). Kalau argumennya array literal dgn >1 key (banyak koma
    // di dalamnya), argumen ke-potong di tengah & hasil compile jadi rusak. Makanya di sini
    // array-nya dihitung dulu ke variabel PHP biasa, baru di-@json()-kan (tanpa koma di dalam).
    $rowsForJs = isset($memo)
        ? $memo->items->map(fn($i) => [
            'keterangan' => $i->nama,
            'dynamic' => array_values($i->dynamic_columns ?? []),
            'tagihan' => (float) $i->tagihan,
            'tagihanDisplay' => number_format((float) $i->tagihan, (float) $i->tagihan == floor((float) $i->tagihan) ? 0 : 2, ',', '.'),
        ])->values()
        : [];

    $dynamicColsForJs = isset($memo)
        ? collect($memo->dynamic_columns_definition ?? [])->map(fn($c) => ['name' => $c])->values()
        : [];
@endphp
function memoCreator() {
    return {
        memoId: {{ isset($memo) ? $memo->id : 'null' }},
        memoNumber: @json(isset($memo) ? $memo->memo_number : null),
        teamLetterhead: @json($teamLetterhead ?? null),
        tagihanSourceColumnsLoaded: @json(isset($memo) ? ($memo->tagihan_source_column ?? []) : []),
        tagihanSourceIndices: [],
        signer: @json($signer),
        signers: @json(isset($memo) ? ($memo->signers ?? []) : []),
        signaturePresets: @json($signaturePresets ?? []),
        signerPresetId: '',
        form: {
            kepada: @json(isset($memo) ? $memo->kepada : ''),
            dari: @json(isset($memo) ? $memo->dari : ''),
            perihal: @json(isset($memo) ? $memo->perihal : ''),
            remind_from: @json($remindRange[0] ?? ''),
            remind_until: @json($remindRange[1] ?? ''),
            instruksi: @json(isset($memo) ? $memo->instruksi : ''),
            bank: @json(isset($memo) ? $memo->bank : ''),
            atas_nama: @json(isset($memo) ? $memo->atas_nama : ''),
            no_rek: @json(isset($memo) ? $memo->no_rek : ''),
            sertakan_rekening: @json(isset($memo) ? (bool) $memo->sertakan_rekening : true),
            paragraf_pembuka: @json(isset($memo) ? $memo->paragraf_pembuka : ''),
            show_total: @json(isset($memo) ? (bool) $memo->show_total : true),
            show_items: @json(isset($memo) ? (bool) ($memo->show_items ?? true) : true),
            show_letterhead: @json(isset($memo) ? (bool) $memo->show_letterhead : true)
        },
        rows: @json($rowsForJs),
        dynamicCols: @json($dynamicColsForJs),
        keteranganLabel: @json(isset($memo) && !empty($memo->keterangan_label) ? $memo->keterangan_label : 'Keterangan'),
        total: 0,
        attachments: [],
        previewHtml: '',
        templates: [],
        selectedTemplateId: '',
        personalCount: 0,
        personalMax: {{ \App\Models\Memos\MemoTemplate::MAX_PER_USER }},
        get selectedTemplate() {
            return this.templates.find(t => t.id == this.selectedTemplateId) || null;
        },
        init() {
            if (this.rows.length === 0) this.addRow();
            if (this.tagihanSourceColumnsLoaded && this.tagihanSourceColumnsLoaded.length) {
                this.tagihanSourceIndices = this.tagihanSourceColumnsLoaded
                    .map(name => this.dynamicCols.findIndex(c => c.name === name))
                    .filter(idx => idx !== -1);
                if (this.tagihanSourceIndices.length) {
                    this.rows.forEach(r => this.syncTagihanFromSource(r));
                }
            }
            this.calculateTotal();
            this.generatePreview();
            // Tanda tangan default = Admin Tim (signers kosong). Set tanda tangan hanya dipakai kalau dipilih manual.
            this.setupPrint();
            this.fetchTemplates();
        },
        async fetchTemplates() {
            try {
                const res = await fetch('{{ route("memo-templates.index") }}');
                const data = await res.json();
                if (data.success) {
                    this.templates = data.templates;
                    this.personalCount = data.personal_count || 0;
                    this.personalMax = data.personal_max || this.personalMax;
                }
            } catch (e) { /* diam saja, dropdown cukup kosong */ }
        },
        loadTemplate() {
            const t = this.templates.find(t => t.id == this.selectedTemplateId);
            if (!t) return;
            this.form.kepada = t.kepada || '';
            this.form.dari = t.dari || '';
            this.form.perihal = t.perihal || '';
            this.form.instruksi = t.instruksi || '';
            this.form.bank = t.bank || '';
            this.form.atas_nama = t.atas_nama || '';
            this.form.no_rek = t.no_rek || '';
            this.form.sertakan_rekening = t.sertakan_rekening !== undefined ? !!t.sertakan_rekening : true;
            this.keteranganLabel = t.keterangan_label || 'Keterangan';
            this.form.show_items = t.show_items !== undefined && t.show_items !== null ? !!t.show_items : true;
            const cols = t.dynamic_columns_definition || [];
            this.dynamicCols = cols.map(name => ({ name }));
            // Muat rincian & nominal apa adanya dari template. User tinggal edit
            // bagian mana saja yang perlu diganti (item, rekening, atau keduanya).
            const items = t.items || [];
            this.rows = items.length
                ? items.map(i => ({
                    keterangan: i.keterangan || '',
                    dynamic: Array.isArray(i.dynamic_columns) ? i.dynamic_columns : Array(cols.length).fill(''),
                    tagihan: parseFloat(i.tagihan) || 0,
                    tagihanDisplay: this.formatRupiah(parseFloat(i.tagihan) || 0)
                }))
                : [{ keterangan: '', dynamic: Array(cols.length).fill(''), tagihan: 0, tagihanDisplay: '' }];
            this.form.paragraf_pembuka = t.paragraf_pembuka || '';
            // Tanda tangan bawaan template (kalau ada) mengisi form; user tetap bisa mengubahnya.
            // Template tanpa tanda tangan tersimpan = Admin Tim; jangan sisakan tanda tangan dari isian sebelumnya.
            this.signers = (Array.isArray(t.signers) && t.signers.length)
                ? t.signers.map(s => ({ label: s.label || '', nama: s.nama || '', jabatan: s.jabatan || '' }))
                : [];
            this.signerPresetId = '';
            // Penanda "+ Tagihan" tidak ikut tersimpan di template; jangan bawa indeks kolom dari isian sebelumnya.
            this.tagihanSourceIndices = [];
            this.calculateTotal();
            this.generatePreview();
        },
        buildSnapshotFormData(name) {
            let fd = new FormData();
            fd.append('name', name);
            fd.append('kepada', this.form.kepada || '');
            fd.append('dari', this.form.dari || '');
            fd.append('perihal', this.form.perihal || '');
            fd.append('instruksi', this.form.instruksi || '');
            fd.append('bank', this.form.bank || '');
            fd.append('atas_nama', this.form.atas_nama || '');
            fd.append('no_rek', this.form.no_rek || '');
            fd.append('sertakan_rekening', this.form.sertakan_rekening ? '1' : '0');
            fd.append('paragraf_pembuka', this.form.paragraf_pembuka || '');
            fd.append('keterangan_label', this.keteranganLabel || '');
            fd.append('signers', JSON.stringify(this.cleanSigners()));
            fd.append('show_items', this.form.show_items ? '1' : '0');
            fd.append('dynamic_columns', JSON.stringify(this.dynamicCols.map(c => c.name)));
            fd.append('items', JSON.stringify(this.rows.map(r => ({
                keterangan: r.keterangan,
                dynamic_columns: r.dynamic,
                tagihan: r.tagihan
            }))));
            return fd;
        },
        async saveAsTemplate() {
            // Batas jumlah template dicek di server (pribadi per user / bersama untuk superadmin).
            const name = prompt('Nama template ini (mis. "Claim Pengobatan Karyawan"):');
            if (!name) return;

            let res = await fetch('{{ route("memo-templates.store") }}', {
                method: 'POST',
                body: this.buildSnapshotFormData(name),
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
            });
            let data = await res.json().catch(() => ({}));
            if (data.success) {
                await this.fetchTemplates();
                this.selectedTemplateId = data.template.id;
            } else {
                alert('Error: ' + (data.message || 'Gagal menyimpan template'));
            }
        },
        async updateTemplate() {
            if (!this.selectedTemplateId) return;
            const current = this.templates.find(t => t.id == this.selectedTemplateId);
            const name = prompt('Nama template:', current ? current.name : '');
            if (!name) return;
            const warn = current && current.is_personal
                ? 'Timpa template pribadi "' + name + '" dengan isian form saat ini?'
                : 'Timpa template "' + name + '" dengan isian form saat ini? Ini akan mengubah template untuk semua yang menerimanya.';
            if (!confirm(warn)) return;

            let fd = this.buildSnapshotFormData(name);
            fd.append('_method', 'PUT');
            let res = await fetch(`/memo-templates/${this.selectedTemplateId}`, {
                method: 'POST',
                body: fd,
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
            });
            let data = await res.json().catch(() => ({}));
            if (data.success) {
                await this.fetchTemplates();
            } else {
                alert('Error: ' + (data.message || 'Gagal memperbarui template'));
            }
        },
        async deleteTemplate() {
            if (!this.selectedTemplateId) return;
            if (!confirm('Hapus template ini?')) return;
            let res = await fetch(`/memo-templates/${this.selectedTemplateId}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                body: (() => { const fd = new FormData(); fd.append('_method', 'DELETE'); return fd; })()
            });
            let data = await res.json().catch(() => ({}));
            if (data.success) {
                this.selectedTemplateId = '';
                await this.fetchTemplates();
            } else {
                alert('Error: ' + (data.message || 'Gagal menghapus template'));
            }
        },
        calculateTotal() {
            this.total = this.rows.reduce((s, r) => s + (parseFloat(r.tagihan) || 0), 0);
            this.generatePreview();
        },
        formatRupiah(num) {
            if (isNaN(num) || num === null || num === undefined || num === '') num = 0;
            return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(num);
        },
        // User mengetik langsung di kolom Tagihan (format Indonesia: titik ribuan, koma desimal).
        // Selama fokus di field, biarkan apa adanya (cuma dibatasi angka & 1 koma) supaya enak diketik;
        // begitu blur, dirapikan otomatis lewat formatRupiah().
        onTagihanInput(row, event) {
            let raw = event.target.value.replace(/[^0-9,]/g, '');
            const firstComma = raw.indexOf(',');
            if (firstComma !== -1) {
                raw = raw.slice(0, firstComma + 1) + raw.slice(firstComma + 1).replace(/,/g, '');
            }
            row.tagihanDisplay = raw;
            row.tagihan = parseFloat(raw.replace(',', '.')) || 0;
            this.calculateTotal();
        },
        defaultParagrafPembuka() {
            const perihal = this.form.perihal || '(perihal)';
            if (!this.form.show_items) return `Mohon disiapkan dana untuk ${perihal}.`;
            return `Mohon disiapkan dana sebesar Rp ${this.formatRupiah(this.total)} untuk ${perihal} dengan rincian:`;
        },
        addRow() {
            this.rows.push({
                keterangan: '',
                dynamic: Array(this.dynamicCols.length).fill(''),
                tagihan: 0,
                tagihanDisplay: ''
            });
            this.calculateTotal();
        },
        removeRow(idx) {
            if (this.rows.length > 1) {
                this.rows.splice(idx, 1);
                this.calculateTotal();
            } else {
                alert('Minimal harus ada satu baris rincian.');
            }
        },
        addColumn() {
            this.dynamicCols.push({ name: 'Kolom Baru' });
            this.rows.forEach(r => r.dynamic.push(''));
            this.calculateTotal();
        },
        removeColumn(idx) {
            this.dynamicCols.splice(idx, 1);
            this.rows.forEach(r => r.dynamic.splice(idx, 1));
            // Jaga konsistensi index kolom "sumber Tagihan" kalau kolom yang dihapus
            // ada di sebelum/termasuk salah satu kolom yang lagi dicentang.
            this.tagihanSourceIndices = this.tagihanSourceIndices
                .filter(i => i !== idx)
                .map(i => i > idx ? i - 1 : i);
            this.calculateTotal();
        },
        // Centang/hapus centang kolom dinamis ke-idx sebagai salah satu sumber
        // Tagihan (Rp). Bisa lebih dari satu kolom dicentang sekaligus — nilainya
        // akan dijumlah jadi Tagihan tiap baris. Begitu ada minimal satu kolom
        // yang dicentang, input Tagihan (Rp) jadi read-only & selalu mengikuti.
        toggleTagihanSource(idx) {
            const pos = this.tagihanSourceIndices.indexOf(idx);
            if (pos === -1) {
                this.tagihanSourceIndices.push(idx);
            } else {
                this.tagihanSourceIndices.splice(pos, 1);
            }
            if (this.tagihanSourceIndices.length) {
                this.rows.forEach(r => this.syncTagihanFromSource(r));
            }
            this.calculateTotal();
        },
        // Dipanggil tiap kali user ngetik di kolom dinamis manapun; cuma
        // berefek kalau kolom itu termasuk salah satu sumber Tagihan.
        onDynamicInput(row, idx) {
            if (this.tagihanSourceIndices.includes(idx)) {
                this.syncTagihanFromSource(row);
            }
        },
        syncTagihanFromSource(row) {
            // parseFormattedNumber() didefinisikan di bawah — sudah disamain dengan
            // MemoItemsTableColumns::parseFormattedNumber() di backend.
            const sum = this.tagihanSourceIndices.reduce((s, i) => {
                return s + this.parseFormattedNumber((row.dynamic[i] || '').toString());
            }, 0);
            row.tagihan = sum;
            row.tagihanDisplay = this.formatRupiah(sum);
            this.calculateTotal();
        },
        setupPrint() {
            const printBtn = document.getElementById('printPreviewBtn');
            if (printBtn) {
                printBtn.addEventListener('click', () => {
                    const printWindow = window.open('', '_blank');
                    printWindow.document.write(`
                        <html><head><title>Memo</title>
                        <style>
                            body { font-family: 'Times New Roman', serif; padding: 20px; margin: 0; background: white; }
                            .memo-container { max-width: 800px; margin: 0 auto; }
                            table { width: 100%; border-collapse: collapse; margin: 10px 0; }
                            th, td { border: 1px solid #000; padding: 6px; text-align: left; vertical-align: top; }
                            .text-right { text-align: right; }
                            .font-bold { font-weight: bold; }
                            .border-l-4 { border-left: 4px solid #2563eb; padding-left: 12px; }
                            .text-center { text-align: center; }
                            h2 { margin-top: 0; }
                            .print-footer { margin-top: 24px; padding-top: 8px; border-top: 1px solid #ccc; text-align: center; font-size: 11px; color: #555; }
                        </style>
                        </head><body><div class="memo-container">${this.previewHtml}</div></body></html>
                    `);
                    printWindow.document.close();
                    printWindow.print();
                });
            }
        },
        cleanSigners() {
            return this.signers
                .map(s => ({ label: (s.label || '').trim(), nama: (s.nama || '').trim(), jabatan: (s.jabatan || '').trim() }))
                .filter(s => s.nama !== '' || s.jabatan !== '');
        },
        applyPreset() {
            const p = this.signaturePresets.find(p => p.id == this.signerPresetId);
            if (!p) return;
            this.signers = (p.signers || []).map(s => ({ label: s.label || '', nama: s.nama || '', jabatan: s.jabatan || '' }));
            this.generatePreview();
        },
        useAutoSigner() {
            this.signers = [];
            this.signerPresetId = '';
            this.generatePreview();
        },
        addSigner() {
            if (this.signers.length === 0) {
                this.signers.push({ label: '', nama: this.signer.penandatangan || '', jabatan: this.signer.jabatan || '' });
            }
            this.signers.push({ label: '', nama: '', jabatan: '' });
            this.generatePreview();
        },
        removeSigner(i) {
            this.signers.splice(i, 1);
            this.generatePreview();
        },
        signersHtml() {
            const list = this.cleanSigners();
            if (list.length <= 1) {
                const s = list[0] || { nama: this.signer.penandatangan, jabatan: this.signer.jabatan };
                return `<p class="mt-6">Hormat kami,<br><br><br><br><br>${this.escapeHtml(s.nama) || '-'}<br>${this.escapeHtml(s.jabatan) || '-'}</p>`;
            }
            const w = (100 / list.length).toFixed(2);
            const cols = list.map(s => `<td style="width:${w}%; text-align:center; vertical-align:top; padding:0 8px; word-wrap:break-word;">${this.escapeHtml(s.label) || '&nbsp;'}<br><br><br><br><br><strong>${this.escapeHtml(s.nama) || '-'}</strong><br>${this.escapeHtml(s.jabatan)}</td>`).join('');
            return `<table style="width:100%; table-layout:fixed; margin-top:24px; border-collapse:collapse;"><tr>${cols}</tr></table>`;
        },
        async saveMemo(status) {
            const validRows = this.rows.filter(r => r.keterangan.trim() !== '' && parseFloat(r.tagihan) > 0);
            if (this.form.show_items && validRows.length === 0) {
                alert('Harap isi minimal satu baris rincian dengan keterangan dan tagihan yang valid.');
                return;
            }
            let payload = {
                ...this.form,
                status: status,
                keteranganLabel: this.keteranganLabel,
                dynamicColumns: this.dynamicCols.map(c => c.name),
                tagihan_source_column: this.tagihanSourceIndices.map(i => this.dynamicCols[i].name),
                signers: this.cleanSigners(),
                items: this.form.show_items ? this.rows.map(r => ({
                    keterangan: r.keterangan,
                    dynamic_columns: r.dynamic,
                    tagihan: r.tagihan
                })) : []
            };
            let fd = new FormData();
            for (let k in payload) {
                if (k === 'items' || k === 'dynamicColumns' || k === 'tagihan_source_column' || k === 'signers') {
                    fd.append(k, JSON.stringify(payload[k]));
                } else {
                    fd.append(k, payload[k]);
                }
            }
            for (let f of this.attachments) fd.append('attachments[]', f);

            let url = this.memoId ? `/memos/${this.memoId}` : '{{ route("memos.store") }}';
            if (this.memoId) fd.append('_method', 'PUT');

            let res = await fetch(url, {
                method: 'POST',
                body: fd,
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
            });
            let data = await res.json();
            if (data.success) {
                window.location.href = '/memos/' + data.memo_id;
            } else {
                alert('Error: ' + (data.message || 'Gagal menyimpan memo'));
            }
        },
        handleAttachments(e) {
            this.attachments = Array.from(e.target.files);
        },
        async generatePreview() {
            let dynamicCols = this.dynamicCols.map(c => c.name);
            let columnGroups = this.buildColumnGroups(dynamicCols);
            let hasGroups = columnGroups.some(g => g.type === 'group');
            let hasInlineTagihan = dynamicCols.some(c => c.trim().toLowerCase() === 'tagihan');

            let itemsHtml = '';
            itemsHtml += '<table class="w-full border-collapse border"><thead>';

            // Baris 1: header utama (grup Pembebanan digabung 2 kolom, lainnya rowspan 2)
            itemsHtml += '<tr>';
            itemsHtml += `<th class="text-center" rowspan="${hasGroups ? 2 : 1}">No</th>`;
            itemsHtml += `<th class="text-center" rowspan="${hasGroups ? 2 : 1}">${this.escapeHtml(this.keteranganLabel) || 'Keterangan'}</th>`;
            columnGroups.forEach(col => {
                if (col.type === 'group') {
                    itemsHtml += `<th class="text-center" colspan="2">${this.escapeHtml(col.label)}</th>`;
                } else {
                    let isMoney = this.isMoneyCol(col.label, col.indexes[0]);
                    itemsHtml += `<th class="${isMoney ? 'text-center whitespace-nowrap' : 'text-center'}" rowspan="${hasGroups ? 2 : 1}">${this.escapeHtml(col.label)}</th>`;
                }
            });
            if (!hasInlineTagihan) {
                itemsHtml += `<th class="text-center whitespace-nowrap" rowspan="${hasGroups ? 2 : 1}">Tagihan</th>`;
            }
            itemsHtml += '</tr>';

            // Baris 2: sub-header (Perusahaan / Karyawan), hanya kalau ada grup
            if (hasGroups) {
                itemsHtml += '<tr>';
                columnGroups.forEach(col => {
                    if (col.type === 'group') {
                        col.sub.forEach(subLabel => {
                            itemsHtml += `<th class="text-center whitespace-nowrap">${this.escapeHtml(subLabel)}</th>`;
                        });
                    }
                });
                itemsHtml += '</tr>';
            }

            itemsHtml += '</thead><tbody>';

            if (this.rows.length === 0 || (this.rows.length === 1 && this.rows[0].keterangan === '' && this.rows[0].tagihan === 0)) {
                let colspan = 2 + dynamicCols.length + (hasInlineTagihan ? 0 : 1);
                itemsHtml += `<tr><td colspan="${colspan}" class="text-center text-gray-400">Belum ada data</td></tr>`;
            } else {
                this.rows.forEach((row, idx) => {
                    itemsHtml += `<tr><td class="text-center">${idx + 1}</td><td>${this.escapeHtml(row.keterangan).replace(/\n/g, '<br>')}</td>`;
                    for (let i = 0; i < dynamicCols.length; i++) {
                        let val = row.dynamic[i] || '';
                        let isMoney = this.isMoneyCol(dynamicCols[i], i);
                        let displayVal = val;
                        if (isMoney && val !== '' && val !== '-') {
                            const num = this.parseFormattedNumber(val);
                            displayVal = 'Rp ' + this.formatRupiah(num);
                        }
                        itemsHtml += `<td class="${isMoney ? 'text-right whitespace-nowrap' : ''}">${this.escapeHtml(displayVal || '-').replace(/\n/g, '<br>')}</td>`;
                    }
                    if (!hasInlineTagihan) {
                        itemsHtml += `<td class="text-right whitespace-nowrap">Rp ${this.formatRupiah(row.tagihan)}</td>`;
                    }
                    itemsHtml += '</tr>';
                });
            }

            // Baris TOTAL: label colspan = No + Keterangan + semua kolom non-nominal
            if (this.form.show_total) {
                let nonMoneyCount = dynamicCols.filter((c, i) => !this.isMoneyCol(c, i)).length;
                let labelColspan = 2 + nonMoneyCount;
                itemsHtml += `<tr class="font-bold"><td colspan="${labelColspan}" class="text-right">TOTAL</td>`;
                dynamicCols.forEach((c, i) => {
                    if (!this.isMoneyCol(c, i)) return;
                    let isTagihanCol = c.trim().toLowerCase() === 'tagihan';
                    let colTotal = isTagihanCol ? this.total : this.sumDynamicColumn(i);
                    itemsHtml += `<td class="text-right whitespace-nowrap">Rp ${this.formatRupiah(colTotal)}</td>`;
                });
                if (!hasInlineTagihan) {
                    itemsHtml += `<td class="text-right whitespace-nowrap">Rp ${this.formatRupiah(this.total)}</td>`;
                }
                itemsHtml += '</tr>';
            }
            itemsHtml += '</tbody></table>';
            if (!this.form.show_items) itemsHtml = '';

            // Ambil terbilang dari server jika total > 0
            let terbilangText = '';
            if (this.total > 0) {
                try {
                    const resp = await fetch(`/api/terbilang/${this.total.toFixed(2)}`);
                    const data = await resp.json();
                    terbilangText = data.terbilang;
                } catch (e) {
                    terbilangText = '';
                }
            }

            const tgl = new Date().toLocaleDateString('id-ID');
            const letterheadHtml = (this.form.show_letterhead && this.teamLetterhead)
                ? `<div style="display:inline-block; font-weight:bold; font-size:16pt; line-height:1.15; text-align:center; color:#a3a7ae; letter-spacing:0.5px;">${this.escapeHtml(this.teamLetterhead).replace(/\n/g, '<br>')}</div>`
                : '';
            this.previewHtml = `
                ${letterheadHtml}
                <div class="text-right text-sm">${tgl}<br>No. ${this.memoNumber ? this.escapeHtml(this.memoNumber) : '(Akan digenerate sistem saat submit)'}</div>
                <h2 class="text-center text-xl font-bold my-3">MEMORANDUM</h2>
                <p><strong>Kepada</strong> : ${this.escapeHtml(this.form.kepada) || '-'}</p>
                <p><strong>Dari</strong> : ${this.escapeHtml(this.form.dari) || '-'}</p>
                <p><strong>Perihal</strong> : ${this.escapeHtml(this.form.perihal) || '-'}</p>
                <hr style="margin: 16px 0; border: none; border-top: 2px solid #333;">
                <p>${(this.form.paragraf_pembuka && this.form.paragraf_pembuka.trim() !== '') ? this.escapeHtml(this.form.paragraf_pembuka).replace(/\n/g, '<br>') : !this.form.show_items ? `Mohon disiapkan dana untuk ${this.escapeHtml(this.form.perihal) || '-'}.` : `Mohon disiapkan dana sebesar <strong>Rp ${this.formatRupiah(this.total)}</strong> ${terbilangText ? '('+terbilangText+')' : ''} untuk ${this.escapeHtml(this.form.perihal) || '-'} dengan rincian:<br>&nbsp;`}</p>
                ${itemsHtml}
                <p>${this.escapeHtml(this.form.instruksi).replace(/\n/g, '<br>') || '-'}</p>
                ${this.form.sertakan_rekening ? `<div class="border-l-4 border-blue-600 pl-3 my-3"><strong>Rekening Tujuan</strong><br>Bank : ${this.escapeHtml(this.form.bank) || '-'}<br>Atas Nama : ${this.escapeHtml(this.form.atas_nama) || '-'}<br>No Rek : ${this.escapeHtml(this.form.no_rek) || '-'}</div>` : ''}
                ${this.signersHtml()}
            `;
        },
        escapeHtml(str) {
            if (!str) return '';
            return String(str).replace(/[&<>]/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[m]);
        },
        // Samain dengan MemoItemsTableColumns::parseFormattedNumber() di backend:
        // bedain titik sebagai pemisah ribuan ("378.720" -> 378720) vs titik sebagai
        // desimal biasa ("1249339.47" -> 1249339.47), berdasar jumlah digit di
        // belakang titik TERAKHIR (3 digit = ribuan, 1-2 digit = desimal).
        parseFormattedNumber(value) {
            if (value === null || value === undefined || value === '' || value === '-') return 0;
            const str = String(value).trim();
            if (str === '') return 0;
            const hasComma = str.includes(',');
            const hasDot = str.includes('.');
            if (hasComma && hasDot) {
                const clean = str.replace(/\./g, '').replace(',', '.');
                const num = parseFloat(clean);
                return isNaN(num) ? 0 : num;
            }
            if (hasComma && !hasDot) {
                const clean = str.replace(',', '.');
                const num = parseFloat(clean);
                return isNaN(num) ? 0 : num;
            }
            if (hasDot && !hasComma) {
                if (/^-?\d{1,3}(\.\d{3})+$/.test(str)) {
                    const clean = str.replace(/\./g, '');
                    const num = parseFloat(clean);
                    return isNaN(num) ? 0 : num;
                }
                if (/^-?\d+\.\d{1,2}$/.test(str)) {
                    const num = parseFloat(str);
                    return isNaN(num) ? 0 : num;
                }
                const clean = str.replace(/\./g, '');
                const num = parseFloat(clean);
                return isNaN(num) ? 0 : num;
            }
            const num = parseFloat(str);
            return isNaN(num) ? 0 : num;
        },
        // Samain dengan App\Support\Memos\MemoItemsTableColumns::build() di backend:
        // gabung pasangan kolom "<Nama> Perusahaan" + "<Nama> Karyawan" yang berurutan
        // jadi 1 header besar "<Nama>" dengan sub-kolom "Perusahaan" / "Karyawan".
        buildColumnGroups(dynamicCols) {
            const groups = [];
            let i = 0;
            while (i < dynamicCols.length) {
                if (i + 1 < dynamicCols.length) {
                    const a = (dynamicCols[i] || '').trim();
                    const b = (dynamicCols[i + 1] || '').trim();
                    const ma = a.match(/^(.+?)\s+Perusahaan$/i);
                    const mb = b.match(/^(.+?)\s+Karyawan$/i);
                    if (ma && mb && ma[1].toLowerCase() === mb[1].toLowerCase()) {
                        groups.push({ type: 'group', label: ma[1].trim(), sub: ['Perusahaan', 'Karyawan'], indexes: [i, i + 1] });
                        i += 2;
                        continue;
                    }
                }
                groups.push({ type: 'single', label: dynamicCols[i], indexes: [i] });
                i++;
            }
            return groups;
        },
        // Samain dengan MemoItemsTableColumns::isMoneyColumn(): kolom "Tagihan"
        // atau yang namanya mengandung "Pembebanan" dianggap kolom nominal.
        isMoneyColumn(label) {
            label = String(label || '').toLowerCase().trim();
            return label === 'tagihan' || label.includes('pembebanan');
        },
        // Kolom dinamis dianggap "nominal" (perlu format Rp + titik ribuan) kalau
        // namanya cocok heuristik backend (isMoneyColumn) ATAU user secara eksplisit
        // mencentangnya sebagai salah satu sumber Tagihan (checkbox "+ Tagihan").
        isMoneyCol(label, idx) {
            return this.isMoneyColumn(label) || (idx !== undefined && idx !== null && this.tagihanSourceIndices.includes(idx));
        },
        // Jumlahkan nilai kolom dinamis ke-`colIndex` di semua baris (dipakai untuk baris TOTAL).
        sumDynamicColumn(colIndex) {
            let sum = 0;
            this.rows.forEach(row => {
                const raw = (row.dynamic && row.dynamic[colIndex]) || '';
                if (raw === '' || raw === '-') return;
                sum += this.parseFormattedNumber(raw);
            });
            return sum;
        }
    }
}
</script>
@endsection