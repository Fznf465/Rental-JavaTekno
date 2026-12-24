# JavaTekno Rental — Car & Bus Booking System

Aplikasi pemesanan rental **mobil dan bus** secara online. Customer memesan tanpa registrasi atau login,
membayar lewat transfer manual, lalu mendapat konfirmasi dari administrator. Dikerjakan sebagai
tugas JavaTekno Internship Project 2026.

## Pengguna

- **Customer** — memesan tanpa akun: pilih layanan, jadwal, dan kursi (bus), isi formulir, bayar, cek status dengan kode booking.
- **Administrator** — mengelola kendaraan, rute, jadwal, kursi, pemesanan, pembayaran, pelanggan, dan laporan.

## Teknologi

| Bagian | Teknologi |
|--------|-----------|
| Backend | Laravel 13, PHP 8.3 |
| Database | MySQL |
| Frontend | Blade, Alpine.js, Tailwind CSS |
| Antrian | Driver `database` |
| Notifikasi | WhatsApp gateway (rencana) |

## Status pengerjaan

- [x] Environment dan struktur proyek
- [x] Migrasi database dan model (12 tabel)
- [x] Seeder: admin, kategori, kendaraan, kursi, rute, jadwal, template WhatsApp
- [x] `BookingService`: pesanan bus dan mobil, anti double-booking, perpindahan status, pembatalan otomatis
- [x] Test otomatis `BookingService`
- [ ] Pembayaran: unggah bukti dan verifikasi admin
- [ ] Halaman customer: katalog, booking bus/mobil, seat map, cek booking
- [ ] Tiket / invoice digital
- [ ] Panel administrator: master data, pemesanan, dashboard, laporan
- [ ] Notifikasi WhatsApp

Daftar tugas lengkap ada di [`docs/Jira-Tasks.md`](docs/Jira-Tasks.md).

## Aturan bisnis utama

- Satu kursi bus hanya boleh dimiliki satu pemesanan aktif per jadwal (dijaga transaksi database, `lockForUpdate`, dan unique constraint).
- Satu mobil tidak boleh punya dua pemesanan aktif dengan tanggal yang beririsan.
- Kode booking berformat `RENT-YYYYMMDD-XXXX`.
- Pemesanan yang belum dibayar dibatalkan otomatis setelah 24 jam (dapat diatur lewat `.env`).
- Status pemesanan: `pending → confirmed → ongoing → completed`; `pending → cancelled / rejected`; `confirmed → cancelled`.
- Status pembayaran: `unpaid → waiting_verification → paid`; bukti dapat ditolak lalu diunggah ulang.
- Nomor KTP disimpan terenkripsi dan dimasking saat ditampilkan.

## Cara menjalankan (development)

Kebutuhan: PHP 8.3 atau lebih baru, Composer, MySQL, Node.js. Di Windows, paling mudah memakai [Laragon](https://laragon.org).

```bash
git clone https://github.com/USERNAME/NAMA-REPO.git
cd NAMA-REPO

composer install
copy .env.example .env        # Linux/macOS: cp .env.example .env
php artisan key:generate
```

Buat database MySQL kosong (mis. `javatekno_rental`), lalu isi `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=javatekno_rental
DB_USERNAME=root
DB_PASSWORD=

ADMIN_EMAIL=admin@javatekno.test
ADMIN_PASSWORD=isi-password-pilihan-anda
```

Lalu:

```bash
php artisan migrate --seed
npm install
npm run dev
php artisan serve
```

Buka `http://localhost:8000`.

## Akun administrator demo

- Email: `admin@javatekno.test` (atau nilai `ADMIN_EMAIL` di `.env`)
- Password: sesuai `ADMIN_PASSWORD` yang Anda isi di `.env` sebelum menjalankan seeder

Password tidak disimpan di repository.

## Menjalankan pembatalan otomatis

```bash
php artisan bookings:expire        # sekali jalan
php artisan schedule:work          # berkala (development)
```

## Dokumentasi

Semua dokumen perencanaan ada di folder [`docs/`](docs):

- [`PRD.md`](docs/PRD.md) — kebutuhan produk
- [`Arsitektur.md`](docs/Arsitektur.md) — arsitektur dan skema database
- [`Design-Pattern.md`](docs/Design-Pattern.md) — pola desain
- [`Design-System.md`](docs/Design-System.md) — sistem desain
- [`Desain-UI.md`](docs/Desain-UI.md) — wireframe dan sitemap
- [`Jira-Tasks.md`](docs/Jira-Tasks.md) — backlog dan rencana sprint

## Keamanan

- File rahasia (`.env`, kunci API, token) tidak disimpan di repository; gunakan `.env.example` sebagai acuan.
- Jangan mengganti `APP_KEY` setelah ada data pelanggan, karena KTP terenkripsi memakai kunci ini.
