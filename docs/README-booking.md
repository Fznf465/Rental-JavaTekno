# BookingService — JavaTekno Rental

Mencakup RENT-E3-07, E3-08, E4-05 (sebagian), E4-06, E4-07, E4-08, dan sebagian E7-01/E7-03.

```
app/Services/BookingService.php         buat pesanan bus & mobil, ubah status, expire
app/Services/AvailabilityService.php    data seat map, cek tanggal mobil bentrok
app/Services/BookingCodeGenerator.php   RENT-YYYYMMDD-XXXX
app/Exceptions/BookingException.php     pesan error aturan bisnis (aman ditampilkan)
app/Support/Phone.php                   normalisasi nomor WA ke 62xxxxxxxxxx
app/Console/Commands/ExpirePendingBookings.php   php artisan bookings:expire
config/booking.php                      batas bayar (default 24 jam)
tests/Feature/BookingServiceTest.php    8 test
```

## Cara memasang

1. Salin folder `app`, `config`, dan `tests` ke folder proyek (gabungkan, jangan ganti seluruh folder).
2. Tambahkan penjadwalan di `routes/console.php`:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('bookings:expire')->everyFiveMinutes();
```

Saat development, jalankan `php artisan schedule:work` di terminal terpisah (atau panggil
`php artisan bookings:expire` langsung).

## Coba cepat lewat tinker

Ketik satu baris per satu (jangan paste beberapa baris sekaligus):

```
$s = app(App\Services\BookingService::class);
$sch = App\Models\Schedule::first();
$seat = App\Models\Seat::where('vehicle_id', $sch->vehicle_id)->first();
$b = $s->createBusBooking(['name'=>'Budi','nik'=>'3201010101010001','whatsapp'=>'081234567890'], $sch->id, [$seat->id], ['pickup_location'=>'Terminal A','destination'=>'Terminal B']);
$b->booking_code
```

Ulangi baris `$b = ...` dengan kursi yang sama: harus muncul `BookingException` "Kursi ... sudah dipesan".
Data uji ini bisa dibersihkan dengan `php artisan migrate:fresh --seed`.

## Menjalankan test

Test memakai `RefreshDatabase` (mengosongkan database), jadi **hanya boleh jalan di sqlite memori**,
bukan di MySQL development Anda. Buka `phpunit.xml` dan pastikan dua baris ini aktif (tidak di-komentar):

```xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
```

Lalu:

```
php artisan test --filter=BookingServiceTest
```

Jika test dilewati (skipped), artinya dua baris di atas belum aktif. Jika muncul "could not find driver",
aktifkan `extension=pdo_sqlite` di php.ini (Laragon: menu PHP → php.ini).

## Aturan yang diterapkan

- Bus: jadwal dikunci (`lockForUpdate`), kursi dicek, lalu unique `(schedule_id, seat_id)` jadi penjaga terakhir.
- Mobil: baris kendaraan dikunci, tanggal yang beririsan ditolak; tanggal selesai ikut dihitung (3 hari = tanggal 10, 11, 12).
- Pesanan baru: `pending`, pembayaran `unpaid`, batas bayar 24 jam (`BOOKING_PENDING_EXPIRY_HOURS` di `.env`).
- Konfirmasi (`pending → confirmed`) hanya bisa jika pembayaran sudah `paid`.
- Batal/ditolak: kursi dilepas, pembayaran `unpaid`/`rejected` menjadi `expired`, alasan tersimpan.
- Expire otomatis hanya untuk pembayaran `unpaid`/`rejected`. Pesanan yang buktinya sudah diunggah
  (`waiting_verification`) tidak dibatalkan sistem; keputusannya di admin.
- Semua perubahan status tercatat di `booking_status_logs`. **Jangan ubah kolom `status` langsung**,
  selalu lewat `BookingService::transition()`.
- Nomor WA disimpan dalam format `62xxxxxxxxxx`. Halaman cek booking nanti harus memakai
  `Phone::normalize()` yang sama.

## Batasan

- Test berjalan berurutan, bukan paralel. Perlombaan dua pemesan di waktu yang sama dijaga oleh
  `lockForUpdate` + unique constraint di MySQL; itu tidak bisa dibuktikan oleh test di sqlite.
- Event WhatsApp (`BookingCreated`, dst.) belum dipasang; ada penanda TODO di `persistBooking()`.
- Pembayaran (unggah bukti, verifikasi admin) belum ada; itu `PaymentService` berikutnya.
- Belum dijalankan terhadap Laravel (workspace tidak bisa mengunduh Laravel); baru dicek sintaksnya.
