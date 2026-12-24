{{--
    Isi dokumen memo (kop, data, isi, rekening, tanda tangan). Dipakai bersama oleh
    halaman detail (show) dan PDF/cetak (pdf) supaya tampilannya selalu sama.
    Preview di form (create.blade.php) meniru tata letak ini lewat JS.
--}}
@php
    use App\Support\Memos\MemoItemsTableColumns as Cols;
    use App\Support\Memos\MemoText;

    $total = $memo->total_amount;
    $showItems = $memo->show_items ?? true;
    $signerList = $memo->signerList();
@endphp
@include('Memos.Memos.partials.document-style')

<div class="memo-doc">
    @if($memo->show_letterhead && $memo->team)
        <div class="memo-kop">{!! nl2br(e($memo->team->resolvedLetterhead()), false) !!}</div>
    @endif

    <div class="memo-title">MEMORANDUM</div>

    <table class="memo-meta">
        <tr><td class="lbl">Kepada</td><td class="sep">:</td><td>{{ $memo->kepada }}</td></tr>
        <tr><td class="lbl">Dari</td><td class="sep">:</td><td>{{ $memo->dari }}</td></tr>
        <tr><td class="lbl">Tanggal</td><td class="sep">:</td><td>{{ $memo->created_at->locale('id')->translatedFormat('d F Y') }}</td></tr>
        <tr><td class="lbl">Nomor</td><td class="sep">:</td><td>{{ $memo->memo_number ?? '(belum ada, masih draft)' }}</td></tr>
        <tr><td class="lbl">Perihal</td><td class="sep">:</td><td>{!! nl2br(e($memo->perihal), false) !!}</td></tr>
    </table>
    <hr class="memo-line">

    <p>
        @if(filled($memo->paragraf_pembuka))
            {!! MemoText::render($memo->paragraf_pembuka, $total) !!}
        @elseif($showItems)
            Mohon disiapkan dana sebesar <strong>Rp {{ rupiah($total) }}</strong> (<em>{{ MemoText::terbilangJudul((float) $total) }}</em>) untuk {{ $memo->perihal }} dengan rincian sebagai berikut:
        @else
            Mohon disiapkan dana untuk {{ $memo->perihal }}.
        @endif
    </p>

    @if($showItems)
    @php
        $dynamicColumns = $memo->dynamic_columns_definition ?? [];
        $columnGroups = Cols::build($dynamicColumns);
        $hasGroups = Cols::hasGroups($columnGroups);
        $hasInlineTagihan = Cols::hasInlineTagihan($dynamicColumns);
        $labelColspan = Cols::labelColspan($dynamicColumns);
        $sourceCols = $memo->tagihan_source_column ?? [];
        $isMoney = fn ($label) => Cols::isMoneyColumn($label) || in_array($label, $sourceCols, true);
        $rs = $hasGroups ? 2 : 1;
    @endphp
    <table class="memo-items">
        <thead>
            <tr>
                <th style="width:24px;" rowspan="{{ $rs }}">No</th>
                <th rowspan="{{ $rs }}">{{ $memo->keterangan_label ?: 'Keterangan' }}</th>
                @foreach($columnGroups as $col)
                    @if($col['type'] === 'group')
                        <th colspan="2">{{ $col['label'] }}</th>
                    @else
                        <th rowspan="{{ $rs }}">{{ $col['label'] }}</th>
                    @endif
                @endforeach
                @unless($hasInlineTagihan)
                    <th rowspan="{{ $rs }}">Tagihan</th>
                @endunless
            </tr>
            @if($hasGroups)
            <tr>
                @foreach($columnGroups as $col)
                    @if($col['type'] === 'group')
                        @foreach($col['sub'] as $subLabel)<th>{{ $subLabel }}</th>@endforeach
                    @endif
                @endforeach
            </tr>
            @endif
        </thead>
        <tbody>
            @foreach($memo->items as $index => $item)
            @php $dyn = is_array($item->dynamic_columns) ? $item->dynamic_columns : []; @endphp
            <tr>
                <td class="c">{{ $index + 1 }}</td>
                <td>{!! nl2br(e($item->keterangan), false) !!}</td>
                @foreach($dynamicColumns as $i => $colName)
                    @php
                        $money = $isMoney($colName);
                        $raw = $dyn[$i] ?? null;
                        $shown = ($money && $raw !== null && $raw !== '' && $raw !== '-')
                            ? 'Rp ' . rupiah(Cols::parseFormattedNumber($raw))
                            : (($raw === null || $raw === '') ? '' : $raw);
                    @endphp
                    <td class="{{ $money ? 'r' : 'c' }}">{!! nl2br(e($shown), false) !!}</td>
                @endforeach
                @unless($hasInlineTagihan)
                    <td class="r">Rp {{ rupiah($item->tagihan) }}</td>
                @endunless
            </tr>
            @endforeach
            @if($memo->show_total)
            <tr class="total">
                <td colspan="{{ $labelColspan }}" class="c">Total</td>
                @foreach($dynamicColumns as $i => $colName)
                    @continue(!$isMoney($colName))
                    @php $colTotal = strcasecmp(trim($colName), 'Tagihan') === 0 ? $total : Cols::sumColumn($memo->items, $i); @endphp
                    <td class="r">Rp {{ rupiah($colTotal) }}</td>
                @endforeach
                @unless($hasInlineTagihan)
                    <td class="r">Rp {{ rupiah($total) }}</td>
                @endunless
            </tr>
            @endif
        </tbody>
    </table>
    @endif

    @if(filled($memo->instruksi))
        <p>{!! MemoText::render($memo->instruksi, $total) !!}</p>
    @endif

    @if($memo->sertakan_rekening)
    <table class="memo-rek">
        @if(filled($memo->atas_nama))<tr><td class="lbl">Atas Nama</td><td>: {{ $memo->atas_nama }}</td></tr>@endif
        @if(filled($memo->bank))<tr><td class="lbl">Bank</td><td>: {{ $memo->bank }}</td></tr>@endif
        @if(filled($memo->no_rek))<tr><td class="lbl">No. Rekening</td><td>: {{ $memo->no_rek }}</td></tr>@endif
    </table>
    @endif

    @if(filled($memo->penutup))
        <p>{!! MemoText::render($memo->penutup, $total) !!}</p>
    @endif

    @if(count($signerList) > 1)
        <table class="memo-sign">
            <tr>
                @foreach($signerList as $i => $sg)
                    <td style="text-align: {{ $i === 0 ? 'left' : 'center' }};">
                        {{ $sg['label'] ?: '' }}<br><br><br><br><br>
                        <span class="memo-sign-name">{{ $sg['nama'] }}</span><br>
                        {{ $sg['jabatan'] }}
                    </td>
                @endforeach
            </tr>
        </table>
    @else
        @php
            $sg = $signerList[0] ?? ['label' => '', 'nama' => '', 'jabatan' => ''];
            // Tanda tangan otomatis (Admin Tim) tetap memakai salam "Hormat kami," seperti sebelumnya.
            if (empty($memo->signers)) { $sg['label'] = 'Hormat kami,'; }
        @endphp
        <div style="margin-top: 26px;">
            @if(filled($sg['label']))<div>{{ $sg['label'] }}</div>@endif
            <br><br><br><br>
            <div class="memo-sign-name">{{ $sg['nama'] }}</div>
            <div>{{ $sg['jabatan'] }}</div>
        </div>
    @endif
</div>
