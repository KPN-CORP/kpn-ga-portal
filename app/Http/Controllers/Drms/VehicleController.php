<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\Drms\AssetVehicle;
use App\Models\Drms\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VehicleController extends Controller
{
    private function getUserBusinessUnitId()
    {
        $user = Auth::user();
        if ($user->isDrmsSuperAdmin()) {
            return null;
        }
        $profile = $user->drmsProfile;
        if (!$profile || !$profile->business_unit_id) {
            abort(403, 'Anda tidak memiliki unit bisnis.');
        }
        return $profile->business_unit_id;
    }

    /**
     * Display a listing of the vehicles with filters.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $businessUnitId = $this->getUserBusinessUnitId();

        $query = Vehicle::with('businessUnit');

        // Filter berdasarkan Business Unit (kecuali superadmin)
        if (!$user->isDrmsSuperAdmin()) {
            $query->where('business_unit_id', $businessUnitId);
        }

        // Filter: Business Unit (khusus superadmin)
        if ($user->isDrmsSuperAdmin() && $request->filled('business_unit_id')) {
            $query->where('business_unit_id', $request->business_unit_id);
        }

        // Filter: Pencarian (plat nomor atau tipe)
        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where(function ($q) use ($search) {
                $q->where('plate_number', 'LIKE', $search)
                ->orWhere('type', 'LIKE', $search);
            });
        }

        // Filter: Status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter: GPS (form mengirim "gps"; "gps_enabled" tetap diterima untuk tautan lama)
        $gps = $request->input('gps', $request->input('gps_enabled'));
        if ($gps === '1' || $gps === '0') {
            $query->where('gps_enabled', $gps === '1');
        }

        // Filter: Bahan Bakar ("none" = bahan bakar belum diisi)
        if ($request->filled('fuel_type')) {
            if ($request->fuel_type === 'none') {
                $query->where(fn ($q) => $q->whereNull('fuel_type')->orWhere('fuel_type', ''));
            } else {
                $query->where('fuel_type', $request->fuel_type);
            }
        }

        // Ringkasan dihitung dari semua hasil filter, bukan hanya halaman yang sedang dibuka
        $ringkas = (clone $query)->reorder()->toBase()
            ->selectRaw("COUNT(*) AS total,
                SUM(status = 'available') AS available,
                SUM(status = 'in_use') AS in_use,
                SUM(status = 'maintenance') AS maintenance,
                SUM(gps_enabled = 1) AS gps_aktif")
            ->first();

        // ========== URUTAN ==========
        if ($request->filled('sort_by')) {
            // Jika user memilih sorting sendiri
            $sortBy = in_array($request->get('sort_by'), ['plate_number', 'type', 'status', 'fuel_type', 'capacity', 'gps_enabled', 'business_unit_id', 'created_at'], true)
                ? $request->get('sort_by') : 'business_unit_id';
            $sortOrder = $request->get('sort_order') === 'desc' ? 'desc' : 'asc';
            $query->orderBy($sortBy, $sortOrder);
        } else {
            // Default: urutkan berdasarkan Business Unit (ID) lalu Tipe
            $query->orderBy('business_unit_id')->orderBy('type');
        }
        // ============================

        $vehicles = $query->paginate(20)->appends($request->query());

        // Ambil daftar business unit untuk dropdown (superadmin)
        $businessUnits = [];
        if ($user->isDrmsSuperAdmin()) {
            $businessUnits = \App\Models\BisnisUnit::orderBy('nama_bisnis_unit')->get();
        }

        // Ambil daftar fuel type unik untuk dropdown filter
        $fuelTypes = Vehicle::select('fuel_type')
            ->whereNotNull('fuel_type')
            ->distinct()
            ->pluck('fuel_type')
            ->toArray();

        return view('drms.vehicles.index', compact(
            'vehicles',
            'businessUnits',
            'fuelTypes',
            'ringkas'
        ));
    }

    /**
     * Show the form for creating a new vehicle.
     * Daftar kendaraan yang bisa dipilih HANYA dari db_asset_vehicles
     * yang masih aktif dan belum terdaftar di drms_vehicles.
     */
    public function create()
    {
        $this->getUserBusinessUnitId(); // validasi akses

        $assets = AssetVehicle::query()
            ->active()
            ->whereNotNull('registration_plates')
            ->notYetImported()
            ->orderBy('vehicle_brand')
            ->orderBy('vehicle_model')
            ->get();

        return view('drms.vehicles.create', compact('assets'));
    }

    /**
     * Store a newly created vehicle in storage.
     * Data type/plate_number/fuel_type DIAMBIL dari asset yang dipilih,
     * bukan dari input bebas.
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'asset_id'    => 'required|integer|exists:db_asset_vehicles,id',
            'capacity'    => 'nullable|integer|min:1',
            'status'      => 'required|in:available,in_use,maintenance',
            'gps_enabled' => 'sometimes|boolean',
        ]);

        $asset = AssetVehicle::findOrFail($request->asset_id);
        $plateNumber = AssetVehicle::normalizePlateForStorage($asset->registration_plates);

        // Cek ulang di server side (jaga-jaga race condition / plat kosong).
        // COLLATE dipaksa karena drms_vehicles pakai utf8mb4_unicode_ci sedangkan
        // db_asset_vehicles pakai utf8mb4_0900_ai_ci.
        $exists = Vehicle::whereRaw(
            "REPLACE(REPLACE(REPLACE(UPPER(plate_number), ' ', ''), '-', ''), '.', '') COLLATE utf8mb4_unicode_ci = ?",
            [AssetVehicle::normalizePlate($plateNumber)]
        )->exists();

        if ($exists) {
            return back()
                ->withErrors(['asset_id' => 'Kendaraan dengan plat ini sudah terdaftar di DRMS.'])
                ->withInput();
        }

        $data = [
            'type'         => $asset->display_type,
            'plate_number' => $plateNumber,
            'capacity'     => $request->capacity ?: 4,
            'status'       => $request->status,
            'fuel_type'    => $asset->mapped_fuel_type,
            'gps_enabled'  => $request->has('gps_enabled'),
        ];

        if ($user->isDrmsSuperAdmin()) {
            $data['business_unit_id'] = $request->business_unit_id ?? null;
        } else {
            $data['business_unit_id'] = $this->getUserBusinessUnitId();
        }

        Vehicle::create($data);

        return redirect()->route('drms.vehicles.index')
            ->with('success', 'Kendaraan berhasil ditambahkan dari data aset.');
    }

    /**
     * Show the form for editing the specified vehicle.
     */
    public function edit(Vehicle $vehicle)
    {
        $user = Auth::user();
        if (!$user->isDrmsSuperAdmin()) {
            $businessUnitId = $this->getUserBusinessUnitId();
            if ($vehicle->business_unit_id !== $businessUnitId) {
                abort(403, 'Anda tidak memiliki akses ke kendaraan ini.');
            }
        }
        return view('drms.vehicles.edit', compact('vehicle'));
    }

    /**
     * Update the specified vehicle in storage.
     */
    public function update(Request $request, Vehicle $vehicle)
    {
        $user = Auth::user();
        if (!$user->isDrmsSuperAdmin()) {
            $businessUnitId = $this->getUserBusinessUnitId();
            if ($vehicle->business_unit_id !== $businessUnitId) {
                abort(403, 'Anda tidak memiliki akses ke kendaraan ini.');
            }
        }

        $data = $request->validate([
            'type'         => 'required|string|max:255',
            'plate_number' => 'required|string|max:20|unique:drms_vehicles,plate_number,' . $vehicle->id,
            'capacity'     => 'nullable|integer|min:1',
            'status'       => 'required|in:available,in_use,maintenance',
            'gps_enabled'  => 'sometimes|boolean',
            'fuel_type'    => 'nullable|in:Bensin,Solar,Listrik,Hybrid,Lainnya',
        ]);

        $data['gps_enabled'] = $request->has('gps_enabled');
        $vehicle->update($data);

        return redirect()->route('drms.vehicles.index')
            ->with('success', 'Kendaraan berhasil diperbarui.');
    }

    /**
     * Remove the specified vehicle from storage.
     */
    public function destroy(Vehicle $vehicle)
    {
        $user = Auth::user();
        if (!$user->isDrmsSuperAdmin()) {
            $businessUnitId = $this->getUserBusinessUnitId();
            if ($vehicle->business_unit_id !== $businessUnitId) {
                abort(403, 'Anda tidak memiliki akses ke kendaraan ini.');
            }
        }
        $vehicle->delete();
        return redirect()->route('drms.vehicles.index')
            ->with('success', 'Kendaraan dihapus.');
    }
}