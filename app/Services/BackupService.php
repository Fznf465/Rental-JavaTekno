<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Logika backup tanpa ketergantungan ke framework, agar mudah diuji:
 * dump database, kemas ke zip bersama bukti transfer, dan buang backup lama.
 */
class BackupService
{
    /**
     * Dump database MySQL/MariaDB ke satu berkas .sql.
     * Kata sandi dikirim lewat variabel lingkungan MYSQL_PWD, bukan argumen perintah,
     * supaya tidak terlihat di daftar proses dan tidak tercetak di pesan kesalahan.
     *
     * @param  array{host?:string,port?:string|int,database:string,username:string,password?:string}  $db
     */
    public function dumpDatabase(array $db, string $binary, string $target, int $timeout = 300): void
    {
        $command = [
            $binary,
            '--host='.($db['host'] ?? '127.0.0.1'),
            '--port='.($db['port'] ?? 3306),
            '--user='.$db['username'],
            '--single-transaction',
            '--routines',
            '--default-character-set=utf8mb4',
            '--result-file='.$target,
            $db['database'],
        ];

        $process = new Process($command, null, ['MYSQL_PWD' => (string) ($db['password'] ?? '')], null, $timeout);

        try {
            $process->run();
        } catch (\Throwable $e) {
            throw new RuntimeException('mysqldump tidak dapat dijalankan: '.$e->getMessage());
        }

        if (! $process->isSuccessful() || ! is_file($target) || filesize($target) === 0) {
            @unlink($target);

            $detail = trim($process->getErrorOutput());

            throw new RuntimeException('mysqldump gagal'.($detail !== '' ? ': '.$detail : '.'));
        }
    }

    /**
     * Kemas dump SQL dan (opsional) folder bukti transfer ke satu zip.
     * Mengembalikan jumlah berkas bukti yang ikut.
     *
     * @param  array<string,string>  $info  pasangan label => nilai untuk BACKUP-INFO.txt
     */
    public function archive(string $sqlFile, ?string $proofsDir, string $target, array $info = []): int
    {
        $zip = new ZipArchive;

        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Berkas zip tidak dapat dibuat: '.$target);
        }

        $zip->addFile($sqlFile, 'database.sql');

        $proofs = 0;

        if ($proofsDir !== null && is_dir($proofsDir)) {
            $base = rtrim(str_replace('\\', '/', realpath($proofsDir)), '/');

            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($proofsDir, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($files as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $relative = ltrim(substr(str_replace('\\', '/', $file->getRealPath()), strlen($base)), '/');
                $zip->addFile($file->getRealPath(), 'payment-proofs/'.$relative);
                $proofs++;
            }
        }

        $lines = [];
        foreach ($info + ['Berkas bukti' => (string) $proofs] as $label => $value) {
            $lines[] = $label.': '.$value;
        }
        $lines[] = '';
        $lines[] = 'PENTING: berkas ini TIDAK memuat .env atau APP_KEY.';
        $lines[] = 'NIK pelanggan terenkripsi dengan APP_KEY. Simpan APP_KEY di tempat terpisah dan aman;';
        $lines[] = 'tanpanya NIK di backup ini tidak dapat dibaca lagi.';
        $lines[] = 'Cara pulih: lihat docs/Backup.md.';

        $zip->addFromString('BACKUP-INFO.txt', implode("\n", $lines)."\n");

        if (! $zip->close()) {
            throw new RuntimeException('Berkas zip gagal ditulis: '.$target);
        }

        return $proofs;
    }

    /**
     * Simpan hanya $keep backup terbaru (urut dari nama, yang memuat tanggal dan jam).
     * Mengembalikan nama berkas yang dihapus.
     *
     * @return list<string>
     */
    public function prune(string $dir, int $keep): array
    {
        $keep = max(1, $keep);

        $files = glob(rtrim($dir, '/\\').DIRECTORY_SEPARATOR.'rental-backup-*.zip') ?: [];
        sort($files);

        $deleted = [];

        foreach (array_slice($files, 0, max(0, count($files) - $keep)) as $old) {
            if (@unlink($old)) {
                $deleted[] = basename($old);
            }
        }

        return $deleted;
    }

    public static function humanSize(int $bytes): string
    {
        foreach (['B', 'KB', 'MB', 'GB'] as $i => $unit) {
            if ($bytes < 1024 ** ($i + 1) || $unit === 'GB') {
                return round($bytes / 1024 ** $i, 1).' '.$unit;
            }
        }

        return $bytes.' B';
    }
}
