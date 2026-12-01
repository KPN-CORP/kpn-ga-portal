<?php

namespace App\Http\Controllers\Founddesk;

use App\Http\Controllers\Controller;
use App\Models\Founddesk\FounddeskDisposition;
use App\Models\Founddesk\FounddeskItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FounddeskDispositionController extends Controller
{
    /**
     * Form penyerahan (2 langkah di sisi browser: data lalu konfirmasi).
     */
    public function create(Request $request)
    {
        $item = $request->filled('item_id') ? FounddeskItem::findOrFail($request->item_id) : null;

        $items = FounddeskItem::where('status', 'tersedia')
            ->where('current_stock', '>', 0)
            ->orderBy('name')
            ->get();

        return view('founddesk.disposition.founddesk_disposition_create', compact('items', 'item'));
    }

    /**
     * Simpan penyerahan. Foto kartu identitas dan foto serah terima wajib.
     */
    public function store(Request $request)
    {
        $request->validate([
            'item_id'           => 'required|exists:founddesk_items,id',
            'quantity'          => 'required|integer|min:1',
            'disposition_date'  => 'required|date',
            'recipient_name'    => 'required|string|max:100',
            'recipient_id'      => 'required|string|min:4|max:100',
            'recipient_contact' => 'nullable|string|max:50',
            'notes'             => 'nullable|string',
            'id_card_photo'     => 'required|image|max:5120',
            'handover_photo'    => 'required|image|max:5120',
        ], [
            'recipient_name.required' => 'Nama penerima wajib diisi',
            'recipient_id.required'   => 'No. identitas karyawan wajib diisi',
            'recipient_id.min'        => 'No. identitas minimal 4 karakter',
            'id_card_photo.required'  => 'Foto kartu identitas wajib diunggah',
            'handover_photo.required' => 'Foto serah terima wajib diunggah',
            'id_card_photo.max'       => 'Ukuran foto maksimal 5 MB',
            'handover_photo.max'      => 'Ukuran foto maksimal 5 MB',
        ]);

        DB::beginTransaction();

        try {
            $item = FounddeskItem::lockForUpdate()->findOrFail($request->item_id);

            if ($item->status !== 'tersedia') {
                DB::rollBack();
                return back()->withInput()->withErrors(['item_id' => 'Barang ini sudah tidak berstatus tersedia.']);
            }
            if ($item->current_stock < $request->quantity) {
                DB::rollBack();
                return back()->withInput()->withErrors(['quantity' => 'Stok tidak mencukupi. Stok tersedia: ' . $item->current_stock]);
            }

            $data = $request->except(['id_card_photo', 'handover_photo', '_token']);
            $data['disposition_no'] = FounddeskDisposition::generateDispositionNo();
            $data['created_by'] = Auth::id();
            $data['status'] = 'diserahkan';

            $f = $request->file('id_card_photo');
            $data['id_card_photo'] = $f->storeAs('founddesk/dispositions/idcard', time() . '_id_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $f->getClientOriginalName()), 'private');

            $f = $request->file('handover_photo');
            $data['handover_photo'] = $f->storeAs('founddesk/dispositions/handover', time() . '_handover_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $f->getClientOriginalName()), 'private');

            FounddeskDisposition::create($data);

            $item->current_stock -= (int) $request->quantity;
            if ($item->current_stock == 0) {
                $item->status = 'diserahkan';
            }
            $item->save();

            DB::commit();

            return redirect()->route('founddesk.index')->with('success', 'Penyerahan dicatat.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->withErrors(['error' => 'Terjadi kesalahan: ' . $e->getMessage()]);
        }
    }

    /**
     * Detail penyerahan.
     */
    public function show($id)
    {
        $disposition = FounddeskDisposition::with(['item.location', 'creator', 'canceller'])->findOrFail($id);

        return view('founddesk.disposition.founddesk_disposition_show', compact('disposition'));
    }

    /**
     * Foto kartu identitas / serah terima.
     */
    public function showPhoto($id, $type)
    {
        $disposition = FounddeskDisposition::findOrFail($id);
        $field = $type === 'idcard' ? 'id_card_photo' : 'handover_photo';

        if (!$disposition->$field || !Storage::disk('private')->exists($disposition->$field)) {
            abort(404);
        }

        return response()->file(Storage::disk('private')->path($disposition->$field));
    }

    /**
     * Batalkan penyerahan: alasan wajib, stok dikembalikan, tercatat di riwayat.
     */
    public function cancel(Request $request, $id)
    {
        $request->validate([
            'cancel_reason' => 'required|string|min:5|max:500',
        ], [
            'cancel_reason.required' => 'Alasan pembatalan wajib diisi',
            'cancel_reason.min'      => 'Tulis alasan minimal 5 karakter',
        ]);

        DB::beginTransaction();

        try {
            $disposition = FounddeskDisposition::lockForUpdate()->findOrFail($id);

            // Cegah pembatalan ganda (stok bisa terkembalikan dua kali).
            if ($disposition->status !== 'diserahkan') {
                DB::rollBack();
                return redirect()->route('founddesk.index')->with('error', 'Penyerahan ini sudah dibatalkan atau tidak dapat dibatalkan.');
            }

            $item = FounddeskItem::lockForUpdate()->findOrFail($disposition->item_id);
            $item->current_stock += $disposition->quantity;
            if ($item->status === 'diserahkan' && $item->current_stock > 0) {
                $item->status = 'tersedia';
            }
            $item->save();

            $disposition->update([
                'status'        => 'dibatalkan',
                'cancel_reason' => trim($request->cancel_reason),
                'cancelled_by'  => Auth::id(),
                'cancelled_at'  => now(),
            ]);

            DB::commit();

            return redirect()->route('founddesk.index')->with('success', 'Penyerahan dibatalkan, barang kembali tersedia.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Terjadi kesalahan: ' . $e->getMessage()]);
        }
    }
}
