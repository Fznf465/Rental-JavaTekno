# Migration, Enum, dan Model — JavaTekno Rental

Isi paket ini (RENT-E1-02 dan RENT-E1-07):

```
database/migrations/   13 file (12 tabel baru + kolom `role` di users)
app/Enums/             BookingStatus, PaymentStatus, ServiceType
app/Models/            12 model
```

## Cara memasang

1. Salin folder `database` dan `app` ke dalam folder proyek (`C:\laragon\www\rental-javatekno`).
   Jika Windows bertanya soal menimpa folder, pilih **gabungkan** (jangan hapus file lama).
2. Buka `app/Models/User.php`, lalu tambahkan `'role'` ke dalam `$fillable`.
3. Di terminal proyek, jalankan:

```
php artisan migrate
php artisan migrate:status
```

Semua migration baru harus berstatus **Ran**.

## Catatan penting

- Model tabel `routes` bernama **`TravelRoute`** agar tidak bentrok dengan facade `Route`.
- KTP disimpan terenkripsi (`nik_encrypted`) memakai `APP_KEY`. **Jangan ganti `APP_KEY`** setelah ada data.
  Gunakan `Customer::hashNik($nik)` untuk mengisi `nik_hash`.
- Status pemesanan dan status pembayaran dipisah. Aturan transisinya ada di masing-masing enum
  (`canTransitionTo()`); jangan ubah kolom `status` langsung, lewatkan lewat `BookingService` nanti.
- Anti double-booking dijaga oleh unique `(schedule_id, seat_id)` di `booking_seats`;
  baris itu harus dihapus saat booking `cancelled` / `rejected`.
- Kolom uang memakai bilangan bulat Rupiah (`unsignedBigInteger`).
- Tanggal memakai `DATE`, jam memakai `TIME`.

## Status pengujian

File sudah diperiksa sintaks PHP-nya, tetapi **belum dijalankan terhadap MySQL** karena workspace ini
tidak bisa mengunduh Laravel. Jalankan `php artisan migrate` di komputer Anda dan kirim pesan error
jika ada.
