<?php

namespace App\Services;

use GuzzleHttp\Cookie\FileCookieJar;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien GTrack (gps.gtrack.id) untuk posisi kendaraan DRMS.
 * Dipakai hanya oleh server lokal lewat php artisan drms:gps-sync.
 * Sesi login disimpan di storage/app/gtrack (tidak ikut repo), supaya tidak login setiap kali jalan.
 */
class GtrackClient
{
    private string $base;
    private FileCookieJar $jar;
    private string $tokenFile;

    public function __construct()
    {
        $this->base = rtrim((string) config('services.gtrack.url'), '/');
        $dir = storage_path('app/gtrack');
        if (!is_dir($dir)) mkdir($dir, 0700, true);
        $this->jar = new FileCookieJar($dir . '/cookies.json', true);
        $this->tokenFile = $dir . '/csrf.txt';
        @chmod($dir . '/cookies.json', 0600);
    }

    public function punyaAkun(): bool
    {
        return filled(config('services.gtrack.username')) && filled(config('services.gtrack.password'));
    }

    private function http()
    {
        return Http::withOptions(['cookies' => $this->jar, 'verify' => false, 'allow_redirects' => true])
            ->timeout(20)
            ->withHeaders(['User-Agent' => 'GA-Portal-DRMS/1.0']);
    }

    /** Login ke GTrack. Melempar RuntimeException dengan pesan yang bisa ditampilkan bila gagal. */
    public function login(): void
    {
        if (!$this->punyaAkun()) {
            throw new RuntimeException('Akun GTrack belum diisi (GTRACK_USERNAME / GTRACK_PASSWORD di .env server lokal).');
        }

        $this->jar->clear();
        $hal = $this->http()->get($this->base . '/');
        if (!$hal->successful()) {
            throw new RuntimeException("Halaman login GTrack tidak bisa dibuka (HTTP {$hal->status()}).");
        }
        $token = $this->ambilToken($hal->body());

        $res = $this->http()->asForm()->post($this->base . '/', [
            'csrf_token'   => $token,
            'returnUrl'    => '',
            'dataUserName' => config('services.gtrack.username'),
            'dataPassword' => config('services.gtrack.password'),
            'btnLogin'     => '',
        ]);

        if (!$res->successful()) {
            throw new RuntimeException("Login GTrack gagal (HTTP {$res->status()}).");
        }
        if (str_contains($res->body(), 'id="LoginForm"')) {
            throw new RuntimeException('Login GTrack ditolak: email atau password salah, atau akun dibatasi.');
        }

        file_put_contents($this->tokenFile, (string) $this->ambilToken($res->body()));
        @chmod($this->tokenFile, 0600);
        $this->jar->save($this->jar->getFilename());
        @chmod($this->jar->getFilename(), 0600);
    }

    private function ambilToken(string $html): ?string
    {
        if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $m)) return $m[1];
        if (preg_match('/<meta[^>]+name="csrf[-_]token"[^>]+content="([^"]+)"/i', $html, $m)) return $m[1];
        return null;
    }

    /**
     * Ambil posisi semua kendaraan yang terlihat oleh akun GTrack dalam satu permintaan.
     * Kembali: [plat dirapikan => posisi]. Kalau sesi habis, login ulang sekali lalu coba lagi.
     */
    public function semua(): array
    {
        $res = $this->kirimCari('');
        if (in_array($res->status(), [401, 403], true) || $this->halamanLogin($res->body())) {
            $this->login();
            $res = $this->kirimCari('');
        }
        if (in_array($res->status(), [401, 403], true) || $this->halamanLogin($res->body())) {
            throw new RuntimeException('GTrack menolak akses walau sudah login (HTTP ' . $res->status() . ').');
        }
        if (!$res->successful()) {
            throw new RuntimeException("GTrack memberi jawaban HTTP {$res->status()}.");
        }

        $data = json_decode($res->body(), true);
        if (!is_array($data)) {
            throw new RuntimeException('Jawaban GTrack tidak dikenali (bukan JSON).');
        }

        $hasil = [];
        foreach ($data as $group) {
            if (!is_array($group) || empty($group['vehicles']) || !is_array($group['vehicles'])) continue;
            foreach ($group['vehicles'] as $v) {
                if (!is_array($v) || empty($v[17])) continue;
                $hasil[self::rapikanPlat((string) $v[17])] = $this->susun($v);
            }
        }
        return $hasil;
    }

    private function kirimCari(string $plat)
    {
        $token = is_file($this->tokenFile) ? trim((string) file_get_contents($this->tokenFile)) : '';
        $data = ['keyword' => $plat];
        if ($token !== '') $data['csrf_token'] = $token;

        return $this->http()->asForm()
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Referer' => $this->base . '/monitoring'])
            ->post($this->base . '/monitoring/search_vehicle', $data);
    }

    private function halamanLogin(string $body): bool
    {
        return str_contains($body, 'id="LoginForm"');
    }

    /**
     * Plat dirapikan untuk dicocokkan: "B 1159 UZC Dismantle 29.07.25" dan "b1159uzc" sama-sama "B1159UZC".
     * Hanya tiga bagian pertama plat (kode wilayah, nomor, huruf) yang dipakai.
     */
    public static function rapikanPlat(?string $p): string
    {
        $p = trim((string) $p);
        if (preg_match('/^([A-Za-z]{1,2})\s*(\d{1,4})\s*([A-Za-z]{0,3})\b/', $p, $m)) {
            return strtoupper($m[1] . $m[2] . $m[3]);
        }
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $p));
    }

    private function susun(array $v): array
    {
        // Alamat: kolom 46 (format GTrack sekarang), dulu kolom 52.
        $alamatRaw = trim((string) ($v[46] ?? '')) !== '' ? (string) $v[46] : (string) ($v[52] ?? '');
        $alamat = implode(', ', array_slice(explode(',', $alamatRaw), 0, 3));
        $lat = $v[3] ?? null;
        $lng = $v[2] ?? null;

        return [
            'nopol'  => isset($v[17]) ? (string) $v[17] : null,
            'lat'    => is_numeric($lat) ? (float) $lat : null,
            'lng'    => is_numeric($lng) ? (float) $lng : null,
            'status' => isset($v[14]) ? mb_substr((string) $v[14], 0, 100) : null,
            'alamat' => trim($alamat) !== '' ? mb_substr(trim($alamat), 0, 500) : null,
            // Kolom 15 = jam WIB "d/m/Y H:i:s"; kolom 1 = jam yang sama dalam UTC.
            'waktu_gps' => $this->waktu($v[15] ?? null, $v[1] ?? null),
        ];
    }

    /** Jam sinyal GPS terakhir dalam WIB ("Y-m-d H:i:s"), atau null. */
    private function waktu($wib, $utc): ?string
    {
        try {
            if (is_string($wib) && preg_match('#^\d{2}/\d{2}/\d{4} \d{2}:\d{2}:\d{2}$#', trim($wib))) {
                return \Carbon\Carbon::createFromFormat('d/m/Y H:i:s', trim($wib), 'Asia/Jakarta')->format('Y-m-d H:i:s');
            }
            if (is_string($utc) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', trim($utc))) {
                return \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', trim($utc), 'UTC')->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s');
            }
        } catch (\Throwable $e) {
        }
        return null;
    }
}
