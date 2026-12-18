/**
 * Scanner barcode kamera untuk modul Mailing. Library & wasm ikut di public/build (tanpa CDN).
 *
 * MailingScanner.open({
 *   judul, petunjuk,
 *   onCodes: async (codes, ui) => { ui.hasil(elemen) ; ui.tutup() },
 *   onClose: () => {},
 * })
 * onCodes hanya dipanggil setelah kode yang sama terbaca 2x, untuk menghindari salah baca.
 */
import { prepareZXingModule, readBarcodes } from '../vendor/zxing/reader.js';
import wasmBawaan from '../vendor/zxing/zxing_reader.wasm?url';

const OPSI = {
    formats: ['Code128', 'Code39', 'Code93', 'Codabar', 'ITF', 'EAN13', 'QRCode', 'DataMatrix', 'PDF417'],
    tryHarder: true,
    maxNumberOfSymbols: 4,
};
const JEDA_KODE_SAMA = 4000;
const LEBAR_MAKS = 1280;

let siap = null;
let aktif = null;

function siapkan() {
    siap ??= Promise.resolve(prepareZXingModule({
        overrides: {
            locateFile: (path, prefix) => (path.endsWith('.wasm') ? (window.MAILING_SCANNER_WASM || wasmBawaan) : prefix + path),
        },
        fireImmediately: true,
    })).catch((e) => { siap = null; throw e; });
    return siap;
}

function tampilan(judul, petunjuk) {
    const root = document.createElement('div');
    root.className = 'fixed inset-0 z-[100] bg-black/80 flex items-end sm:items-center justify-center';
    root.setAttribute('role', 'dialog');
    root.setAttribute('aria-modal', 'true');
    root.innerHTML = `
        <div class="bg-white w-full sm:max-w-md rounded-t-2xl sm:rounded-2xl overflow-hidden flex flex-col max-h-[95vh]">
            <div class="flex items-center justify-between px-4 py-3 border-b">
                <h3 class="font-semibold text-gray-900" data-judul></h3>
                <button type="button" data-tutup aria-label="Tutup" class="w-10 h-10 rounded-full hover:bg-gray-100 text-gray-600"><i class="fas fa-times"></i></button>
            </div>
            <div class="relative bg-black h-56 sm:h-64 shrink-0 overflow-hidden">
                <video data-video playsinline muted autoplay class="w-full h-full object-cover"></video>
                <div class="absolute inset-x-6 top-1/2 h-24 -translate-y-1/2 border-2 border-white/80 rounded-xl pointer-events-none"></div>
                <button type="button" data-senter class="hidden absolute right-3 bottom-3 w-11 h-11 rounded-full bg-white/90 text-gray-800" aria-label="Senter"><i class="fas fa-bolt"></i></button>
            </div>
            <div class="p-4 space-y-3 overflow-y-auto">
                <p data-pesan class="text-sm text-gray-600" aria-live="polite"></p>
                <div data-hasil class="space-y-2" aria-live="polite"></div>
                <div class="flex gap-2">
                    <label class="flex-1 text-center px-3 py-3 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 cursor-pointer hover:bg-gray-50">
                        <i class="fas fa-image mr-1"></i> Foto barcode
                        <input type="file" accept="image/*" capture="environment" data-foto class="hidden">
                    </label>
                    <button type="button" data-tutup class="flex-1 px-3 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold" data-selesai>Selesai</button>
                </div>
            </div>
        </div>`;
    root.querySelector('[data-judul]').textContent = judul;
    root.querySelector('[data-pesan]').textContent = petunjuk;
    return root;
}

function pesanKamera(e) {
    if (!window.isSecureContext) return 'Kamera hanya bisa dipakai lewat alamat https. Gunakan tombol "Foto barcode".';
    if (e?.name === 'NotAllowedError') return 'Izin kamera ditolak. Izinkan kamera di pengaturan browser, atau gunakan "Foto barcode".';
    if (e?.name === 'NotFoundError') return 'Kamera tidak ditemukan. Gunakan tombol "Foto barcode".';
    return 'Kamera tidak bisa dibuka. Gunakan tombol "Foto barcode".';
}

function bunyi() {
    navigator.vibrate?.(80);
    try {
        const ctx = (bunyi.ctx ??= new (window.AudioContext || window.webkitAudioContext)());
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.frequency.value = 1100;
        gain.gain.value = 0.08;
        osc.connect(gain).connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + 0.09);
    } catch { /* suara hanya pelengkap */ }
}

function open({ judul = 'Scan Barcode', petunjuk = 'Arahkan kamera ke barcode resi.', onCodes, onClose }) {
    aktif?.tutup();

    const root = tampilan(judul, petunjuk);
    const $ = (s) => root.querySelector(s);
    const video = $('[data-video]');
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    const fokusAwal = document.activeElement;
    let stream = null;
    let hidup = true;
    let sibuk = false;
    let calon = new Set();
    const terakhir = new Map();

    const ui = {
        pesan: (teks) => { $('[data-pesan]').textContent = teks; },
        hasil: (...el) => { $('[data-hasil]').replaceChildren(...el); },
        tombolSelesai: (teks) => { $('[data-selesai]').textContent = teks; },
        tutup,
    };

    function tutup() {
        if (!hidup) return;
        hidup = false;
        stream?.getTracks().forEach((t) => t.stop());
        document.removeEventListener('keydown', tombol, true);
        root.remove();
        aktif = null;
        onClose?.();
        if (document.activeElement === document.body) fokusAwal?.focus?.({ preventScroll: true });
    }

    function tombol(e) {
        if (e.key === 'Escape') { e.preventDefault(); e.stopImmediatePropagation(); tutup(); }
    }

    async function baca(sumber, w, h, maks) {
        const skala = Math.min(1, maks / Math.max(w, h));
        canvas.width = Math.round(w * skala);
        canvas.height = Math.round(h * skala);
        ctx.drawImage(sumber, 0, 0, canvas.width, canvas.height);
        const hasil = await readBarcodes(ctx.getImageData(0, 0, canvas.width, canvas.height), OPSI);
        return [...new Set(hasil.filter((r) => r.isValid !== false).map((r) => r.text.trim()).filter((t) => t.length >= 4))];
    }

    async function kirim(codes) {
        sibuk = true;
        bunyi();
        try {
            await onCodes(codes, ui);
        } catch (e) {
            console.error(e);
            ui.pesan('Gagal mengambil data. Cek koneksi lalu scan lagi.');
            codes.forEach((c) => terakhir.delete(c));
        } finally {
            sibuk = false;
        }
    }

    async function putaran() {
        if (!hidup) return;
        try {
            if (!sibuk && video.readyState >= 2 && video.videoWidth) {
                const codes = await baca(video, video.videoWidth, video.videoHeight, LEBAR_MAKS);
                if (!hidup) return;
                const kini = Date.now();
                const pasti = codes.filter((c) => calon.has(c));
                const baru = pasti.filter((c) => kini - (terakhir.get(c) ?? 0) > JEDA_KODE_SAMA);
                pasti.forEach((c) => terakhir.set(c, kini));
                calon = new Set(codes);
                if (baru.length) await kirim(baru);
            }
        } catch (e) {
            console.error(e);
        }
        if (hidup) setTimeout(putaran, 120);
    }

    root.querySelectorAll('[data-tutup]').forEach((b) => b.addEventListener('click', tutup));
    document.addEventListener('keydown', tombol, true);
    $('[data-foto]').addEventListener('change', async (e) => {
        const file = e.target.files[0];
        e.target.value = '';
        if (!file) return;
        ui.pesan('Membaca foto...');
        try {
            await siapkan();
            const gambar = await createImageBitmap(file);
            const codes = await baca(gambar, gambar.width, gambar.height, 2400);
            if (!hidup) return;
            if (codes.length) { ui.pesan(petunjuk); await kirim(codes); }
            else ui.pesan('Barcode tidak terbaca. Foto lebih dekat, terang, dan tidak miring.');
        } catch (err) {
            console.error(err);
            ui.pesan('Foto tidak bisa dibaca. Coba foto ulang.');
        }
    });

    document.body.appendChild(root);
    $('[data-selesai]').focus();
    aktif = { tutup };

    (async () => {
        try {
            if (!navigator.mediaDevices?.getUserMedia) throw new Error('getUserMedia tidak tersedia');
            stream = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
            });
            if (!hidup) { stream.getTracks().forEach((t) => t.stop()); return; }
            video.srcObject = stream;
            await video.play().catch(() => {});
            const track = stream.getVideoTracks()[0];
            const bisa = track.getCapabilities?.() ?? {};
            if (bisa.focusMode?.includes('continuous')) {
                track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
            }
            if (bisa.torch) {
                let nyala = false;
                $('[data-senter]').classList.remove('hidden');
                $('[data-senter]').addEventListener('click', () => {
                    nyala = !nyala;
                    track.applyConstraints({ advanced: [{ torch: nyala }] }).catch(() => {});
                });
            }
        } catch (e) {
            if (hidup) ui.pesan(pesanKamera(e));
            return;
        }
        try {
            await siapkan();
            putaran();
        } catch (e) {
            console.error(e);
            if (hidup) ui.pesan('Pembaca barcode gagal dimuat. Muat ulang halaman, lalu coba lagi.');
        }
    })();

    return ui;
}

window.MailingScanner = { open };
