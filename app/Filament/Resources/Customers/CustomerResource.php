<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Models\Customer;
use App\Services\ReportService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Data pelanggan: hanya dibaca. Pelanggan terbentuk otomatis saat memesan. */
class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Pelanggan';

    protected static ?string $modelLabel = 'Pelanggan';

    protected static ?string $pluralModelLabel = 'Pelanggan';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $statuses = app(ReportService::class)->revenueValues();

        return parent::getEloquentQuery()
            ->withCount('bookings')
            ->withSum(['bookings as total_spent' => fn ($q) => $q->whereIn('status', $statuses)], 'total_price');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('whatsapp')->label('WhatsApp')->searchable(),
                TextColumn::make('email')->label('Email')->placeholder('-')->searchable(),
                // NIK tidak ditampilkan utuh dan tidak bisa dicari.
                TextColumn::make('nik')->label('NIK')->state(fn (Customer $record) => $record->maskedNik()),
                TextColumn::make('bookings_count')->label('Pemesanan')->sortable(),
                TextColumn::make('total_spent')->label('Total belanja')->sortable()
                    ->formatStateUsing(fn ($state) => Money::rupiah((int) $state)),
                TextColumn::make('created_at')->label('Terdaftar')->since()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([ViewAction::make()->label('Lihat')]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pelanggan')->columns(3)->schema([
                TextEntry::make('name')->label('Nama'),
                TextEntry::make('whatsapp')->label('WhatsApp'),
                TextEntry::make('email')->label('Email')->placeholder('-'),
                TextEntry::make('nik')->label('NIK')->state(fn (Customer $record) => $record->maskedNik()),
                TextEntry::make('bookings_count')->label('Jumlah pemesanan'),
                TextEntry::make('total_spent')->label('Total belanja (terkonfirmasi)')
                    ->formatStateUsing(fn ($state) => Money::rupiah((int) $state)),
                TextEntry::make('recent')->label('Pemesanan terakhir')->columnSpanFull()->bulleted()
                    ->state(fn (Customer $record) => $record->bookings()->latest()->limit(5)->get()
                        ->map(fn ($b) => $b->booking_code.' · '.$b->status->label())->all()),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'view' => ViewCustomer::route('/{record}'),
        ];
    }
}
