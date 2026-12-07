<?php

namespace App\Http\Resources;

use App\Support\OwnerLookupCache;
use Illuminate\Http\Resources\Json\JsonResource;

class FuelLogResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'                   => $this->id,
            'plate_number'         => $this->vehicle->plate_number ?? null,
            'business_unit'        => $this->vehicle && $this->vehicle->businessUnit ? [
                'id'   => $this->vehicle->businessUnit->id_bisnis_unit,
                'name' => $this->vehicle->businessUnit->nama_bisnis_unit,
            ] : null,
            'vehicle_fuel_type'    => $this->vehicle->fuel_type ?? null,
            'filling_date'         => optional($this->filling_date)->format('Y-m-d'),
            'odometer_start'       => $this->odometer_start,
            'fuel_liters'          => (float) $this->fuel_liters,
            'fuel_price_per_liter' => $this->fuel_price_per_liter !== null ? (float) $this->fuel_price_per_liter : null,
            'total_cost'           => $this->total_cost !== null ? (float) $this->total_cost : null,
            'is_verified'          => (bool) $this->is_verified,
            'verified_at'          => $this->verified_at?->toIso8601String(),
            'notes'                => $this->notes,
            'submitted_at'         => $this->submitted_at?->toIso8601String(),
            'created_at'           => $this->created_at?->toIso8601String(),
            'updated_at'           => $this->updated_at?->toIso8601String(),

            // BARU (v3.0) — sinkron sesuai plat nomor ke db_asset_vehicles (AMS)
            'owner'                => OwnerLookupCache::get($this->vehicle->plate_number ?? null),
        ];

        // Sengaja TIDAK di-expose (internal): vehicle_id, driver_id, user_id,
        // verified_by (raw FK id), receipt_file (path storage internal)
    }
}
