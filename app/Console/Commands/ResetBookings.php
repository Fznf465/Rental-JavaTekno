<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Mengosongkan data TRANSAKSI untuk uji ulang dari awal.
 * Data master (akun admin, kendaraan, kursi, rute, jadwal, kategori, template WhatsApp, pengaturan) tidak disentuh.
 */
class ResetBookings extends Command
{
    protected $signature = 'rental:reset-bookings
                            {--files : Hapus juga berkas bukti transfer di storage}
                            {--yes : Lewati pertanyaan konfirmasi}';

    protected $description = 'Kosongkan semua pemesanan, pembayaran, pelanggan, dan log WhatsApp (data master tetap)';

    /** Urutan tidak penting karena pemeriksaan relasi dimatikan sementara. */
    private const TABLES = [
        'booking_seats',
        'booking_status_logs',
        'payments',
        'whatsapp_logs',
        'bookings',
        'customers',
    ];

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Perintah ini ditolak di lingkungan production.');

            return self::FAILURE;
        }

        $this->warn('Database: '.DB::connection()->getDatabaseName());

        foreach (self::TABLES as $table) {
            $this->line(sprintf('  %-22s %d baris', $table, DB::table($table)->count()));
        }

        if (! $this->option('yes') && ! $this->confirm('Semua baris di tabel di atas akan dihapus. Lanjutkan?')) {
            $this->info('Dibatalkan. Tidak ada yang diubah.');

            return self::SUCCESS;
        }

        Schema::disableForeignKeyConstraints();

        try {
            foreach (self::TABLES as $table) {
                DB::table($table)->truncate();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        if ($this->option('files')) {
            Storage::disk('local')->deleteDirectory('payment-proofs');
            $this->line('Berkas bukti transfer dihapus.');
        }

        $this->info('Selesai. Data master tidak diubah, semua kursi dan tanggal kembali kosong.');

        return self::SUCCESS;
    }
}
