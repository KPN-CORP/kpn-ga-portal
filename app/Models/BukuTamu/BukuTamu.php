<?php

namespace App\Models\BukuTamu;

use Illuminate\Database\Eloquent\Model;

class BukuTamu extends Model
{
    protected $table = 'tb_bukutamu';

    protected $fillable = [
        'lokasi_id', 'jenis_id', 'nama', 'instansi', 'no_hp', 'bertemu', 'keperluan', 'jumlah_orang',
        'jam_masuk', 'jam_keluar', 'keluar_oleh', 'diinput_oleh', 'ip', 'user_agent',
    ];

    protected $casts = [
        'jam_masuk' => 'datetime',
        'jam_keluar' => 'datetime',
        'jumlah_orang' => 'integer',
    ];

    /** Batas panjang/nilai tiap isian yang bisa diatur per jenis. */
    private const BATAS = [
        'instansi' => 'string|max:150',
        'bertemu' => 'string|max:100',
        'keperluan' => 'string|max:500',
        'jumlah_orang' => 'integer|min:1|max:50',
    ];

    /**
     * Aturan isian tamu, dipakai form QR maupun input admin.
     * Isian yang disembunyikan jenisnya dibuang (exclude), yang tidak wajib boleh kosong.
     */
    public static function aturan(?BukuTamuJenis $jenis = null): array
    {
        $aturan = [
            'nama' => 'required|string|max:100',
            'no_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
        ];
        foreach (self::BATAS as $k => $batas) {
            $atur = $jenis ? $jenis->isian($k) : BukuTamuJenis::ISIAN[$k];
            $aturan[$k] = !$atur['tampil'] ? 'exclude' : ($atur['wajib'] ? 'required|' : 'nullable|') . $batas;
        }

        return $aturan;
    }

    /** Label isian sesuai jenis, untuk pesan validasi. */
    public static function namaAtributJenis(?BukuTamuJenis $jenis): array
    {
        $nama = self::namaAtribut();
        if ($jenis) {
            foreach (array_keys(self::BATAS) as $k) {
                $nama[$k] = mb_strtolower($jenis->isian($k)['label']);
            }
        }

        return $nama;
    }

    /** Data siap simpan: isian tersembunyi dikosongkan, jumlah orang bawaan 1. */
    public static function rapikan(array $data): array
    {
        foreach (['instansi', 'bertemu', 'keperluan'] as $k) {
            $data[$k] = isset($data[$k]) && trim((string) $data[$k]) !== '' ? $data[$k] : null;
        }
        $data['jumlah_orang'] = (int) ($data['jumlah_orang'] ?? 0) ?: 1;

        return $data;
    }

    public static function pesanValidasi(): array
    {
        return self::pesanUmum() + ['no_hp.regex' => 'Nomor HP hanya boleh berisi angka (minimal 8 digit).'];
    }

    /** Pesan validasi bahasa Indonesia (aplikasi belum punya file bahasa id). */
    public static function pesanUmum(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'string' => ':Attribute tidak valid.',
            'integer' => ':Attribute harus berupa angka.',
            'max.string' => ':Attribute maksimal :max karakter.',
            'max.numeric' => ':Attribute maksimal :max.',
            'min.numeric' => ':Attribute minimal :min.',
            'unique' => ':Attribute sudah dipakai.',
            'exists' => ':Attribute tidak ditemukan.',
            'date' => ':Attribute tidak valid.',
            'in' => ':Attribute tidak valid.',
            'array' => ':Attribute tidak valid.',
        ];
    }

    public static function namaAtribut(): array
    {
        return ['no_hp' => 'nomor HP', 'bertemu' => 'bertemu dengan', 'jumlah_orang' => 'jumlah orang', 'lokasi_id' => 'lokasi', 'jam_masuk' => 'jam masuk'];
    }

    /** Hanya tamu yang mengisi sendiri lewat QR (dasar batas harian anti spam). */
    public function scopeLewatQr($q)
    {
        return $q->whereNull('diinput_oleh');
    }

    public function jenis()
    {
        return $this->belongsTo(BukuTamuJenis::class, 'jenis_id');
    }

    public function lokasi()
    {
        return $this->belongsTo(BukuTamuLokasi::class, 'lokasi_id');
    }
}
