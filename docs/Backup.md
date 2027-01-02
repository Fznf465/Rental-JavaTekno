# Backup dan pemulihan

Dokumen arsitektur mensyaratkan backup database harian. Aplikasi ini menyediakan satu perintah:

```
php artisan rental:backup
```

Hasilnya satu berkas `storage/app/backups/rental-backup-TTTTBBHH-JJMMDD.zip` berisi:

| Isi zip | Keterangan |
|---|---|
| `database.sql` | Seluruh database (struktur dan data), termasuk NIK terenkripsi |
| `payment-proofs/` | Semua gambar bukti transfer |
| `BACKUP-INFO.txt` | Waktu, nama database, jumlah bukti |

Opsi: `--db-only` (tanpa bukti transfer), `--keep=7` (simpan 7 backup terbaru; bawaan 14 lewat `BACKUP_KEEP`). Backup yang lebih lama dari jumlah itu dihapus otomatis.

## 1. Persiapan (sekali saja)

`mysqldump` adalah program bawaan MySQL/MariaDB. Di Laragon biasanya tidak ada di PATH, jadi tunjukkan lokasinya di `.env`:

1. Cari lokasinya: `dir /s /b C:\laragon\bin\mysql\mysqldump.exe`
2. Tambahkan ke `.env` (bukan rahasia, tapi tetap di `.env` karena berbeda tiap komputer):
   ```
   MYSQLDUMP_PATH="C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe"
   BACKUP_KEEP=14
   ```
   Sesuaikan dengan hasil langkah 1.
3. Di `.env.example` tulis kedua nama variabel itu dengan nilai kosong (`MYSQLDUMP_PATH=`), supaya terdokumentasi tanpa membocorkan apa pun.

## 2. Menjalankan

```
php artisan rental:backup
```

Keluarannya menampilkan lokasi zip, ukuran, dan jumlah bukti. Kalau muncul "mysqldump tidak dapat dijalankan", `MYSQLDUMP_PATH` belum benar.

## 3. Jadwal harian

**Di server sungguhan (Linux):** tambahkan di `routes/console.php`
```php
Schedule::command('rental:backup')->dailyAt('02:00');
```
dan pastikan cron memanggil penjadwal tiap menit:
```
* * * * * cd /path/ke/proyek && php artisan schedule:run >> /dev/null 2>&1
```
(Penjadwal yang sama juga menjalankan `bookings:expire`.)

**Di laptop (Windows), tanpa server:** pakai Task Scheduler. Laptop harus menyala pada jam itu, jadi pilih jam kerja:
```
schtasks /create /tn "RentalBackup" /sc daily /st 12:00 /tr "cmd /c cd /d C:\laragon\www\rental-javatekno && C:\laragon\bin\php\php-8.3.16-Win32-vs16-x64\php.exe artisan rental:backup"
```
Ganti path `php.exe` sesuai versi PHP di Laragon (`dir /s /b C:\laragon\bin\php\php.exe`). Hapus jadwal dengan `schtasks /delete /tn "RentalBackup" /f`.

## 4. Memulihkan (restore)

Lakukan di database cadangan dulu untuk memastikan backup bisa dipakai.

1. Ekstrak zip ke folder sementara.
2. Buat database kosong, misalnya `javatekno_rental_pulih`, lewat HeidiSQL atau:
   ```
   "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe" -u root -e "CREATE DATABASE javatekno_rental_pulih CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   ```
3. Impor dump (di Cmder/cmd, bukan PowerShell, karena tanda `<`):
   ```
   "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe" -u root javatekno_rental_pulih < database.sql
   ```
   Atau HeidiSQL: pilih database, menu Tools, "Run SQL file".
4. Salin folder `payment-proofs` dari zip ke `storage\app\private\payment-proofs\`.
5. Arahkan `.env` ke database pulih (`DB_DATABASE=javatekno_rental_pulih`) dan pastikan **`APP_KEY` sama dengan yang dipakai saat backup**. Jalankan `php artisan optimize:clear`.
6. Periksa: buka admin, daftar pemesanan muncul, bukti transfer terbuka, NIK pelanggan tersamar tampil (bukan galat dekripsi).

## 5. Keamanan backup

- **APP_KEY tidak ada di dalam zip, dan itu disengaja.** NIK pelanggan terenkripsi dengan APP_KEY. Backup tanpa APP_KEY tidak dapat dibaca NIK-nya; backup dengan APP_KEY di dalamnya menjadikan enkripsi itu sia-sia. Simpan APP_KEY terpisah (pengelola kata sandi atau flashdisk pribadi).
- Backup berisi data pribadi pelanggan. **Jangan masukkan ke GitHub.** Folder `storage/app/backups` sudah diabaikan Git; periksa dengan `git status` (tidak boleh ada berkas `.zip` yang muncul).
- Salin backup ke tempat lain di luar laptop secara berkala (flashdisk atau penyimpanan awan pribadi). Backup yang hanya ada di satu komputer hilang bersama komputernya.
- Kata sandi database dikirim ke `mysqldump` lewat variabel lingkungan, bukan argumen, sehingga tidak terlihat di daftar proses dan tidak tercetak di pesan galat.
