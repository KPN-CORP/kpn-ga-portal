{{-- Pemilih user untuk pembagian template. Scope Alpine harus punya: q, results, search(), pick(u), unpick(i), dan daftar user terpilih. --}}
@php($list = ($model ?? 'self') === 'draft' ? 'draft.users' : 'users')
<div class="mt-2" @if(($model ?? '') === 'draft') x-data="{}" @endif>
    <p class="text-xs text-gray-600 mb-1">User tertentu:</p>
    <div class="flex flex-wrap gap-2 mb-2">
        <template x-for="(u, i) in {{ $list }}" :key="u.id">
            <span class="inline-flex items-center gap-1 bg-blue-50 text-blue-700 text-xs px-2 py-1 rounded-full">
                <span x-text="u.name"></span>
                @if(!empty($formPost))<input type="hidden" name="user_ids[]" :value="u.id">@endif
                <button type="button" @click="unpick(i)" class="text-blue-400 hover:text-red-500">✕</button>
            </span>
        </template>
    </div>
    <div class="relative max-w-sm">
        <input type="text" x-model="q" @input="search()" placeholder="Cari nama / email user (min. 2 huruf)" class="w-full border rounded p-1.5 text-sm bg-white">
        <div x-show="results.length" x-cloak class="absolute z-20 mt-1 w-full max-h-48 overflow-y-auto bg-white border rounded-lg shadow-lg">
            <template x-for="u in results" :key="u.id">
                <div @click="pick(u)" class="px-3 py-2 text-sm hover:bg-blue-50 cursor-pointer" x-text="u.name + (u.email ? ' (' + u.email + ')' : '')"></div>
            </template>
        </div>
    </div>
</div>
