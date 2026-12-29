<?php

namespace App\Models\SuppliesBu;

use App\Models\StockCtl\AreaKerja;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    protected $table = 'supplies_bu_transaksi';
    protected $fillable = ['jenis', 'id_barang', 'id_area_kerja', 'jumlah', 'harga', 'id_permintaan', 'no_ref', 'keterangan', 'id_user'];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'id_barang')->withTrashed();
    }

    public function areaKerja()
    {
        return $this->belongsTo(AreaKerja::class, 'id_area_kerja');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
