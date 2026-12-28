@extends('layouts.app_car_sidebar')
@section('title', 'Peta Kendaraan')

@section('content')
<div style="position: relative; height: 100vh; width: 100%;">
    <div id="map" style="height: 100%; width: 100%;"></div>
    @if(!empty($gpsError))
        <div role="alert" style="position:absolute; top:12px; left:50%; transform:translateX(-50%); z-index:1000; width:calc(100% - 24px); max-width:560px; background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:10px; padding:10px 14px; font-size:14px; box-shadow:0 6px 20px rgba(0,0,0,.12);">
            {{ $gpsError }}
        </div>
    @endif
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<style>
    .car-item { cursor: pointer; transition: 0.2s; }
    .car-item:hover { background: #f5f5f5; }
    .online { color: green; font-weight: bold; }
    .offline { color: red; font-weight: bold; }
    .btn-reset { width: 100%; padding: 8px; background: #2563eb; color: white; border: none; border-radius: 6px; }
</style>

<script>
    const gpsData = @json($gpsData);
    const map = L.map('map').setView([-6.2, 106.8], 10);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const markers = {};
    const tooltips = {};
    const carIcon = L.icon({
        iconUrl: 'https://cdn-icons-png.flaticon.com/512/3448/3448339.png',
        iconSize: [45,45],
        iconAnchor: [22,22],
        popupAnchor: [0,-20]
    });

    @foreach($gpsData as $plate => $info)
        markers['{{ $plate }}'] = L.marker([{{ $info['lat'] }}, {{ $info['lng'] }}], { icon: carIcon }).addTo(map);
        markers['{{ $plate }}'].bindPopup(`
            <div style="min-width:220px">
                <div style="font-size:16px; font-weight:bold; margin-bottom:8px;">🚗 {{ $plate }}</div>
                <div>📍 {{ $info['alamat'] ?? '-' }}</div>
                <div>📡 Status: {{ $info['status'] ?? '-' }}</div>
                @if(!empty($info['waktu']))<div style="color:#64748b; font-size:12px; margin-top:4px;">🕒 Sinyal GPS terakhir {{ $info['waktu'] }}</div>@endif
            </div>
        `);
        tooltips['{{ $plate }}'] = L.tooltip({ permanent: true, direction: 'right', offset: [15,0] })
            .setContent(`<div style="background:white; padding:6px 10px; border-radius:10px; box-shadow:0 0 5px rgba(0,0,0,0.2);"><b>{{ $plate }}</b></div>`)
            .setLatLng([{{ $info['lat'] }}, {{ $info['lng'] }}]);
    @endforeach

    function showAllCars() {
        for (let plate in markers) {
            if (!map.hasLayer(markers[plate])) markers[plate].addTo(map);
            if (tooltips[plate] && map.hasLayer(tooltips[plate])) map.removeLayer(tooltips[plate]);
        }
        map.setView([-6.2, 106.8], 10);
    }

    function focusCar(plate, lat, lng) {
        for (let p in markers) {
            if (map.hasLayer(markers[p])) map.removeLayer(markers[p]);
            if (tooltips[p] && map.hasLayer(tooltips[p])) map.removeLayer(tooltips[p]);
        }
        if (markers[plate]) {
            markers[plate].addTo(map);
            if (tooltips[plate]) tooltips[plate].addTo(map);
            map.setView([lat, lng], 18);
            markers[plate].openPopup();
        } else {
            alert('Data GPS untuk ' + plate + ' tidak tersedia.');
        }
    }

    @if(isset($focusPlate) && array_key_exists($focusPlate, $gpsData))
        setTimeout(() => {
            const info = gpsData['{{ $focusPlate }}'];
            if (info) focusCar('{{ $focusPlate }}', info.lat, info.lng);
        }, 500);
    @endif
</script>
@endsection