<?php

namespace App\Http\Controllers\HSRM;

use App\Http\Controllers\Controller;
use App\Helpers\HsrmRole;
use App\Support\HsrmDuplicate;
use App\Models\HSRM\HsrmCertificate;
use App\Models\HSRM\HsrmCertificateQuota;
use App\Models\HSRM\HsrmCertificateType;
use App\Models\HSRM\HsrmLog;
use App\Models\HSRM\HsrmUserRole;
use App\Models\AreaKerja;
use App\Models\BisnisUnit;
use App\Models\User;
use App\Helpers\HsrmFileHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Exports\HsrmCertificateExport;
use Maatwebsite\Excel\Facades\Excel;

class HsrmCertificateController extends Controller
{
    public function index(Request $request, $filter = null)
    {
        $user = auth()->user();
        $isAdmin = HsrmRole::canViewAll();
        $query = HsrmCertificate::with(['businessUnit', 'area', 'pic', 'creator', 'approver', 'certificateType']);

        if (!$isAdmin) {
            $areaIds = $user->hsrmAreas->pluck('id_area_kerja');
            $query->whereIn('area_id', $areaIds);
        }

        // $filter bisa datang dari segment route (/hsrm/certificates/active)
        // ATAU dari query string (?filter=active), tergantung link yang dipakai.
        $filter = $filter ?: $request->query('filter');

        if ($filter) {
            switch ($filter) {
                case 'active':
                    $query->statusActive()->where('status_verif', 'verified');
                    break;
                case 'warning':
                    $query->statusWarning();
                    break;
                case 'expired':
                    $query->statusExpired();
                    break;
                case 'pending':
                    $query->where('status_verif', 'pending');
                    break;
                case 'total':
                    break;
                default:
                    abort(404);
            }
        }

        // Filter pencarian
        if (request('search')) {
            $search = request('search');
            $query->where(function ($q) use ($search) {
                $q->where('employee_name', 'like', "%$search%")
                  ->orWhere('nik', 'like', "%$search%");
            });
        }

        // Filter status verifikasi
        if (request('status_verif')) {
            $query->where('status_verif', request('status_verif'));
        }

        // Filter area
        if (request('area_id')) {
            $query->where('area_id', request('area_id'));
        }

        // Filter tanggal kadaluarsa
        if (request('expired_from')) {
            $query->whereDate('expired_date', '>=', request('expired_from'));
        }
        if (request('expired_to')) {
            $query->whereDate('expired_date', '<=', request('expired_to'));
        }

        // 🔽 TAMBAHAN: Filter tipe sertifikat
        if (request('certificate_type_id')) {
            $query->where('certificate_type_id', request('certificate_type_id'));
        }

        // 🔽 TAMBAHAN: Filter Recommendation
        if (request('rekomendasi')) {
            $query->rekomendasi(request('rekomendasi'));
        }

        // 🔽 TAMBAHAN: Filter Status (Active/Warning/Expired) dari dropdown di halaman index
        if (request('status')) {
            switch (request('status')) {
                case 'active':
                    $query->statusActive();
                    break;
                case 'warning':
                    $query->statusWarning();
                    break;
                case 'expired':
                    $query->statusExpired();
                    break;
            }
        }

        // 🔽 PAGINATION (15 item per halaman)
        $certificates = $query->latest()->paginate(15);

        $areas = AreaKerja::all();
        $certificateTypes = HsrmCertificateType::orderBy('name')->get();

        return view('hsrm.certificates.index', compact('certificates', 'areas', 'certificateTypes'));
    }

    public function create()
    {
        $user = auth()->user();
        HsrmRole::abortUnlessCanWrite();
        $isAdmin = HsrmRole::isAdmin();
        $areas = $isAdmin ? AreaKerja::with('businessUnit')->get() : $user->hsrmAreas;
        $businessUnits = BisnisUnit::all();
        $pics = User::whereHas('hsrmAreas')->get();

        // Peta area_id => [user_id PIC] untuk auto-isi dropdown PIC (admin) saat Area dipilih.
        $picByArea = $isAdmin
            ? HsrmUserRole::where('role', 'pic')->orderBy('id')->get()
                ->groupBy('area_id')
                ->map(fn($rows) => $rows->pluck('user_id')->values())
            : collect();
        $certificateTypes = HsrmCertificateType::orderBy('name')->get();

        // Ambil semua quota untuk area-area yang dimiliki user (atau semua jika admin)
        $quotaData = [];
        if ($isAdmin) {
            $allQuotas = HsrmCertificateQuota::with(['area', 'certificateType'])->get();
            foreach ($allQuotas as $q) {
                $key = $q->area_id . '_' . $q->certificate_type_id;
                $quotaData[$key] = $q->quota;
            }
        } else {
            $areaIds = $areas->pluck('id_area_kerja')->toArray();
            $allQuotas = HsrmCertificateQuota::whereIn('area_id', $areaIds)->get();
            foreach ($allQuotas as $q) {
                $key = $q->area_id . '_' . $q->certificate_type_id;
                $quotaData[$key] = $q->quota;
            }
        }

        return view('hsrm.certificates.create', compact('areas', 'businessUnits', 'pics', 'picByArea', 'isAdmin', 'certificateTypes', 'quotaData'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        HsrmRole::abortUnlessCanWrite();
        $isAdmin = HsrmRole::isAdmin();

        // Validasi dasar
        // pic_user_id: hanya admin yang boleh memilih manual (dropdown). Non-admin PIC diisi
        // otomatis dari user yang membuat data ini (lihat penetapan $data['pic_user_id'] di bawah).
        $rules = [
            'business_unit_id' => 'required|exists:tb_bisnis_unit,id_bisnis_unit',
            'area_id' => 'required|exists:stock_ctl_area_kerja,id_area_kerja',
            'pic_user_id' => 'nullable|exists:users,id',
            'employee_name' => 'required|string|max:255',
            'nik' => 'required|string|max:50',
            'instansi_pengurusan' => 'nullable|string|max:255',
            'expired_date' => 'nullable|date',
            'status_kepemilikan' => 'required|boolean',
            'rekomendasi' => 'nullable|in:recommended',
            'notes' => 'nullable|string',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:15360',
        ];

        // Validasi: certificate_type_id atau custom_certificate_type harus diisi
        if ($request->filled('custom_certificate_type')) {
            $rules['custom_certificate_type'] = 'required|string|max:255|unique:hsrm_certificate_types,name';
            $request->validate($rules);
            $data = $request->all();
            $data['certificate_type_id'] = null; // kosongkan jika custom
        } else {
            $rules['certificate_type_id'] = 'required|exists:hsrm_certificate_types,id';
            $request->validate($rules);
            $data = $request->all();
            $data['custom_certificate_type'] = null;
        }

        // Otorisasi area untuk non-admin
        if (!$isAdmin) {
            $allowedAreaIds = $user->hsrmAreas->pluck('id_area_kerja')->toArray();
            if (!in_array($data['area_id'], $allowedAreaIds)) {
                return back()->withErrors(['area_id' => 'You are not authorized to create in this area.'])->withInput();
            }
        }
        // Kuota untuk tipe sertifikat ini TIDAK lagi memblokir pembuatan data.
        // Data tetap bisa disimpan walau kuota sudah penuh (admin maupun PIC).

        if ($dup = HsrmDuplicate::findCertificate($data)) {
            return back()->withErrors(['nik' => $this->duplicateMessage($dup)])->withInput();
        }
        if (!HsrmDuplicate::claimSubmitToken($request->input('_submit_token'))) {
            return redirect()->route('hsrm.certificates.index')
                ->with('success', 'This data was already saved (duplicate submission ignored).');
        }
        unset($data['_submit_token']);

        $data['created_by'] = $user->id;
        // PIC: admin boleh pilih manual lewat dropdown (pic_user_id dari form).
        // Non-admin, atau admin yang tidak memilih PIC, otomatis PIC = orang yang membuat data ini.
        if (!$isAdmin || empty($data['pic_user_id'])) {
            $data['pic_user_id'] = $user->id;
        }
        $data['status_verif'] = HsrmCertificate::STATUS_PENDING;
        $data['pending_action'] = 'create';
        $data['old_attachments'] = [];

        if ($request->hasFile('attachment')) {
            $path = HsrmFileHelper::storeAttachment($request->file('attachment'), 'certificates');
            if ($path) {
                $data['attachment_path'] = $path;
            } else {
                return back()->withErrors(['attachment' => 'Failed to upload file.'])->withInput();
            }
        }

        $cert = HsrmCertificate::create($data);

        HsrmLog::create([
            'user_id' => $user->id,
            'action' => 'create',
            'module' => 'certificate',
            'record_id' => $cert->id,
            'new_data' => $cert->toArray(),
        ]);

        return redirect()->route('hsrm.certificates.index')->with('success', 'Certificate created successfully.');
    }

    public function edit($id)
    {
        $cert = HsrmCertificate::findOrFail($id);
        $this->authorizeEdit($cert);

        $isAdmin = HsrmRole::isAdmin();
        $areas = $isAdmin ? AreaKerja::with('businessUnit')->get() : auth()->user()->hsrmAreas;
        $businessUnits = BisnisUnit::all();
        $pics = User::whereHas('hsrmAreas')->get();
        $certificateTypes = HsrmCertificateType::orderBy('name')->get();

        // Ambil quota data untuk info
        $quotaData = [];
        if ($isAdmin) {
            $allQuotas = HsrmCertificateQuota::with(['area', 'certificateType'])->get();
            foreach ($allQuotas as $q) {
                $key = $q->area_id . '_' . $q->certificate_type_id;
                $quotaData[$key] = $q->quota;
            }
        } else {
            $areaIds = $areas->pluck('id_area_kerja')->toArray();
            $allQuotas = HsrmCertificateQuota::whereIn('area_id', $areaIds)->get();
            foreach ($allQuotas as $q) {
                $key = $q->area_id . '_' . $q->certificate_type_id;
                $quotaData[$key] = $q->quota;
            }
        }

        return view('hsrm.certificates.edit', compact('cert', 'areas', 'businessUnits', 'pics', 'isAdmin', 'certificateTypes', 'quotaData'));
    }

    public function update(Request $request, $id)
    {
        $cert = HsrmCertificate::findOrFail($id);
        $this->authorizeEdit($cert);

        $user = auth()->user();
        $isAdmin = HsrmRole::isAdmin();

        // pic_user_id: hanya admin yang boleh memilih manual (dropdown). Non-admin, PIC pindah
        // otomatis ke user yang melakukan update ini (lihat $data['pic_user_id'] di bawah).
        $rules = [
            'business_unit_id' => 'required|exists:tb_bisnis_unit,id_bisnis_unit',
            'area_id' => 'required|exists:stock_ctl_area_kerja,id_area_kerja',
            'pic_user_id' => 'nullable|exists:users,id',
            'employee_name' => 'required|string|max:255',
            'nik' => 'required|string|max:50',
            'instansi_pengurusan' => 'nullable|string|max:255',
            'expired_date' => 'nullable|date',
            'status_kepemilikan' => 'required|boolean',
            'rekomendasi' => 'nullable|in:recommended',
            'notes' => 'nullable|string',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:15360',
        ];

        if ($request->filled('custom_certificate_type')) {
            $rules['custom_certificate_type'] = 'required|string|max:255|unique:hsrm_certificate_types,name';
            $request->validate($rules);
            $data = $request->all();
            $data['certificate_type_id'] = null;
        } else {
            $rules['certificate_type_id'] = 'required|exists:hsrm_certificate_types,id';
            $request->validate($rules);
            $data = $request->all();
            $data['custom_certificate_type'] = null;
        }

        if (!$isAdmin) {
            $allowedAreaIds = $user->hsrmAreas->pluck('id_area_kerja')->toArray();
            if (!in_array($data['area_id'], $allowedAreaIds)) {
                return back()->withErrors(['area_id' => 'You are not authorized to edit in this area.'])->withInput();
            }
        }

        // Kuota untuk tipe sertifikat ini TIDAK lagi memblokir update data.
        // Data tetap bisa disimpan walau kuota sudah penuh (admin maupun PIC).

        if ($dup = HsrmDuplicate::findCertificate($data, $cert->id)) {
            return back()->withErrors(['nik' => $this->duplicateMessage($dup)])->withInput();
        }

        $oldData = $cert->toArray();

        // Simpan data lama (versi verified) supaya bisa dikembalikan jika update ditolak.
        $previousData = $cert->takeSnapshotIfNeeded();

        if ($request->hasFile('attachment')) {
            $oldPath = $cert->attachment_path;
            $newPath = HsrmFileHelper::storeAttachment($request->file('attachment'), 'certificates');
            if (!$newPath) {
                return back()->withErrors(['attachment' => 'Failed to upload new file.'])->withInput();
            }

            if ($previousData) {
                // File lama masih dibutuhkan untuk snapshot: jangan diarsipkan dulu (baru diarsipkan saat approve).
                // Kalau file di record ini adalah file pending dari update sebelumnya, buang.
                if ($cert->hasPendingUpdate() && $oldPath && $oldPath !== ($previousData['attachment_path'] ?? null)) {
                    Storage::disk('public')->delete($oldPath);
                }
            } elseif ($oldPath && app(\App\Services\FileCacheService::class)->tersedia('public', $oldPath)) {
                $oldAttachments = $cert->old_attachments ?? [];
                $oldAttachments = HsrmFileHelper::archiveOldAttachment($oldPath, 'certificates', $oldAttachments);
                $data['old_attachments'] = $oldAttachments;
            }

            $data['attachment_path'] = $newPath;
        }

        // Selalu di-set eksplisit supaya tidak bisa ditimpa input dari request.
        $data['previous_data'] = $previousData;
        // Form hanya punya opsi '-' / Recommended: jangan hapus nilai 'valid' yang diisi cron otomatis.
        if (empty($data['rekomendasi']) && $cert->rekomendasi === 'valid') {
            $data['rekomendasi'] = 'valid';
        }

        // Reset approval status
        $data['status_verif'] = HsrmCertificate::STATUS_PENDING;
        $data['pending_action'] = 'update';
        $data['approved_by'] = null;
        $data['approved_at'] = null;
        $data['updated_by'] = auth()->id();
        // PIC: admin boleh pilih manual lewat dropdown (pic_user_id dari form).
        // Non-admin, atau admin yang tidak memilih PIC, otomatis pindah ke user yang mengedit ini.
        if (!$isAdmin || empty($data['pic_user_id'])) {
            $data['pic_user_id'] = auth()->id();
        }

        $cert->revision_reason = null;
        $cert->update($data);

        HsrmLog::create([
            'user_id' => auth()->id(),
            'action' => 'update',
            'module' => 'certificate',
            'record_id' => $cert->id,
            'old_data' => $oldData,
            'new_data' => $cert->toArray(),
        ]);

        return redirect()->route('hsrm.certificates.index')->with('success', 'Certificate updated successfully. It will need approval again.');
    }

    public function destroy($id)
    {
        $cert = HsrmCertificate::findOrFail($id);
        $this->authorizeDelete($cert);

        $oldData = $cert->toArray();
        if ($cert->attachment_path) {
            Storage::disk('public')->delete($cert->attachment_path);
        }
        $cert->delete();

        HsrmLog::create([
            'user_id' => auth()->id(),
            'action' => 'delete',
            'module' => 'certificate',
            'record_id' => $id,
            'old_data' => $oldData,
        ]);

        return redirect()->route('hsrm.certificates.index')->with('success', 'Certificate deleted.');
    }

    public function approve($id)
    {
        $cert = HsrmCertificate::findOrFail($id);
        $this->authorizeApprove($cert);

        // Jika ada custom type, buat tipe baru
        if ($cert->custom_certificate_type) {
            // Cek apakah sudah ada (unique)
            $existing = HsrmCertificateType::where('name', $cert->custom_certificate_type)->first();
            if (!$existing) {
                $newType = HsrmCertificateType::create([
                    'name' => $cert->custom_certificate_type,
                    'description' => 'Auto-created from custom certificate on ' . now()->format('d-m-Y H:i'),
                ]);
                $cert->certificate_type_id = $newType->id;
                $cert->custom_certificate_type = null;
            } else {
                // Jika sudah ada, gunakan yang sudah ada dan kosongkan custom
                $cert->certificate_type_id = $existing->id;
                $cert->custom_certificate_type = null;
            }
        }

        // Update disetujui: arsipkan file lama (jika diganti) lalu buang snapshot.
        if ($cert->hasPendingUpdate()) {
            $prevPath = $cert->previous_data['attachment_path'] ?? null;
            if ($prevPath && $prevPath !== $cert->attachment_path && app(\App\Services\FileCacheService::class)->tersedia('public', $prevPath)) {
                $cert->old_attachments = HsrmFileHelper::archiveOldAttachment($prevPath, 'certificates', $cert->old_attachments ?? []);
            }
            $cert->previous_data = null;
        }

        $cert->revision_reason = null;
        $cert->status_verif = HsrmCertificate::STATUS_VERIFIED;
        $cert->pending_action = null;
        $cert->approved_by = auth()->id();
        $cert->approved_at = now();
        $cert->save();

        HsrmLog::create([
            'user_id' => auth()->id(),
            'action' => 'approve',
            'module' => 'certificate',
            'record_id' => $cert->id,
            'new_data' => $cert->toArray(),
        ]);

        return redirect()->back()->with('success', 'Certificate approved. Custom type has been added if any.');
    }

    public function revision(Request $request, $id)
    {
        $cert = HsrmCertificate::findOrFail($id);
        $this->authorizeApprove($cert);

        $request->validate(['reason' => 'required|string|max:1000']);

        $cert->status_verif = HsrmCertificate::STATUS_REVISION;
        $cert->revision_reason = trim($request->input('reason'));
        $cert->revision_notified_at = null; // cron cron_hsrm_revision_notify.php akan mengirim email ke PIC
        $cert->approved_by = auth()->id();
        $cert->approved_at = now();
        $cert->save();

        HsrmLog::create([
            'user_id' => auth()->id(),
            'action' => 'revision',
            'module' => 'certificate',
            'record_id' => $cert->id,
            'new_data' => $cert->toArray(), // termasuk revision_reason
        ]);

        return redirect()->back()->with('success', 'Certificate sent back for revision.');
    }

    /**
     * Tolak update: data kembali ke versi lama (yang sudah verified) dan tetap tampil sebagai data lama.
     * Hanya admin & superadmin.
     */
    public function rejectUpdate($id)
    {
        $cert = HsrmCertificate::findOrFail($id);
        $this->authorizeReject();

        if (!$cert->hasPendingUpdate()) {
            return back()->withErrors(['error' => 'There is no pending update to reject for this record.']);
        }

        $rejectedData = $cert->toArray();
        $previous = $cert->previous_data;

        // Buang file hasil update yang ditolak (file lama tidak disentuh).
        $pendingPath = $cert->attachment_path;
        if ($pendingPath && $pendingPath !== ($previous['attachment_path'] ?? null)) {
            Storage::disk('public')->delete($pendingPath);
        }

        $cert->restoreSnapshot();
        $cert->save();

        HsrmLog::create([
            'user_id' => auth()->id(),
            'action' => 'reject_update',
            'module' => 'certificate',
            'record_id' => $cert->id,
            'old_data' => $rejectedData,
            'new_data' => $cert->toArray(),
        ]);

        return redirect()->back()->with('success', 'Update rejected. The certificate has been restored to its previous data.');
    }

    public function show($id)
    {
        $cert = HsrmCertificate::with([
            'businessUnit',
            'area',
            'pic',
            'creator',
            'approver',
            'certificateType'
        ])->findOrFail($id);

        $this->authorizeView($cert);

        $logs = HsrmLog::with('user')
            ->where('module', 'certificate')
            ->where('record_id', $cert->id)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->get();

        return view('hsrm.certificates.show', compact('cert', 'logs'));
    }

    public function export()
    {
        $user = auth()->user();
        $isAdmin = HsrmRole::canViewAll();
        $areaIds = $isAdmin ? [] : $user->hsrmAreas->pluck('id_area_kerja')->toArray();

        $filters = [
            'status_verif' => request('status_verif'),
            'area_id' => request('area_id'),
            'expired_from' => request('expired_from'),
            'expired_to' => request('expired_to'),
            'certificate_type_id' => request('certificate_type_id'), // tambahkan untuk export
        ];

        return Excel::download(
            new HsrmCertificateExport($filters, $isAdmin, $areaIds),
            'certificates-report.xlsx'
        );
    }

    // ===== AUTHORIZATION METHODS =====
    private function authorizeView($cert)
    {
        $user = auth()->user();
        if (HsrmRole::canViewAll()) {
            return;
        }
        $areaIds = $user->hsrmAreas->pluck('id_area_kerja')->toArray();
        if (!in_array($cert->area_id, $areaIds)) {
            abort(403, 'You are not authorized to view this certificate.');
        }
    }

    private function authorizeEdit($cert)
    {
        $user = auth()->user();
        HsrmRole::abortUnlessCanWrite('You are not authorized to edit this certificate.');
        if (HsrmRole::isAdmin()) {
            return;
        }
        if (!$user->canEditInArea($cert->area_id)) {
            abort(403, 'You are not authorized to edit this certificate.');
        }
    }

    private function duplicateMessage(HsrmCertificate $dup): string
    {
        $status = [
            HsrmCertificate::STATUS_PENDING  => 'waiting for approval',
            HsrmCertificate::STATUS_VERIFIED => 'verified',
            HsrmCertificate::STATUS_REVISION => 'needs revision',
        ][$dup->status_verif] ?? $dup->status_verif;

        $info = ['status ' . $status];
        $info[] = $dup->expired_date ? 'valid until ' . $dup->expired_date->format('d-m-Y') : 'no expiry date';
        if ($dup->created_at) {
            $info[] = 'entered ' . $dup->created_at->format('d-m-Y');
        }
        if ($pic = optional($dup->pic)->name) {
            $info[] = 'PIC ' . $pic;
        }

        return 'This certificate number is already used by a certificate with the same name and type in this area (' . implode(', ', $info) . '). '
            . 'Please edit the existing data instead of entering it again.';
    }

    private function authorizeDelete($cert)
    {
        if (!HsrmRole::isAdmin()) {
            abort(403, 'Only admin can delete a certificate.');
        }
    }

    private function authorizeReject()
    {
        // Hanya admin & superadmin yang boleh menolak update.
        if (!(HsrmRole::isAdmin() || HsrmRole::isSuperadmin())) {
            abort(403, 'Only admin or superadmin can reject an update.');
        }
    }

    private function authorizeApprove($cert)
    {
        HsrmRole::abortUnlessCanWrite('You are not authorized to approve this certificate.');
        if (HsrmRole::isAdmin()) {
            return;
        }
        $user = auth()->user();
        if (!$user->canApproveInArea($cert->area_id)) {
            abort(403, 'You are not authorized to approve this certificate.');
        }
    }
}