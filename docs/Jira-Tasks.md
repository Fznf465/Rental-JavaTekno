# Jira Tasks — JavaTekno Rental

> Versi 3 — dipetakan ke FR ketentuan JavaTekno (FR-C01–C16, FR-A01–A17, FR-S01–S04), stack Laravel monolit; panel admin memakai Filament.

**Format ID:** `RENT-E{epic}-{no}` · Story Point Fibonacci (1, 2, 3, 5, 8, 13)

## 1. Epic

| Epic | Nama | Cakupan |
|------|------|---------|
| E1 | Setup & Foundation | Repo, DB, auth admin, storage, CI |
| E2 | Master Data | Kendaraan, kategori, rute, jadwal, tarif, kursi |
| E3 | Customer Booking | Katalog, bus & mobil, seat map, form guest, kode booking |
| E4 | Payment & Verification | Metode bayar, bukti, verifikasi, status, expire |
| E5 | WhatsApp & Dokumen | Adapter WA, template, log, tiket/invoice |
| E6 | Admin Operasional | Dashboard, pemesanan, pelanggan, laporan |
| E7 | QA, Security & Deploy | Test, hardening, deploy, UAT |

## 2. Backlog

### E1 — Setup & Foundation
| ID | Task | SP | FR | Acceptance Criteria |
|----|------|----|----|---------------------|
| RENT-E1-01 | Init proyek Laravel 13, `.env.example`, README | 2 | – | Proyek jalan lokal |
| RENT-E1-02 | Migrasi & model seluruh tabel inti | 5 | S02 | Semua tabel ter-migrate, relasi Eloquent benar |
| RENT-E1-03 | Pasang Filament + login admin, akses panel dibatasi `role = admin` | 3 | A01 | Admin login di `/admin`, user non-admin ditolak, tidak ada registrasi publik, customer tidak punya login |
| RENT-E1-04 | Seeder admin, kategori, data demo | 2 | – | `db:seed` menghasilkan data demo |
| RENT-E1-05 | Storage: foto kendaraan (publik) dan bukti bayar (privat) | 3 | C12 | Foto tampil di katalog; bukti bayar tidak bisa diakses publik, hanya admin via route |
| RENT-E1-06 | CI: lint + test | 2 | – | Pipeline jalan di PR |
| RENT-E1-07 | Enum `BookingStatus`, `PaymentStatus`, `ServiceType` | 2 | S02 | Transisi tervalidasi |

### E2 — Master Data (Admin, Filament Resource)
| ID | Task | SP | FR | AC |
|----|------|----|----|----|
| RENT-E2-01 | CRUD kategori & jenis layanan | 3 | A04 | Tambah/ubah/hapus, tipe mobil/bus |
| RENT-E2-02 | CRUD kendaraan + upload foto | 5 | A03 | Field lengkap; validasi gambar |
| RENT-E2-03 | Kelola harga/tarif (harga per hari mobil, tarif per kursi pada jadwal) | 3 | A05 | Tarif tersimpan & dipakai kalkulasi |
| RENT-E2-04 | CRUD rute & lokasi tujuan | 3 | A06 | Asal ≠ tujuan |
| RENT-E2-05 | CRUD jadwal keberangkatan | 5 | A07 | Terikat kendaraan bus + rute + tanggal/jam |
| RENT-E2-06 | Konfigurasi kursi bus (grid builder, halaman/form kustom Filament) | 8 | A08 | Atur baris/kolom/nomor, aktif/nonaktif |

### E3 — Customer Booking
| ID | Task | SP | FR | AC |
|----|------|----|----|----|
| RENT-E3-01 | Home & katalog mobil/bus | 5 | C01, C03 | Responsif; card tampil harga & kapasitas |
| RENT-E3-02 | Detail kendaraan | 3 | C02 | Foto, fasilitas, kapasitas, harga, CTA |
| RENT-E3-03 | Pilih rute, tanggal, jadwal tersedia (bus) | 5 | C04, C05 | Jadwal sesuai tanggal & rute |
| RENT-E3-04 | Pilih tanggal/jam & cek ketersediaan mobil | 5 | C04, C05 | Rentang overlap ditolak |
| RENT-E3-05 | Seat map + ketersediaan kursi per jadwal | 8 | C08, C09 | State tersedia/dipilih/terisi; keyboard accessible |
| RENT-E3-06 | Form pemesan guest (nama, KTP, WA, email opsional, info lain) | 5 | C06, C07, S04 | Validasi KTP 16 digit & WA; tanpa login |
| RENT-E3-07 | `BookingService`: transaksi + `lockForUpdate` + unique constraint | 8 | S01, S02 | Uji paralel: 0 double-booking |
| RENT-E3-08 | Generator kode booking `RENT-YYYYMMDD-XXXX` | 2 | S01 | Unik, retry saat bentrok |
| RENT-E3-09 | Ringkasan & rincian biaya | 3 | C10 | Total = tarif × kursi/hari, rincian jelas |
| RENT-E3-10 | Halaman cek booking (kode + WA), throttle | 5 | C13, C16 | Tampil status pesanan & pembayaran; pesan error generik |

### E4 — Payment & Verification
| ID | Task | SP | FR | AC |
|----|------|----|----|----|
| RENT-E4-01 | Pilih metode bayar + instruksi transfer | 3 | C11 | Rekening & nominal tampil |
| RENT-E4-02 | Upload bukti pembayaran | 5 | C12 | jpg/png/webp ≤ 2MB, preview, status → `waiting_verification` |
| RENT-E4-03 | Admin daftar pembayaran + filter | 3 | A11 | Filter status, pagination |
| RENT-E4-04 | Admin verifikasi/tolak bukti (alasan wajib saat tolak) | 5 | A11 | Catat verifier & waktu; customer bisa upload ulang |
| RENT-E4-05 | Admin terima/tolak pemesanan | 3 | A12 | Transisi valid, status log tercatat |
| RENT-E4-06 | Ubah status perjalanan (confirmed → ongoing → completed) | 3 | A13 | Hanya transisi sah |
| RENT-E4-07 | Scheduler auto-expire booking pending (24 jam, configurable) | 3 | S03 | Booking dibatalkan, kursi/kendaraan dilepas |
| RENT-E4-08 | Pembatalan oleh customer (pending) & admin (confirmed) | 3 | S02 | Alasan tersimpan, kursi dilepas |
| RENT-E4-09 | (Should) Midtrans Snap sandbox + webhook | 13 | C11 | Signature valid, idempoten, status `paid` |

### E5 — WhatsApp & Dokumen
| ID | Task | SP | FR | AC |
|----|------|----|----|----|
| RENT-E5-01 | `WhatsAppAdapter` + Fonnte/Wablas | 5 | C14 | Ganti provider via config |
| RENT-E5-02 | Job kirim WA + retry + `whatsapp_logs` | 3 | C14, A16 | Status queued/sent/failed tercatat |
| RENT-E5-03 | Event `BookingCreated` → WA berisi kode & instruksi bayar | 3 | C14 | Terkirim setelah checkout |
| RENT-E5-04 | Event `BookingConfirmed` → WA konfirmasi + link tiket | 3 | C14 | Berisi jadwal, kursi, link cek |
| RENT-E5-05 | Admin kirim manual WA konfirmasi/info pembayaran + resend | 3 | A16 | Tombol di detail pemesanan |
| RENT-E5-06 | (Should) CRUD template WA + variabel | 3 | A17 | Preview dan simpan |
| RENT-E5-07 | Tiket/invoice digital (halaman cetak, NIK dimasking) | 5 | C15 | Bisa dicetak/simpan PDF dari browser |

### E6 — Admin Operasional
| ID | Task | SP | FR | AC |
|----|------|----|----|----|
| RENT-E6-01 | Konfigurasi panel Filament (navigasi, grup menu, branding) | 2 | A01 | Menu tersusun, warna sesuai token primary |
| RENT-E6-02 | Dashboard & statistik (widget Filament) | 5 | A02 | Booking hari ini, pending verifikasi, pendapatan, grafik |
| RENT-E6-03 | `BookingResource`: daftar pemesanan + filter | 3 | A09 | Filter status/layanan/tanggal/cari |
| RENT-E6-04 | Detail pemesanan + riwayat status & log WA; Action memanggil Service | 5 | A10 | Info lengkap, bukti, aksi; tidak ada perubahan status langsung |
| RENT-E6-05 | Data pelanggan dari transaksi | 3 | A14 | List, cari, riwayat booking |
| RENT-E6-06 | Laporan transaksi & pendapatan | 5 | A15 | Filter periode, total dari `paid` |
| RENT-E6-07 | (Should) Export laporan CSV | 2 | A15 | File CSV sesuai filter |

### E7 — QA, Security & Deploy
| ID | Task | SP | AC |
|----|------|----|----|
| RENT-E7-01 | Unit test `BookingService`, `PaymentService`, transisi status | 5 | Coverage modul inti ≥ 70% |
| RENT-E7-02 | Feature test alur bus & mobil end-to-end | 8 | Booking → bayar → verifikasi → terima → WA |
| RENT-E7-03 | Test konkurensi (dua request kursi sama) | 5 | Hanya satu berhasil |
| RENT-E7-04 | Hardening: throttle, validasi upload, enkripsi NIK, `APP_DEBUG=false` | 5 | Checklist keamanan lulus |
| RENT-E7-05 | Audit responsif & aksesibilitas | 3 | Lighthouse a11y ≥ 90 |
| RENT-E7-06 | Deploy VPS (Nginx, PHP-FPM, queue worker, cron scheduler, HTTPS) | 5 | Berjalan di domain |
| RENT-E7-07 | Dokumentasi (README, panduan admin) | 3 | Setup & penggunaan jelas |
| RENT-E7-08 | UAT dengan mentor/stakeholder | 5 | Sign-off checklist terhadap ketentuan |

## 3. Progres (24 Desember 2026)

| Task | Status | Catatan |
|------|--------|---------|
| RENT-E1-01 Init proyek | Selesai | Laravel 13.48 jalan di Laragon |
| RENT-E1-02 Migrasi dan model | Selesai | 13 migration, 12 model |
| RENT-E1-04 Seeder | Selesai | Admin, katalog, kursi, jadwal, template WA |
| RENT-E1-07 Enum status | Selesai | Transisi tervalidasi di enum |
| RENT-E3-07 BookingService | Selesai | 8 test lulus |
| RENT-E3-08 Kode booking | Selesai | `RENT-YYYYMMDD-XXXX` |
| RENT-E4-05/06/08 Transisi status | Sebagian | Di level Service; belum ada tombol admin |
| RENT-E4-07 Auto-expire | Sebagian | Command ada; pendaftaran scheduler perlu dipastikan |
| RENT-E7-01/03 Test | Sebagian | Baru `BookingService` |

## 4. Urutan Prioritas Sisa Waktu

1. `PaymentService` (unggah bukti, verifikasi, tolak bukti)
2. Pasang Filament + login admin
3. Halaman customer bus: katalog, jadwal, seat map, formulir, kode booking, unggah bukti, cek booking
4. Admin Filament: pemesanan dan verifikasi pembayaran
5. Alur mobil + tiket/invoice digital
6. Master data admin, dashboard, laporan
7. WhatsApp

Poin Should (template WA, Midtrans, export CSV) dikerjakan setelah poin Must selesai.

## 5. Sprint Plan (rencana awal)

| Sprint | Fokus | Cakupan |
|--------|-------|---------|
| 1 | Foundation + Master Data | E1, E2 |
| 2 | Booking Flow | E3 |
| 3 | Pembayaran + WA + Dokumen | E4, E5 |
| 4 | Admin, QA, Deploy | E6, E7 |

## 6. Definition of Done

- Kode ter-review dan merge
- Test relevan lulus
- Acceptance criteria terpenuhi dan didemokan
- Tidak ada bug critical
- Tidak menambah dependency tanpa persetujuan (Filament sudah disetujui)
- README/dokumentasi diperbarui

## 7. Workflow Jira

```
To Do → In Progress → In Review → QA → Done
                     ↘ Blocked
```

**Labels:** `frontend`, `backend`, `db`, `wa`, `security`, `ui`
**Components:** `catalog`, `booking`, `payment`, `admin`, `notification`

## 8. Checklist Kesesuaian Ketentuan (untuk UAT)

- [ ] Customer tidak perlu registrasi/login
- [ ] 16 fitur customer (C01–C16) berjalan
- [ ] 17 fitur admin (A01–A17) berjalan
- [ ] Alur bus dan mobil dari awal hingga tiket digital
- [ ] Kode booking unik pada setiap pemesanan
- [ ] Nomor WA divalidasi dan WA terkirim
- [ ] Semua transaksi dan perubahan status tercatat di database
