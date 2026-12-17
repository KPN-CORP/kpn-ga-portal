<?php

namespace App\Http\Controllers\Compress;

use App\Http\Controllers\Controller;
use App\Models\GaFile;
use App\Services\FileCacheService;
use App\Services\FileDiscoveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Storage & Backup: total storage Cloud/Local, status backup tiap file, lihat file,
 * dan hapus salinan Cloud yang SUDAH aman di server Local.
 */
class StorageBackupController extends Controller
{
    private const FOTO = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    private const HAPUS_PER_PANGGILAN = 100;

    public function __construct(private FileCacheService $files, private FileDiscoveryService $discovery)
    {
    }

    public function index(Request $request)
    {
        if ($request->boolean('segarkan')) {
            Cache::forget($this->scanKey());

            return redirect()->route('kompres.storage');
        }

        $filter = [
            'folder' => (string) $request->query('folder', ''),
            'status' => (string) $request->query('status', ''),
            'tipe'   => (string) $request->query('tipe', ''),
            'cari'   => trim((string) $request->query('cari', '')),
        ];

        $scan = Cache::remember($this->scanKey(), 600, fn () => $this->scanStorage());
        $folders = $this->folderSummary($scan['folders']);

        $rows = $this->query($filter)->orderByDesc('id')->paginate(50)->withQueryString();
        $rows->getCollection()->each(function (GaFile $f) {
            // Dicek ke disk supaya thumbnail tidak memicu pengambilan file dari Local
            $f->ada_di_server = $f->cloud_exists && Storage::disk($f->disk)->exists($f->path);
            $f->foto = in_array(strtolower(pathinfo($f->path, PATHINFO_EXTENSION)), self::FOTO, true);
            $f->bisa_dihapus = $f->cloud_exists && $f->isLocalFresh() && GaFile::isCloudDeleteAllowed($f->appPath());
        });

        $heartbeat = Cache::get('gafiles.agent.heartbeat');

        return view('kompres.storage', [
            'folders'   => $folders,
            'total'     => [
                'cloud_n'    => $folders->sum('cloud_n'),
                'cloud_size' => $folders->sum('cloud_size'),
                'baru_n'     => $folders->sum('baru_n'),
                'local_n'    => $folders->sum('local_n'),
                'local_size' => $folders->sum('local_size'),
                'belum_n'    => $folders->sum('belum_n'),
                'siap_n'     => $folders->sum('siap_n'),
                'siap_size'  => $folders->sum('siap_size'),
            ],
            'disk'      => ['total' => @disk_total_space(storage_path('app')) ?: 0, 'bebas' => @disk_free_space(storage_path('app')) ?: 0],
            'scanAt'    => Carbon::parse($scan['at']),
            'agentAt'   => ! empty($heartbeat['at']) ? Carbon::parse($heartbeat['at']) : null,
            'dijeda'    => (bool) config('gafiles.cleanup_paused'),
            'rows'      => $rows,
            'filter'    => $filter,
        ]);
    }

    /**
     * Buka file. Bila hanya ada di Local, FileCacheService memintanya ke agent dan menampilkan halaman tunggu.
     */
    public function lihat(Request $request, int $id)
    {
        $f = GaFile::findOrFail($id);
        $ext = strtolower(pathinfo($f->path, PATHINFO_EXTENSION));
        $inline = $ext === 'pdf' || in_array($ext, self::FOTO, true);

        $headers = ['X-Content-Type-Options' => 'nosniff'];
        if (! $inline) {
            $headers['Content-Type'] = 'application/octet-stream';
            $headers['Content-Disposition'] = 'attachment';
        }

        return $this->files->respond($request, $f->disk, $f->path, $headers);
    }

    /**
     * Hapus salinan Cloud: daftar id terpilih, atau semua yang siap dihapus (bertahap memakai after_id).
     * Syarat keamanan diperiksa ulang per file di FileCacheService::deleteFromCloud().
     */
    public function hapus(Request $request)
    {
        $data = $request->validate([
            'ids'      => 'required_without:semua|array|min:1|max:' . self::HAPUS_PER_PANGGILAN,
            'ids.*'    => 'integer',
            'semua'    => 'sometimes|boolean',
            'after_id' => 'sometimes|integer|min:0',
        ]);

        $semua = $request->boolean('semua');
        $rows = $semua
            ? GaFile::deletableFromCloud()->where('id', '>', (int) ($data['after_id'] ?? 0))
                ->orderBy('id')->limit(self::HAPUS_PER_PANGGILAN)->get()
            : GaFile::whereIn('id', $data['ids'])->get();

        $results = [];
        foreach ($rows as $f) {
            try {
                [$ok, $msg] = $this->hapusSatu($f);
            } catch (\Throwable $e) {
                Log::error('Hapus Cloud gagal: ' . $f->appPath() . ' - ' . $e->getMessage());
                [$ok, $msg] = [false, 'Terjadi kesalahan, lihat log server'];
            }
            $results[] = ['id' => $f->id, 'name' => basename($f->path), 'ok' => $ok, 'message' => $msg, 'size' => $ok ? (int) $f->size : 0];
        }

        if (array_filter($results, fn ($r) => $r['ok'])) {
            Cache::forget($this->scanKey());
        }

        return response()->json([
            'results'  => $results,
            'after_id' => $rows->max('id'),
            'selesai'  => ! $semua || $rows->count() < self::HAPUS_PER_PANGGILAN,
        ]);
    }

    private function hapusSatu(GaFile $f): array
    {
        if (! GaFile::isCloudDeleteAllowed($f->appPath())) {
            return [false, 'Modul ini belum mendukung pengambilan otomatis dari Local - tidak dihapus'];
        }
        // Jangan mengubah catatan bila file memang tidak ada di server yang menjalankan halaman ini
        if (! Storage::disk($f->disk)->exists($f->path)) {
            return [false, 'File tidak ada di server ini - tidak ada yang dihapus'];
        }

        return $this->files->deleteFromCloud($f);
    }

    private function query(array $filter)
    {
        $q = GaFile::query();

        if ($filter['folder'] !== '') {
            $q->underAppPath(rtrim($filter['folder'], '/') . '/');
        }
        if ($filter['cari'] !== '') {
            $q->where('path', 'like', '%' . addcslashes($filter['cari'], '%_\\') . '%');
        }

        $foto = '\\.(' . implode('|', self::FOTO) . ')$';
        match ($filter['tipe']) {
            'foto'    => $q->where('path', 'regexp', $foto),
            'pdf'     => $q->where('path', 'like', '%.pdf'),
            'lainnya' => $q->where('path', 'not regexp', $foto)->where('path', 'not like', '%.pdf'),
            default   => null,
        };

        match ($filter['status']) {
            'sudah'  => $q->backedUp(),
            'belum'  => $q->where('cloud_exists', 1)->where('local_exists', 0),
            'siap'   => $q->deletableFromCloud(),
            'lokal'  => $q->backedUp()->where('cloud_exists', 0),
            'hilang' => $q->where('cloud_exists', 0)->where('local_exists', 0),
            default  => null,
        };

        return $q;
    }

    /** Gabungkan isi storage yang sebenarnya dengan catatan backup di ga_files, per folder. */
    private function folderSummary(array $scan)
    {
        $siap = GaFile::deletableFromCloud()->toBase()
            ->selectRaw("if(disk = 'public', 'public', 'private') root, substring_index(path, '/', 1) folder, count(*) n, sum(size) ukuran")
            ->groupBy('root', 'folder')->get()->keyBy(fn ($r) => $r->root . '/' . $r->folder);

        $db = GaFile::toBase()
            ->selectRaw("if(disk = 'public', 'public', 'private') root, substring_index(path, '/', 1) folder")
            ->selectRaw('sum(local_exists) local_n, sum(if(local_exists, size, 0)) local_size')
            ->selectRaw('sum(cloud_exists = 1 and local_exists = 0) belum_n')
            ->groupBy('root', 'folder')->get()->keyBy(fn ($r) => $r->root . '/' . $r->folder);

        return collect(array_keys($scan))->merge($db->keys())->unique()->map(fn ($key) => [
            'folder'     => $key,
            'cloud_n'    => $scan[$key]['n'] ?? 0,
            'cloud_size' => $scan[$key]['size'] ?? 0,
            'baru_n'     => $scan[$key]['baru'] ?? 0,
            'local_n'    => (int) ($db[$key]->local_n ?? 0),
            'local_size' => (int) ($db[$key]->local_size ?? 0),
            'belum_n'    => (int) ($db[$key]->belum_n ?? 0),
            'siap_n'     => (int) ($siap[$key]->n ?? 0),
            'siap_size'  => (int) ($siap[$key]->ukuran ?? 0),
            'didukung'   => GaFile::isCloudDeleteAllowed($key . '/'),
        ])->sortByDesc(fn ($f) => $f['cloud_size'] + $f['local_size'])->values();
    }

    /** Cache aplikasi bisa dipakai bersama beberapa server, sedangkan isi disk berbeda tiap server. */
    private function scanKey(): string
    {
        return 'gafiles.storage.scan.' . gethostname();
    }

    /** Ukuran nyata storage/app per folder, termasuk file yang belum terdaftar untuk backup ("baru"). */
    private function scanStorage(): array
    {
        $folders = [];
        $hash = ['public' => [], 'private' => []]; // sha1(path) => folder
        foreach (['public', 'private'] as $root) {
            $base = storage_path('app/' . $root);
            if (! is_dir($base)) {
                continue;
            }

            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY,
                \RecursiveIteratorIterator::CATCH_GET_CHILD // folder tanpa izin baca dilewati
            );

            foreach ($it as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                $path = str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1));
                $key = $root . '/' . (str_contains($path, '/') ? strstr($path, '/', true) : '');

                $folders[$key] ??= ['n' => 0, 'size' => 0, 'baru' => 0];
                $folders[$key]['n']++;
                $folders[$key]['size'] += (int) @filesize($file->getPathname());
                if (! $this->discovery->isExcluded($path)) {
                    $hash[$root][sha1($path)] = $key;
                }
            }
        }

        foreach ($hash as $root => $milik) {
            foreach (array_chunk(array_keys($milik), 1000) as $potongan) {
                $terdaftar = GaFile::whereIn('disk', $root === 'public' ? ['public'] : ['local', 'private'])
                    ->whereIn('path_hash', $potongan)->pluck('path_hash')->flip();
                foreach ($potongan as $h) {
                    if (! isset($terdaftar[$h])) {
                        $folders[$milik[$h]]['baru']++;
                    }
                }
            }
        }

        return ['at' => now()->toIso8601String(), 'folders' => $folders];
    }
}
