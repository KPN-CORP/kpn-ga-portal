<?php

namespace App\Http\Controllers\Memos;

use App\Http\Controllers\Controller;
use App\Models\Memos\MemoSignaturePreset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengaturan tanda tangan milik user sendiri. Setiap user boleh membuat set tanda tangan
 * baru (mis. Dibuat / Diketahui / Disetujui) lalu memilihnya saat membuat memo.
 * Hanya pemilik yang bisa melihat/mengubah presetnya.
 */
class MemoSignaturePresetController extends Controller
{
    public function index()
    {
        $presets = MemoSignaturePreset::where('user_id', auth()->id())
            ->orderByDesc('is_default')->orderBy('name')->get();

        return view('Memos.Settings.signatures', [
            'presets' => $presets,
            'max' => MemoSignaturePreset::MAX_PER_USER,
            'maxSigners' => MemoSignaturePreset::MAX_SIGNERS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if (MemoSignaturePreset::where('user_id', auth()->id())->count() >= MemoSignaturePreset::MAX_PER_USER) {
            return back()->withInput()->with('error', 'Maksimal ' . MemoSignaturePreset::MAX_PER_USER . ' set tanda tangan. Hapus yang lama dulu.');
        }

        DB::transaction(function () use ($data) {
            if ($data['is_default']) {
                MemoSignaturePreset::where('user_id', auth()->id())->update(['is_default' => false]);
            }
            MemoSignaturePreset::create($data + ['user_id' => auth()->id()]);
        });

        return redirect()->route('memo-settings.signatures')->with('success', 'Set tanda tangan dibuat');
    }

    public function update(Request $request, MemoSignaturePreset $preset)
    {
        $this->authorizeOwner($preset);
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $preset) {
            if ($data['is_default']) {
                MemoSignaturePreset::where('user_id', auth()->id())->where('id', '!=', $preset->id)->update(['is_default' => false]);
            }
            $preset->update($data);
        });

        return redirect()->route('memo-settings.signatures')->with('success', 'Set tanda tangan diperbarui');
    }

    public function destroy(MemoSignaturePreset $preset)
    {
        $this->authorizeOwner($preset);
        $preset->delete();

        return redirect()->route('memo-settings.signatures')->with('success', 'Set tanda tangan dihapus');
    }

    private function authorizeOwner(MemoSignaturePreset $preset): void
    {
        abort_unless($preset->user_id === auth()->id(), 403, 'Set tanda tangan ini bukan milik Anda');
    }

    private function validated(Request $request): array
    {
        $request->validate([
            'name' => 'required|string|max:120',
            'signers' => 'required|array|min:1|max:' . MemoSignaturePreset::MAX_SIGNERS,
            'signers.*.label' => 'nullable|string|max:60',
            'signers.*.nama' => 'nullable|string|max:150',
            'signers.*.jabatan' => 'nullable|string|max:150',
        ]);

        $signers = MemoSignaturePreset::sanitizeSigners($request->input('signers'));
        if (!$signers) {
            throw ValidationException::withMessages([
                'signers' => 'Isi minimal satu nama atau jabatan penandatangan.',
            ]);
        }

        return [
            'name' => $request->name,
            'signers' => $signers,
            'is_default' => $request->boolean('is_default'),
        ];
    }
}
