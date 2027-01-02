<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Backup database dan bukti transfer ke satu berkas zip di storage/app/backups.
 * Jadwal harian: lihat docs/Backup.md.
 */
class BackupRental extends Command
{
    protected $signature = 'rental:backup
                            {--db-only : Hanya database, tanpa bukti transfer}
                            {--keep= : Jumlah backup terbaru yang disimpan (bawaan dari config/backup.php)}';

    protected $description = 'Backup database dan bukti transfer ke satu berkas zip';

    public function handle(BackupService $backup): int
    {
        $connection = config('database.default');
        $db = config("database.connections.{$connection}");

        if (! in_array($db['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            $this->error("Backup hanya mendukung MySQL/MariaDB. Koneksi saat ini memakai '{$db['driver']}'.");

            return self::FAILURE;
        }

        $directory = config('backup.directory');

        if (! is_dir($directory) && ! @mkdir($directory, 0775, true) && ! is_dir($directory)) {
            $this->error("Folder backup tidak dapat dibuat: {$directory}");

            return self::FAILURE;
        }

        $stamp = now()->format('Ymd-His');
        $sqlFile = $directory.DIRECTORY_SEPARATOR."rental-backup-{$stamp}.sql.tmp";
        $zipFile = $directory.DIRECTORY_SEPARATOR."rental-backup-{$stamp}.zip";

        try {
            $this->info("Mengambil dump database '{$db['database']}'...");

            $backup->dumpDatabase(
                [
                    'host' => $db['host'] ?? '127.0.0.1',
                    'port' => $db['port'] ?? 3306,
                    'database' => $db['database'],
                    'username' => $db['username'],
                    'password' => $db['password'] ?? '',
                ],
                (string) config('backup.mysqldump_path'),
                $sqlFile,
            );

            $proofsDir = $this->option('db-only') ? null : Storage::disk('local')->path('payment-proofs');

            $proofs = $backup->archive($sqlFile, $proofsDir, $zipFile, [
                'Dibuat' => now()->toDateTimeString(),
                'Database' => (string) $db['database'],
                'Aplikasi' => (string) config('app.name'),
            ]);
        } catch (\RuntimeException $e) {
            @unlink($zipFile);
            $this->error($e->getMessage());

            if (str_contains($e->getMessage(), 'tidak dapat dijalankan')) {
                $this->line('Isi MYSQLDUMP_PATH di .env dengan lokasi mysqldump.exe (lihat docs/Backup.md).');
            }

            return self::FAILURE;
        } finally {
            @unlink($sqlFile);
        }

        $keep = $this->option('keep') !== null ? (int) $this->option('keep') : (int) config('backup.keep');
        $deleted = $backup->prune($directory, $keep);

        $this->info('Backup selesai: '.$zipFile.' ('.BackupService::humanSize((int) filesize($zipFile)).')');
        $this->line("Bukti transfer ikut: {$proofs} berkas.");

        if ($deleted !== []) {
            $this->line('Backup lama dihapus: '.count($deleted).' berkas (menyisakan '.max(1, $keep).' terbaru).');
        }

        $this->warn('Simpan salinan berkas ini DAN APP_KEY di tempat terpisah (mis. flashdisk). Jangan unggah ke GitHub.');

        return self::SUCCESS;
    }
}
