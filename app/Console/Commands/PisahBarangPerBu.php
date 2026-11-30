<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pisah master barang stock-ctl per Bisnis Unit.
 *
 * - Barang dipakai 1 BU saja  -> cukup diberi id_bisnis_unit (id tidak berubah).
 * - Barang dipakai >1 BU      -> asli untuk BU terbanyak pemakaiannya, BU lain dapat CLONE,
 *                                lalu stok/permintaan/transaksi/opname/substitusi/antar-unit
 *                                milik BU itu diarahkan ke clone.
 * - Barang tidak dipakai siapa pun -> dibiarkan (id_bisnis_unit NULL), hanya dilaporkan.
 *
 * Aman diulang (idempotent): menjalankan lagi hanya memperbaiki baris yang BU-nya tidak cocok.
 *
 *   php artisan stock-ctl:pisah-barang --dry-run    (hanya lihat rencana, tidak mengubah apa pun)
 *   php artisan stock-ctl:pisah-barang              (jalankan; minta konfirmasi, atau pakai --yes)
 *   php artisan stock-ctl:pisah-barang --rollback   (batalkan, pakai tabel stock_ctl_barang_migrasi)
 */
class PisahBarangPerBu extends Command
{
    protected $signature = 'stock-ctl:pisah-barang
                            {--dry-run : Hanya tampilkan rencana, tidak mengubah data}
                            {--rollback : Batalkan hasil pemisahan (berdasarkan stock_ctl_barang_migrasi)}
                            {--yes : Lewati pertanyaan konfirmasi}';

    protected $description = 'Pisahkan master barang stock-ctl per Bisnis Unit (clone hanya jika BU benar-benar memakai barangnya)';

    public function handle()
    {
        if (!$this->strukturSiap()) {
            return self::FAILURE;
        }

        return $this->option('rollback')
            ? $this->rollback()
            : $this->pisah((bool) $this->option('dry-run'));
    }

    // ------------------------------------------------------------------
    // Tabel yang memegang id_barang + cara menentukan BU tiap barisnya
    // ------------------------------------------------------------------
    private function sumberAktif(): array
    {
        $area = 'JOIN stock_ctl_area_kerja a ON a.id_area_kerja = ';
        $viaPermintaan = 'JOIN stock_ctl_permintaan p ON p.id_permintaan = t.id_permintaan ' . $area . 'p.id_area_kerja';

        $semua = [
            'stok' => [
                'tabel' => 'stock_ctl_stok', 'kolom' => 'id_barang',
                'join' => $area . 't.id_area_kerja', 'bu' => 'a.id_bisnis_unit',
                'jaga' => ['last_update'],
            ],
            'permintaan' => [
                'tabel' => 'stock_ctl_permintaan', 'kolom' => 'id_barang',
                'join' => $area . 't.id_area_kerja', 'bu' => 'a.id_bisnis_unit',
                'jaga' => ['tanggal_permintaan'],
            ],
            'transaksi' => [
                'tabel' => 'stock_ctl_transaksi', 'kolom' => 'id_barang',
                'join' => $area . 'COALESCE(NULLIF(t.id_area_asal, 0), NULLIF(t.id_area_tujuan, 0))',
                'bu' => 'a.id_bisnis_unit',
                'jaga' => ['tanggal'],
            ],
            'detail_opname' => [
                'tabel' => 'stock_ctl_detail_opname', 'kolom' => 'id_barang',
                'join' => 'JOIN stock_ctl_opname o ON o.id_opname = t.id_opname ' . $area . 'o.id_area_kerja',
                'bu' => 'a.id_bisnis_unit', 'jaga' => [],
            ],
            'substitusi_asli' => [
                'tabel' => 'stock_ctl_substitusi', 'kolom' => 'id_barang_asli',
                'join' => $viaPermintaan, 'bu' => 'a.id_bisnis_unit', 'jaga' => [],
            ],
            'substitusi_pengganti' => [
                'tabel' => 'stock_ctl_substitusi', 'kolom' => 'id_barang_pengganti',
                'join' => $viaPermintaan, 'bu' => 'a.id_bisnis_unit', 'jaga' => [],
            ],
            // barang yang diminta = barang milik unit PENGIRIM (unit tujuan permintaan)
            'antar_unit' => [
                'tabel' => 'stock_ctl_antar_unit_requests', 'kolom' => 'id_barang',
                'join' => '', 'bu' => 't.id_bisnis_unit_tujuan', 'jaga' => [],
            ],
        ];

        $aktif = [];
        foreach ($semua as $nama => $s) {
            if (!Schema::hasTable($s['tabel']) || !Schema::hasColumn($s['tabel'], $s['kolom'])) {
                $this->warn("Lewati sumber '{$nama}': tabel/kolom tidak ditemukan.");
                continue;
            }
            // kolom tanggal otomatis (ON UPDATE) dijaga supaya tidak ikut berubah saat id_barang diarahkan ulang
            $s['jaga'] = array_values(array_filter($s['jaga'], fn ($k) => Schema::hasColumn($s['tabel'], $k)));
            $aktif[$nama] = $s;
        }
        return $aktif;
    }

    private function strukturSiap(): bool
    {
        foreach (['id_bisnis_unit', 'deleted_at'] as $kol) {
            if (!Schema::hasColumn('stock_ctl_barang', $kol)) {
                $this->error("Kolom stock_ctl_barang.{$kol} belum ada. Jalankan stock_ctl_pisah_barang_1_struktur.sql dulu.");
                return false;
            }
        }
        if (!Schema::hasTable('stock_ctl_barang_migrasi')) {
            $this->error('Tabel stock_ctl_barang_migrasi belum ada. Jalankan stock_ctl_pisah_barang_1_struktur.sql dulu.');
            return false;
        }
        return true;
    }

    private function arahkan(array $s, int $dari, int $ke, int $bu): int
    {
        $set = "t.{$s['kolom']} = ?";
        foreach ($s['jaga'] as $k) {
            $set .= ", t.{$k} = t.{$k}";
        }
        return DB::update(
            "UPDATE {$s['tabel']} t {$s['join']} SET {$set} WHERE t.{$s['kolom']} = ? AND {$s['bu']} = ?",
            [$ke, $dari, $bu]
        );
    }

    // ------------------------------------------------------------------
    // PISAH
    // ------------------------------------------------------------------
    private function pisah(bool $dry): int
    {
        $sumber = $this->sumberAktif();
        $namaBu = DB::table('tb_bisnis_unit')->pluck('nama_bisnis_unit', 'id_bisnis_unit');
        $barang = DB::table('stock_ctl_barang')->whereNull('deleted_at')->get()->keyBy('id_barang');

        // pemakaian: [id_barang][id_bu] = jumlah baris
        $pakai = [];
        foreach ($sumber as $nama => $s) {
            $rows = DB::select(
                "SELECT t.{$s['kolom']} AS id_barang, {$s['bu']} AS bu, COUNT(*) AS n
                   FROM {$s['tabel']} t {$s['join']}
                  WHERE t.{$s['kolom']} IS NOT NULL AND {$s['bu']} IS NOT NULL
                  GROUP BY t.{$s['kolom']}, {$s['bu']}"
            );
            $terhitung = 0;
            foreach ($rows as $r) {
                $pakai[(int) $r->id_barang][(int) $r->bu] = ($pakai[(int) $r->id_barang][(int) $r->bu] ?? 0) + (int) $r->n;
                $terhitung += (int) $r->n;
            }
            $total = DB::table($s['tabel'])->whereNotNull($s['kolom'])->count();
            if ($total > $terhitung) {
                $this->warn("Sumber '{$nama}': " . ($total - $terhitung) . ' baris tidak bisa ditentukan BU-nya (area kosong/tidak valid) - dibiarkan.');
            }
        }

        // FASE 1: barang yang belum punya BU -> BU dengan pemakaian terbanyak
        $efBu = [];
        foreach ($barang as $id => $b) {
            $efBu[$id] = $b->id_bisnis_unit !== null ? (int) $b->id_bisnis_unit : null;
        }
        $assign = [];
        foreach ($pakai as $id => $perBu) {
            if (!isset($barang[$id]) || $efBu[$id] !== null) {
                continue;
            }
            $best = null;
            foreach ($perBu as $bu => $n) {
                if ($best === null || $n > $perBu[$best] || ($n === $perBu[$best] && $bu < $best)) {
                    $best = $bu;
                }
            }
            $assign[$id] = $best;
            $efBu[$id] = $best;
        }

        // FASE 2: BU lain yang memakai barang itu -> butuh clone
        $index = [];
        foreach ($barang as $id => $b) {
            if ($efBu[$id] !== null) {
                $index[$b->kode_barang . '|' . $efBu[$id]] = $id;
            }
        }
        $klon = [];
        foreach ($pakai as $id => $perBu) {
            if (!isset($barang[$id])) {
                continue;
            }
            foreach ($perBu as $bu => $n) {
                if ($efBu[$id] === $bu) {
                    continue;
                }
                $klon[] = [
                    'lama' => $id,
                    'kode' => $barang[$id]->kode_barang,
                    'nama' => $barang[$id]->nama_barang,
                    'dari' => $efBu[$id],
                    'bu'   => $bu,
                    'n'    => $n,
                    'ada'  => $index[$barang[$id]->kode_barang . '|' . $bu] ?? null,
                ];
            }
        }

        $nganggur = [];
        foreach ($barang as $id => $b) {
            if (!isset($pakai[$id]) && $efBu[$id] === null) {
                $nganggur[] = [$b->kode_barang, $b->nama_barang];
            }
        }

        // ---- laporan rencana ----
        $this->info('=== RENCANA ' . ($dry ? '(DRY-RUN, tidak ada yang diubah)' : '') . ' ===');
        $this->line('Barang aktif                      : ' . $barang->count());
        $this->line('Diberi BU (id tetap)              : ' . count($assign));
        $this->line('Clone untuk BU lain               : ' . count(array_filter($klon, fn ($k) => !$k['ada'])));
        $this->line('Sudah ada (cukup arahkan ulang)   : ' . count(array_filter($klon, fn ($k) => $k['ada'])));
        $this->line('Belum dipakai siapa pun (dibiarkan): ' . count($nganggur));

        if ($klon) {
            $this->newLine();
            $this->table(
                ['Kode', 'Nama', 'Dari BU', 'Ke BU', 'Baris ikut pindah', 'Status'],
                array_map(fn ($k) => [
                    $k['kode'], mb_strimwidth($k['nama'], 0, 40, '..'),
                    $namaBu[$k['dari']] ?? $k['dari'], $namaBu[$k['bu']] ?? $k['bu'],
                    $k['n'], $k['ada'] ? 'sudah ada' : 'clone baru',
                ], $klon)
            );
        }
        if ($nganggur) {
            $this->newLine();
            $this->warn('Barang belum dipakai siapa pun (id_bisnis_unit tetap NULL; tentukan BU-nya atau hapus lewat menu Barang):');
            $this->table(['Kode', 'Nama'], array_slice($nganggur, 0, 50));
            if (count($nganggur) > 50) {
                $this->line('... dan ' . (count($nganggur) - 50) . ' lainnya.');
            }
        }

        if (!$assign && !$klon) {
            $this->info('Tidak ada yang perlu diubah. Data sudah terpisah per BU.');
            return self::SUCCESS;
        }
        if ($dry) {
            return self::SUCCESS;
        }
        if (!$this->option('yes') && !$this->confirm('Jalankan perubahan di atas ke database?')) {
            return self::SUCCESS;
        }

        // ---- eksekusi (1 transaksi: gagal = batal semua) ----
        $diubah = array_fill_keys(array_keys($sumber), 0);
        DB::transaction(function () use ($assign, $klon, $barang, $sumber, &$diubah) {
            foreach ($assign as $id => $bu) {
                DB::table('stock_ctl_barang')->where('id_barang', $id)->update(['id_bisnis_unit' => $bu]);
                DB::table('stock_ctl_barang_migrasi')->insert([
                    'jenis' => 'primary', 'id_barang_lama' => $id, 'id_barang_baru' => $id, 'id_bisnis_unit' => $bu,
                ]);
            }
            foreach ($klon as $k) {
                $baru = $k['ada'];
                if (!$baru) {
                    $row = (array) $barang[$k['lama']];
                    unset($row['id_barang']);
                    $row['id_bisnis_unit'] = $k['bu'];
                    $row['deleted_at'] = null;
                    $baru = DB::table('stock_ctl_barang')->insertGetId($row);
                    DB::table('stock_ctl_barang_migrasi')->insert([
                        'jenis' => 'clone', 'id_barang_lama' => $k['lama'], 'id_barang_baru' => $baru, 'id_bisnis_unit' => $k['bu'],
                    ]);
                }
                foreach ($sumber as $nama => $s) {
                    $diubah[$nama] += $this->arahkan($s, $k['lama'], (int) $baru, $k['bu']);
                }
            }
        });

        $this->newLine();
        $this->info('SELESAI. Baris yang diarahkan ke barang BU-nya:');
        foreach ($diubah as $nama => $n) {
            $this->line("  {$nama}: {$n}");
        }
        $this->line('Jalankan lagi dengan --dry-run: harus muncul "Tidak ada yang perlu diubah".');
        return self::SUCCESS;
    }

    // ------------------------------------------------------------------
    // ROLLBACK (hanya untuk membatalkan tepat setelah pemisahan)
    // ------------------------------------------------------------------
    private function rollback(): int
    {
        $maps = DB::table('stock_ctl_barang_migrasi')->orderByDesc('id')->get();
        if ($maps->isEmpty()) {
            $this->info('Tidak ada catatan pemisahan untuk dibatalkan.');
            return self::SUCCESS;
        }
        $this->warn('Rollback mengembalikan stok/permintaan/transaksi ke barang asli dan menghapus clone.');
        $this->warn('Pakai hanya tepat setelah pemisahan, sebelum ada data baru di barang clone.');
        if (!$this->option('yes') && !$this->confirm('Lanjut rollback?')) {
            return self::SUCCESS;
        }

        $sumber = $this->sumberAktif();
        DB::transaction(function () use ($maps, $sumber) {
            foreach ($maps as $m) {
                if ($m->jenis === 'clone') {
                    foreach ($sumber as $s) {
                        $this->arahkan($s, (int) $m->id_barang_baru, (int) $m->id_barang_lama, (int) $m->id_bisnis_unit);
                    }
                    $masihDipakai = false;
                    foreach ($sumber as $s) {
                        if (DB::table($s['tabel'])->where($s['kolom'], $m->id_barang_baru)->exists()) {
                            $masihDipakai = true;
                            break;
                        }
                    }
                    if ($masihDipakai) {
                        $this->warn("Clone #{$m->id_barang_baru} masih dipakai data lain, tidak dihapus.");
                        continue;
                    }
                    DB::table('stock_ctl_barang')->where('id_barang', $m->id_barang_baru)->delete();
                } else {
                    DB::table('stock_ctl_barang')->where('id_barang', $m->id_barang_lama)->update(['id_bisnis_unit' => null]);
                }
                DB::table('stock_ctl_barang_migrasi')->where('id', $m->id)->delete();
            }
        });

        $this->info('Rollback selesai.');
        return self::SUCCESS;
    }
}
