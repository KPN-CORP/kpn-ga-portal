<div style="font-family:Arial,sans-serif;font-size:14px;color:#1f2937;max-width:560px">
    <p>Halo {{ $name }},</p>
    <p>Memo rutin berikut perlu dibuat sekarang:</p>
    <table cellpadding="6" style="border-collapse:collapse;font-size:14px">
        @foreach($reminders as $r)
        <tr>
            <td><strong>{{ $r->template->name }}</strong><br><span style="color:#6b7280;font-size:12px">{{ $r->periodLabel() }}</span></td>
            <td><a href="{{ $url }}/memos/create?template={{ $r->template_id }}" style="color:#2563eb">Buat memo</a></td>
        </tr>
        @endforeach
    </table>
    <p style="margin:20px 0"><a href="{{ $url }}/memo-reminders" style="background:#2563eb;color:#fff;padding:10px 16px;border-radius:6px;text-decoration:none">Lihat pengingat</a></p>
    <p style="color:#6b7280;font-size:12px">Anda menerima email ini sesuai pengingat yang Anda pasang sendiri. Kalau sudah dikerjakan, tandai selesai di halaman Pengingat.<br>Email otomatis dari GA Portal. Mohon tidak membalas.<br>&copy; {{ date('Y') }} GA Portal</p>
</div>
