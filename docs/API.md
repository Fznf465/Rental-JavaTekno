# REST API v1: Car & Bus Rental

Dipakai aplikasi mobile (Flutter). Alamat dasar: `http://<alamat-server>/api/v1`.
Selalu kirim header `Accept: application/json`. Isi permintaan (POST) berupa JSON, kecuali unggah bukti (multipart).

## Aturan umum
- **Tanpa login.** Customer tidak punya akun. Akses ke satu pemesanan memakai `access_token`
  (header `Authorization: Bearer <access_token>`), diberikan saat pemesanan dibuat atau setelah Cek Booking berhasil.
  Berlaku 14 hari dan hanya untuk satu kode booking.
- Token salah, kedaluwarsa, atau milik pemesanan lain dijawab **404**.
- Uang: bilangan bulat rupiah. Tanggal: `YYYY-MM-DD`. Jam: `HH:MM`.
- Keberhasilan membungkus data di `data`. Kesalahan: `{ "message": "..." }`; validasi: 422 dengan `errors` per kolom.
- Pembatasan laju: baca 60/menit, buat pemesanan 10/menit, Cek Booking 5/menit (lewat batas = 429).

## Katalog (tanpa token)
| Metode | Alamat | Keterangan |
|---|---|---|
| GET | `/payment-info` | Rekening tujuan transfer manual |
| GET | `/vehicles?type=bus\|car` | Daftar kendaraan aktif. Bus: `min_seat_price`; mobil: `price_per_day` |
| GET | `/vehicles/{id}` | Detail. Bus: ikut `schedules` (jadwal terdekat + `seats_left`) |
| GET | `/vehicles/{id}/booked-dates` | Mobil: rentang tanggal yang sudah terisi |
| GET | `/bus/routes` | Rute bus yang punya jadwal terbuka |
| GET | `/bus/schedules?route_id=&date=` | Cari jadwal (keduanya opsional) |
| GET | `/schedules/{id}/seats` | Peta kursi: `seats[]` berisi `id, number, row, col, status` (`available`/`taken`), plus `rows`, `cols`, `max_seats` |

## Pemesanan
| Metode | Alamat | Token | Keterangan |
|---|---|---|---|
| POST | `/bookings/bus` | tidak | Buat pemesanan bus. Jawaban 201: `data` + `access_token` |
| POST | `/bookings/car` | tidak | Buat sewa mobil. Jawaban 201: `data` + `access_token` |
| POST | `/bookings/lookup` | tidak | Cek Booking: `booking_code` + `whatsapp`. Berhasil: `data` + `access_token` |
| GET | `/bookings/{kode}` | ya | Detail dan status pemesanan dan pembayaran |
| POST | `/bookings/{kode}/proof` | ya | Unggah bukti transfer (multipart, kolom `proof`, JPG/PNG/WEBP maks 2 MB) |
| POST | `/bookings/{kode}/cancel` | ya | Batalkan (hanya yang belum dibayar/bukti ditolak) |
| GET | `/bookings/{kode}/ticket` | ya | E-tiket; hanya setelah dikonfirmasi admin. Berisi `invoice_number` dan `qr_value` |

### Contoh: pesan bus
```
POST /api/v1/bookings/bus
{
  "schedule_id": 12,
  "seats": [5, 6],
  "name": "Budi Santoso",
  "nik": "3201010101010001",
  "whatsapp": "081234567890",
  "email": "budi@example.com",
  "pickup_location": "Terminal Pulogebang",
  "notes": null
}
```
Tujuan bus ditentukan rute jadwal (bukan input).

### Contoh: sewa mobil
```
POST /api/v1/bookings/car
{
  "vehicle_id": 3,
  "start_date": "2027-01-10",
  "end_date": "2027-01-12",
  "pickup_time": "08:30",
  "passenger_count": 4,
  "name": "Sari Dewi",
  "nik": "3201010101010002",
  "whatsapp": "081298765432",
  "pickup_location": "Hotel Mawar",
  "destination": "Bandung"
}
```
Total = jumlah hari kalender (termasuk hari awal dan akhir) x tarif per hari.

### Bentuk `data` pemesanan (ringkas)
```
{
  "code": "RENT-20261230-35VM",
  "service_type": "bus",
  "status": { "value": "pending", "label": "Menunggu" },
  "customer": { "name": "...", "whatsapp": "6281...", "email": null, "nik_masked": "3201••••••••0001" },
  "vehicle": { "id": 1, "name": "..." },
  "route": { "origin": "Jakarta", "destination": "Bandung" },   // null untuk mobil
  "start_date": "2027-01-10", "end_date": "2027-01-10", "pickup_time": "08:00",
  "pickup_location": "...", "destination": "...", "passenger_count": 2,
  "seats": ["5", "6"], "notes": null, "total_price": 200000,
  "expires_at": "2026-12-31T14:34:00+07:00",
  "payment": {
    "method": "transfer",
    "status": { "value": "unpaid", "label": "Belum dibayar" },
    "amount": 200000, "paid_at": null, "reject_reason": null,
    "can_upload_proof": true,
    "bank_account": { "bank_name": "...", "account_number": "...", "account_name": "..." }
  },
  "can_cancel": true,
  "can_view_ticket": false
}
```
Aplikasi cukup mengikuti `can_upload_proof`, `can_cancel`, dan `can_view_ticket` untuk menentukan tombol yang tampil.

## Status
Pemesanan: `pending`, `confirmed`, `ongoing`, `completed`, `cancelled`, `rejected`.
Pembayaran: `unpaid`, `waiting_verification`, `paid`, `rejected`, `expired`.
