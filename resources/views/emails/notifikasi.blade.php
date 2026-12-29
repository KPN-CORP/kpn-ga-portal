{{-- Template email notifikasi (MailMessage) berbahasa Indonesia, pengganti template bawaan Laravel. --}}
<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('app.url')">
GA Portal
</x-mail::header>
</x-slot:header>

@if (! empty($greeting))
# {{ $greeting }}
@endif

@foreach ($introLines as $line)
{{ $line }}

@endforeach

@isset($actionText)
<x-mail::button :url="$actionUrl">
{{ $actionText }}
</x-mail::button>
@endisset

@foreach ($outroLines as $line)
{{ $line }}

@endforeach

@isset($actionText)
<x-slot:subcopy>
<x-mail::subcopy>
Jika tombol "{{ $actionText }}" tidak bisa ditekan, salin alamat ini ke browser: <span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

<x-slot:footer>
<x-mail::footer>
Email otomatis dari GA Portal. Mohon tidak membalas.<br>
© {{ date('Y') }} GA Portal
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
