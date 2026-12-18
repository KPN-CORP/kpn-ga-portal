@extends('layouts.app_car_drive_sidebar')
@section('title', 'Edit Pengeluaran')

@section('content')
<div class="mx-auto max-w-lg px-1 sm:px-4 py-2">
    <a href="{{ route('drms.driver.expenses.index') }}" class="text-sm text-blue-600 hover:underline"><i class="fas fa-arrow-left"></i> Pengeluaran</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-1 mb-4">Edit Pengeluaran</h1>

    <p class="text-xs text-gray-500 mb-3"><i class="fas fa-circle-info"></i> Bisa diubah selama belum diajukan reimburse.</p>

    @include('drms.partials.flash')

    <form action="{{ route('drms.driver.expenses.update', $expense->id) }}" method="POST" enctype="multipart/form-data" class="drv-card p-4 space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Kategori</label>
            <div class="grid grid-cols-2 gap-2">
                @foreach(\App\Models\Drms\ExpenseReport::INPUT_CATEGORIES as $key => $c)
                    <label class="flex items-center gap-2 border rounded-xl px-3 py-2 text-sm cursor-pointer has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                        <input type="radio" name="category" value="{{ $key }}" class="accent-blue-600"
                               {{ old('category', $expense->category) === $key ? 'checked' : '' }} required>
                        <i class="fas {{ $c['icon'] }} text-gray-500"></i> {{ $c['label'] }}
                    </label>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="report_date" class="block text-sm font-semibold text-gray-700 mb-1">Tanggal</label>
                <input type="date" min="{{ \App\Services\Drms\ReimbursementService::claimableSince() }}" name="report_date" id="report_date" max="{{ now()->format('Y-m-d') }}"
                       value="{{ old('report_date', $expense->report_date->format('Y-m-d')) }}" class="w-full border rounded-lg px-3 py-2 text-sm" required>
            </div>
            <div>
                <label for="amount" class="block text-sm font-semibold text-gray-700 mb-1">Nominal (Rp)</label>
                <input type="number" min="1" step="1" name="amount" id="amount"
                       value="{{ old('amount', (int) $expense->amount) }}" class="w-full border rounded-lg px-3 py-2 text-sm font-semibold" required>
            </div>
        </div>

        <div>
            <label for="description" class="block text-sm font-semibold text-gray-700 mb-1">Keterangan</label>
            <input type="text" name="description" id="description" maxlength="255" value="{{ old('description', $expense->description) }}"
                   class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="Wajib untuk kategori Lainnya">
        </div>

        <div>
            <label for="request_id" class="block text-sm font-semibold text-gray-700 mb-1">Perjalanan <span class="font-normal text-gray-400">(opsional)</span></label>
            <select name="request_id" id="request_id" class="w-full border rounded-lg px-3 py-2 text-sm">
                <option value="">Tanpa perjalanan</option>
                @foreach($trips as $r)
                    <option value="{{ $r->id }}" {{ (string) old('request_id', $expense->request_id) === (string) $r->id ? 'selected' : '' }}>
                        #{{ $r->request_no }} · {{ \Carbon\Carbon::parse($r->usage_date)->format('d M Y') }} · {{ $r->destination }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Foto struk <span class="font-normal text-gray-400">(opsional)</span></label>
            @if($expense->receipt_file)
                <div class="flex items-center justify-between gap-2 bg-gray-50 border rounded-lg px-3 py-2 mb-2 text-sm">
                    <a href="{{ route('drms.private.image.viewer', $expense->receipt_file) }}" target="_blank" class="text-blue-600 hover:underline"><i class="fas fa-image"></i> Lihat struk saat ini</a>
                    <label class="flex items-center gap-1 text-xs text-rose-600"><input type="checkbox" name="remove_receipt" value="1"> Hapus</label>
                </div>
            @endif
            <input type="file" name="receipt" accept="image/*"
                   class="block w-full text-sm text-gray-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-gray-100 file:text-gray-700">
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('drms.driver.expenses.index') }}" class="drv-btn bg-gray-100 text-gray-700 hover:bg-gray-200">Batal</a>
            <button type="submit" class="drv-btn bg-blue-600 text-white hover:bg-blue-700"><i class="fas fa-floppy-disk"></i> Simpan</button>
        </div>
    </form>
</div>
@endsection
