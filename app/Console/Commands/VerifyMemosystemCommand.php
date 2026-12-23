<?php

namespace App\Console\Commands;

use App\Enums\MemoStatus;
use App\Models\Memo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class VerifyMemoSystemCommand extends Command
{
    protected $signature = 'memo:health';

    protected $description = 'Memeriksa koneksi TiDB Cloud, tabel database, storage PDF, dan integritas arsip';

    public function handle(): int
    {
        $allHealthy = true;

        $this->info('=== Memo Archive System Health Check ===');

        // 1. Cek Koneksi Database (tanpa mencetak kredensial)
        try {
            $versionRow = DB::selectOne('SELECT VERSION() as version');
            $driver = DB::connection()->getDriverName();
            $this->line("[OK] Koneksi database aktif (driver: {$driver}, versi: " . ($versionRow->version ?? 'unknown') . ')');
        } catch (\Throwable $e) {
            $this->error('[FAIL] Koneksi database gagal: ' . $e->getMessage());
            return self::FAILURE;
        }

        // 2. Cek Kelengkapan Tabel Utama
        $requiredTables = ['users', 'memos', 'memo_extractions', 'activity_logs', 'settings'];
        foreach ($requiredTables as $table) {
            if (Schema::hasTable($table)) {
                $this->line("[OK] Tabel '{$table}' tersedia.");
            } else {
                $this->error("[FAIL] Tabel '{$table}' belum tersedia. Jalankan php artisan migrate.");
                $allHealthy = false;
            }
        }

        // 3. Cek Disk Penyimpanan PDF
        $diskName = config('memo.storage_disk', 'local');
        try {
            $disk = Storage::disk($diskName);
            $probePath = trim((string) config('memo.storage_directory', 'memos'), '/') . '/.healthcheck_' . uniqid();
            $disk->put($probePath, 'ok');
            $disk->delete($probePath);
            $this->line("[OK] Disk penyimpanan '{$diskName}' dapat ditulis dan dibaca.");
        } catch (\Throwable $e) {
            $this->error("[FAIL] Disk penyimpanan '{$diskName}' bermasalah: " . $e->getMessage());
            $allHealthy = false;
        }

        // 4. Audit Integritas File PDF & Ringkasan Status
        if (Schema::hasTable('memos')) {
            $missingFiles = 0;
            Memo::query()
                ->whereNotNull('file_path')
                ->select(['id', 'file_path'])
                ->chunkById(200, function ($memos) use ($diskName, &$missingFiles) {
                    foreach ($memos as $memo) {
                        if (! Storage::disk($diskName)->exists($memo->file_path)) {
                            $missingFiles++;
                        }
                    }
                });

            if ($missingFiles === 0) {
                $this->line('[OK] Seluruh referensi file PDF pada tabel memos ditemukan di storage.');
            } else {
                $this->warn("[WARN] Ditemukan {$missingFiles} record memo dengan file PDF yang hilang dari storage.");
                $allHealthy = false;
            }

            $rows = [];
            foreach (MemoStatus::cases() as $status) {
                $count = Memo::where('status', $status)->count();
                $rows[] = [$status->value, $status->label(), $count];
            }

            $this->newLine();
            $this->table(['Status', 'Label', 'Jumlah'], $rows);
        }

        return $allHealthy ? self::SUCCESS : self::FAILURE;
    }
}