{{-- Template email GA Portal, tampilannya sama dengan cron_email/email_template.php (emailSeragam).
     Properti mso-* hanya dibaca Outlook desktop (ukuran lebih ringkas); Gmail dan HP mengabaikannya.
     $jenis: info | berhasil | tolak | pengingat. $rincian: [[label, nilai], ...], $kotak dan $catatan opsional; nilai boleh HtmlString. --}}
@php
    [$warna, $muda] = [
        'info' => ['#1e3a8a', '#eff4ff'],
        'berhasil' => ['#166534', '#effaf2'],
        'tolak' => ['#991b1b', '#fef2f2'],
        'pengingat' => ['#9a3412', '#fff6ed'],
    ][$jenis ?? 'info'];
    $f = 'font-family:Arial,Helvetica,sans-serif;';
@endphp
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $judul }}</title>
<style>
@media only screen and (max-width:600px){
 .luar{padding:0!important}.kotak{border-radius:0!important;border-left:0!important;border-right:0!important}
 .kepala{padding:20px 16px!important}.badan{padding:20px 16px!important}.jd{font-size:21px!important}.tm{width:100%!important}
}
</style></head>
<body style="margin:0;padding:0;background:#f3f4f6;{{ $f }}">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;"><tr><td align="center" class="luar" style="padding:28px 12px;">
<!--[if mso]><table role="presentation" width="680" align="center" cellpadding="0" cellspacing="0"><tr><td><![endif]-->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="kotak" style="max-width:680px;background:#ffffff;border:1px solid #d1d5db;border-radius:8px;border-collapse:separate;overflow:hidden;">
<tr><td class="kepala" style="{{ $f }}background:{{ $warna }};padding:24px 28px;mso-padding-alt:14px 20px;">
<div style="font-size:13px;mso-ansi-font-size:9pt;color:#ffffff;margin:0 0 6px;">{{ $modul }}</div>
<h1 class="jd" style="margin:0;font-size:24px;mso-ansi-font-size:15pt;line-height:1.25;font-weight:bold;color:#ffffff;">{{ $judul }}</h1>
</td></tr>
<tr><td class="badan" style="{{ $f }}padding:24px 28px;mso-padding-alt:16px 20px;">
<p style="margin:0 0 12px;font-size:15px;mso-ansi-font-size:10pt;line-height:1.5;color:#1f2937;">Halo {{ $nama }},</p>
<p style="margin:0 0 20px;font-size:15px;mso-ansi-font-size:10pt;line-height:1.5;color:#1f2937;">{{ $isi }}</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:0 0 20px;">
@foreach ($rincian as [$label, $nilai])
<tr><td style="{{ $f }}padding:10px 12px 10px 0;mso-padding-alt:5px 12px 5px 0;border-bottom:1px solid #e5e7eb;font-size:14px;mso-ansi-font-size:9.5pt;line-height:1.45;color:#4b5563;width:34%;vertical-align:top;">{{ $label }}</td><td style="{{ $f }}padding:10px 0;mso-padding-alt:5px 0;border-bottom:1px solid #e5e7eb;font-size:14px;mso-ansi-font-size:9.5pt;line-height:1.45;color:#111827;vertical-align:top;">{{ $nilai }}</td></tr>
@endforeach
</table>
@if (! empty($kotak))
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;"><tr><td style="{{ $f }}background:{{ $muda }};padding:14px 16px;mso-padding-alt:8px 12px;border-radius:6px;font-size:14px;mso-ansi-font-size:9.5pt;line-height:1.5;color:#111827;">{{ $kotak }}</td></tr></table>
@endif
<table role="presentation" cellpadding="0" cellspacing="0" class="tm" style="margin:4px 0 8px;"><tr><td align="center" bgcolor="{{ $warna }}" style="border-radius:6px;mso-padding-alt:7px 16px;"><a href="{{ $tombol[1] }}" style="{{ $f }}display:block;padding:13px 26px;font-size:15px;mso-ansi-font-size:10pt;font-weight:bold;color:#ffffff;text-decoration:none;">{{ $tombol[0] }}</a></td></tr></table>
@if (! empty($catatan))
<p style="margin:16px 0 0;font-size:13px;line-height:1.5;color:#4b5563;">{{ $catatan }}</p>
@endif
</td></tr>
<tr><td align="center" style="{{ $f }}background:#f9fafb;border-top:1px solid #e5e7eb;padding:14px 16px;font-size:12px;line-height:1.6;color:#4b5563;">Email otomatis dari GA Portal. Mohon tidak membalas.<br>&copy; {{ date('Y') }} GA Portal</td></tr>
</table>
<!--[if mso]></td></tr></table><![endif]-->
</td></tr></table></body></html>
