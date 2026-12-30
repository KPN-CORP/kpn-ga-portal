{{--
    Dropdown yang bisa dicari (pengganti <select>), tampilannya sama dengan E-Supplies.
    $nama: nama field, sekaligus id input hidden-nya. Event "change" tetap terkirim saat pilihan berubah.
    $label: "Area" / "Barang". $pilihan: koleksi [id => teks].
    Untuk filter: $teksSemua (mis. "Semua Area", nilainya kosong) dan $nilaiAwal (mis. request('id_area')).
    Mengisi dari JavaScript: kirim event "atur" (bubbles) dari input hidden-nya, detail berisi
    nilai dan/atau daftar [{id, teks}] dan/atau pesan (teks saat daftar kosong).
--}}
@php
    if (isset($teksSemua)) {
        $pilihan = collect(['' => $teksSemua])->union($pilihan);
    }
    $dipilih  = old($nama, $nilaiAwal ?? null);
    $terpilih = is_scalar($dipilih) && $pilihan->has($dipilih) ? (string) $dipilih : '';
@endphp
<div x-data="{
        index: '{{ $nama }}',
        item: { id_barang: {{ Js::from($terpilih) }} },
        daftar: {{ Js::from($pilihan->map(fn ($teks, $id) => ['id' => (string) $id, 'teks' => $teks])->values()) }},
        pesan: '{{ $label }} tidak ditemukan',
        atur(d) {
            if (d.daftar) this.daftar = d.daftar.map(b => ({ id: String(b.id), teks: b.teks }));
            if (d.pesan !== undefined) this.pesan = d.pesan;
            if (d.nilai !== undefined) this.item.id_barang = this.cari(String(d.nilai ?? '')) ? String(d.nilai ?? '') : '';
        },
        cari(id) { return this.daftar.find(b => b.id === id); },
        label(b) { return b ? b.teks : ''; },
        boleh(b) { return true; },
        saring(q) {
            const kata = q.toLowerCase().split(/\s+/).filter(Boolean);
            return this.daftar.filter(b => kata.every(k => b.teks.toLowerCase().includes(k)));
        }
    }"
    @atur="atur($event.detail)"
    x-init="$watch('item.id_barang', () => $nextTick(() => document.getElementById('{{ $nama }}').dispatchEvent(new Event('change'))))">
    @include('supplies._pilih_barang', [
        'nama'     => "'{$nama}'",
        'idInput'  => $nama,
        'nilai'    => $terpilih,
        'label'    => $label,
        'petunjuk' => $petunjuk,
        'pesan'    => 'pesan',
        'kelas'    => 'text-sm focus:ring-2 focus:ring-blue-500',
    ])
</div>
