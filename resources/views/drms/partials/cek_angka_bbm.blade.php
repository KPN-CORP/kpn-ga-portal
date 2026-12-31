{{-- Peringatan salah ketik jumlah / harga di form BBM. Ditampilkan sekali saat Kirim; driver tetap bisa mengirim
     setelah mencentang bahwa angkanya sesuai struk. Batas wajar: FuelLog::HARGA_WAJAR. --}}
<script>
(function () {
    const BATAS = @json(\App\Models\Drms\FuelLog::HARGA_WAJAR);
    const jumlah = document.getElementById('fuel_liters');
    const total  = document.querySelector('input[name="fuel_total_price"]');
    const odo    = document.querySelector('input[name="odometer_start"]');
    if (!jumlah || !total) return;
    const form = jumlah.closest('form');
    let kotak = null;
    let disetujui = ''; // pasangan angka yang sudah dinyatakan benar oleh driver

    function listrik() {
        const v = document.getElementById('vehicle_id');
        if (!v) return false;
        const fuel = v.tagName === 'SELECT'
            ? (v.selectedOptions[0] ? v.selectedOptions[0].getAttribute('data-fuel') : '')
            : (typeof VEHICLES_DATA === 'undefined' ? '' : (VEHICLES_DATA.find(x => String(x.id) === String(v.value)) || {}).fuel);
        return String(fuel || '').toLowerCase() === 'listrik';
    }
    const fmt = n => Number(n).toLocaleString('id-ID', { maximumFractionDigits: 2 });
    const bulat = n => Math.round(n * 100) / 100;

    // null = wajar; selain itu {pesan, input, saran}
    function periksa() {
        const j = parseFloat(jumlah.value), t = parseFloat(total.value);
        if (!(j > 0) || !(t >= 0)) return null;
        const ev = listrik(), satuan = ev ? 'kWh' : 'liter';
        const [min, maks] = BATAS[ev ? 'listrik' : 'bbm'];
        const wajar = (a, b) => b / a >= min && b / a <= maks;
        if (wajar(j, t)) return null;

        const pesan = fmt(j) + ' ' + satuan + ' dengan total Rp ' + fmt(t) + ' berarti Rp ' + fmt(t / j) + ' per ' + satuan + '.';
        if (odo && odo.value && Number(odo.value) === j) {
            return { pesan: pesan + ' Jumlah ' + satuan + ' sama dengan odometer, sepertinya salah kolom.' };
        }
        // Kemungkinan salah letak koma/titik: total yang terlalu kecil, atau jumlah
        if (t < 5000) {
            const x = [10, 100, 1000].map(k => bulat(t * k)).find(x => wajar(j, x));
            return x ? { pesan, input: total, saran: x, teks: 'Rp ' + fmt(x) } : { pesan };
        }
        const x = [0.1, 0.01, 0.001, 10, 100].map(k => bulat(j * k)).find(x => x > 0 && wajar(x, t));
        return x ? { pesan, input: jumlah, saran: x, teks: fmt(x) + ' ' + satuan } : { pesan };
    }

    function tutup() { if (kotak) { kotak.remove(); kotak = null; } }

    function tampilkan(h) {
        tutup();
        kotak = document.createElement('div');
        kotak.id = 'cek_angka_bbm';
        kotak.setAttribute('role', 'alert');
        kotak.className = 'mb-4 rounded-lg border border-red-400 bg-red-50 p-3 text-sm text-red-800';
        const p = (teks, kelas) => { const e = document.createElement('p'); e.textContent = teks; e.className = kelas; kotak.appendChild(e); };
        p('⚠️ Angka tidak wajar, periksa lagi dengan struk', 'font-semibold');
        p(h.pesan, 'mt-1');
        if (h.saran) {
            p('Apakah maksudnya ' + h.teks + '?', 'mt-1');
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = 'Ya, ganti jadi ' + h.teks;
            b.className = 'mt-2 px-4 py-2 bg-blue-600 text-white rounded';
            b.addEventListener('click', function () { h.input.value = h.saran; tutup(); });
            kotak.appendChild(b);
        }
        const label = document.createElement('label');
        label.className = 'mt-3 flex items-center gap-2';
        const cek = document.createElement('input');
        cek.type = 'checkbox';
        cek.addEventListener('change', function () { disetujui = cek.checked ? jumlah.value + '|' + total.value : ''; });
        label.append(cek, document.createTextNode('Angka sudah benar sesuai struk, tetap kirim'));
        kotak.appendChild(label);
        jumlah.closest('.grid').after(kotak);
        kotak.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    [jumlah, total].forEach(i => i.addEventListener('input', tutup));

    // Fase capture di document: berjalan sebelum listener form lain, jadi tombol belum terkunci "Menyimpan...".
    document.addEventListener('submit', function (e) {
        if (e.target !== form) return;
        const mode = (e.submitter && e.submitter.value) || (document.getElementById('save_mode') || {}).value;
        if (mode === 'draft') return;
        const h = periksa();
        if (!h || disetujui === jumlah.value + '|' + total.value) return;
        e.preventDefault();
        e.stopPropagation();
        tampilkan(h);
    }, true);
})();
</script>
