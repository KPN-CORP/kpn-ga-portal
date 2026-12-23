<?php

namespace App\Http\Controllers\HSRM;

use App\Http\Controllers\Controller;
use App\Helpers\HsrmRole;
use App\Models\HSRM\HsrmCertificate;
use App\Models\HSRM\HsrmEquipment;
use App\Models\AreaKerja;
use App\Models\HSRM\HsrmCertificateQuota;
use App\Models\HSRM\HsrmEquipmentQuota;
use Illuminate\Http\Request;

class HsrmDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $isAdmin = HsrmRole::canViewAll();
        $view = $request->input('view', 'certificates');
        $areaId = $request->input('area_id');
        $selectedArea = null;

        // --- Ambil daftar area untuk dropdown (hanya untuk admin) ---
        $areas = $isAdmin ? AreaKerja::orderBy('nama_area')->get() : collect();

        // --- Jika admin dan ada area_id yang dipilih ---
        if ($isAdmin && $areaId) {
            $selectedArea = AreaKerja::find($areaId);
        }

        // --- Dapatkan area_ids yang diizinkan untuk PIC ---
        $areaIds = $isAdmin ? null : $user->hsrmAreas->pluck('id_area_kerja')->toArray();

        // Ringkasan Active/Warning/Expired/Recommendation ditampilkan di
        // semua dashboard (Certificates, Equipments, dan Budget & Quota),
        // jadi datanya dihitung untuk view 'certificates', 'equipments',
        // 'budget', maupun 'all'.
        $showCertData = in_array($view, ['all', 'certificates', 'budget']);
        $showEqData = in_array($view, ['all', 'equipments', 'budget']);

        // =============================================
        // CERTIFICATES DATA
        // =============================================
        $certData = null;
        if ($showCertData) {
            $certQuery = HsrmCertificate::query();
            if (!$isAdmin) {
                $certQuery->whereIn('area_id', $areaIds);
            } elseif ($selectedArea) {
                $certQuery->where('area_id', $selectedArea->id_area_kerja);
            }
            // Hanya kolom untuk hitungan (status_bucket butuh expired_date): jalur ke DB lambat.
            $certs = $certQuery->get(['id', 'area_id', 'expired_date', 'rekomendasi']);

            // expired_date opsional: status_bucket accessor menganggap
            // sertifikat tanpa tanggal expired sebagai "active".
            $certData = [
                'total' => $certs->count(),
                'active' => $certs->filter(fn($c) => $c->status_bucket === 'active')->count(),
                'warning' => $certs->filter(fn($c) => $c->status_bucket === 'warning')->count(),
                'expired' => $certs->filter(fn($c) => $c->status_bucket === 'expired')->count(),
                'recommended' => $certs->filter(fn($c) => $c->rekomendasi === 'recommended')->count(),
                'area_labels' => [],
                'area_data' => [],
            ];

            // Area untuk Certificates (count)
            $areaCounts = $certs->groupBy('area_id')->map->count();
            $areaNames = $this->areaLookup($areas, $areaCounts->keys());
            foreach ($areaCounts as $areaIdKey => $count) {
                $area = $areaNames->get($areaIdKey);
                if ($area) {
                    $certData['area_labels'][] = $area->nama_area;
                    $certData['area_data'][] = $count;
                }
            }
        }

        // =============================================
        // EQUIPMENTS DATA
        // =============================================
        $eqData = null;
        if ($showEqData) {
            $eqQuery = HsrmEquipment::query();
            if (!$isAdmin) {
                $eqQuery->whereIn('area_id', $areaIds);
            } elseif ($selectedArea) {
                $eqQuery->where('area_id', $selectedArea->id_area_kerja);
            }
            $eqs = $eqQuery->get(['id', 'area_id', 'expired_date', 'rekomendasi', 'total_items']);

            $totalItemsAll = 0;
            $totalItemsActive = 0;
            $totalItemsWarning = 0;
            $totalItemsExpired = 0;
            $totalItemsRecommended = 0;

            foreach ($eqs as $eq) {
                $items = $eq->total_items ?? 1;
                $totalItemsAll += $items;

                // expired_date opsional: status_bucket accessor menganggap
                // peralatan tanpa tanggal expired sebagai "active".
                match ($eq->status_bucket) {
                    'active' => $totalItemsActive += $items,
                    'warning' => $totalItemsWarning += $items,
                    default => $totalItemsExpired += $items,
                };

                if ($eq->rekomendasi === 'recommended') {
                    $totalItemsRecommended += $items;
                }
            }

            $areaData = $eqs->groupBy('area_id')->map(fn($items) => $items->sum('total_items'));

            $eqData = [
                'total' => $eqs->count(),
                'active' => $eqs->filter(fn($e) => $e->status_bucket === 'active')->count(),
                'warning' => $eqs->filter(fn($e) => $e->status_bucket === 'warning')->count(),
                'expired' => $eqs->filter(fn($e) => $e->status_bucket === 'expired')->count(),
                'recommended' => $eqs->filter(fn($e) => $e->rekomendasi === 'recommended')->count(),
                'total_items_all' => $totalItemsAll,
                'total_items_active' => $totalItemsActive,
                'total_items_warning' => $totalItemsWarning,
                'total_items_expired' => $totalItemsExpired,
                'total_items_recommended' => $totalItemsRecommended,
                'area_labels' => [],
                'area_data' => [],
            ];

            $areaNames = $this->areaLookup($areas, $areaData->keys());
            foreach ($areaData as $areaIdKey => $totalItems) {
                $area = $areaNames->get($areaIdKey);
                if ($area) {
                    $eqData['area_labels'][] = $area->nama_area;
                    $eqData['area_data'][] = $totalItems;
                }
            }
        }

        // =============================================
        // BUDGET & QUOTA DATA (Admin only)
        // =============================================
        $budgetData = null;
        $certQuotaData = null;
        $eqQuotaData = null;

        if ($isAdmin && ($view === 'budget' || $view === 'all')) {
            // Budget per area (total budget certificate + equipment)
            $areasForBudget = $selectedArea ? collect([$selectedArea]) : AreaKerja::all();
            $budgetItems = [];

            // Satu query per tabel (dikelompokkan per area), bukan beberapa query untuk setiap area.
            $budgetAreaIds = $areasForBudget->pluck('id_area_kerja')->all();
            $certQuotaSum = HsrmCertificateQuota::whereIn('area_id', $budgetAreaIds)->groupBy('area_id')
                ->selectRaw('area_id, SUM(budget) AS budget, SUM(quota) AS quota')->get()->keyBy('area_id');
            $eqQuotaSum = HsrmEquipmentQuota::whereIn('area_id', $budgetAreaIds)->groupBy('area_id')
                ->selectRaw('area_id, SUM(budget) AS budget, SUM(quota) AS quota')->get()->keyBy('area_id');
            $certActive = HsrmCertificate::whereIn('area_id', $budgetAreaIds)->where('status_verif', 'verified')->notExpired()
                ->groupBy('area_id')->selectRaw('area_id, COUNT(*) AS jumlah')->pluck('jumlah', 'area_id');
            $eqActive = HsrmEquipment::whereIn('area_id', $budgetAreaIds)->where('status_verif', 'verified')->notExpired()
                ->groupBy('area_id')->selectRaw('area_id, SUM(total_items) AS jumlah')->pluck('jumlah', 'area_id');

            foreach ($areasForBudget as $area) {
                $certBudget = $certQuotaSum->get($area->id_area_kerja)?->budget ?? 0;
                $eqBudget = $eqQuotaSum->get($area->id_area_kerja)?->budget ?? 0;
                $total = ($certBudget ?? 0) + ($eqBudget ?? 0);
                if ($total > 0) {
                    $budgetItems[] = (object) [
                        'area_name' => $area->nama_area,
                        'total_budget' => $total,
                    ];
                }
            }
            $budgetData = collect($budgetItems);

            // Certificate Quota vs Active
            $certQuotaItems = [];
            foreach ($areasForBudget as $area) {
                $quota = $certQuotaSum->get($area->id_area_kerja)?->quota ?? 0;
                $active = (int) ($certActive[$area->id_area_kerja] ?? 0);
                if ($quota > 0 || $active > 0) {
                    $certQuotaItems[] = (object) [
                        'area_name' => $area->nama_area,
                        'certificate_quota' => $quota,
                        'certificate_active' => $active,
                    ];
                }
            }
            $certQuotaData = collect($certQuotaItems);

            // Equipment Quota vs Active (total items)
            $eqQuotaItems = [];
            foreach ($areasForBudget as $area) {
                $quota = $eqQuotaSum->get($area->id_area_kerja)?->quota ?? 0;
                $active = $eqActive[$area->id_area_kerja] ?? 0;
                if ($quota > 0 || $active > 0) {
                    $eqQuotaItems[] = (object) [
                        'area_name' => $area->nama_area,
                        'equipment_quota' => $quota,
                        'equipment_active' => $active,
                    ];
                }
            }
            $eqQuotaData = collect($eqQuotaItems);
        }

        // =============================================
        // RECENT ITEMS
        // =============================================
        $recentCerts = null;
        $recentEqs = null;

        if ($view === 'all' || $view === 'certificates') {
            $query = HsrmCertificate::with(['businessUnit', 'area', 'creator', 'certificateType']);
            if (!$isAdmin) {
                $query->whereIn('area_id', $areaIds);
            } elseif ($selectedArea) {
                $query->where('area_id', $selectedArea->id_area_kerja);
            }
            $recentCerts = $query->orderBy('updated_at', 'desc')->limit(10)->get();
        }

        if ($view === 'all' || $view === 'equipments') {
            $query = HsrmEquipment::with(['businessUnit', 'area', 'creator', 'equipmentType']);
            if (!$isAdmin) {
                $query->whereIn('area_id', $areaIds);
            } elseif ($selectedArea) {
                $query->where('area_id', $selectedArea->id_area_kerja);
            }
            $recentEqs = $query->orderBy('updated_at', 'desc')->limit(10)->get();
        }

        return view('hsrm.dashboard', compact(
            'certData',
            'eqData',
            'recentCerts',
            'recentEqs',
            'view',
            'areas',
            'selectedArea',
            'budgetData',
            'certQuotaData',
            'eqQuotaData'
        ));
    }

    /**
     * Nama area untuk grafik: pakai daftar area yang sudah dimuat (admin), sisanya satu query.
     * Menggantikan AreaKerja::find() di dalam loop.
     */
    private function areaLookup($loadedAreas, $ids)
    {
        $map = collect($loadedAreas)->keyBy('id_area_kerja');
        $missing = collect($ids)->reject(fn($id) => $map->has($id))->filter()->values();
        if ($missing->isNotEmpty()) {
            AreaKerja::whereIn('id_area_kerja', $missing->all())->get()->each(fn($a) => $map->put($a->id_area_kerja, $a));
        }
        return $map;
    }
}
