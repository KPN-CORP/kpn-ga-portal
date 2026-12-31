{{-- Tanda harga per liter/kWh di luar batas wajar (FuelLog::angkaTidakWajar). $log, $lengkap (bool). Hanya untuk yang boleh memverifikasi. --}}
@php $tidakWajar = !$log->is_draft && $log->verifiableBy(auth()->user()) ? $log->angkaTidakWajar() : null; @endphp
@if($tidakWajar)
    <div class="{{ !empty($lengkap) ? 'mb-6 border-l-4 border-amber-400 p-4 text-sm' : 'mt-2 px-2 py-1.5 text-xs' }} rounded bg-amber-50 text-amber-900">
        <p class="font-semibold">⚠️ Angka tidak wajar</p>
        <p class="mt-0.5">{{ $tidakWajar }} Cocokkan dengan struk.</p>
    </div>
@endif
