{{-- Contoh foto yang benar (gambar ilustrasi) + keterangannya. $jenis: dashboard | struk.
     $ringkas (dashboard): true = satu baris saja, untuk foto kedua di form yang sama.
     $indikator (dashboard): false = hanya angka km yang diminta (Log Perjalanan).
     Gambar SVG dan style ditulis di sini, tidak perlu file di public maupun build ulang. --}}
@once
<style>
    .contoh-foto { display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: center; margin-bottom: 12px; padding: 10px; border: 1px solid #bbf7d0; border-radius: 10px; background: #f0fdf4; }
    .contoh-foto svg { flex: none; width: 42%; max-width: 170px; height: auto; border-radius: 8px; }
    .contoh-foto-teks { flex: 1; min-width: 0; }
    .contoh-foto-teks, .contoh-foto-jangan { font-size: 12px; line-height: 1.45; color: #374151; }
    .contoh-foto-teks strong { color: #166534; }
    .contoh-foto-teks ol { margin: 4px 0; padding-left: 18px; list-style: decimal; }
    .contoh-foto-jangan { flex: 0 0 100%; margin: 0; }
    .contoh-foto .contoh-foto-jangan { color: #b91c1c; }
</style>
@endonce
<div class="contoh-foto">
@if($jenis === 'dashboard' && ($ringkas ?? false))
    <p class="contoh-foto-jangan">Sama seperti contoh di atas, dashboard jangan terhalang struk, gagang setir, atau tangan.</p>
@elseif($jenis === 'dashboard')
    @php $pakaiIndikator = $indikator ?? true; @endphp
    <svg viewBox="0 0 200 150" role="img" aria-label="Contoh foto dashboard: angka ODO{{ $pakaiIndikator ? ' dan indikator BBM atau baterai' : '' }} terlihat jelas" font-family="Arial, sans-serif">
        <rect width="200" height="150" fill="#111827"/>
        <g fill="none" stroke-width="5" stroke-linecap="round">
            <path d="M24 82 A36 36 0 1 1 86 82" stroke="#4b5563"/>
            <path d="M114 82 A36 36 0 1 1 176 82" stroke="#4b5563"/>
        </g>
        <g stroke="#ef4444" stroke-width="3" stroke-linecap="round"><path d="M55 64 L36 78"/><path d="M145 64 L126 78"/></g>
        <circle cx="55" cy="64" r="5" fill="#9ca3af"/><circle cx="145" cy="64" r="5" fill="#9ca3af"/>
        <g fill="#d1d5db" font-size="9" text-anchor="middle"><text x="55" y="50">km/h</text><text x="145" y="50">rpm</text></g>
        <rect x="12" y="102" width="106" height="34" rx="5" fill="#1f2937" stroke="#22c55e" stroke-width="2.5"/>
        <text x="65" y="125" fill="#fff" font-size="15" font-weight="bold" text-anchor="middle">ODO 45210</text>
        <rect x="128" y="102" width="60" height="34" rx="5" fill="#1f2937" stroke="{{ $pakaiIndikator ? '#22c55e' : '#4b5563' }}" stroke-width="2.5"/>
        <g font-size="10" font-weight="bold" fill="#fff"><text x="133" y="123">E</text><text x="177" y="123">F</text></g>
        <g fill="#facc15"><rect x="143" y="112" width="6" height="14"/><rect x="151" y="112" width="6" height="14"/><rect x="159" y="112" width="6" height="14"/></g><rect x="167" y="112" width="6" height="14" fill="#4b5563"/>
        <g fill="#16a34a"><circle cx="14" cy="101" r="9"/>@if($pakaiIndikator)<circle cx="130" cy="101" r="9"/>@endif</g>
        <g fill="#fff" font-size="11" font-weight="bold" text-anchor="middle"><text x="14" y="105">1</text>@if($pakaiIndikator)<text x="130" y="105">2</text>@endif</g>
    </svg>
    <div class="contoh-foto-teks">
        <strong>Contoh foto yang benar</strong>
        <ol>
            <li>Angka km (ODO) terlihat lengkap, bukan TRIP.</li>
            @if($pakaiIndikator)
            <li>Indikator BBM/baterai ikut terlihat.</li>
            @endif
            <li>Dashboard tidak terhalang apa pun.</li>
        </ol>
    </div>
    <p class="contoh-foto-jangan">Jangan sampai struk, gagang setir, atau tangan menutupi dashboard. Kalau terhalang setir, geser posisi HP lalu foto ulang. Foto jangan buram, silau, atau terlalu jauh.</p>
@else
    <svg viewBox="0 0 200 220" role="img" aria-label="Contoh foto struk: tanggal, jumlah liter atau kWh, dan total harga terlihat jelas" font-family="Arial, sans-serif">
        <rect width="200" height="220" fill="#9ca3af"/>
        <rect x="22" y="10" width="156" height="200" fill="#fff"/>
        <g fill="#111827" font-size="11">
            <text x="100" y="30" font-size="13" font-weight="bold" text-anchor="middle">STRUK PENGISIAN</text>
            <path d="M34 40 H166" stroke="#9ca3af" stroke-dasharray="4 3"/>
            <text x="42" y="63">Waktu</text><text x="162" y="63" text-anchor="end">29/12/2026</text>
            <text x="42" y="90">Harga/Liter</text><text x="162" y="90" text-anchor="end">Rp 10.000</text>
            <text x="42" y="119">Volume</text><text x="162" y="119" text-anchor="end">(L) 20,00</text>
            <text x="42" y="157" font-weight="bold">Total</text><text x="162" y="157" font-weight="bold" text-anchor="end">Rp 200.000</text>
            <path d="M34 178 H166" stroke="#9ca3af" stroke-dasharray="4 3"/>
            <text x="100" y="197" font-size="10" text-anchor="middle">Terima kasih</text>
        </g>
        <g fill="none" stroke="#22c55e" stroke-width="2.5"><rect x="34" y="48" width="134" height="23" rx="4"/><rect x="34" y="104" width="134" height="23" rx="4"/><rect x="34" y="142" width="134" height="23" rx="4"/></g>
        <g fill="#16a34a"><circle cx="30" cy="59" r="9"/><circle cx="30" cy="115" r="9"/><circle cx="30" cy="153" r="9"/></g>
        <g fill="#fff" font-size="11" font-weight="bold" text-anchor="middle"><text x="30" y="63">1</text><text x="30" y="119">2</text><text x="30" y="157">3</text></g>
    </svg>
    <div class="contoh-foto-teks">
        <strong>Contoh foto yang benar</strong>
        <ol>
            <li>Tanggal pengisian terlihat.</li>
            <li>Jumlah liter/kWh terbaca jelas.</li>
            <li>Total harga terbaca jelas.</li>
        </ol>
    </div>
    <p class="contoh-foto-jangan">Seluruh struk masuk foto, tidak terlipat atau buram. Pakai struk pengisian ini, bukan struk lama.</p>
@endif
</div>
