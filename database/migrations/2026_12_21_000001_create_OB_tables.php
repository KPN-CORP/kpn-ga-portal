<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Tabel modul Monitoring OB. Nama tabel peka huruf besar/kecil di server ini: selalu tulis "OB_". */
return new class extends Migration
{
    public function up(): void
    {
        // Pilihan yang diinput superadmin: kategori, metode, alasan, area, jenis_khusus
        Schema::create('OB_master', function (Blueprint $t) {
            $t->id();
            $t->string('jenis', 20);
            $t->string('nama', 100);
            $t->unsignedInteger('urutan')->default(0);
            $t->boolean('aktif')->default(true);
            $t->timestamps();
            $t->unique(['jenis', 'nama']);
        });

        Schema::create('OB_lantai', function (Blueprint $t) {
            $t->id();
            $t->string('nomor', 20)->unique();
            $t->unsignedInteger('urutan')->default(0);
            $t->boolean('untuk_shift')->default(true); // 0 = hanya dipakai di Laporan Sabtu
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('OB_setting', function (Blueprint $t) {
            $t->string('kunci', 50)->primary();
            $t->string('nilai', 255)->nullable();
            $t->timestamps();
        });

        Schema::create('OB_kerjaan', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 150);
            $t->foreignId('kategori_id')->nullable()->constrained('OB_master')->restrictOnDelete();
            $t->foreignId('metode_id')->nullable()->constrained('OB_master')->restrictOnDelete();
            $t->foreignId('jenis_id')->nullable()->constrained('OB_master')->restrictOnDelete();
            $t->enum('shift', ['pagi', 'siang', 'keduanya'])->default('keduanya');
            $t->enum('frekuensi', ['harian', 'mingguan'])->default('harian'); // mingguan = hari Sabtu
            $t->boolean('aktif')->default(true);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('OB_kerjaan_lantai', function (Blueprint $t) {
            $t->foreignId('kerjaan_id')->constrained('OB_kerjaan')->cascadeOnDelete();
            $t->foreignId('lantai_id')->constrained('OB_lantai')->restrictOnDelete();
            $t->primary(['kerjaan_id', 'lantai_id']);
        });

        // Baris dibuat saat OB menekan Kirim, jadi adanya baris = terkirim dan terkunci
        Schema::create('OB_shift', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal');
            $t->enum('shift', ['pagi', 'siang']);
            $t->foreignId('lantai_id')->constrained('OB_lantai')->restrictOnDelete();
            $t->unsignedBigInteger('user_id')->index();
            $t->timestamps();
            $t->unique(['tanggal', 'shift', 'lantai_id']);
        });

        // Nama kerjaan & alasan disalin supaya riwayat tidak berubah saat master diubah
        Schema::create('OB_shift_detail', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shift_id')->constrained('OB_shift')->cascadeOnDelete();
            $t->foreignId('kerjaan_id')->nullable()->constrained('OB_kerjaan')->nullOnDelete();
            $t->string('nama_kerjaan', 150);
            $t->boolean('selesai');
            $t->string('alasan', 100)->nullable();
        });

        Schema::create('OB_log', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->date('tanggal')->index();
            $t->time('jam_mulai');
            $t->time('jam_selesai')->nullable();
            $t->string('disuruh_oleh', 100);
            $t->string('lokasi', 100);
            $t->text('uraian');
            $t->timestamps();
        });

        Schema::create('OB_sabtu', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal');
            $t->string('area', 100);
            $t->string('nama_supervisor', 100);
            $t->unsignedSmallInteger('mp_shift1')->default(0);
            $t->unsignedSmallInteger('mp_shift2')->default(0);
            $t->string('foto_pagi')->nullable();
            $t->string('foto_siang')->nullable();
            $t->text('rencana')->nullable();
            $t->enum('status', ['draft', 'submit'])->default('draft');
            $t->timestamp('submitted_at')->nullable();
            $t->unsignedBigInteger('created_by');
            $t->timestamps();
            $t->unique(['tanggal', 'area']);
        });

        Schema::create('OB_sabtu_pekerjaan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sabtu_id')->constrained('OB_sabtu')->cascadeOnDelete();
            $t->string('nama', 200)->default('');
            $t->foreignId('lantai_id')->nullable()->constrained('OB_lantai')->restrictOnDelete(); // null = semua lantai
            $t->foreignId('jenis_id')->nullable()->constrained('OB_master')->restrictOnDelete();  // null = umum
            $t->string('lokasi', 100)->nullable();
            $t->time('jam_mulai')->nullable();
            $t->time('jam_selesai')->nullable();
            $t->string('foto_before')->nullable();
            $t->string('foto_progress')->nullable();
            $t->string('foto_after')->nullable();
            $t->enum('sync_status', ['belum', 'berhasil', 'gagal'])->default('belum');
            $t->string('sync_pesan')->nullable();
            $t->timestamp('sync_pada')->nullable();
            $t->timestamps();
        });

        // Isi awal sesuai permintaan; semuanya bisa diubah superadmin di menu Master
        $awal = [
            'alasan'       => ['Ruangan dipakai', 'Alat/bahan habis', 'Ada suruhan lain', 'Tidak sempat'],
            'area'         => ['KPN CORP'],
            'jenis_khusus' => ['Shampooing', 'Kristalisasi'],
        ];
        foreach ($awal as $jenis => $daftar) {
            foreach ($daftar as $i => $nama) {
                DB::table('OB_master')->insert([
                    'jenis' => $jenis, 'nama' => $nama, 'urutan' => $i + 1,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (['OB_sabtu_pekerjaan', 'OB_sabtu', 'OB_log', 'OB_shift_detail', 'OB_shift',
            'OB_kerjaan_lantai', 'OB_kerjaan', 'OB_setting', 'OB_lantai', 'OB_master'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
