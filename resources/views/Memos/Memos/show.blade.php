@extends('layouts.app_memos')
@section('title', 'Detail Memo - ' . ($memo->memo_number ?? 'Draft'))
@section('breadcrumb')
    <span class="text-gray-600">Memo / </span><span class="text-gray-800 font-medium">{{ $memo->memo_number ?? 'Draft' }}</span>
@endsection
@section('content')
<div x-data="{ showDeleteModal: false }" class="w-full px-2 md:px-4">
    <div class="flex justify-between items-center mb-4">
        <a href="{{ route('memos.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-lg text-gray-700">
            <i class="fas fa-arrow-left mr-2"></i> Kembali
        </a>
        @if(in_array($memo->status, ['draft', 'submitted']) && auth()->user()->can('update', $memo))
            <div class="flex gap-2">
                <a href="{{ route('memos.edit', $memo) }}" class="bg-amber-50 hover:bg-amber-100 text-amber-700 px-4 py-2 rounded-lg">
                    <i class="fas fa-pen mr-2"></i> {{ $memo->status === 'draft' ? 'Edit Draft' : 'Revisi Memo' }}
                </a>
                @if($memo->status === 'draft')
                <button @click="showDeleteModal = true" class="bg-red-50 hover:bg-red-100 text-red-600 px-4 py-2 rounded-lg">
                    <i class="fas fa-trash-alt mr-2"></i> Hapus Draft
                </button>
                @endif
            </div>
        @endif
    </div>

    @if($memo->status === 'draft')
        <div class="mb-4 bg-yellow-50 border border-yellow-200 text-yellow-800 text-sm px-4 py-2 rounded-lg">
            <i class="fas fa-circle-info mr-1"></i> Memo ini masih draft dan belum punya nomor memo. Nomor otomatis diberikan saat memo disubmit.
        </div>
    @endif

    @if(config('memo.reminder'))
        <form action="{{ route('memos.reminder', $memo) }}" method="POST"
              class="mb-4 bg-white border rounded-lg px-4 py-3 flex flex-wrap items-center gap-3 text-sm text-gray-700">
            @csrf
            <label for="remind_from"><i class="fas fa-bell mr-1 text-gray-400"></i> Ingatkan saya dari</label>
            <input type="date" id="remind_from" name="remind_from" value="{{ old('remind_from', $remindRange[0] ?? '') }}" class="border rounded-lg px-3 py-1">
            <label for="remind_until">sampai</label>
            <input type="date" id="remind_until" name="remind_until" value="{{ old('remind_until', $remindRange[1] ?? '') }}" class="border rounded-lg px-3 py-1">
            <button type="submit" class="px-3 py-1 bg-gray-100 hover:bg-gray-200 rounded-lg">Simpan</button>
            <span class="text-xs text-gray-500">Kosongkan keduanya lalu simpan untuk mematikan.{{ $memo->status === 'draft' ? ' Berlaku setelah memo disubmit.' : '' }}</span>
            @if(session('reminder_saved'))<span class="text-green-700">{{ session('reminder_saved') }}</span>@endif
            @if($errors->hasAny(['remind_from', 'remind_until']))<span class="text-red-600">{{ $errors->first('remind_from') ?: $errors->first('remind_until') }}</span>@endif
        </form>
    @endif

    <!-- Kanvas A4 -->
    <div class="a4-canvas">
        <div id="printMemoArea" class="a4-page" style="font-family: Verdana, Geneva, sans-serif; font-size: 10pt;">
            @if($memo->show_letterhead && $memo->team)
                <div style="display:inline-block; font-weight:bold; font-size:18pt; line-height:0.5; margin-bottom:6px; white-space:pre-line; text-align:center; color:#a3a7ae; letter-spacing:0.5px;">{!! nl2br(e($memo->team->resolvedLetterhead())) !!}</div>
            @endif
            <h2 class="text-center text-2xl font-bold mb-4">MEMORANDUM</h2>

            <table class="meta-table" style="border-collapse:collapse; margin-bottom:4px;">
                <tr>
                    <td style="width:95px; font-weight:bold; white-space:nowrap; vertical-align:top; padding:1px 0;">Kepada</td>
                    <td style="width:12px; vertical-align:top; padding:1px 0;">:</td>
                    <td style="vertical-align:top; padding:1px 0;">{{ $memo->kepada }}</td>
                </tr>
                <tr>
                    <td style="font-weight:bold; white-space:nowrap; vertical-align:top; padding:1px 0;">Dari</td>
                    <td style="vertical-align:top; padding:1px 0;">:</td>
                    <td style="vertical-align:top; padding:1px 0;">{{ $memo->dari }}</td>
                </tr>
                <tr>
                    <td style="font-weight:bold; white-space:nowrap; vertical-align:top; padding:1px 0;">Tanggal</td>
                    <td style="vertical-align:top; padding:1px 0;">:</td>
                    <td style="vertical-align:top; padding:1px 0;">{{ $memo->created_at->translatedFormat('d F Y') }}</td>
                </tr>
                <tr>
                    <td style="font-weight:bold; white-space:nowrap; vertical-align:top; padding:1px 0;">Nomor Memo</td>
                    <td style="vertical-align:top; padding:1px 0;">:</td>
                    <td style="vertical-align:top; padding:1px 0;">{{ $memo->memo_number ?? '(belum ada — masih draft)' }}</td>
                </tr>
                <tr>
                    <td style="font-weight:bold; white-space:nowrap; vertical-align:top; padding:1px 0;">Perihal</td>
                    <td style="vertical-align:top; padding:1px 0;">:</td>
                    <td style="vertical-align:top; padding:1px 0;">{{ $memo->perihal }}</td>
                </tr>
            </table>
            <hr style="margin: 12px 0; border: none; border-top: 2px solid #333;">
            <p>
                {!! $memo->paragraf_pembuka
                    ? nl2br(e($memo->paragraf_pembuka))
                    : (($memo->show_items ?? true)
                        ? 'Mohon disiapkan dana sebesar <strong>Rp ' . rupiah($memo->total_amount) . '</strong> (' . terbilang($memo->total_amount) . ') untuk ' . e($memo->perihal) . ' dengan rincian:<br>&nbsp;'
                        : 'Mohon disiapkan dana untuk ' . e($memo->perihal) . '.') !!}
            </p>

            @if($memo->show_items ?? true)
            @php
                $dynamicColumns = $memo->dynamic_columns_definition ?? [];
                $columnGroups = \App\Support\Memos\MemoItemsTableColumns::build($dynamicColumns);
                $hasGroups = \App\Support\Memos\MemoItemsTableColumns::hasGroups($columnGroups);
                $hasInlineTagihan = \App\Support\Memos\MemoItemsTableColumns::hasInlineTagihan($dynamicColumns);
                $labelColspan = \App\Support\Memos\MemoItemsTableColumns::labelColspan($dynamicColumns);
            @endphp

            <table class="w-full border mt-2" style="font-size: 10pt; border-collapse:collapse;">
                <thead>
                    <tr>
                        <th class="w-10 whitespace-nowrap text-center" rowspan="{{ $hasGroups ? 2 : 1 }}">No</th>
                        <th class="text-center" rowspan="{{ $hasGroups ? 2 : 1 }}">{{ $memo->keterangan_label ?? 'Keterangan' }}</th>
                        @foreach($columnGroups as $col)
                            @if($col['type'] === 'group')
                                <th class="text-center" colspan="2">{{ $col['label'] }}</th>
                            @else
                                @php $isMoney = \App\Support\Memos\MemoItemsTableColumns::isMoneyColumn($col['label']) || in_array($col['label'], $memo->tagihan_source_column ?? []); @endphp
                                <th class="{{ $isMoney ? 'whitespace-nowrap text-center' : 'text-center' }}" rowspan="{{ $hasGroups ? 2 : 1 }}">{{ $col['label'] }}</th>
                            @endif
                        @endforeach
                        @unless($hasInlineTagihan)
                            <th class="whitespace-nowrap text-center" rowspan="{{ $hasGroups ? 2 : 1 }}">Tagihan</th>
                        @endunless
                    </tr>
                    @if($hasGroups)
                    <tr>
                        @foreach($columnGroups as $col)
                            @if($col['type'] === 'group')
                                @foreach($col['sub'] as $subLabel)
                                    <th class="whitespace-nowrap text-center">{{ $subLabel }}</th>
                                @endforeach
                            @endif
                        @endforeach
                    </tr>
                    @endif
                </thead>
                <tbody>
                    @foreach($memo->items as $index => $item)
                    <tr>
                        <td class="text-center whitespace-nowrap">{{ $index + 1 }}</td>
                        <td>{!! nl2br(e($item->keterangan)) !!}</td>
                        @php $dyn = is_array($item->dynamic_columns) ? $item->dynamic_columns : []; @endphp
                        @foreach($dynamicColumns as $i => $colName)
                            @php
                                $isMoney = \App\Support\Memos\MemoItemsTableColumns::isMoneyColumn($colName) || in_array($colName, $memo->tagihan_source_column ?? []);
                                $rawVal = $dyn[$i] ?? null;
                                $displayVal = ($isMoney && $rawVal !== null && $rawVal !== '' && $rawVal !== '-')
                                    ? 'Rp ' . rupiah(\App\Support\Memos\MemoItemsTableColumns::parseFormattedNumber($rawVal))
                                    : ($rawVal ?? '-');
                            @endphp
                            <td class="{{ $isMoney ? 'whitespace-nowrap text-right' : '' }}">{!! nl2br(e($displayVal)) !!}</td>
                        @endforeach
                        @unless($hasInlineTagihan)
                            <td class="text-right whitespace-nowrap">Rp {{ rupiah($item->tagihan) }}</td>
                        @endunless
                    </tr>
                    @endforeach
                    @if($memo->show_total)
                    <tr class="font-bold">
                        <td colspan="{{ $labelColspan }}" class="text-right">TOTAL</td>
                        @foreach($dynamicColumns as $i => $colName)
                            @continue(!\App\Support\Memos\MemoItemsTableColumns::isMoneyColumn($colName) && !in_array($colName, $memo->tagihan_source_column ?? []))
                            @php
                                $isTagihanCol = strcasecmp(trim($colName), 'Tagihan') === 0;
                                $total = $isTagihanCol ? $memo->total_amount : \App\Support\Memos\MemoItemsTableColumns::sumColumn($memo->items, $i);
                            @endphp
                            <td class="text-right whitespace-nowrap">Rp {{ rupiah($total) }}</td>
                        @endforeach
                        @unless($hasInlineTagihan)
                            <td class="text-right whitespace-nowrap">Rp {{ rupiah($memo->total_amount) }}</td>
                        @endunless
                    </tr>
                    @endif
                </tbody>
            </table>
            @endif

            @if($memo->instruksi)
                <p class="mt-3">{!! nl2br(e($memo->instruksi)) !!}</p>
            @endif

            @if($memo->sertakan_rekening)
            <table class="rekening-table" style="border-collapse:collapse; margin:10px 0;">
                <tr>
                    <td style="width:95px; font-weight:bold; white-space:nowrap; vertical-align:top; padding:1px 0;">Nama Bank</td>
                    <td style="width:12px; vertical-align:top; padding:1px 0;">:</td>
                    <td style="vertical-align:top; padding:1px 0;">{{ $memo->bank }}</td>
                </tr>
                <tr>
                    <td style="font-weight:bold; white-space:nowrap; vertical-align:top; padding:1px 0;">Nama Rekening</td>
                    <td style="vertical-align:top; padding:1px 0;">:</td>
                    <td style="vertical-align:top; padding:1px 0;">{{ $memo->atas_nama }}</td>
                </tr>
                <tr>
                    <td style="font-weight:bold; white-space:nowrap; vertical-align:top; padding:1px 0;">No. Rekening</td>
                    <td style="vertical-align:top; padding:1px 0;">:</td>
                    <td style="vertical-align:top; padding:1px 0;">{{ $memo->no_rek }}</td>
                </tr>
            </table>
            @endif
            @php($signerList = $memo->signerList())
            @if(count($signerList) > 1)
                <table style="width:100%; table-layout:fixed; margin-top:24px; border-collapse:collapse;"><tr>
                    @foreach($signerList as $sg)
                        <td style="width: {{ round(100 / count($signerList), 2) }}%; text-align:center; vertical-align:top; padding:0 8px; word-wrap:break-word;">{{ $sg['label'] ?: '' }}<br><br><br><br><br><strong>{{ $sg['nama'] }}</strong><br>{{ $sg['jabatan'] }}</td>
                    @endforeach
                </tr></table>
            @else
                <p class="mt-6">Hormat kami,<br><br><br><br><br><strong>{{ $memo->penandatangan }}</strong><br>{{ $memo->jabatan }}</p>
            @endif
        </div>
    </div>

    <!-- Tombol cetak -->
    <div class="mt-4 flex justify-end gap-2 no-print">
        <a href="{{ route('memos.print', $memo) }}" target="_blank" rel="noopener" class="bg-white text-gray-800 border border-gray-300 px-4 py-2 rounded-lg shadow-sm inline-block">🖨️ Cetak</a>
        <a href="{{ route('memos.pdf', $memo) }}" class="bg-gray-800 text-white px-4 py-2 rounded-lg shadow-sm inline-block">⬇️ Download PDF</a>
    </div>

    <!-- Lampiran dan checklist -->
    @if($memo->attachments->count())
    <div class="mt-6 border-t pt-4">
        <h3 class="font-bold flex items-center gap-2"><i class="fas fa-paperclip"></i> Lampiran ({{ $memo->attachments->count() }})</h3>
        <ul class="space-y-2 mt-2">
            @foreach($memo->attachments as $att)
            <li class="flex justify-between items-center p-2 bg-gray-50 rounded">
                <a href="{{ route('memos.attachments.download', $att) }}" target="_blank" rel="noopener" class="text-blue-600 flex items-center gap-2">
                    <i class="fas {{ str_contains($att->mime_type,'pdf') ? 'fa-file-pdf text-red-500' : 'fa-file-image text-blue-500' }}"></i>
                    {{ $att->original_name }}
                    <i class="fas fa-up-right-from-square text-xs text-gray-400"></i>
                </a>
                <form action="{{ route('memos.checklist', $att) }}" method="POST" class="inline">
                    @csrf @method('PATCH')
                    <label class="flex items-center gap-1"><input type="checkbox" name="is_checked" onchange="this.form.submit()" {{ $att->is_checked ? 'checked' : '' }}> Ceklis sudah disimpan</label>
                </form>
            </li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Riwayat Revisi -->
    @if($memo->revisions->count())
    <div class="mt-6 border-t pt-4 no-print" x-data="{ openRev: null }">
        <h3 class="font-bold flex items-center gap-2"><i class="fas fa-clock-rotate-left"></i> Riwayat Revisi ({{ $memo->revisions->count() }})</h3>
        <ul class="space-y-2 mt-2">
            @foreach($memo->revisions as $rev)
            <li class="bg-gray-50 rounded-lg">
                <button type="button" @click="openRev = (openRev === {{ $rev->id }} ? null : {{ $rev->id }})"
                    class="w-full flex justify-between items-center p-3 text-left">
                    <span class="text-sm">
                        <span class="font-semibold">Revisi #{{ $rev->revision_number }}</span>
                        <span class="text-gray-500"> — {{ $rev->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB oleh {{ optional($rev->revisedBy)->name ?? '—' }}</span>
                    </span>
                    <i class="fas fa-chevron-down text-gray-400 text-xs" :class="openRev === {{ $rev->id }} ? 'rotate-180' : ''"></i>
                </button>
                <div x-show="openRev === {{ $rev->id }}" x-cloak class="px-3 pb-3 text-sm">
                    @if(!empty($rev->changed_fields))
                        <table class="w-full text-xs border-collapse mb-2">
                            <thead>
                                <tr class="text-left text-gray-500">
                                    <th class="pr-2 py-1">Field</th>
                                    <th class="pr-2 py-1">Sebelum</th>
                                    <th class="py-1">Sesudah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rev->changed_fields as $change)
                                <tr class="border-t">
                                    <td class="pr-2 py-1 font-medium whitespace-nowrap">{{ $change['label'] }}</td>
                                    <td class="pr-2 py-1 text-red-600">{{ $change['old'] ?: '—' }}</td>
                                    <td class="py-1 text-green-700">{{ $change['new'] ?: '—' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="text-gray-500 text-xs mb-2">Tidak ada perubahan pada field utama (kemungkinan hanya rincian item/lampiran yang berubah).</p>
                    @endif
                    <p class="text-gray-400 text-xs">Data lengkap versi ini (termasuk rincian item) tersimpan sebagai backup di sistem.</p>
                </div>
            </li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Modal Hapus -->
    <div x-show="showDeleteModal" class="fixed inset-0 flex items-center justify-center z-50 bg-black/50 backdrop-blur-sm" x-cloak>
        <div class="bg-white rounded-xl max-w-md w-full p-6">
            <h3 class="text-lg font-bold text-red-600">Hapus Draft</h3>
            <p class="mt-2">Yakin ingin menghapus memo draft ini? Tindakan tidak dapat dibatalkan.</p>
            <div class="flex justify-end gap-3 mt-4">
                <button @click="showDeleteModal = false" class="px-4 py-2 bg-gray-200 rounded">Batal</button>
                <form action="{{ route('memos.destroy', $memo) }}" method="POST">
                    @csrf @method('DELETE')
                    <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded">Hapus</button>
                </form>
            </div>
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
                <strong>{{ $memo->keterangan_label ?? 'Keterangan' }}</strong>: kolom ini berisi
                nama/deskripsi tiap item rincian pada memo ini.
            </p>
            <p class="mb-2">
                <strong>Download PDF</strong>: klik tombol "⬇️ Download PDF" untuk mengunduh memo
                ini dalam bentuk file PDF.
            </p>
            @if($memo->status === 'draft' && auth()->user()->can('update', $memo))
            <p class="mb-2">
                Memo ini masih <strong>draft</strong> — gunakan "Edit Draft" untuk mengubah isinya,
                atau "Hapus Draft" untuk membatalkan.
            </p>
            @elseif($memo->status === 'submitted' && auth()->user()->can('update', $memo))
            <p class="mb-2">
                Perlu perbaikan? Gunakan "Revisi Memo" — nomor memo dan status memo tetap sama,
                versi sebelumnya otomatis tersimpan di "Riwayat Revisi" di bawah.
            </p>
            @endif
            @if($memo->attachments->count())
            <p>
                Centang kolom "Ceklis sudah disimpan" pada tiap lampiran setelah dokumen fisiknya
                benar-benar sudah diarsipkan.
            </p>
            @endif
        </div>
    </div>
</div>

<style>
    /* Tampilan halaman memo dibuat menyerupai kertas A4 di layar */
    .a4-canvas {
        background: #e5e7eb;
        padding: 24px;
        border-radius: 12px;
        display: flex;
        justify-content: center;
        overflow-x: auto;
    }
    .a4-page {
        background: #fff;
        width: 210mm;
        min-height: 297mm;
        max-width: 100%;
        padding: 20mm 18mm;
        box-shadow: 0 4px 18px rgba(0,0,0,0.15);
    }
    .a4-page table { width: 100%; border-collapse: collapse; }
    .a4-page th, .a4-page td { border: 1px solid #000; padding: 6px; text-align: left; vertical-align: top; }
    /* Tabel meta (Kepada/Dari/Tanggal/dst) & tabel rekening bank: border
       dibuat transparan/tidak kelihatan, beda dari tabel rincian di atas
       yang tetap pakai border hitam. */
    .a4-page table.meta-table,
    .a4-page table.rekening-table { width: auto; }
    .a4-page table.meta-table th,
    .a4-page table.meta-table td,
    .a4-page table.rekening-table th,
    .a4-page table.rekening-table td {
        border: 1px solid transparent;
        padding: 1px 0;
    }
    .a4-page .text-right { text-align: right; }
    .a4-page .text-center { text-align: center; }
    .a4-page .font-bold { font-weight: bold; }
    .a4-page .border-l-4 { border-left: 4px solid #2563eb; padding-left: 12px; }
    @media print {
        .a4-canvas { background: none; padding: 0; }
        .a4-page { box-shadow: none; width: auto; min-height: 0; }
    }
</style>
@endsection