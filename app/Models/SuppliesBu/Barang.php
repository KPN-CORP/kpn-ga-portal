<?php

namespace App\Models\SuppliesBu;

use App\Models\BisnisUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barang extends Model
{
    use SoftDeletes;

    protected $table = 'supplies_bu_barang';
    protected $fillable = ['id_bisnis_unit', 'kode_barang', 'nama_barang', 'satuan', 'harga', 'deskripsi', 'gambar'];

    public const SATUAN = ['Pcs', 'Unit', 'Box', 'Pack', 'Set', 'Lusin', 'Rim', 'Kg', 'Gram', 'Liter', 'Meter', 'Roll', 'Galon', 'Botol', 'Tube'];

    public function stok()
    {
        return $this->hasMany(Stok::class, 'id_barang');
    }

    public function permintaan()
    {
        return $this->hasMany(Permintaan::class, 'id_barang');
    }

    public function bisnisUnit()
    {
        return $this->belongsTo(BisnisUnit::class, 'id_bisnis_unit', 'id_bisnis_unit');
    }

    public function getGambarUrlAttribute(): ?string
    {
        return $this->gambar ? asset('storage/' . $this->gambar) : null;
    }
}
