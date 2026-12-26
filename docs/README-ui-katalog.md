# Langkah 9A — Layout customer, beranda, katalog, detail kendaraan

Mencakup RENT-E3-01 dan RENT-E3-02 (dan sebagian E3-03 / E3-05: daftar jadwal dan sisa kursi).

```
app/Services/CatalogService.php                 query katalog (baca saja)
app/Http/Controllers/HomeController.php
app/Http/Controllers/CatalogController.php
app/Support/Money.php                           350000 -> "Rp 350.000"
routes/web.php                                  MENGGANTI file bawaan (hanya berisi rute welcome)
resources/views/components/layouts/app.blade.php   <x-layouts.app>
resources/views/components/vehicle-card.blade.php  <x-vehicle-card>
resources/views/home.blade.php
resources/views/catalog/index.blade.php
resources/views/catalog/show.blade.php
tests/Feature/CatalogPagesTest.php              7 test
```

## Cara memasang

**1. Salin file.** Salin folder `app`, `resources`, `routes`, dan `tests` ke proyek (gabungkan).
`routes/web.php` akan tertimpa: itu disengaja karena isinya baru berupa rute welcome bawaan Laravel.
Kalau Anda sudah menambah rute sendiri di sana, simpan dulu salinannya.

**2. Pasang Alpine.js** (untuk menu di HP):

```
npm install alpinejs
```

Buka `resources/js/app.js`, tambahkan di bawah baris `import './bootstrap';`:

```js
import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();
```

**3. Tambahkan warna desain** di `resources/css/app.css`. Cari blok `@theme { ... }` yang sudah ada,
lalu tambahkan empat baris warna ini **di dalamnya** (jangan membuat blok `@theme` kedua):

```css
@theme {
    /* ...isi yang sudah ada tetap dibiarkan... */
    --color-primary-100: #dbeafe;
    --color-primary-600: #1d4ed8;
    --color-primary-700: #1e40af;
    --color-secondary-600: #0f766e;
}
```

Lalu di baris paling bawah file yang sama:

```css
[x-cloak] { display: none !important; }
```

**4. Jalankan dan lihat.** Dua terminal:

```
npm run dev
php artisan serve
```

Buka:
- `http://localhost:8000` — beranda
- `http://localhost:8000/layanan/bus` dan `/layanan/mobil` — katalog
- klik salah satu kendaraan — halaman detail (bus menampilkan jadwal dan sisa kursi)

**5. Jalankan test:**

```
php artisan test --filter=CatalogPagesTest
php artisan test
```

Harapan: **7 passed**, dan seluruh test tetap hijau.

**6. Commit:**

```
git add .
git commit -m "feat: halaman customer (beranda, katalog, detail kendaraan)"
git push
```

## Yang belum aktif (sengaja, ada di bagian berikutnya)

Tombol "Pilih kursi", "Sewa mobil ini", dan menu "Cek Booking" mengarah ke `/booking/create` dan `/cek-booking`.
Dua halaman itu dibuat di langkah 9B dan 9C, jadi untuk sementara akan menampilkan 404. Itu normal.

Foto kendaraan belum ada (kolom `photo_path` kosong dari seeder), jadi kartu menampilkan kotak biru sebagai
pengganti. Foto akan diunggah lewat panel admin; saat itu jalankan sekali `php artisan storage:link`.

## Cara menjelaskan bagian ini saat presentasi

- **Controller tipis:** `CatalogController` hanya menerima permintaan, memanggil `CatalogService`, dan memilih view.
  Query-nya ada di service.
- **Komponen Blade:** `<x-vehicle-card>` ditulis sekali dan dipakai di beranda dan katalog.
- **Sisa kursi:** dihitung `AvailabilityService` dari tabel `booking_seats`, sama persis dengan yang dipakai saat
  checkout, jadi angkanya tidak bisa berbeda dari aturan pemesanan.
- **Hanya yang aktif dan relevan:** kendaraan nonaktif tidak tampil (halaman detailnya 404), dan jadwal yang sudah
  lewat atau berstatus bukan `open` tidak ditampilkan.

## Batasan

- Belum dijalankan terhadap Laravel di workspace saya (tidak bisa mengunduh Laravel); baru dicek sintaks PHP-nya.
  Template Blade baru benar-benar teruji saat Anda membukanya di browser dan menjalankan test.
- Jumlah kursi tersisa dihitung per jadwal (satu query per jadwal). Untuk 10 jadwal per halaman ini cukup.
