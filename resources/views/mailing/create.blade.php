@extends('layouts.app-mailing-sidebar')
@section('title', 'Input Mailing Room')

@section('content')
<div class="space-y-4">
    <div class="flex justify-between items-center gap-3">
        <div>
            <h1 class="text-lg md:text-2xl font-bold text-gray-900">Input Mailing Room</h1>
            <p class="text-xs md:text-sm text-gray-600">Scan atau ketik resi. Bisa banyak dokumen sekaligus.</p>
        </div>
        <a href="{{ route('mailing.proses') }}" class="shrink-0 px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-lg text-sm font-semibold">Kembali</a>
    </div>

    @include('mailing.partials.flash')

    <form id="formInput" method="POST" action="{{ route('mailing.store.bulk') }}" class="space-y-3">
        @csrf
        <div id="daftarBaris" class="space-y-3"></div>

        <div class="sticky bottom-3 z-30 flex gap-2 p-3 bg-white border border-gray-200 rounded-xl shadow-lg">
            <button type="button" id="tambahBaris" class="flex-1 md:flex-none px-4 py-3 bg-gray-100 hover:bg-gray-200 rounded-lg text-sm font-semibold">
                <i class="fas fa-plus mr-1"></i> Tambah
            </button>
            <button type="submit" id="simpanSemua" class="flex-1 md:flex-none md:ml-auto px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold">
                Simpan <span id="jumlahBaris">1</span> mailing
            </button>
        </div>
    </form>

    <datalist id="daftarEkspedisi">
        @foreach($ekspedisi as $e)<option value="{{ $e['nama'] }}"></option>@endforeach
    </datalist>
    <datalist id="daftarPelanggan"></datalist>
</div>

<template id="templatBaris">
    <div class="baris bg-white border border-gray-200 rounded-xl p-4">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold text-gray-500">Mailing #<span data-nomor></span></span>
            <button type="button" data-hapus class="px-2 py-1 text-red-600 hover:text-red-800 text-xs font-medium">Hapus</button>
        </div>
        <p data-alasan class="hidden mb-3 px-3 py-2 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg"></p>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-gray-700 mb-1">Nomor resi *</label>
                <div class="flex gap-2">
                    <input data-f="mailing_resi" maxlength="100" required autocomplete="off" class="flex-1 min-w-0 border rounded-lg px-3 py-2 text-sm">
                    <button type="button" data-scan aria-label="Scan barcode resi" class="shrink-0 px-3 py-2 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg hover:bg-blue-100"><i class="fas fa-barcode"></i></button>
                </div>
                <p data-ganda class="hidden mt-1 text-xs text-amber-700"></p>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-gray-700 mb-1">Pengirim *</label>
                <input data-f="mailing_pengirim" maxlength="100" required autocomplete="off" class="w-full border rounded-lg px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-gray-700 mb-1">Ditujukan kepada *</label>
                <input data-f="mailing_penerima" maxlength="100" required autocomplete="off" placeholder="Nama sesuai paket" class="w-full border rounded-lg px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-gray-700 mb-1">Lantai *</label>
                <select data-f="mailing_lantai" required class="w-full border rounded-lg px-3 py-2 text-sm">
                    <option value="">Pilih</option>
                    @foreach($daftarLantai as $lt)<option value="{{ $lt }}">Lantai {{ $lt }}</option>@endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-gray-700 mb-1">Ekspedisi *</label>
                <input data-ekspedisi list="daftarEkspedisi" required autocomplete="off" placeholder="Ketik atau pilih" class="w-full border rounded-lg px-3 py-2 text-sm">
                <input type="hidden" data-f="id_ekspedisi">
            </div>
        </div>
    </div>
</template>
@endsection

@push('scripts')
@include('mailing.partials.scanner')
<script>
(function () {
    const ekspedisi  = @json($ekspedisi);
    const pelanggans = @json($pelanggans);
    const barisGagal = @json($barisGagal);
    const urlCari    = @json(route('mailing.cari-resi'));

    // Awalan resi -> id_ekspedisi, hanya pola yang konsisten di data mailing. Selalu bisa dikoreksi.
    const pola = [
        [/^SPX/i, 50], [/^J[DOY]\d/i, 4], [/^\d{2}LP\d/i, 35], [/^(LPU|UZ)\d/i, 3], [/^P\d{2}[0-9A-Z]{11}$/i, 3],
        [/^(660\d|6000)\d{8}$/, 2], [/^(CSS\d|CLGE|MCT2|CGKE|UPGC|TKGE|BPNE|DJBE)/i, 1], [/^ID[DH]\d/i, 23], [/^GTL7/i, 53],
    ];

    const wadah = document.getElementById('daftarBaris');
    const templat = document.getElementById('templatBaris');
    let index = 0;

    const semuaBaris = () => [...wadah.querySelectorAll('.baris')];
    const f = (baris, nama) => baris.querySelector(`[data-f="${nama}"]`);
    const normal = (t) => t.trim().toLowerCase();

    function segarkan() {
        semuaBaris().forEach((b, i) => { b.querySelector('[data-nomor]').textContent = i + 1; });
        document.getElementById('jumlahBaris').textContent = semuaBaris().length;
    }

    function isiEkspedisi(baris, id, otomatis) {
        const data = ekspedisi.find(e => String(e.id) === String(id));
        const input = baris.querySelector('[data-ekspedisi]');
        input.value = data ? data.nama : '';
        f(baris, 'id_ekspedisi').value = data ? data.id : '';
        input.dataset.otomatis = otomatis ? '1' : '';
        input.setCustomValidity('');
    }

    async function periksaResi(baris) {
        const resi = f(baris, 'mailing_resi').value.trim();
        const info = baris.querySelector('[data-ganda]');
        info.classList.add('hidden');
        // Resi asli selalu memuat angka; "TIDAK ADA NO RESI" tidak perlu diperiksa
        if (resi.length < 6 || !/\d{4}/.test(resi)) return;

        const ekspedisiInput = baris.querySelector('[data-ekspedisi]');
        const cocok = pola.find(([re]) => re.test(resi));
        if (cocok && (!ekspedisiInput.value || ekspedisiInput.dataset.otomatis)) isiEkspedisi(baris, cocok[1], true);

        const tampil = (teks) => { info.textContent = teks; info.classList.remove('hidden'); };
        if (semuaBaris().some(b => b !== baris && normal(f(b, 'mailing_resi').value) === normal(resi))) {
            tampil('Resi ini sudah ada di baris lain.');
            return;
        }
        try {
            const r = await fetch(urlCari + '?' + new URLSearchParams({ resi, persis: 1 }), { headers: { Accept: 'application/json' } });
            if (!r.ok) return;
            const { data } = await r.json();
            if (data.length && f(baris, 'mailing_resi').value.trim() === resi) {
                tampil(`Resi ini sudah diinput ${data[0].tanggal_input} untuk ${data[0].penerima} (${data[0].status}).`);
            }
        } catch (e) { /* peringatan saja, input tetap jalan */ }
    }

    function scan(baris) {
        const pakai = (kode, ui) => {
            f(baris, 'mailing_resi').value = kode.slice(0, 100);
            ui.tutup();
            periksaResi(baris);
            f(baris, 'mailing_pengirim').focus();
        };
        window.MailingScanner?.open({
            judul: 'Scan resi',
            onCodes: (codes, ui) => {
                if (codes.length === 1) return pakai(codes[0], ui);
                ui.pesan('Ada beberapa barcode. Pilih nomor resinya:');
                ui.hasil(...codes.map(k => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'block w-full text-left px-3 py-3 border border-blue-200 bg-blue-50 rounded-lg text-sm font-semibold break-all';
                    b.textContent = k;
                    b.onclick = () => pakai(k, ui);
                    return b;
                }));
            },
        });
    }

    function tambah(data) {
        const sebelum = semuaBaris().at(-1);
        const baris = templat.content.firstElementChild.cloneNode(true);
        const i = index++;
        baris.querySelectorAll('[data-f]').forEach(el => { el.name = `mailings[${i}][${el.dataset.f}]`; });
        wadah.appendChild(baris);

        if (data) {
            ['mailing_resi', 'mailing_pengirim', 'mailing_penerima', 'mailing_lantai'].forEach(k => { f(baris, k).value = data[k] ?? ''; });
            isiEkspedisi(baris, data.id_ekspedisi, false);
            const alasan = baris.querySelector('[data-alasan]');
            alasan.textContent = 'Belum tersimpan: ' + data.alasan;
            alasan.classList.remove('hidden');
        } else if (sebelum && f(sebelum, 'id_ekspedisi').value) {
            isiEkspedisi(baris, f(sebelum, 'id_ekspedisi').value, true);
        }

        baris.querySelector('[data-scan]').onclick = () => scan(baris);
        baris.querySelector('[data-hapus]').onclick = () => {
            baris.remove();
            if (!semuaBaris().length) tambah();
            segarkan();
        };
        f(baris, 'mailing_resi').addEventListener('change', () => periksaResi(baris));

        const eks = baris.querySelector('[data-ekspedisi]');
        eks.addEventListener('input', () => {
            const data = ekspedisi.find(e => normal(e.nama) === normal(eks.value));
            f(baris, 'id_ekspedisi').value = data ? data.id : '';
            eks.dataset.otomatis = '';
            eks.setCustomValidity(data || !eks.value ? '' : 'Pilih ekspedisi dari daftar.');
        });

        // Saran nama pelanggan; boleh diabaikan (nama di paket bisa orang yang sudah resign)
        const tujuan = f(baris, 'mailing_penerima');
        tujuan.setAttribute('list', 'daftarPelanggan');
        tujuan.addEventListener('input', () => {
            const kata = normal(tujuan.value);
            const cocok = kata.length < 2 ? [] : pelanggans.filter(n => normal(n).includes(kata)).slice(0, 10);
            document.getElementById('daftarPelanggan').replaceChildren(...cocok.map(n => new Option(n, n)));
        });

        segarkan();
        return baris;
    }

    document.getElementById('tambahBaris').onclick = () => {
        const b = tambah();
        b.scrollIntoView({ block: 'center', behavior: 'smooth' });
        f(b, 'mailing_resi').focus({ preventScroll: true });
    };

    const form = document.getElementById('formInput');
    // Enter (juga dikirim alat scanner USB) pindah ke kolom berikutnya, bukan langsung menyimpan
    form.addEventListener('keydown', e => {
        if (e.key !== 'Enter' || !e.target.matches('input, select')) return;
        e.preventDefault();
        const kolom = [...form.querySelectorAll('.baris input:not([type=hidden]), .baris select')];
        (kolom[kolom.indexOf(e.target) + 1] ?? document.getElementById('tambahBaris')).focus();
    });
    form.addEventListener('submit', () => {
        const b = document.getElementById('simpanSemua');
        b.disabled = true;
        b.textContent = 'Menyimpan...';
    });
    // Kembali lewat tombol Back: tombol simpan jangan tertinggal dalam keadaan mati
    window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });

    if (barisGagal.length) barisGagal.forEach(tambah); else tambah();
    f(semuaBaris()[0], 'mailing_resi').focus();
})();
</script>
@endpush
