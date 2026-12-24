# Design Pattern — JavaTekno Rental

> Versi 2 — disesuaikan dengan Laravel monolit dan aturan proyek: **controller tipis, logika di Services**.

## 1. Backend

| Pattern | Penerapan | Catatan |
|---------|-----------|---------|
| MVC + Service Layer | Controller → Service → Model | Controller hanya validasi (Form Request), panggil service, return view/redirect |
| Service Class | `BookingService`, `AvailabilityService`, `PaymentService`, `NotificationService`, `ReportService`, `InvoiceService` | Semua business rule ada di sini |
| Form Request / DTO | `StoreBookingRequest`, `UploadProofRequest`, `CheckBookingRequest` | Validasi WA, KTP, file |
| Enum | `BookingStatus`, `PaymentStatus`, `ServiceType` | Pengganti boolean/string liar |
| State (ringan) | Method `canTransitionTo()` pada enum + `BookingService::transition()` | Mencatat `booking_status_logs` di satu tempat |
| Strategy | `PaymentMethod` → `ManualTransferHandler`, `MidtransSnapHandler` | Metode bayar baru tanpa ubah alur |
| Adapter | `WhatsAppAdapter` → `FonnteAdapter`, `WablasAdapter` | Ganti provider lewat config |
| Observer / Event | `BookingCreated`, `PaymentVerified`, `BookingConfirmed` → listener kirim WA | Notifikasi terpisah dari alur utama |
| Job / Queue | `SendWhatsAppMessage` (retry + backoff) | Driver database; hasil dicatat di `whatsapp_logs` |
| Factory (kecil) | `BookingCodeGenerator` | `RENT-YYYYMMDD-XXXX`, retry jika bentrok |
| Policy / Middleware | `EnsureUserIsAdmin`, `throttle` | Proteksi admin & endpoint publik |
| Scheduler | `ExpirePendingBookings` | Auto-cancel & lepas kursi |

> **Koreksi:** Repository Pattern dihapus (Eloquent sudah cukup, menambah lapisan tanpa manfaat di skala ini). Factory/Decorator/Template Method generik dikurangi agar tidak over-engineering.

### Pola Anti Double-Booking

```php
DB::transaction(function () use ($data) {
    $schedule = Schedule::whereKey($data['schedule_id'])->lockForUpdate()->firstOrFail();
    // cek kursi belum terpakai -> buat booking + booking_seats
    // pelanggaran UNIQUE(schedule_id, seat_id) => rollback + pesan "kursi sudah dipesan"
});
```

### Pola Transisi Status

```php
$this->bookingService->transition($booking, BookingStatus::Confirmed, actor: $admin);
// validasi transisi -> update -> tulis booking_status_logs -> dispatch event
```

## 2. Frontend (Blade + Alpine untuk customer, Filament untuk admin)

| Pattern | Penerapan |
|---------|-----------|
| Blade Component | `x-vehicle-card`, `x-seat-map`, `x-stepper`, `x-status-badge`, `x-price-summary`, `x-ticket` |
| Alpine Component (`x-data`) | State seat map (kursi dipilih, total harga), stepper |
| Progressive Enhancement | Form tetap bisa submit tanpa JS; Alpine hanya memperkaya |
| Partial / Layout | Layout `guest`, `admin` terpisah |
| Fetch Wrapper kecil | Ambil `/jadwal/{id}/kursi` (JSON) untuk refresh ketersediaan |
| Filament Resource + Action | Admin: satu Resource per tabel; Action (Terima, Tolak, Verifikasi) hanya memanggil Service |

## 3. Integrasi

- **Idempotency:** token form sekali pakai pada `POST /booking` (cegah double submit).
- **Webhook Midtrans (Should):** verifikasi signature; proses idempoten berdasarkan `midtrans_order_id`.
- **Outbox sederhana:** pesan WA ditulis ke `whatsapp_logs` (`queued`) lalu job mengirim dan memperbarui status; admin bisa *resend*.

## 4. Anti-Pattern yang Dihindari

- Logika bisnis di controller, Blade, atau Action Filament.
- Mengubah kolom `status` langsung dari Filament (selalu lewat `BookingService` / `PaymentService`).
- Query di view.
- Status sebagai beberapa boolean (`is_paid`, `is_confirmed`) — pakai enum.
- File bukti bayar disimpan di folder publik.
- Menambah dependency tanpa persetujuan.
- Mengambil data tanggal sebagai `DATETIME` padahal cukup `DATE`.
- Menampilkan NIK utuh di UI/tiket.
