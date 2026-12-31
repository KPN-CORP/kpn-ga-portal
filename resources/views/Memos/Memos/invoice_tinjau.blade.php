@extends('layouts.app_memos')
@section('title', 'Tinjau Memo dari Invoice')
@section('content')
@php $rp = fn ($n) => number_format((float) $n, 0, ',', '.'); @endphp
<div class="w-full px-2 md:px-4">
    <div class="flex flex-wrap justify-between items-center gap-2 mb-4">
        <div>
            <h2 class="text-2xl font-bold">Tinjau Memo dari Invoice</h2>
            <p class="text-sm text-gray-500">{{ $jumlah }} file dibaca. Memo belum dibuat sampai Anda menekan tombol di bawah.</p>
        </div>
        <a href="{{ route('memos.invoice.form') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Upload ulang</a>
    </div>

    @if(session('error') || $errors->any())
        <div class="mb-4 bg-red-50 text-red-700 text-sm px-4 py-2 rounded-lg">{{ session('error') ?: $errors->first() }}</div>
    @endif

    @if($lain->isNotEmpty())
        <div class="mb-4 bg-red-50 text-red-700 text-sm px-4 py-3 rounded-lg">
            <p class="font-semibold">{{ $lain->count() }} file tidak dipakai</p>
            <ul class="list-disc list-inside mt-1">@foreach($lain as $l)<li>{{ $l['nama'] }}: {{ $l['isi']['pesan'] }}</li>@endforeach</ul>
        </div>
    @endif
    @if($faktur_lepas->isNotEmpty())
        <div class="mb-4 bg-amber-50 text-amber-900 text-sm px-4 py-3 rounded-lg">
            <p class="font-semibold">Ada faktur pajak, tetapi invoicenya belum diupload</p>
            <ul class="list-disc list-inside mt-1">@foreach($faktur_lepas as $f)<li>{{ $f['isi']['no'] }}, {{ $f['isi']['pembeli'] }}, Rp {{ $rp($f['isi']['nilai']) }} ({{ $f['nama'] }})</li>@endforeach</ul>
        </div>
    @endif

    @if($memo->isEmpty())
        <div class="bg-white rounded-xl shadow-sm p-6 text-sm text-gray-600">Tidak ada invoice Arandra di file yang diupload, jadi tidak ada memo yang bisa dibuat.</div>
    @else
    <form action="{{ route('memos.invoice.buat', $token) }}" method="POST" class="space-y-4" onsubmit="const b=this.querySelector('button[type=submit]'); b.disabled=true; b.textContent='Membuat draf...';">
        @csrf
        @foreach($memo as $m)
        <section class="bg-white rounded-xl shadow-sm p-4">
            <label class="flex items-start gap-3">
                <input type="checkbox" name="pilih[]" value="{{ $m['kunci'] }}" class="mt-1 rounded" @checked($m['pilih'])>
                <span class="flex-1 min-w-0">
                    <span class="block font-semibold text-gray-800">{{ $m['judul'] }}, invoice {{ $m['bulan'] }}</span>
                    <span class="block text-sm text-gray-500">{{ $m['baris']->count() }} invoice, jatuh tempo {{ $m['tempo'] }}, {{ $m['lampiran']->count() }} lampiran</span>
                    <span class="block text-xs text-gray-500">{{ $m['template'] ? 'Teks dari template: ' . $m['template'] : 'Teks bawaan, karena Anda belum punya template Arandra' }}</span>
                </span>
                <span class="font-semibold text-gray-800 whitespace-nowrap">Rp {{ $rp($m['total']) }}</span>
            </label>
            @if($m['catatan'])
                <div class="mt-3 bg-amber-50 text-amber-900 text-sm px-4 py-3 rounded-lg">
                    <p class="font-semibold">Perlu dicek</p>
                    <ul class="list-disc list-inside mt-1">@foreach($m['catatan'] as $c)<li>{{ $c }}</li>@endforeach</ul>
                </div>
            @endif
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead><tr class="text-xs text-gray-500 border-b text-left">
                        <th class="px-3 py-2">{{ $m['isi']['keterangan_label'] }}</th>
                        @foreach($m['kolom'] as $k)<th class="px-3 py-2 text-right whitespace-nowrap">{{ $k }}</th>@endforeach
                        <th class="px-3 py-2 text-right">Tagihan</th>
                    </tr></thead>
                    <tbody>
                        @foreach($m['baris'] as $b)
                        <tr class="border-b">
                            <td class="px-3 py-2">{{ $b['keterangan'] }}</td>
                            @foreach($b['dynamic_columns'] as $v)<td class="px-3 py-2 text-right whitespace-nowrap">{{ $v !== '' ? $v : '-' }}</td>@endforeach
                            <td class="px-3 py-2 text-right whitespace-nowrap font-medium">{{ $rp($b['tagihan']) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <details class="mt-2 text-sm text-gray-600">
                <summary class="cursor-pointer text-blue-600">Lihat teks memo</summary>
                <div class="mt-2 space-y-1">
                    <p><strong>Perihal:</strong> {{ $m['isi']['perihal'] }}</p>
                    <p>{{ $m['isi']['instruksi'] }}</p>
                    <p>{{ $m['isi']['bank'] }}, {{ $m['isi']['no_rek'] }}, {{ $m['isi']['atas_nama'] }}</p>
                </div>
            </details>
        </section>
        @endforeach
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg shadow-sm">Buat draf memo yang dicentang</button>
    </form>
    @endif
</div>
@endsection
