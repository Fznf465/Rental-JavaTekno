<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use App\Support\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Daftar kerja admin: bukti transfer yang menunggu diperiksa (terlama dulu). */
class NeedsAttentionTable extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Perlu diperiksa: bukti menunggu verifikasi')
            ->query(
                Booking::query()
                    ->with(['customer', 'vehicle', 'payment'])
                    ->where('status', BookingStatus::Pending->value)
                    ->whereHas('payment', fn ($q) => $q->where('status', PaymentStatus::WaitingVerification->value))
                    ->oldest('updated_at')
            )
            ->columns([
                TextColumn::make('booking_code')->label('Kode'),
                TextColumn::make('customer.name')->label('Pemesan'),
                TextColumn::make('vehicle.name')->label('Kendaraan'),
                TextColumn::make('total_price')->label('Total')->formatStateUsing(fn ($state) => Money::rupiah($state)),
                TextColumn::make('updated_at')->label('Diperbarui')->since(),
            ])
            ->recordUrl(fn (Booking $record) => BookingResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('Tidak ada bukti yang menunggu')
            ->paginated(false);
    }
}
