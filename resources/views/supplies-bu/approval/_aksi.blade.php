@php $data = $item->ringkas() + (isset($sisa) ? ['stok' => $sisa] : []); @endphp
<div class="flex gap-2">
    @if($boleh)
        <button type="button" @click="setuju = {{ Js::from($data) }}" class="px-3 py-1 bg-green-600 text-white rounded text-xs font-semibold hover:bg-green-700 border border-transparent">Setujui</button>
        <button type="button" @click="tolak = {{ Js::from($data) }}" class="px-3 py-1 rounded text-xs font-semibold bg-white border border-red-300 text-red-600 hover:bg-red-50">Tolak</button>
    @endif
    <button type="button" @click="detail = {{ Js::from($data) }}" class="inline-flex items-center justify-center px-3 py-1 rounded text-xs font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Detail</button>
</div>
