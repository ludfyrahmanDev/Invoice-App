<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use ZipArchive;

class SystemUpdateController extends Controller
{
    private function versionFile(): string
    {
        return storage_path('app/version.json');
    }

    private function getLocalSha(): ?string
    {
        if (File::exists($this->versionFile())) {
            $data = json_decode(File::get($this->versionFile()), true);
            if (!empty($data['sha'])) {
                return $data['sha'];
            }
        }

        // Fallback: jika di environment ada folder .git, baca HEAD commit
        $gitHead = base_path('.git/HEAD');
        if (File::exists($gitHead)) {
            $headContent = trim(File::get($gitHead));
            if (strpos($headContent, 'ref: ') === 0) {
                $refPath = base_path('.git/' . substr($headContent, 5));
                if (File::exists($refPath)) {
                    return trim(File::get($refPath));
                }
            } else {
                return $headContent;
            }
        }

        return null;
    }

    private function githubRequest(int $timeout = 8)
    {
        $request = Http::timeout($timeout)->withHeaders([
            'User-Agent' => 'InvoiceApp-Updater',
            'Accept'     => 'application/vnd.github.v3+json',
        ]);

        if ($token = config('updater.token')) {
            $request = $request->withToken($token);
        }

        return $request;
    }

    public function check(Request $request)
    {
        if (!config('updater.enabled')) {
            return response()->json(['has_update' => false, 'enabled' => false]);
        }

        $force = $request->boolean('force');
        if ($force) {
            Cache::forget('github_update_check');
        }

        $remote = Cache::remember('github_update_check', 300, function () {
            try {
                $repo = config('updater.repo');
                $branch = config('updater.branch');
                $response = $this->githubRequest(5)->get("https://api.github.com/repos/{$repo}/commits/{$branch}");

                if (!$response->successful()) {
                    return ['error' => 'Gagal menghubungi GitHub (HTTP ' . $response->status() . ')'];
                }

                $json = $response->json();
                return [
                    'sha'     => $json['sha'] ?? null,
                    'message' => $json['commit']['message'] ?? '-',
                    'date'    => $json['commit']['committer']['date'] ?? null,
                ];
            } catch (\Throwable $th) {
                return ['error' => 'Tidak ada koneksi internet / timeout'];
            }
        });

        if (!empty($remote['error']) || empty($remote['sha'])) {
            return response()->json([
                'has_update'  => false,
                'offline'     => true,
                'error'       => $remote['error'] ?? 'Gagal mengecek update',
                'current_sha' => $this->getLocalSha(),
            ]);
        }

        $localSha = $this->getLocalSha();
        $hasUpdate = $localSha !== $remote['sha'];

        return response()->json([
            'has_update'     => $hasUpdate,
            'offline'        => false,
            'current_sha'    => $localSha,
            'remote_sha'     => $remote['sha'],
            'commit_message' => $remote['message'],
            'commit_date'    => $remote['date'] ? date('d M Y H:i', strtotime($remote['date'])) : '-',
        ]);
    }

    public function run(Request $request)
    {
        if (!config('updater.enabled')) {
            return response()->json(['status' => 'failed', 'message' => 'Fitur auto-update dinonaktifkan.'], 403);
        }

        if (!class_exists(ZipArchive::class)) {
            return response()->json(['status' => 'failed', 'message' => 'Ekstensi PHP ZipArchive tidak aktif di server ini.'], 500);
        }

        $zipPath = storage_path('app/update-temp.zip');
        $extractPath = storage_path('app/update-extract');

        try {
            // Backup database terlebih dahulu sebelum proses update
            $backupFile = $this->backupDatabase();

            $repo = config('updater.repo');
            $branch = config('updater.branch');

            // Ambil info commit terbaru untuk disimpan di version.json setelah sukses
            $commitRes = $this->githubRequest(10)->get("https://api.github.com/repos/{$repo}/commits/{$branch}");
            if (!$commitRes->successful()) {
                return response()->json(['status' => 'failed', 'message' => 'Gagal mengambil info commit GitHub (HTTP ' . $commitRes->status() . ').'], 500);
            }
            $commitJson = $commitRes->json();
            $remoteSha = $commitJson['sha'] ?? null;
            $remoteMessage = $commitJson['commit']['message'] ?? '';

            // Download zipball dari GitHub
            $zipRes = $this->githubRequest(120)->get("https://api.github.com/repos/{$repo}/zipball/{$branch}");
            if (!$zipRes->successful()) {
                return response()->json(['status' => 'failed', 'message' => 'Gagal mengunduh file update dari GitHub (HTTP ' . $zipRes->status() . ').'], 500);
            }

            File::put($zipPath, $zipRes->body());

            if (File::exists($extractPath)) {
                File::deleteDirectory($extractPath);
            }
            File::makeDirectory($extractPath, 0755, true);

            $zip = new ZipArchive();
            if ($zip->open($zipPath) !== true) {
                return response()->json(['status' => 'failed', 'message' => 'Gagal membuka file ZIP update.'], 500);
            }
            $zip->extractTo($extractPath);
            $zip->close();

            // GitHub zipball mengekstrak ke 1 folder root (misal: user-repo-sha/)
            $extractedDirs = File::directories($extractPath);
            if (empty($extractedDirs)) {
                return response()->json(['status' => 'failed', 'message' => 'Struktur folder update tidak valid.'], 500);
            }
            $sourceRoot = $extractedDirs[0];

            $this->copyUpdatedFiles($sourceRoot, base_path());

            // Jalankan migrasi & bersihkan cache aplikasi
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('optimize:clear');

            // Simpan versi terbaru
            File::put($this->versionFile(), json_encode([
                'sha'        => $remoteSha,
                'message'    => $remoteMessage,
                'updated_at' => date('Y-m-d H:i:s'),
            ], JSON_PRETTY_PRINT));

            Cache::forget('github_update_check');

            return response()->json([
                'status'  => 'success',
                'message' => 'Aplikasi berhasil diperbarui ke versi terbaru! Backup DB tersimpan di: ' . basename($backupFile),
                'sha'     => $remoteSha,
                'backup'  => $backupFile,
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status'  => 'failed',
                'message' => 'Gagal memperbarui aplikasi: ' . $th->getMessage(),
            ], 500);
        } finally {
            if (File::exists($zipPath)) {
                File::delete($zipPath);
            }
            if (File::exists($extractPath)) {
                File::deleteDirectory($extractPath);
            }
        }
    }

    private function backupDatabase(): string
    {
        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

        $fileName = 'backup-pre-update-' . date('Y-m-d-His') . '.sql';
        $filePath = $backupDir . DIRECTORY_SEPARATOR . $fileName;

        $pdo = DB::connection()->getPdo();
        $handle = fopen($filePath, 'w');
        if ($handle === false) {
            throw new \RuntimeException('Tidak dapat membuat file backup database.');
        }

        try {
            fwrite($handle, "-- Pre-Update Database Backup\n");
            fwrite($handle, "-- Generated: " . date('Y-m-d H:i:s') . "\n\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $createStmt = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_ASSOC);
                $createSql = $createStmt['Create Table'] ?? '';
                fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
                fwrite($handle, $createSql . ";\n\n");

                $rows = $pdo->query("SELECT * FROM `{$table}`", \PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $columns = array_map(fn($col) => "`{$col}`", array_keys($row));
                    $values = array_map(function ($val) use ($pdo) {
                        return $val === null ? 'NULL' : $pdo->quote((string) $val);
                    }, array_values($row));

                    fwrite(
                        $handle,
                        "INSERT INTO `{$table}` (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ");\n"
                    );
                }
                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }

        return $filePath;
    }

    private function copyUpdatedFiles(string $source, string $destination): void
    {
        $excludedTopLevel = ['.env', '.git', 'storage', 'vendor', 'node_modules', '.htaccess'];

        foreach (File::allFiles($source, true) as $file) {
            $relativePath = ltrim(str_replace($source, '', $file->getPathname()), DIRECTORY_SEPARATOR);
            $normalizedPath = str_replace('\\', '/', $relativePath);
            $topSegment = explode('/', $normalizedPath)[0];

            if (in_array($topSegment, $excludedTopLevel, true)) {
                continue;
            }

            $targetPath = $destination . DIRECTORY_SEPARATOR . $relativePath;
            File::ensureDirectoryExists(dirname($targetPath));
            File::copy($file->getPathname(), $targetPath);
        }
    }
}
