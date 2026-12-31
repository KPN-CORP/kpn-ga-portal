{{-- Tanda struk sama (lihat App\Support\DrmsStrukSama). $log, $lengkap (bool). Hanya untuk yang boleh memverifikasi. --}}
@php
    $user = auth()->user();
    $cocok = $log->relationLoaded('strukSama') && !$log->is_draft && $log->verifiableBy($user)
        ? $log->strukSama : collect();
    $sama = $cocok->contains('tingkat', 'sama');
    $alasan = function ($c) {
        if ($c['tingkat'] !== 'sama') return 'kendaraan, tanggal, odometer, jumlah, total';
        [$x, $y] = $c['struk'];
        return implode(', ', array_filter([
            $x['nomor'] && $x['nomor'] === $y['nomor'] ? 'no. transaksi ' . $x['nomor'] : null,
            $x['waktu'] && $x['waktu'] === $y['waktu'] ? 'jam struk ' . $x['waktu'] : null,
            $x['total'] && $x['total'] === $y['total'] ? 'total struk' : null,
        ]));
    };
@endphp
@if($cocok->isNotEmpty())
    @if(!empty($lengkap))
        @php
            $kolom = collect([['log' => $log, 'struk' => $cocok->first()['struk'][0]]])
                ->concat($cocok->map(fn ($c) => ['log' => $c['log'], 'struk' => $c['struk'][1]]));
            $rp = fn ($v) => 'Rp ' . number_format($v, 0, ',', '.');
            $baris = [
                'Tanggal pengisian' => fn ($k) => $k['log']->filling_date->format('d M Y'),
                'Kendaraan'         => fn ($k) => $k['log']->vehicle->plate_number ?? null,
                'Driver'            => fn ($k) => $k['log']->driver->name ?? null,
                'Odometer'          => fn ($k) => number_format($k['log']->odometer_start, 0, ',', '.') . ' km',
                'Jumlah'            => fn ($k) => number_format($k['log']->fuel_liters, 2, ',', '.') . ' ' . (($k['log']->vehicle->fuel_type ?? '') === 'Listrik' ? 'kWh' : 'Liter'),
                'Total'             => fn ($k) => $rp($k['log']->total_cost),
                'No. transaksi di struk' => fn ($k) => $k['struk']['nomor'] ?? null,
                'Jam di struk'      => fn ($k) => $k['struk']['waktu'] ?? null,
                'Disubmit'          => fn ($k) => $k['log']->submitted_at?->format('d M Y H:i:s'),
            ];
        @endphp
        <div id="struk-sama" class="mb-6 border-l-4 p-4 rounded text-sm {{ $sama ? 'bg-red-50 border-red-400' : 'bg-amber-50 border-amber-400' }}">
            <p class="font-semibold {{ $sama ? 'text-red-800' : 'text-amber-900' }}">⚠️ {{ $sama ? 'Struk sama dengan log lain' : 'Isian sama persis dengan log lain' }}</p>
            <p class="mt-1 text-gray-700">Bandingkan foto struknya. Isi yang sama dengan log ini diberi tanda <span class="font-semibold text-red-700">= sama</span>.</p>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200 text-left">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2"></th>
                            @foreach($kolom as $i => $k)
                                <th class="px-3 py-2 whitespace-nowrap">
                                    @if($i === 0)
                                        Log ini
                                    @else
                                        Log pembanding
                                        @if($k['log']->viewableBy($user))
                                            <a href="{{ route('drms.fuel-logs.show', $k['log']->id) }}" target="_blank" class="ml-1 font-normal text-blue-600 underline">Buka log</a>
                                        @endif
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr>
                            <td class="px-3 py-2 text-gray-500 align-top">Foto struk</td>
                            @foreach($kolom as $k)
                                <td class="px-3 py-2 align-top">
                                    @if(!$k['log']->receipt_file)
                                        <span class="text-gray-500">Tidak ada foto</span>
                                    @elseif($k['log']->photosViewableBy($user))
                                        <a href="{{ route('drms.private.image.viewer', $k['log']->receipt_file) }}" target="_blank">
                                            <img src="{{ route('drms.private.image', $k['log']->receipt_file) }}" alt="Foto struk {{ $k['log']->filling_date->format('d M Y') }}" loading="lazy"
                                                 class="w-56 h-64 object-contain bg-gray-100 border border-gray-200 rounded">
                                        </a>
                                    @else
                                        <span class="text-gray-500">Anda tidak punya akses ke foto ini</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                        @foreach($baris as $nama => $isi)
                            @php $acuan = $isi($kolom[0]); @endphp
                            @continue($kolom->every(fn ($k) => $isi($k) === null))
                            <tr>
                                <td class="px-3 py-2 text-gray-500 whitespace-nowrap">{{ $nama }}</td>
                                @foreach($kolom as $i => $k)
                                    @php $v = $isi($k); $cocokIsi = $i > 0 && $v !== null && $v === $acuan; @endphp
                                    <td class="px-3 py-2 whitespace-nowrap {{ $cocokIsi ? 'bg-red-50 font-semibold' : '' }}">
                                        {{ $v ?? '-' }}
                                        @if($cocokIsi)<span class="ml-1 text-xs text-red-700">= sama</span>@endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="mt-2 px-2 py-1.5 rounded text-xs {{ $sama ? 'bg-red-50 text-red-800' : 'bg-amber-50 text-amber-900' }}">
            <p class="font-semibold">⚠️ {{ $sama ? 'Struk sama dengan:' : 'Isian sama persis dengan:' }}</p>
            @foreach($cocok->take(3) as $c)
                <p class="mt-0.5">{{ $c['log']->filling_date->format('d M Y') }}, {{ $c['log']->vehicle->plate_number ?? '-' }}, {{ $c['log']->driver->name ?? '-' }}@if($c['log']->submitted_at), submit {{ $c['log']->submitted_at->format('d M H:i') }}@endif</p>
                <p>Yang sama: {{ $alasan($c) }}</p>
            @endforeach
            @if($cocok->count() > 3)<p class="mt-0.5">dan {{ $cocok->count() - 3 }} log lain</p>@endif
            <a href="{{ route('drms.fuel-logs.show', ['fuel_log' => $log->id, 'back' => request()->fullUrl()]) }}#struk-sama" class="inline-block mt-1 font-semibold text-blue-700 underline">Bandingkan struk</a>
        </div>
    @endif
@endif
