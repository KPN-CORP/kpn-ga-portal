<?php

namespace App\Http\Controllers\BukuTamu;

use App\Http\Controllers\Controller;
use App\Models\BukuTamu\BukuTamu;
use App\Models\BukuTamu\BukuTamuBuka;
use App\Models\BukuTamu\BukuTamuLokasi;
use App\Models\BukuTamu\BukuTamuToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Alur publik (tanpa login):
 *   QR cetak -> /tamu/{kode}  : hanya kalau admin sedang membuka lokasi ini (15 menit per jenis kunjungan).
 *                               Lebih dari satu jenis terbuka: tamu memilih dulu (?j=id).
 *                               Lalu buat token acak sekali pakai, kunci ke session browser ini
 *            -> /tamu/isi/{token} : form, hanya bisa dibuka browser yang scan
 *            -> submit            : token hangus, link tidak bisa dipakai lagi
 *
 * Anti spam: honeypot (field tersembunyi), waktu isi minimal, dan batas tamu harian per lokasi.
 */
class PublicController extends Controller
{
    /** Nama field jebakan: tidak terlihat manusia, biasanya diisi bot. Sengaja bukan nama yang dikenali autofill. */
    public const HONEYPOT = 'kode_tambahan';

    public function scan(Request $request, string $kode)
    {
        $lokasi = BukuTamuLokasi::where('kode', $kode)->where('is_active', true)->first();
        if (!$lokasi) {
            return $this->tolak();
        }

        if ($lokasi->kuotaPenuh()) {
            return $this->tolakKuotaPenuh($lokasi);
        }

        // QR hanya menerima tamu selama admin membukanya.
        $terbuka = BukuTamuBuka::jenisTerbuka($lokasi->id);
        if ($terbuka->isEmpty()) {
            return response()->view('bukutamu.public.penuh', [
                'judul' => 'Buku tamu belum dibuka',
                'pesan' => 'Silakan sampaikan ke resepsionis ' . $lokasi->nama . ' untuk dibukakan, lalu scan QR ini lagi.',
            ], 403)->header('Cache-Control', 'no-store');
        }

        $jenis = $terbuka->count() === 1 ? $terbuka->first()
            : (is_string($request->query('j')) ? $terbuka->firstWhere('id', (int) $request->query('j')) : null);
        if (!$jenis) {
            return response()->view('bukutamu.public.pilih', compact('lokasi', 'terbuka'))->header('Cache-Control', 'no-store');
        }

        // Bersihkan token lama sesekali, tanpa perlu scheduler.
        if (random_int(1, 50) === 1) {
            BukuTamuToken::where('created_at', '<', now()->subDay())->delete();
        }

        $token = BukuTamuToken::create([
            'token' => Str::random(48),
            'lokasi_id' => $lokasi->id,
            'jenis_id' => $jenis->id,
            'session_id' => $request->session()->getId(),
            'ip' => $request->ip(),
            'expires_at' => now()->addMinutes(BukuTamuToken::MASA_BERLAKU_MENIT),
        ]);

        return redirect()->route('bukutamu.public.form', $token->token);
    }

    public function form(Request $request, string $token)
    {
        $row = $this->tokenSah($request, $token);
        if (!$row) {
            return $this->tolak();
        }

        return response()
            ->view('bukutamu.public.form', ['token' => $row, 'lokasi' => $row->lokasi, 'jenis' => $row->jenis, 'honeypot' => self::HONEYPOT])
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, string $token)
    {
        $row = $this->tokenSah($request, $token);
        if (!$row) {
            return $this->tolak();
        }

        // Honeypot terisi: bot. Token dihanguskan dan bot diberi halaman "berhasil" supaya tidak tahu ditolak.
        if ($request->filled(self::HONEYPOT)) {
            $row->update(['used_at' => now()]);
            Log::info('Buku tamu: kiriman honeypot ditolak', ['lokasi_id' => $row->lokasi_id, 'ip' => $request->ip()]);

            return redirect()->route('bukutamu.public.selesai')->with('bukutamu_selesai', [
                'nama' => is_string($request->input('nama')) ? Str::limit(strip_tags($request->input('nama')), 100, '') : 'Tamu',
                'lokasi' => $row->lokasi->nama,
                'jam' => now()->format('d/m/Y H:i'),
            ]);
        }

        // Terlalu cepat sejak form dibuka (scan): kembali ke form, token tetap hidup, manusia cukup kirim ulang.
        $detik = now()->getTimestamp() - $row->created_at->getTimestamp();
        if ($detik < BukuTamuToken::MIN_DETIK_ISI) {
            Log::info('Buku tamu: kiriman terlalu cepat', ['lokasi_id' => $row->lokasi_id, 'detik' => $detik, 'ip' => $request->ip()]);

            return back()->withInput($request->except(self::HONEYPOT))
                ->with('bukutamu_ulang', 'Mohon periksa kembali isian Anda, lalu tekan Kirim lagi.');
        }

        $data = BukuTamu::rapikan($request->validate(BukuTamu::aturan($row->jenis), BukuTamu::pesanValidasi(), BukuTamu::namaAtributJenis($row->jenis)));

        $tamu = DB::transaction(function () use ($request, $token, $data) {
            // Kunci baris token agar dua submit bersamaan tidak sama-sama lolos.
            $row = BukuTamuToken::with('lokasi')->where('token', $token)->lockForUpdate()->first();
            if (!$row || !$row->sahUntuk($request->session()->getId())) {
                return null;
            }

            if ($row->lokasi->kuotaPenuh()) {
                return 'penuh';
            }

            $row->update(['used_at' => now()]);

            return BukuTamu::create($data + [
                'lokasi_id' => $row->lokasi_id,
                'jenis_id' => $row->jenis_id,
                'jam_masuk' => now(),
                'ip' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ]);
        });

        if (!$tamu) {
            return $this->tolak();
        }
        if ($tamu === 'penuh') {
            return $this->tolakKuotaPenuh($row->lokasi);
        }

        return redirect()->route('bukutamu.public.selesai')->with('bukutamu_selesai', [
            'nama' => $tamu->nama,
            'lokasi' => optional($tamu->lokasi)->nama,
            'jenis' => optional($tamu->jenis)->nama,
            'jam' => $tamu->jam_masuk->format('d/m/Y H:i'),
        ]);
    }

    public function selesai(Request $request)
    {
        $info = $request->session()->get('bukutamu_selesai');
        if (!$info) {
            return $this->tolak();
        }

        return response()->view('bukutamu.public.selesai', compact('info'))->header('Cache-Control', 'no-store');
    }

    private function tokenSah(Request $request, string $token): ?BukuTamuToken
    {
        $row = BukuTamuToken::with('lokasi', 'jenis')->where('token', $token)->first();

        if (!$row || !$row->sahUntuk($request->session()->getId()) || !optional($row->lokasi)->is_active || !$row->jenis) {
            return null;
        }

        return $row;
    }

    /** Kuota penuh: satu-satunya penolakan yang diberi keterangan, supaya tamu asli tahu harus ke resepsionis. */
    private function tolakKuotaPenuh(BukuTamuLokasi $lokasi)
    {
        Log::warning('Buku tamu: batas harian lokasi tercapai', ['lokasi_id' => $lokasi->id, 'batas' => $lokasi->batas_harian]);

        return response()->view('bukutamu.public.penuh', [
            'pesan' => 'Buku tamu digital di ' . $lokasi->nama . ' sudah mencapai batas hari ini. Silakan mengisi buku tamu langsung di meja resepsionis.',
        ], 429)->header('Cache-Control', 'no-store');
    }

    /**
     * Link/QR tidak sah (salah, kedaluwarsa, sudah dipakai, dibuka di HP lain, lokasi nonaktif):
     * cukup 404 polos tanpa keterangan, supaya tidak memberi petunjuk ke orang yang mencoba-coba.
     */
    private function tolak()
    {
        abort(404);
    }
}
