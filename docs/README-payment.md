# PaymentService — JavaTekno Rental

Mencakup RENT-E4-01 (sebagian), E4-02, E4-04, dan sebagian E7-01.

```
app/Services/PaymentService.php          unggah bukti, verifikasi, tolak bukti, layani gambar bukti
app/Exceptions/PaymentException.php      pesan error pembayaran (aman ditampilkan)
app/Http/Requests/UploadProofRequest.php validasi HTTP (field: proof)
tests/Feature/PaymentServiceTest.php     10 test
```

## Cara memasang

1. Salin folder `app` dan `tests` ke proyek (gabungkan). Tidak ada migration baru dan tidak ada file lama yang tertimpa.
2. Jalankan test:

```
php artisan test --filter=PaymentServiceTest
```

Hasil yang diharapkan: **10 passed**. Syarat sqlite di `phpunit.xml` sama seperti test sebelumnya
(sudah Anda atur). Jalankan juga seluruh test sekali untuk memastikan tidak ada yang rusak:

```
php artisan test
```

3. Commit:

```
git add app tests README.md
git commit -m "feat: PaymentService (unggah bukti, verifikasi, tolak bukti)"
git push
```

## Alur pembayaran

```
unpaid ──unggah bukti──► waiting_verification ──verify()──► paid
   ▲                              │
   └────unggah ulang──── rejected ◄┘ rejectProof(alasan)
```

- `submitProof($booking, $file)` — dipanggil customer. Hanya untuk pemesanan `pending`, belum lewat batas waktu bayar,
  dan pembayaran `unpaid` atau `rejected`. Berkas lama dihapus saat unggah ulang.
- `verify($payment, $adminId)` — pembayaran jadi `paid`. **Pemesanan belum berubah**; admin lalu menerimanya lewat
  `BookingService::transition($booking, BookingStatus::Confirmed, 'admin', $adminId)`. Dua langkah ini sengaja dipisah
  karena ketentuan membedakan "verifikasi pembayaran" dan "terima pesanan".
- `rejectProof($payment, $adminId, $alasan)` — alasan wajib. Bukti tetap tersimpan agar admin bisa meninjau ulang.
- `proofResponse($payment)` — mengirim gambar bukti dari disk privat. Hanya boleh dipanggil dari route admin.

## Aturan keamanan yang diterapkan

- Bukti disimpan di disk `local` (`storage/app/private/payment-proofs/{kode-booking}/`), **bukan** `public`.
  Tidak ada URL langsung; gambar hanya tampil lewat route admin.
- Nama file diacak oleh Laravel; ekstensi dan jenis MIME diperiksa (jpg, jpeg, png, webp), maksimal 2 MB.
- Pemesanan yang sudah dibatalkan, ditolak, atau kedaluwarsa tidak bisa diberi bukti maupun dilunasi.
- Setiap kejadian (bukti diunggah, lunas, ditolak) masuk ke `booking_status_logs` beserta pelakunya.

## Yang harus dijaga controller nanti

- Sebelum memanggil `submitProof`, pastikan pengunggah memang pemilik pemesanan (kode booking + nomor WA, atau sesi
  setelah checkout). Service tidak tahu siapa yang memanggilnya.
- Route unggah dan cek booking harus diberi `throttle`.
- Route untuk `proofResponse` harus di dalam middleware admin.

## Batasan

- Pemesanan `confirmed` yang kemudian dibatalkan admin tetap berstatus pembayaran `paid`; pengembalian dana
  dilakukan manual (refund otomatis masuk "Won't Have" v1).
- Jika pemesanan `pending` dibatalkan saat pembayarannya `waiting_verification`, status pembayaran tetap
  `waiting_verification`, tetapi `verify()` menolaknya karena pemesanannya sudah tidak aktif.
- Midtrans (otomatis) belum ada; itu tugas Should E4-09.
- Belum dijalankan terhadap Laravel di workspace saya (tidak bisa mengunduh Laravel); baru dicek sintaksnya.
