@extends('layouts.app_car_sidebar')
@section('title', 'Edit Driver')

@section('content')
<div class="container mx-auto max-w-lg">
    <h1 class="text-2xl font-bold mb-4">Edit Driver</h1>

    @if($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('drms.drivers.update', $driver) }}" method="POST" class="bg-white p-6 rounded shadow">
        @csrf
        @method('PUT')

        <div class="mb-4">
            <label for="account_input" class="block text-sm font-medium text-gray-700 mb-1">Nama Driver</label>
            @php
                $linked = $driver->username ? $accounts->firstWhere('username', $driver->username) : null;
            @endphp
            @include('drms.partials.driver-account-picker', [
                'accounts'    => $accounts,
                'selectedId'  => $linked->id ?? null,
                'currentName' => $driver->name,
                'keepCurrent' => true,
            ])
        </div>

        <div class="mb-4">
            <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Nomor Telepon</label>
            <input type="text" name="phone" id="phone" value="{{ old('phone', $driver->phone) }}"
                   class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <div class="mb-4">
            <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select name="status" id="status" required
                    class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="available" {{ old('status', $driver->status) == 'available' ? 'selected' : '' }}>Available</option>
                <option value="on_trip" {{ old('status', $driver->status) == 'on_trip' ? 'selected' : '' }}>On Trip</option>
                <option value="off_duty" {{ old('status', $driver->status) == 'off_duty' ? 'selected' : '' }}>Off Duty</option>
            </select>
        </div>

        <div class="flex justify-end space-x-2">
            <a href="{{ route('drms.drivers.index') }}" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</a>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Update</button>
        </div>
    </form>
</div>
@endsection