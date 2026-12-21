<div style="font-family:Arial,sans-serif;font-size:14px;color:#1f2937;max-width:560px">
    <p>Halo {{ $name }},</p>
    <p>Ini pengingat yang Anda pasang untuk memo berikut:</p>
    <table cellpadding="6" style="border-collapse:collapse;font-size:14px">
        <tr><td style="color:#6b7280">Nomor memo</td><td><strong>{{ $memo->memo_number }}</strong></td></tr>
        <tr><td style="color:#6b7280">Perihal</td><td>{{ $memo->perihal }}</td></tr>
        <tr><td style="color:#6b7280">Dibuat oleh</td><td>{{ $memo->creator?->name ?? '-' }}</td></tr>
        <tr><td style="color:#6b7280">Pengingat</td><td>{{ $reminder->rangeLabel() }}</td></tr>
    </table>
    <p style="margin:20px 0"><a href="{{ $url }}" style="background:#2563eb;color:#fff;padding:10px 16px;border-radius:6px;text-decoration:none">Lihat pengingat</a></p>
    <p style="color:#6b7280;font-size:12px">Email otomatis dari GA Portal. Anda menerimanya karena memasang pengingat untuk memo ini. Untuk berhenti sebelum tanggalnya habis, tandai selesai di halaman Pengingat.</p>
</div>
