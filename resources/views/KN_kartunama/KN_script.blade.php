{{-- Script Kartu Nama. Disisipkan lewat layout, bukan public/, supaya ikut ter-deploy bersama view. --}}
<script>
@verbatim
(function () {
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const $ = id => document.getElementById(id);
    const buat = (tag, kelas, teks) => { const e = document.createElement(tag); if (kelas) e.className = kelas; if (teks !== undefined) e.textContent = teks; return e; };
    const data = id => JSON.parse($(id).textContent);

    // ---- Konfirmasi & cegah kirim dobel ----
    document.addEventListener('submit', e => {
        const pesan = (e.submitter && e.submitter.dataset.tanya) || e.target.dataset.tanya;
        if (pesan && !confirm(pesan)) { e.preventDefault(); return; }
        if (e.defaultPrevented || e.submitter?.hasAttribute('data-unduh')) return;
        setTimeout(() => e.target.querySelectorAll('button').forEach(b => { b.disabled = true; }), 0);
    });
    window.addEventListener('pageshow', () => document.querySelectorAll('button[disabled]').forEach(b => { b.disabled = false; }));

    // ---- Penggambar kartu: satu fungsi untuk editor, formulir, dan halaman detail ----
    function gambar(el, k, opsi = {}) {
        const sisi = el.dataset.sisi;
        el.style.aspectRatio = k.lebar + ' / ' + k.tinggi;
        el.style.backgroundImage = k.latar[sisi] ? 'url("' + k.latar[sisi] + '")' : '';
        el.replaceChildren();
        k.fields.filter(f => f.sisi === sisi).forEach(f => {
            const n = buat('div', 'kn-f');
            n.dataset.id = f.id;
            n.style.left = f.x + '%'; n.style.top = f.y + '%'; n.style.width = f.w + '%';
            if (f.jenis === 'teks') {
                const isi = k.isi[f.id] || (opsi.contoh ? f.label : '');
                if (!isi) return;
                const s = buat('span', '', isi), cqw = f.ukuran * 25.4 / 72 / k.lebar * 100;
                if (f.font && f.font !== 'helvetica') n.style.fontFamily = '"kn_' + f.font + '", Arial, sans-serif';
                n.style.fontSize = cqw + 'cqw'; n.style.color = f.warna; n.style.textAlign = f.rata; n.style.fontWeight = f.tebal ? '700' : '400';
                n.append(s); el.append(n);
                // Teks panjang mengecil sampai 60%, sama dengan KN_Desain::MIN_SKALA
                const skala = n.clientWidth / s.offsetWidth;
                if (skala < 1) n.style.fontSize = cqw * Math.max(0.6, skala) + 'cqw';
            } else {
                // Gambar tinggi mengecil sampai tepi bawah kartu, sama dengan KN_PdfService::lebarGambar
                n.style.setProperty('--sisa', (100 - f.y) * k.tinggi / k.lebar + 'cqw');
                const src = k.gambar[f.id];
                if (src) { const i = buat('img'); i.src = src; i.alt = f.label; i.draggable = false; n.append(i); }
                else if (opsi.contoh) { n.classList.add('kosong'); n.textContent = f.jenis === 'qr' ? 'QR' : f.label; }
                else return;
                el.append(n);
            }
        });
    }
    const kartu = () => document.querySelectorAll('.kn-kartu[data-sisi]');
    // Lebar teks baru benar setelah font selesai diunduh
    const saatFont = fn => document.fonts.addEventListener('loadingdone', fn);

    // ---- Halaman detail ----
    if ($('KN_lihat')) { const k = data('KN_lihat'), lihat = () => kartu().forEach(el => gambar(el, k)); lihat(); saatFont(lihat); }

    // ---- Formulir pemohon: kartu terisi saat mengetik ----
    const form = $('KN_form');
    if (form) {
        const k = data('KN_data'), qr = k.fields.filter(f => f.jenis === 'qr');
        const segarkan = () => kartu().forEach(el => gambar(el, k));
        let tunda, urut = 0;
        const buatQr = () => {
            clearTimeout(tunda);
            const aktif = qr.filter(f => k.isi[f.id]);
            if (!aktif.length) { qr.forEach(f => delete k.gambar[f.id]); return; }
            tunda = setTimeout(async () => {
                const no = ++urut;
                const kontak = k.fields.filter(f => f.jenis === 'teks' && f.kontak && k.isi[f.id]).map(f => ({ k: f.kontak, v: k.isi[f.id] }));
                let src = null;
                if (kontak.length) {
                    try {
                        const r = await fetch(form.dataset.qr, { method: 'POST', credentials: 'same-origin', body: JSON.stringify({ kontak }), headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf } });
                        if (r.ok) src = (await r.json()).gambar;
                    } catch (e) { /* pratinjau saja; server membuat QR lagi saat dikirim */ }
                }
                if (no !== urut) return;
                qr.forEach(f => { if (src && k.isi[f.id]) k.gambar[f.id] = src; else delete k.gambar[f.id]; });
                segarkan();
            }, 400);
        };
        form.addEventListener('input', e => {
            const id = e.target.dataset.field;
            if (!id || e.target.type === 'file') return;
            k.isi[id] = e.target.type === 'checkbox' ? (e.target.checked ? 1 : 0) : e.target.value.trim();
            buatQr(); segarkan();
        });
        form.addEventListener('change', e => {
            if (e.target.dataset.hapus) {
                const id = e.target.dataset.hapus;
                if (e.target.checked) { e.target.dataset.lama = k.gambar[id] || ''; delete k.gambar[id]; } else if (e.target.dataset.lama) k.gambar[id] = e.target.dataset.lama;
                segarkan();
            }
            if (e.target.type !== 'file' || !e.target.dataset.field) return;
            const f = e.target.files[0], id = e.target.dataset.field;
            if (f && /^image\/(png|jpeg)$/.test(f.type)) k.gambar[id] = URL.createObjectURL(f); else delete k.gambar[id];
            segarkan();
        });
        segarkan(); buatQr(); saatFont(segarkan);
    }

    // ---- Editor field admin ----
    const editor = $('KN_editor');
    if (!editor) return;
    const k = data('KN_data'), daftar = $('KN_daftar'), panel = $('KN_panel');
    let pilih = null, kotor = false;
    const kini = () => k.fields.find(f => f.id === pilih);
    const bulat = v => Math.round(v * 10) / 10, batas = (v, min, maks) => Math.max(min, Math.min(maks, v));
    // Field selalu berada di dalam kartu
    const rasio = k.lebar / k.tinggi;
    const rapikan = f => {
        f.w = batas(f.w, 3, f.jenis === 'qr' ? Math.min(100, 100 / rasio) : 100);
        const t = f.jenis === 'qr' ? f.w * rasio : f.jenis === 'teks' ? f.ukuran * 1.15 * 25.4 / 72 / k.tinggi * 100 : 2;
        f.x = bulat(batas(f.x, 0, Math.min(98, 100 - f.w))); f.y = Math.floor(batas(f.y, 0, Math.min(98, 100 - t)) * 10) / 10;
    };
    const ubah = () => { kotor = true; $('KN_belum').hidden = false; };

    function segarkan() {
        kartu().forEach(el => { gambar(el, k, { contoh: true });
            const n = pilih && el.querySelector('.kn-f[data-id="' + pilih + '"]');
            if (!n) return;
            n.classList.add('on');
            // Pegangan: sudut = besar kecil, sisi kanan = lebar kotak teks saja
            (kini().jenis === 'teks' ? ['sudut', 'sisi'] : ['sudut']).forEach(t => { const p = buat('i', 'kn-tarik ' + t); p.dataset.tarik = t; n.append(p); });
        });
        daftar.replaceChildren(...k.fields.map(f => {
            const b = buat('button', f.id === pilih ? 'on' : '');
            b.type = 'button'; b.dataset.id = f.id;
            b.append(buat('span', '', f.label || '(tanpa nama)'), buat('small', '', (f.jenis === 'teks' ? 'Teks' : f.jenis === 'qr' ? 'QR' : 'Gambar') + ', ' + f.sisi));
            return b;
        }));
        $('KN_kosong').hidden = k.fields.length > 0;
    }
    function isiPanel() {
        const f = kini();
        panel.hidden = !f;
        if (!f) return;
        panel.querySelectorAll('[data-k]').forEach(i => { if (i.type === 'checkbox') i.checked = !!f[i.dataset.k]; else i.value = f[i.dataset.k] ?? (i.dataset.k === 'font' ? 'helvetica' : ''); });
        panel.querySelectorAll('[data-hanya]').forEach(d => { d.hidden = !d.dataset.hanya.split(' ').includes(f.jenis); });
    }
    const pilihField = id => { pilih = id; segarkan(); isiPanel(); };

    document.querySelectorAll('[data-tambah]').forEach(b => b.addEventListener('click', () => {
        const jenis = b.dataset.tambah, dasar = { teks: 'Field baru', gambar: 'Barcode', qr: 'QR kontak' }[jenis];
        let label = dasar, n = 2;
        while (k.fields.some(f => f.label.toLowerCase() === label.toLowerCase())) label = dasar + ' ' + n++;
        const f = { id: 'f' + Math.random().toString(36).slice(2, 10), label, jenis, sisi: 'depan', wajib: jenis === 'teks', x: 8, y: Math.min(80, 10 + k.fields.length * 10 % 75), w: jenis === 'teks' ? 60 : 22 };
        if (jenis === 'teks') Object.assign(f, { font: 'helvetica', ukuran: 9, warna: '#111111', tebal: false, rata: 'left', sumber: '', kontak: '' });
        k.fields.push(f); ubah(); pilihField(f.id);
        const i = panel.querySelector('[data-k=label]'); i.focus(); i.select();
    }));
    daftar.addEventListener('click', e => { const b = e.target.closest('button'); if (b) pilihField(b.dataset.id); });
    panel.addEventListener('input', e => {
        const f = kini(), key = e.target.dataset.k;
        if (!f || !key) return;
        if (e.target.type === 'number' && (e.target.value === '' || !e.target.checkValidity())) return;
        f[key] = e.target.type === 'checkbox' ? e.target.checked : e.target.type === 'number' ? +e.target.value : e.target.value;
        rapikan(f); ubah(); segarkan();
    });
    $('KN_hapus').addEventListener('click', () => {
        if (!confirm('Hapus field ' + kini().label + '?')) return;
        k.fields = k.fields.filter(f => f.id !== pilih); ubah(); pilihField(null);
    });

    // Geser dengan mouse atau jari; panah keyboard untuk geser halus
    kartu().forEach(el => {
        el.addEventListener('pointerdown', e => {
            const n = e.target.closest('.kn-f');
            if (!n) return;
            e.preventDefault();
            pilihField(n.dataset.id);
            const f = kini(), r = el.getBoundingClientRect(), x0 = e.clientX, y0 = e.clientY, awal = { ...f }, tarik = e.target.dataset.tarik;
            const gerak = m => {
                const dx = (m.clientX - x0) / r.width * 100, dy = (m.clientY - y0) / r.height * 100;
                if (!tarik) { f.x = awal.x + dx; f.y = awal.y + dy; }
                else {
                    f.w = bulat(batas(awal.w + dx, 3, Math.min(100 - awal.x, f.jenis === 'qr' ? (100 - awal.y) / rasio : 100)));
                    if (tarik === 'sudut' && f.jenis === 'teks') {
                        // huruf dan kotak membesar dengan perbandingan yang sama
                        f.ukuran = bulat(batas(awal.ukuran * f.w / awal.w, 4, 40));
                        f.w = bulat(batas(awal.w * f.ukuran / awal.ukuran, 3, 100 - awal.x));
                    }
                }
                rapikan(f); ubah(); segarkan(); isiPanel();
            };
            const lepas = () => { removeEventListener('pointermove', gerak); removeEventListener('pointerup', lepas); removeEventListener('pointercancel', lepas); };
            addEventListener('pointermove', gerak); addEventListener('pointerup', lepas); addEventListener('pointercancel', lepas);
        });
        el.tabIndex = 0;
        el.addEventListener('keydown', e => {
            const g = { ArrowLeft: [-0.5, 0], ArrowRight: [0.5, 0], ArrowUp: [0, -0.5], ArrowDown: [0, 0.5] }[e.key], f = kini();
            if (!g || !f || f.sisi !== el.dataset.sisi) return;
            e.preventDefault();
            f.x += g[0]; f.y += g[1];
            rapikan(f); ubah(); segarkan(); isiPanel();
        });
    });

    editor.addEventListener('submit', () => { $('KN_fields').value = JSON.stringify(k.fields); kotor = false; });
    addEventListener('beforeunload', e => { if (kotor) e.preventDefault(); });
    segarkan(); saatFont(segarkan);
})();
@endverbatim
</script>
