# PRD — JavaTekno Rental (Car & Bus Booking System)

> Versi 2 — dikoreksi mengacu pada *JavaTekno Internship Project Assignment 2026*.

## 1. Overview

| Item | Deskripsi |
|------|-----------|
| Nama Produk | JavaTekno Rental — Car & Bus Booking System |
| Tipe | Web Application Full-Stack |
| Pengguna | **Customer** (tanpa registrasi/login) dan **Administrator** |
| Tujuan | Pemesanan mobil & bus online: lihat layanan → pesan → bayar → verifikasi admin → konfirmasi WhatsApp → tiket/invoice digital |

## 2. Problem Statement

- Pemesanan rental masih manual (WA/telepon), rawan double-booking kursi bus dan bentrok jadwal mobil.
- Transaksi tidak tercatat terpusat.
- Customer sulit memantau status pemesanan dan pembayaran.

## 3. Goals & Success Metrics

| Goal | Metric | Target |
|------|--------|--------|
| Booking mandiri tanpa login | % booking via form guest | 100% (tanpa akun) |
| Verifikasi cepat | Rata-rata waktu verifikasi admin | < 30 menit (jam kerja) |
| Akurasi ketersediaan | Double-booking kursi / kendaraan | 0 |
| Notifikasi terkirim | Success rate WA | ≥ 95% |
| Transaksi tercatat | Booking dengan log status lengkap | 100% |

## 4. Persona

| Persona | Kebutuhan |
|---------|-----------|
| Customer (guest) | Booking cepat tanpa akun, lihat harga & status jelas, konfirmasi via WA, tiket digital |
| Administrator | Kelola kendaraan/rute/jadwal/kursi, verifikasi pembayaran, terima/tolak pesanan, kirim WA, lihat laporan |

> Persona "Owner" dihapus: tidak ada di ketentuan. Laporan cukup diakses Administrator.

## 5. Dua Jenis Layanan

| | **Bus** | **Mobil** |
|---|---------|-----------|
| Unit pemesanan | Kursi per jadwal keberangkatan | Seluruh kendaraan per rentang tanggal |
| Pilihan customer | Rute → tanggal → jadwal → nomor kursi | Mobil → tanggal mulai/selesai + jam jemput |
| Harga | Tarif per kursi (per jadwal) | Tarif per hari |
| Anti double-booking | Unik per (jadwal, kursi) | Tidak ada rentang tanggal yang overlap untuk kendaraan yang sama |

> **Koreksi:** dokumen lama hanya mendetail alur bus. Alur mobil kini didefinisikan eksplisit karena ketentuan mencakup "mobil maupun bus".

## 6. Scope (MoSCoW)

### Must Have (diwajibkan ketentuan)
- Katalog & detail kendaraan (foto, fasilitas, kapasitas, harga)
- Booking guest tanpa login + form data (nama, KTP, WA aktif, email opsional)
- Pilih tanggal, jadwal, lokasi jemput & tujuan
- Seat map bus + ketersediaan kursi per jadwal
- Rincian biaya & total
- Kode booking unik
- Metode pembayaran + upload bukti transfer manual
- Cek status pemesanan & pembayaran (kode booking + verifikasi)
- WhatsApp konfirmasi/informasi
- **Invoice / tiket / bukti pemesanan digital**
- Admin: login, dashboard & statistik, CRUD kendaraan, kategori/jenis layanan, tarif, rute, jadwal, kursi
- Admin: daftar & detail pemesanan, verifikasi pembayaran, terima/tolak pesanan, ubah status perjalanan
- Admin: data pelanggan dari transaksi, laporan transaksi & pendapatan, kirim WA

### Should Have
- Template pesan WA dapat diedit (ketentuan: "apabila diperlukan")
- Pembayaran online via Midtrans Snap (sandbox) sebagai metode tambahan
- Export laporan (CSV)

### Could Have
- QR code pada tiket
- Multi-role admin

### Won't Have (v1)
- Registrasi/login customer
- Aplikasi mobile native
- Refund otomatis

> **Koreksi:** invoice/tiket, dashboard, data pelanggan, dan laporan sebelumnya "Should" — padahal eksplisit diminta ketentuan, jadi dinaikkan ke **Must**.

## 7. Functional Requirements — Customer

Nomor FR-C mengikuti nomor poin di ketentuan (A.1–A.16).

| ID | Requirement | Prioritas |
|----|-------------|-----------|
| FR-C01 | Melihat daftar layanan rental mobil dan bus | Must |
| FR-C02 | Melihat detail kendaraan: foto, fasilitas, kapasitas, harga | Must |
| FR-C03 | Memilih jenis layanan dan kendaraan | Must |
| FR-C04 | Memilih tanggal dan jadwal keberangkatan | Must |
| FR-C05 | Memilih lokasi penjemputan dan tujuan | Must |
| FR-C06 | Memesan tanpa akun/login | Must |
| FR-C07 | Mengisi formulir: nama, KTP, WA aktif, email (opsional), info lain (mis. jumlah penumpang, catatan) | Must |
| FR-C08 | Memilih nomor kursi (khusus bus) | Must |
| FR-C09 | Melihat ketersediaan kursi per jadwal | Must |
| FR-C10 | Melihat rincian biaya dan total pembayaran | Must |
| FR-C11 | Memilih metode pembayaran dan melakukan pembayaran | Must |
| FR-C12 | Mengunggah bukti pembayaran (transfer manual) | Must |
| FR-C13 | Melihat status pemesanan **dan** pembayaran di halaman cek pemesanan | Must |
| FR-C14 | Menerima informasi/konfirmasi via WhatsApp | Must |
| FR-C15 | Menerima bukti pembayaran, invoice, atau tiket digital | Must |
| FR-C16 | Cek status memakai kode booking + informasi verifikasi (nomor WA) | Must |

## 8. Functional Requirements — Administrator

Nomor FR-A mengikuti nomor poin di ketentuan (B.1–B.17).

| ID | Requirement | Prioritas |
|----|-------------|-----------|
| FR-A01 | Login halaman administrator | Must |
| FR-A02 | Dashboard dan statistik transaksi | Must |
| FR-A03 | Kelola data kendaraan (mobil & bus) | Must |
| FR-A04 | Kelola kategori dan jenis layanan | Must |
| FR-A05 | Kelola harga dan tarif perjalanan | Must |
| FR-A06 | Kelola rute dan lokasi tujuan | Must |
| FR-A07 | Kelola jadwal keberangkatan | Must |
| FR-A08 | Kelola konfigurasi kursi bus dan nomor kursi | Must |
| FR-A09 | Lihat daftar pemesanan pelanggan | Must |
| FR-A10 | Lihat detail setiap pemesanan | Must |
| FR-A11 | Verifikasi/pantau pembayaran | Must |
| FR-A12 | Terima atau tolak pemesanan | Must |
| FR-A13 | Ubah status perjalanan/penyewaan | Must |
| FR-A14 | Kelola data pelanggan dari transaksi | Must |
| FR-A15 | Laporan transaksi dan pendapatan | Must |
| FR-A16 | Kirim konfirmasi & info pembayaran via WhatsApp | Must |
| FR-A17 | Kelola template pesan/notifikasi WA | Should |

## 9. Functional Requirements — Sistem

| ID | Requirement |
|----|-------------|
| FR-S01 | Setiap pemesanan mendapat kode booking unik |
| FR-S02 | Seluruh transaksi dan perubahan status tercatat di database (status log + timestamp + aktor) |
| FR-S03 | Booking `pending` otomatis dibatalkan jika melewati batas waktu bayar (configurable), kursi/kendaraan dilepas |
| FR-S04 | Validasi nomor WA (format 08xx / +62) karena dipakai sebagai media komunikasi transaksi |

## 10. Non-Functional Requirements

- **Aman:** password admin ter-hash (bcrypt), CSRF, validasi server-side, rate-limit halaman cek booking, upload hanya gambar (jpg/png/webp, maks 2 MB), bukti bayar disimpan di storage privat dan hanya diakses admin.
- **Privasi data:** nomor KTP dienkripsi di database dan dimasking di tampilan (mis. `3201••••••••0042`).
- **Konsistensi data:** anti double-booking lewat database transaction + row lock + unique constraint.
- **Kinerja:** katalog < 2 dtk, seat map < 1 dtk.
- **Usability:** responsif/mobile-first, bahasa Indonesia.
- **Auditability:** semua transaksi tercatat dengan status log.

## 11. Business Rules

1. Satu kursi bus hanya boleh dimiliki satu booking aktif per jadwal.
2. Satu mobil tidak boleh punya dua booking aktif dengan rentang tanggal yang overlap.
3. Kode booking: `RENT-YYYYMMDD-XXXX` (unik; `XXXX` acak alfanumerik, retry jika bentrok).
4. Booking `pending` yang belum dibayar otomatis `cancelled` (alasan: expired) setelah **24 jam** (configurable).
5. Cek status booking wajib: kode booking + nomor WA yang dipakai saat memesan.
6. Nomor WA wajib valid; email opsional.
7. Admin dapat menolak pemesanan (`rejected`) dan membatalkan booking yang sudah `confirmed` (`cancelled`).
8. Tanggal disimpan sebagai tipe `DATE`, jam sebagai `TIME`.

## 12. Status

**Status pemesanan:** `pending → confirmed → ongoing → completed`; `pending → cancelled` (customer/expired); `pending → rejected` (admin); `confirmed → cancelled` (admin).

**Status pembayaran:** `unpaid → waiting_verification → paid`; `waiting_verification → rejected` (bukti ditolak, customer upload ulang) ; `unpaid → expired`.

> **Koreksi:** status pemesanan dan pembayaran dipisah karena ketentuan meminta customer melihat *keduanya*, dan admin "memverifikasi pembayaran" serta "menerima/menolak pemesanan" sebagai dua aksi berbeda.

## 13. User Flow

**Bus:** Home → Layanan Bus → Rute → Tanggal → Jadwal tersedia → Pilih kursi → Data penumpang + WA → Checkout (kode booking) → Metode bayar → Bayar / upload bukti → Sistem mencatat transaksi → Admin verifikasi & terima → WA konfirmasi → Tiket digital.

**Mobil:** Home → Layanan Mobil → Pilih mobil → Tanggal mulai-selesai + jam jemput → Lokasi jemput & tujuan → Data pemesan + WA → Checkout (kode booking) → Bayar → Admin verifikasi & terima → WA konfirmasi → Bukti/invoice digital.

**Admin:** Login → Dashboard → Daftar pemesanan → Detail → Verifikasi pembayaran → Terima/Tolak → Kirim WA → Ubah status perjalanan → Laporan.

## 14. Traceability Matrix (Ketentuan → Requirement)

| Ketentuan | Requirement | Dokumen |
|-----------|-------------|---------|
| A.1–A.16 Customer | FR-C01–C16 | Desain-UI (halaman), Jira (E3/E4/E5) |
| B.1–B.17 Admin | FR-A01–A17 | Desain-UI (admin), Jira (E2/E6) |
| C. Alur transaksi bus | Bagian 13 + FR-S01–S03 | Arsitektur §6 |
| Ketentuan Customer (tanpa login, kode booking unik, WA valid) | FR-C06, FR-S01, FR-S04 | Arsitektur, Jira |
| "Aman & transaksi tercatat" | NFR + FR-S02 | Arsitektur §7 |

## 15. Asumsi & Pertanyaan Terbuka

- Stack mengikuti proyek yang sedang dikerjakan: Laravel + MySQL + Blade/Alpine untuk customer, Filament untuk panel admin (lihat Arsitektur).
- Provider WA (Fonnte/Wablas/WA Cloud API) dipilih saat implementasi; dibungkus Adapter agar mudah diganti.
- Harga bus diasumsikan **per kursi**; harga mobil **per hari**. Perlu konfirmasi mentor.
- Apakah mobil perlu opsi "dengan sopir"? Belum ada di ketentuan → tidak dimasukkan v1.
- Format kode booking: dokumen lama `JT-…`, kini `RENT-…` mengikuti konvensi proyek. Ganti jika mentor meminta prefix lain.
- Invoice digital v1 berupa halaman HTML yang bisa dicetak/disimpan PDF dari browser (tanpa tambahan package). Package PDF hanya jika disetujui.
