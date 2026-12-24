<?php

namespace App\Http\Controllers\HSRM;

use App\Helpers\HsrmRole;
use App\Http\Controllers\Controller;
use App\Models\HSRM\HsrmCertificate;
use App\Models\HSRM\HsrmEquipment;
use App\Models\HSRM\HsrmLog;
use App\Support\HsrmDuplicate;
use Illuminate\Support\Facades\Storage;

/**
 * Halaman "Duplicate Data": hanya user yang diceklis hsrm_data_ganda di Setting Access
 * memilih sendiri data mana yang dihapus. Sistem tidak pernah menghapus otomatis.
 */
class HsrmDuplicateController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!HsrmRole::canManageDuplicates()) {
                abort(403, 'You do not have access to the Duplicate Data page. Ask a superadmin to enable it in Setting Access (HSRM: hsrm_data_ganda).');
            }
            return $next($request);
        });
    }

    public function index()
    {
        $certificateGroups = HsrmDuplicate::certificateGroups();
        $equipmentGroups = HsrmDuplicate::equipmentGroups();

        return view('hsrm.duplicates.index', compact('certificateGroups', 'equipmentGroups'));
    }

    public function destroy(string $type, int $id)
    {
        abort_unless(in_array($type, ['certificate', 'equipment'], true), 404);

        $record = $type === 'certificate' ? HsrmCertificate::findOrFail($id) : HsrmEquipment::findOrFail($id);

        // Hanya boleh menghapus data yang memang masih punya kembaran (data terakhir di grup tidak bisa dihapus dari sini).
        if (!HsrmDuplicate::hasTwin($type, $record)) {
            return back()->with('error', 'This item no longer has a duplicate, so it was not deleted.');
        }

        $fileColumn = $type === 'certificate' ? 'attachment_path' : 'photo_path';
        $path = $record->{$fileColumn};
        $oldData = $record->toArray();
        $record->delete();

        // File hanya dihapus bila tidak dipakai data lain (data kembar bisa menunjuk file yang sama).
        $model = $type === 'certificate' ? HsrmCertificate::class : HsrmEquipment::class;
        if ($path && !$model::where($fileColumn, $path)->exists()) {
            Storage::disk('public')->delete($path);
        }

        HsrmLog::create([
            'user_id' => auth()->id(),
            'action' => 'delete_duplicate',
            'module' => $type,
            'record_id' => $id,
            'old_data' => $oldData,
        ]);

        $label = $type === 'certificate'
            ? 'Certificate ' . ($oldData['employee_name'] ?? '')
            : 'Equipment ' . ($oldData['name'] ?? '');
        $waktu = $record->created_at ? ' (entered ' . $record->created_at->format('d-m-Y H:i') . ')' : '';

        return redirect()->route('hsrm.duplicates.index')->with('success', trim($label) . $waktu . ' was deleted as a duplicate.');
    }
}
