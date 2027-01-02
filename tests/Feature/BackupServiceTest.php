<?php

namespace Tests\Feature;

use App\Services\BackupService;
use Tests\TestCase;
use ZipArchive;

class BackupServiceTest extends TestCase
{
    private string $workDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rental-backup-test-'.bin2hex(random_bytes(4));
        mkdir($this->workDir, 0775, true);
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->workDir);

        parent::tearDown();
    }

    private function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        ) as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($dir);
    }

    public function test_archive_contains_the_dump_the_proofs_and_an_info_file(): void
    {
        $sql = $this->workDir.'/dump.sql';
        file_put_contents($sql, "-- dump\nCREATE TABLE a (id int);\n");

        $proofs = $this->workDir.'/payment-proofs';
        mkdir($proofs.'/RENT-20270102-AAAA', 0775, true);
        file_put_contents($proofs.'/RENT-20270102-AAAA/bukti.jpg', 'gambar');
        file_put_contents($proofs.'/bukti-lain.png', 'gambar2');

        $target = $this->workDir.'/out.zip';

        $count = (new BackupService)->archive($sql, $proofs, $target, ['Database' => 'uji']);

        $this->assertSame(2, $count);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($target) === true);
        $this->assertNotFalse($zip->locateName('database.sql'));
        $this->assertNotFalse($zip->locateName('payment-proofs/RENT-20270102-AAAA/bukti.jpg'));
        $this->assertNotFalse($zip->locateName('payment-proofs/bukti-lain.png'));
        $this->assertStringContainsString('APP_KEY', $zip->getFromName('BACKUP-INFO.txt'));
        $this->assertStringContainsString('Database: uji', $zip->getFromName('BACKUP-INFO.txt'));
        $zip->close();
    }

    public function test_archive_without_proof_folder_still_works(): void
    {
        $sql = $this->workDir.'/dump.sql';
        file_put_contents($sql, '-- dump');

        $target = $this->workDir.'/out.zip';

        $this->assertSame(0, (new BackupService)->archive($sql, null, $target));
        $this->assertSame(0, (new BackupService)->archive($sql, $this->workDir.'/tidak-ada', $target));

        $zip = new ZipArchive;
        $zip->open($target);
        $this->assertNotFalse($zip->locateName('database.sql'));
        $this->assertFalse($zip->locateName('payment-proofs/'));
        $zip->close();
    }

    public function test_prune_keeps_only_the_newest_backups(): void
    {
        foreach (['20270101-010000', '20270102-010000', '20270103-010000', '20270104-010000'] as $stamp) {
            file_put_contents($this->workDir."/rental-backup-{$stamp}.zip", 'x');
        }
        file_put_contents($this->workDir.'/catatan.txt', 'bukan backup');

        $deleted = (new BackupService)->prune($this->workDir, 2);

        $this->assertSame(['rental-backup-20270101-010000.zip', 'rental-backup-20270102-010000.zip'], $deleted);
        $this->assertFileExists($this->workDir.'/rental-backup-20270103-010000.zip');
        $this->assertFileExists($this->workDir.'/rental-backup-20270104-010000.zip');
        $this->assertFileExists($this->workDir.'/catatan.txt');
    }

    public function test_prune_never_deletes_everything(): void
    {
        file_put_contents($this->workDir.'/rental-backup-20270101-010000.zip', 'x');

        $this->assertSame([], (new BackupService)->prune($this->workDir, 0));
        $this->assertFileExists($this->workDir.'/rental-backup-20270101-010000.zip');
    }

    public function test_command_refuses_a_non_mysql_connection(): void
    {
        config(['database.default' => 'sqlite']);

        $this->artisan('rental:backup')
            ->expectsOutputToContain('hanya mendukung MySQL')
            ->assertFailed();
    }

    public function test_human_size_is_readable(): void
    {
        $this->assertSame('512 B', BackupService::humanSize(512));
        $this->assertSame('1.5 KB', BackupService::humanSize(1536));
        $this->assertSame('2 MB', BackupService::humanSize(2 * 1024 * 1024));
    }
}
