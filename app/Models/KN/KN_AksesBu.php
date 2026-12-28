<?php

namespace App\Models\KN;

use Illuminate\Database\Eloquent\Model;

/** BU yang dipegang admin, dan BU tempat pemohon boleh mengajukan. */
class KN_AksesBu extends Model
{
    protected $table = 'KN_akses_bu';

    protected $fillable = ['user_id', 'bisnis_unit_id', 'peran', 'created_by'];
}
