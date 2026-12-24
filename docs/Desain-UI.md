# Desain UI — JavaTekno Rental

> Versi 2 — ditambah alur **mobil**, halaman **pilih metode bayar**, **tiket/invoice**, dan manajemen **kategori, tarif, status perjalanan**, pelanggan, laporan sesuai ketentuan.

## 1. Sitemap

### Publik
```
/                         Home
/layanan/mobil            Katalog mobil
/layanan/bus              Katalog bus
/kendaraan/{id}           Detail kendaraan
/booking/create           Form booking (stepper, bus & mobil)
/booking/{code}/bayar     Ringkasan, metode bayar, upload bukti
/cek-booking              Cek status pemesanan & pembayaran
/booking/{code}/tiket     Tiket / invoice digital
```

### Admin
```
/admin/login
/admin                    Dashboard & statistik
/admin/kendaraan          Mobil & bus
/admin/kategori           Kategori & jenis layanan
/admin/rute               Rute & lokasi tujuan
/admin/jadwal             Jadwal keberangkatan + tarif
/admin/kursi              Konfigurasi kursi bus
/admin/pemesanan          Daftar pemesanan
/admin/pemesanan/{id}     Detail pemesanan
/admin/pembayaran         Verifikasi pembayaran
/admin/pelanggan          Data pelanggan
/admin/laporan            Laporan transaksi & pendapatan
/admin/template-wa        Template WhatsApp
```

## 2. Wireframe Customer

### A. Home
```
┌──────────────────────────────────────────────┐
│ Logo   Mobil  Bus  Cek Booking               │
├──────────────────────────────────────────────┤
│  Sewa Mobil & Bus — Tanpa Daftar Akun        │
│  [ Pesan Bus ]   [ Sewa Mobil ]              │
├──────────────────────────────────────────────┤
│  Kendaraan Populer: [Card] [Card] [Card]     │
├──────────────────────────────────────────────┤
│  Cara Pesan: 1 Pilih → 2 Isi Data → 3 Bayar  │
│              → 4 Konfirmasi WA → 5 Tiket     │
└──────────────────────────────────────────────┘
```
> Tombol "Admin" dihapus dari navbar publik (halaman admin diakses lewat URL langsung).

### B. Detail Kendaraan
```
┌──────────────────────────────────────────────┐
│ [Foto 16:9 + thumbnail]                      │
│ Nama kendaraan     Bus: Rp xxx /kursi        │
│                    Mobil: Rp xxx /hari       │
│ Kapasitas · Fasilitas (AC, WiFi, ...)        │
│ [ Pesan Sekarang ]                           │
└──────────────────────────────────────────────┘
```

### C. Booking Bus — Stepper
```
① Rute  ② Tanggal & Jadwal  ③ Kursi  ④ Data  ⑤ Ringkasan
┌──────────────────────────────────────────────┐
│ Jadwal: 12 Jan 2027 · 08:00 · Sisa 18 kursi  │
│  [1][2][✕][4]   [5][6][7][8]                 │
│  [9][✕][11][12] [13][14][✕][16]              │
│  ▢ Tersedia  ■ Dipilih  ✕ Terisi             │
│ Dipilih: 5, 6 — 2 × Rp350.000 = Rp700.000    │
│ [ Lanjut ]                                   │
└──────────────────────────────────────────────┘
```

### D. Booking Mobil — Stepper
```
① Pilih Mobil  ② Tanggal & Jam  ③ Lokasi  ④ Data  ⑤ Ringkasan
┌──────────────────────────────────────────────┐
│ Tanggal mulai [____] Tanggal selesai [____]  │
│ Jam jemput    [__:__]   Durasi: 3 hari       │
│ Lokasi jemput [____________]                 │
│ Tujuan        [____________]                 │
│ Ketersediaan: ✔ Tersedia                     │
│ 3 hari × Rp500.000 = Rp1.500.000             │
└──────────────────────────────────────────────┘
```

### E. Form Data Pemesan
```
┌──────────────────────────────────────────────┐
│ Nama lengkap*    [________________]          │
│ No. KTP*         [________________]          │
│ No. WhatsApp*    [08________________]        │
│ Email (opsional) [________________]          │
│ Jumlah penumpang / catatan  [__________]     │
│ Lokasi jemput*   [________________]          │
│ Tujuan*          [________________]          │
│ [ ] Data benar, WA aktif untuk konfirmasi    │
│ [ Checkout & Dapatkan Kode Booking ]         │
└──────────────────────────────────────────────┘
```
> Jumlah penumpang/catatan ditambahkan: ketentuan meminta "informasi lain yang diperlukan".

### F. Ringkasan & Pembayaran
```
┌──────────────────────────────────────────────┐
│ Kode Booking: RENT-20270112-A7K2             │
│ Rincian: Bus Jakarta–Bandung, 12 Jan 08:00   │
│   Kursi 5, 6                 2 × Rp350.000   │
│   Total bayar                      Rp700.000 │
│ Batas bayar: 13 Jan 2027 08:00               │
│ Metode:  (•) Transfer Bank  ( ) Midtrans*    │
│ Rek. BCA 123xxx a.n. JavaTekno               │
│ [ Upload Bukti Transfer ]  (jpg/png ≤ 2MB)   │
│ [ Kirim Bukti Pembayaran ]                   │
│ Simpan kode booking Anda — dikirim juga ke WA│
└──────────────────────────────────────────────┘
* tampil jika Midtrans diaktifkan
```

### G. Cek Booking
```
┌──────────────────────────────────────────────┐
│ Kode Booking [__________]                    │
│ No. WhatsApp [__________]                    │
│ [ Cek Status ]                               │
│ ──────────────────────────────────────────── │
│ Pemesanan: [CONFIRMED]  Pembayaran: [PAID]   │
│ Kursi 5, 6 · 12 Jan 08:00                    │
│ [ Lihat Tiket / Invoice ]                    │
└──────────────────────────────────────────────┘
```
Jika bukti ditolak: tampil alasan + tombol "Upload ulang bukti".

### H. Tiket / Invoice Digital
```
┌──────────────────────────────────────────────┐
│ TIKET — RENT-20270112-A7K2        [PAID]     │
│ Pemesan: Budi · KTP 3201••••••0042           │
│ Layanan: Bus · Jakarta → Bandung             │
│ Berangkat: 12 Jan 2027 08:00 · Kursi 5, 6    │
│ Jemput: ... · Tujuan: ...                    │
│ Total: Rp700.000 · Dibayar: 12 Jan 2027      │
│ [ Cetak / Simpan PDF ]                       │
└──────────────────────────────────────────────┘
```

## 3. Wireframe Admin

> Tampilan admin dibangun dengan Filament. Wireframe di bawah adalah panduan isi dan aksi tiap halaman, bukan tata letak piksel.

### I. Dashboard
```
┌───────┬──────────────────────────────────────┐
│ Menu  │ [Booking Hari Ini] [Menunggu Verif.] │
│       │ [Pendapatan Bulan Ini] [Perjalanan   │
│       │  Berjalan]                           │
│       │ Grafik pendapatan 30 hari            │
│       │ Pemesanan terbaru (tabel)            │
└───────┴──────────────────────────────────────┘
```

### J. Daftar & Detail Pemesanan
```
Filter: status · layanan · tanggal · cari kode/nama/WA
┌──────────────────────────────────────────────┐
│ Detail RENT-20270112-A7K2                    │
│ Pemesan: Budi · WA 08xx · KTP (dimasking)    │
│ Layanan: Bus · Kursi 5,6 · Total Rp700.000   │
│ Status pemesanan: [PENDING]                  │
│ Status pembayaran: [WAITING VERIFICATION]    │
│ [Preview Bukti Transfer]                     │
│ [Verifikasi Bayar] [Tolak Bukti]             │
│ [Terima Pesanan]   [Tolak Pesanan]           │
│ Ubah status perjalanan: [Ongoing ▾] [Simpan] │
│ [Kirim WA Konfirmasi] [Kirim Info Pembayaran]│
│ Riwayat status & log WA                      │
└──────────────────────────────────────────────┘
```

### K. Kelola Master Data
- **Kendaraan:** tabel + form (nama, tipe, kategori, plat, kapasitas, fasilitas, harga/hari untuk mobil, foto).
- **Kategori & jenis layanan:** nama + tipe layanan (mobil/bus).
- **Rute:** asal, tujuan, jarak.
- **Jadwal & tarif:** kendaraan, rute, tanggal, jam, **tarif per kursi**.
- **Konfigurasi kursi:** grid baris × kolom, klik untuk menamai/menonaktifkan kursi.

### L. Pelanggan & Laporan
- **Pelanggan:** daftar dari transaksi (nama, WA, email, jumlah booking), pencarian, riwayat booking.
- **Laporan:** filter periode/layanan/status, total transaksi & pendapatan (hanya `paid`), tabel + grafik, export CSV.

### M. Template WhatsApp
```
Key: booking_created | payment_waiting | payment_verified |
     booking_confirmed | booking_rejected | booking_expired
Isi pesan dengan variabel {kode} {nama} {total} {jadwal} {kursi} {link_cek}
[Preview] [Simpan]
```

## 4. Aturan Responsif

- Mobile (<768px): stepper vertikal, seat map scroll horizontal, tabel admin → card list.
- Tablet: 2 kolom card.
- Desktop: 3–4 kolom card, sidebar admin tetap.

## 5. Komponen Prioritas

1. `x-stepper`
2. `x-seat-map` (keyboard accessible)
3. `x-vehicle-card`
4. `x-status-badge` (booking & pembayaran)
5. `x-price-summary`
6. `x-ticket`
7. `x-table` admin
8. Editor template WA
