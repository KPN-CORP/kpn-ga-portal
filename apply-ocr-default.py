#!/usr/bin/env python3
"""
Arahkan DRIVER ke halaman OCR lebih dulu (Log Perjalanan + BBM/Charger).
Kode & halaman lama TIDAK dihapus dan tetap bisa dipakai.

Saklar di .env:
    OCR_DRIVER_DEFAULT=true    # (default) tombol/menu mengarah ke halaman OCR
    OCR_DRIVER_DEFAULT=false   # kembali ke halaman lama, tanpa ubah kode

Jalankan dari ROOT repo Laravel:
    python3 apply-ocr-default.py --dry-run
    python3 apply-ocr-default.py
Lalu:  php artisan config:clear && php artisan view:clear
Aman dijalankan berulang kali (idempotent).
"""
import os, re, sys

DRY = '--dry-run' in sys.argv
if not os.path.isdir('resources/views') or not os.path.exists('config/ocr.php'):
    sys.exit('Jalankan dari root repo (harus ada resources/views dan config/ocr.php). Sekarang: ' + os.getcwd())

changed, notes = [], []

def read(p):
    with open(p, encoding='utf-8') as f:
        return f.read()

def write(p, s, why):
    changed.append((p, why))
    if not DRY:
        with open(p, 'w', encoding='utf-8') as f:
            f.write(s)

FLAG = "config('ocr.driver_default', true)"

# 1) config/ocr.php: tambah saklar
p = 'config/ocr.php'
s = read(p)
if 'driver_default' not in s:
    add = ("\n    // true = driver diarahkan ke halaman OCR (Log Perjalanan & BBM). false = halaman lama.\n"
           "    // Halaman lama tetap ada dan bisa diakses lewat URL-nya.\n"
           "    'driver_default' => (bool) env('OCR_DRIVER_DEFAULT', true),\n")
    i = s.rstrip().rfind('];')
    if i == -1:
        notes.append(p + ': tidak ketemu penutup ]; -> saklar TIDAK ditambahkan')
    else:
        write(p, s[:i].rstrip('\n') + ',\n' + add + s[i:] if not s[:i].rstrip().endswith(',') else s[:i].rstrip('\n') + '\n' + add + s[i:], 'tambah saklar driver_default')

# 2) tautan Log Perjalanan
trip = re.compile(r"route\('drms\.driver\.trip\.log\.create',\s*([^)]+?)\)")
def trip_sub(m):
    return ("route(" + FLAG + " ? 'drms.ocr_trip_log.create' : 'drms.driver.trip.log.create', "
            + m.group(1) + ")")
for p in ['resources/views/drms/drivers/dashboard.blade.php',
          'resources/views/drms/drivers/show.blade.php']:
    if not os.path.exists(p):
        notes.append(p + ': tidak ditemukan'); continue
    s = read(p)
    # lewati baris yang sudah memakai saklar
    out, n = [], 0
    for line in s.split('\n'):
        if 'ocr.driver_default' not in line and trip.search(line):
            line, k = trip.subn(trip_sub, line); n += k
        out.append(line)
    if n:
        write(p, '\n'.join(out), f'{n} tautan Log Perjalanan -> OCR (pakai saklar)')

# 3) tautan BBM / Charger
fuel = re.compile(r"route\('drms\.fuel-logs\.create'\)")
fuel_new = "route(" + FLAG + " ? 'drms.ocr_fuel_logs.create' : 'drms.fuel-logs.create')"
for p in ['resources/views/drms/drivers/dashboard.blade.php',
          'resources/views/drms/fuel_logs/index.blade.php',
          'resources/views/layouts/app_car_drive_sidebar.blade.php']:
    if not os.path.exists(p):
        notes.append(p + ': tidak ditemukan'); continue
    s = read(p)
    out, n = [], 0
    for line in s.split('\n'):
        if 'ocr.driver_default' not in line and fuel.search(line):
            line, k = fuel.subn(fuel_new, line); n += k
        out.append(line)
    s2 = '\n'.join(out)
    # menu sidebar: tetap "aktif" saat berada di halaman OCR
    s2b = s2.replace("routeIs('drms.fuel-logs.create')",
                     "routeIs('drms.fuel-logs.create', 'drms.ocr_fuel_logs.create')") \
        if "drms.ocr_fuel_logs.create')" not in s2 or "routeIs('drms.fuel-logs.create')" in s2 else s2
    if n or s2b != s:
        write(p, s2b, f'{n} tautan BBM -> OCR (pakai saklar)')

print(('[DRY-RUN] ' if DRY else '') + f'{len(changed)} perubahan:')
for p, why in changed:
    print(f'  - {p}  ({why})')
for n in notes:
    print('  *', n)
if not changed:
    print('Tidak ada yang perlu diubah (sudah diterapkan).')
