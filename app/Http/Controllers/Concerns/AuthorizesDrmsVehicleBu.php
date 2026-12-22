<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Drms\Vehicle;
use Illuminate\Support\Facades\Auth;

/**
 * Akses halaman admin DRMS yang datanya per kendaraan (dokumen, servis, perbaikan):
 *  - semua aksi hanya untuk admin DRMS atau superadmin (lewat callAction());
 *  - admin hanya boleh kendaraan milik BU-nya; superadmin semua BU.
 *
 * Sengaja tidak memakai Gate isDrmsAdmin: superadmin tanpa flag admin harus tetap bisa masuk.
 */
trait AuthorizesDrmsVehicleBu
{
    /**
     * Dipanggil Laravel untuk SETIAP aksi controller (index, export, create, store, show, edit,
     * update, updateStatus, destroy, dan aksi baru nanti): hanya admin DRMS atau superadmin.
     */
    public function callAction($method, $parameters)
    {
        $user = Auth::user();
        abort_unless(
            $user && ($user->isDrmsSuperAdmin() || $user->isDrmsAdmin()),
            403,
            'Hanya admin DRMS yang boleh membuka halaman ini.'
        );

        return parent::callAction($method, $parameters);
    }

    /**
     * Kendaraan harus milik BU admin (superadmin bebas). Dipanggil SEBELUM file dihapus
     * atau data disimpan. Kendaraan tidak ada / BU kosong -> 403.
     */
    protected function authorizeVehicleBu($vehicleId): void
    {
        $user = Auth::user();
        if ($user->isDrmsSuperAdmin()) {
            return;
        }

        $buId = $user->drmsProfile->business_unit_id ?? null;
        $vehicleBu = $vehicleId ? Vehicle::whereKey($vehicleId)->value('business_unit_id') : null;

        abort_unless(
            $buId && $vehicleBu && (int) $buId === (int) $vehicleBu,
            403,
            'Kendaraan ini bukan milik BU Anda.'
        );
    }
}
