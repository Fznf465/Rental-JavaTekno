# Arsitektur — JavaTekno Rental

> Versi 2 — disederhanakan menjadi **monolit Laravel** (sesuai stack proyek) dan dikoreksi terhadap ketentuan JavaTekno.

## 1. Ringkasan Koreksi

| Dokumen lama | Koreksi | Alasan |
|--------------|---------|--------|
| Next.js + REST API terpisah | Laravel monolit, Blade + Alpine + Tailwind | Sesuai stack proyek; lebih sederhana; tanpa CORS/JWT |
| PostgreSQL + Redis + S3/MinIO | MySQL, lock via DB, storage lokal privat | Tidak menambah dependency/infrastruktur tanpa izin |
| Admin: CRUD manual + Breeze (versi 2) | Admin: Filament; customer: Blade + Alpine tanpa Breeze | Mentor membebaskan cara pengerjaan selama bisa dijelaskan; hemat waktu 2 minggu |
| Seat lock draft 15 menit via Redis | Booking `pending` langsung menahan kursi (transaksi + `lockForUpdate`) | Konsisten dengan business rule & aturan anti double-booking |
| Hanya skema bus | Skema mendukung **mobil per rentang tanggal** | Ketentuan mencakup mobil dan bus |
| Satu status booking campur pembayaran | `bookings.status` dan `payments.status` terpisah | Ketentuan: lihat status pemesanan & pembayaran |
| Tidak ada tiket/invoice | Halaman tiket/invoice cetak | Ketentuan A.15 |

## 2. Arsitektur Tingkat Tinggi

```
┌────────────────────────────────────────────────────────┐
│                  Browser (Customer / Admin)            │
│  Customer: Blade+Alpine+Tailwind   Admin: Filament     │
└───────────────────────┬────────────────────────────────┘
                        │ HTTPS
┌───────────────────────▼────────────────────────────────┐
│                    Laravel 13 (PHP 8.3)                │
│  Routes ─ Middleware (auth admin, throttle) ─ Controller│
│                        │ (tipis)                       │
│  ┌─────────────────────▼─────────────────────────────┐ │
│  │ Services: Booking · Availability · Payment ·      │ │
│  │ Notification · Report · Invoice                   │ │
│  └─────────────────────┬─────────────────────────────┘ │
│  Eloquent Models · Events/Listeners · Jobs (queue DB)  │
│  Scheduler (expire booking)                            │
└───────┬─────────────────────────────┬──────────────────┘
        │                             │
   ┌────▼─────┐     ┌─────────────────▼───┐   ┌──────────────┐
   │  MySQL   │     │ Storage privat      │   │ WA Gateway   │
   │          │     │ (foto, bukti bayar) │   │ (Adapter)    │
   └──────────┘     └─────────────────────┘   └──────────────┘
                                              ┌──────────────┐
                                              │ Midtrans Snap│ (Should, sandbox)
                                              └──────────────┘
```

## 3. Stack

| Layer | Teknologi |
|-------|-----------|
| Backend | Laravel 13, PHP 8.3 |
| Frontend customer | Blade, Alpine.js, Tailwind CSS (tanpa Breeze: customer tidak login) |
| Panel admin | Filament 5 (Livewire 4) |
| Database | MySQL |
| Auth admin | Login bawaan Filament (session); akses dibatasi `role = admin` lewat `canAccessPanel()` |
| Queue | Driver `database` (bawaan, tanpa Redis) |
| Storage | Foto kendaraan: disk `public` (tampil di katalog). Bukti bayar: disk lokal privat (`storage/app/private`), hanya admin |
| WhatsApp | Fonnte / Wablas / WA Cloud API lewat `WhatsAppAdapter` |
| Pembayaran | Transfer manual (Must), Midtrans Snap sandbox (Should) |
| Deploy | VPS + Nginx + PHP-FPM (Docker opsional) |

> Satu-satunya package tambahan v1 adalah Filament (panel admin), dengan dasar mentor membebaskan cara pengerjaan selama bisa dijelaskan. Package lain (PDF, Excel, Midtrans SDK) hanya setelah disetujui.

## 4. Modul

| Modul | Cakupan | FR |
|-------|---------|----|
| Auth Admin | Login/logout, middleware admin | A01 |
| Katalog | Kendaraan, kategori/jenis layanan, foto | C01–C03, A03–A04 |
| Rute & Jadwal | Rute, jadwal, tarif | C04–C05, A05–A07 |
| Kursi | Konfigurasi kursi bus, ketersediaan per jadwal | C08–C09, A08 |
| Booking | Form guest, kode booking, status, pembatalan/expire | C06–C07, C10, C13, C16, S01–S03 |
| Pembayaran | Metode, upload bukti, verifikasi, (Midtrans) | C11–C12, A11 |
| Notifikasi | Template, kirim WA, log, resend | C14, A16–A17 |
| Dokumen | Tiket/invoice digital | C15 |
| Admin Operasional | Dashboard, pemesanan, pelanggan, laporan | A02, A09–A10, A12–A15 |

## 5. Skema Database (MySQL)

```
users(id, name, email, password, role[admin])
vehicle_categories(id, name, service_type[car|bus])
vehicles(id, category_id, name, type[car|bus], plate_number, capacity,
         facilities JSON, price_per_day NULL, photo_path, is_active)
routes(id, origin, destination, distance_km, is_active)
schedules(id, vehicle_id, route_id, departure_date DATE, departure_time TIME,
          price_per_seat, status[open|closed|departed])
seats(id, vehicle_id, seat_number, row_no, col_no, is_active)
      UNIQUE(vehicle_id, seat_number)
customers(id, name, nik_encrypted, whatsapp, email NULL)
      UNIQUE(whatsapp, nik_hash)
bookings(id, booking_code UNIQUE, customer_id, service_type[car|bus],
         vehicle_id, schedule_id NULL, start_date DATE, end_date DATE,
         pickup_time TIME NULL, pickup_location, destination,
         passenger_count, notes NULL, total_price, status, expires_at,
         cancel_reason NULL, created_at, updated_at)
booking_seats(id, booking_id, schedule_id, seat_id)
      UNIQUE(schedule_id, seat_id)      -- baris dihapus saat booking cancelled/rejected
payments(id, booking_id, method[transfer|midtrans], amount, status,
         proof_path NULL, midtrans_order_id NULL, paid_at NULL,
         verified_by NULL, verified_at NULL, reject_reason NULL)
booking_status_logs(id, booking_id, from_status, to_status,
                    actor_type[system|customer|admin], actor_id NULL, note, created_at)
whatsapp_templates(id, key UNIQUE, message)
whatsapp_logs(id, booking_id, phone, message, status[queued|sent|failed], response, sent_at)
```

### Status Pemesanan (`bookings.status`)

```
pending ──► confirmed ──► ongoing ──► completed
   │            │
   │            └──► cancelled   (admin)
   ├──► cancelled  (customer / auto-expire 24 jam)
   └──► rejected   (admin menolak)
```

### Status Pembayaran (`payments.status`)

```
unpaid ──► waiting_verification ──► paid
   │                 └──► rejected  (bukti ditolak, upload ulang)
   └──► expired
```

## 6. Alur Transaksi & Anti Double-Booking

**Checkout bus**

1. Customer pilih jadwal + kursi → `POST /booking`.
2. `BookingService` membuka `DB::transaction`:
   - `schedules` di-`lockForUpdate()`.
   - Cek kursi yang diminta belum ada di `booking_seats` (booking aktif).
   - Buat `customers` (upsert), `bookings` (status `pending`, `expires_at = now + 24 jam`), `booking_seats`, `payments` (`unpaid`), log status.
   - Bila INSERT melanggar `UNIQUE(schedule_id, seat_id)` → rollback, tampilkan "kursi sudah dipesan".
3. Redirect ke halaman pembayaran dengan kode booking.

**Checkout mobil**

- Lock baris `vehicles`, cek tidak ada booking aktif (`pending|confirmed|ongoing`) dengan rentang tanggal overlap: `start_date <= :end AND end_date >= :start`.

**Pembayaran**

- Transfer manual: upload bukti → `payments.status = waiting_verification` → WA ke admin/log.
- Admin verifikasi: `paid` (lalu booking dapat `confirmed`) atau `rejected` (customer upload ulang).
- Midtrans (Should): Snap token → webhook update `paid`; verifikasi signature wajib.

**Setelah konfirmasi:** event `BookingConfirmed` → listener antri job WA konfirmasi + tiket tersedia di halaman cek booking.

**Auto-expire:** scheduler tiap 5–10 menit membatalkan booking `pending` yang `expires_at` lewat dan belum `paid`; baris `booking_seats` dihapus; status log dicatat.

## 7. Rute Aplikasi (Web)

### Publik
```
GET  /                                  Home
GET  /layanan/{mobil|bus}               Katalog
GET  /kendaraan/{vehicle}               Detail
GET  /bus/jadwal?route=&date=           Jadwal tersedia
GET  /jadwal/{schedule}/kursi           Data kursi (JSON untuk seat map)
GET  /booking/create                    Form booking
POST /booking                           Simpan booking (throttle)
GET  /booking/{code}/bayar              Halaman pembayaran
POST /booking/{code}/bukti              Upload bukti (throttle)
GET  /cek-booking                       Form cek
POST /cek-booking                       Verifikasi kode + WA (throttle 10/menit)
GET  /booking/{code}/tiket              Tiket/invoice (signed URL / sesi hasil cek)
```

### Admin (Filament, path `/admin`)

Panel admin dibangun dengan Filament. Setiap menu adalah *Resource* atau halaman Filament; tombol aksi hanya memanggil Service, tidak mengubah kolom status secara langsung.

| Menu admin | Komponen Filament | FR |
|------------|-------------------|----|
| Dashboard | Widget Stats Overview + Chart | A02 |
| Kendaraan | `VehicleResource` (termasuk `price_per_day` mobil) | A03, A05 |
| Kategori & jenis layanan | `VehicleCategoryResource` | A04 |
| Rute & lokasi | `TravelRouteResource` | A06 |
| Jadwal & tarif per kursi | `ScheduleResource` | A05, A07 |
| Konfigurasi kursi bus | Halaman/form kustom (grid kursi per kendaraan) | A08 |
| Pemesanan (daftar, filter, detail) | `BookingResource` | A09, A10 |
| Terima, tolak, ubah status perjalanan | Action -> `BookingService::transition()` | A12, A13 |
| Pembayaran | `PaymentResource`; Action Verifikasi/Tolak -> `PaymentService` | A11 |
| Bukti bayar | Route admin yang men-stream file privat | A11 |
| Pelanggan | `CustomerResource` (hanya baca, KTP dimasking) | A14 |
| Laporan | Halaman kustom dengan filter periode | A15 |
| Kirim WA | Action -> `NotificationService` | A16 |
| Template WA | `WhatsappTemplateResource` | A17 |

Akses panel dibatasi lewat `User::canAccessPanel()`: hanya `role = admin`.

## 8. Keamanan & Non-Fungsional

- CSRF, Form Request validation, escape Blade default.
- Panel admin hanya untuk `role = admin` (`canAccessPanel()`); tidak ada registrasi publik.
- `throttle` pada cek booking, upload bukti, dan pembuatan booking.
- Upload: validasi MIME + ekstensi + ukuran ≤ 2 MB, nama file di-random, disimpan privat, diakses via route admin.
- Cek booking memakai kode + nomor WA; pesan error generik agar kode tidak bisa dienumerasi.
- NIK dienkripsi (`Crypt`/cast encrypted) dan dimasking di UI & tiket.
- Webhook Midtrans: validasi signature key.
- Backup DB harian; `.env` untuk kunci WA/Midtrans; `APP_DEBUG=false` di produksi.
- Logging terstruktur untuk transaksi dan kegagalan WA.

## 9. Laporan & Dashboard

- Dashboard: booking hari ini, pending verifikasi, pendapatan bulan ini, grafik 7/30 hari.
- Laporan: filter periode, jenis layanan, status; total pendapatan hanya dari pembayaran `paid`; export CSV (Should).
