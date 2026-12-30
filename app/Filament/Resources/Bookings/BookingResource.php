<?php

namespace App\Filament\Resources\Bookings;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationLabel = 'Pemesanan';

    protected static ?string $modelLabel = 'Pemesanan';

    protected static ?string $pluralModelLabel = 'Pemesanan';

    protected static ?string $recordTitleAttribute = 'booking_code';

    /** Pemesanan dibuat customer lewat situs; admin hanya memproses. */
    public static function canCreate(): bool
    {
        return false;
    }

    /** Lencana di menu: jumlah bukti yang menunggu diperiksa. */
    public static function getNavigationBadge(): ?string
    {
        $count = Payment::where('status', PaymentStatus::WaitingVerification->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['customer', 'vehicle', 'payment', 'schedule.route', 'seats']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking_code')->label('Kode')->searchable()->sortable()->copyable(),
                TextColumn::make('customer.name')->label('Pemesan')->searchable(),
                TextColumn::make('service_type')->label('Layanan')->badge()
                    ->formatStateUsing(fn (ServiceType $state) => $state->label()),
                TextColumn::make('vehicle.name')->label('Kendaraan'),
                TextColumn::make('start_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('total_price')->label('Total')
                    ->formatStateUsing(fn ($state) => Money::rupiah($state))->sortable(),
                TextColumn::make('status')->label('Pemesanan')->badge()
                    ->formatStateUsing(fn (BookingStatus $state) => $state->label())
                    ->color(fn (BookingStatus $state) => $state->color()),
                TextColumn::make('payment.status')->label('Pembayaran')->badge()
                    ->formatStateUsing(fn (PaymentStatus $state) => $state->label())
                    ->color(fn (PaymentStatus $state) => $state->color()),
                TextColumn::make('created_at')->label('Dibuat')->since()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Status pemesanan')
                    ->options(collect(BookingStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                SelectFilter::make('service_type')->label('Layanan')
                    ->options(collect(ServiceType::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                SelectFilter::make('payment_status')->label('Status pembayaran')
                    ->options(collect(PaymentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                    ->query(fn (Builder $query, array $data) => $data['value']
                        ? $query->whereHas('payment', fn ($q) => $q->where('status', $data['value']))
                        : $query),
            ])
            ->recordActions([ViewAction::make()->label('Proses')]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pemesanan')->columns(3)->schema([
                TextEntry::make('booking_code')->label('Kode booking')->copyable(),
                TextEntry::make('status')->label('Status pemesanan')->badge()
                    ->formatStateUsing(fn (BookingStatus $state) => $state->label())
                    ->color(fn (BookingStatus $state) => $state->color()),
                TextEntry::make('total_price')->label('Total')->formatStateUsing(fn ($state) => Money::rupiah($state)),
                TextEntry::make('vehicle.name')->label('Kendaraan'),
                TextEntry::make('schedule.route.origin')->label('Asal')->placeholder('-'),
                TextEntry::make('destination')->label('Tujuan'),
                TextEntry::make('start_date')->label('Tanggal mulai')->date('d M Y'),
                TextEntry::make('end_date')->label('Tanggal selesai')->date('d M Y'),
                TextEntry::make('pickup_time')->label('Jam')->placeholder('-'),
                TextEntry::make('pickup_location')->label('Titik jemput'),
                TextEntry::make('seat_numbers')->label('Kursi')->placeholder('-')
                    ->state(fn (Booking $record) => $record->seats->sortBy(fn ($s) => (int) $s->seat_number)->pluck('seat_number')->implode(', ') ?: null),
                TextEntry::make('expires_at')->label('Batas bayar')->dateTime('d M Y H:i')->placeholder('-'),
                TextEntry::make('notes')->label('Catatan')->placeholder('-')->columnSpanFull(),
                TextEntry::make('cancel_reason')->label('Alasan batal/tolak')->placeholder('-')->columnSpanFull(),
            ]),
            Section::make('Pemesan')->columns(3)->schema([
                TextEntry::make('customer.name')->label('Nama'),
                TextEntry::make('customer.whatsapp')->label('WhatsApp'),
                TextEntry::make('customer.email')->label('Email')->placeholder('-'),
                TextEntry::make('customer_nik')->label('NIK')
                    ->state(fn (Booking $record) => $record->customer->maskedNik()),
            ]),
            Section::make('Pembayaran')->columns(3)->schema([
                TextEntry::make('payment.status')->label('Status')->badge()
                    ->formatStateUsing(fn (PaymentStatus $state) => $state->label())
                    ->color(fn (PaymentStatus $state) => $state->color()),
                TextEntry::make('payment.amount')->label('Nominal')->formatStateUsing(fn ($state) => Money::rupiah($state)),
                TextEntry::make('payment.reject_reason')->label('Alasan tolak')->placeholder('-'),
                TextEntry::make('proof_link')->label('Bukti transfer')
                    ->state(fn (Booking $record) => $record->payment?->proof_path ? 'Lihat bukti' : 'Belum diunggah')
                    ->url(fn (Booking $record) => $record->payment?->proof_path
                        ? route('admin.payment-proof', $record->payment) : null)
                    ->openUrlInNewTab(),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBookings::route('/'),
            'view' => ViewBooking::route('/{record}'),
        ];
    }
}
