# Design System — JavaTekno Rental

> Versi 3 — halaman customer memakai Tailwind CSS + Alpine.js + Blade components. Panel admin memakai komponen bawaan Filament, dengan warna utama disamakan dengan token `primary`.

## 1. Prinsip

- **Konsisten** — komponen Blade reusable
- **Mobile-first** — mayoritas customer memesan dari HP
- **Jelas & tepercaya** — harga, total, dan status selalu terlihat
- **Aksesibel** — kontras WCAG AA, label form jelas, bisa dioperasikan keyboard

## 2. Color Tokens

| Token | Hex | Penggunaan |
|-------|-----|------------|
| `--primary-600` | `#1D4ED8` | CTA utama, link |
| `--primary-100` | `#DBEAFE` | Highlight |
| `--secondary-600` | `#0F766E` | Aksen layanan bus |
| `--success` | `#16A34A` | `paid`, `confirmed`, `completed` |
| `--warning` | `#D97706` | `pending`, `waiting_verification` |
| `--info` | `#0284C7` | `ongoing` |
| `--danger` | `#DC2626` | `rejected`, `cancelled`, error |
| `--neutral-900` | `#111827` | Teks utama |
| `--neutral-500` | `#6B7280` | Teks sekunder |
| `--neutral-100` | `#F3F4F6` | Background |
| `--surface` | `#FFFFFF` | Card |

## 3. Typography

| Token | Font | Ukuran | Weight |
|-------|------|--------|--------|
| H1 | Inter | 32px | 700 |
| H2 | Inter | 24px | 600 |
| Body | Inter | 16px | 400 |
| Caption | Inter | 12px | 400 |
| Harga | Inter | 20px | 700 |

## 4. Spacing & Grid

- Base 4px (4, 8, 12, 16, 24, 32, 48)
- Container maks 1200px, grid 12 kolom, gutter 24px
- Breakpoint: `sm 640`, `md 768`, `lg 1024`, `xl 1280`

## 5. Komponen

| Komponen Blade | Varian / State | Dipakai di |
|----------------|----------------|-----------|
| `<x-button>` | primary, secondary, outline, ghost, danger; sm/md/lg; loading | Semua |
| `<x-input>` / `<x-select>` / `<x-date>` / `<x-file>` | label + helper + error | Form booking, admin |
| `<x-vehicle-card>` | mobil, bus | Katalog |
| `<x-status-badge>` | **Booking:** pending, confirmed, ongoing, completed, cancelled, rejected · **Bayar:** unpaid, waiting_verification, paid, rejected, expired | Cek booking, admin |
| `<x-stepper>` | bus 5 langkah, mobil 4 langkah | Booking |
| `<x-seat-map>` | available, selected, taken | Booking bus, admin kursi |
| `<x-price-summary>` | rincian biaya + total | Checkout, invoice |
| `<x-modal>` | konfirmasi, detail | Admin |
| `<x-table>` | sortable, pagination; mobile → card list | Admin |
| `<x-toast>` | success, error, info | Semua |
| `<x-stat-card>` | angka + label + tren | Dashboard |
| `<x-ticket>` | layout tiket/invoice siap cetak | Tiket digital |

> **Catatan admin:** `x-modal`, `x-table`, `x-stat-card`, dan `x-toast` dipakai di halaman customer. Di admin padanannya adalah Modal, Table, Stats Widget, dan Notification milik Filament, jadi tidak dibuat ulang.

> **Koreksi:** state seat `locked` dihapus dari UI customer karena kursi dikunci lewat booking `pending` (tampil sebagai *taken*). Badge disesuaikan dengan status baru (pesanan & pembayaran terpisah).

## 6. Iconography & Imagery

- Ikon: Heroicons outline 24px
- Foto kendaraan rasio 16:9, placeholder skeleton, `loading="lazy"`
- Empty state untuk katalog/jadwal kosong ("Tidak ada jadwal pada tanggal ini")

## 7. Motion

- Transisi `150ms ease-in-out`
- Skeleton loading katalog & seat map
- Micro-interaction pilih kursi (scale 1.05)

## 8. Aksesibilitas

- Semua input punya `<label>`; error dibacakan lewat `aria-describedby`
- Kontras teks ≥ 4.5:1
- Fokus terlihat (`ring-2 ring-primary-600`)
- Seat map memakai `<button>` (bukan `div`), mendukung keyboard dan `aria-pressed`
- Status tidak hanya dibedakan warna: selalu disertai teks/ikon

## 9. Print Style (Tiket & Invoice)

- Layout A5/A4 sederhana, tanpa navbar, `@media print`
- Berisi: kode booking, data pemesan (KTP dimasking), kendaraan, jadwal/tanggal, kursi, rincian biaya, status bayar
