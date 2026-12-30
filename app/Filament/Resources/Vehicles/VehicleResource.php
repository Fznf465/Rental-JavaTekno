<?php

namespace App\Filament\Resources\Vehicles;

use App\Enums\ServiceType;
use App\Filament\Resources\Vehicles\Pages\CreateVehicle;
use App\Filament\Resources\Vehicles\Pages\EditVehicle;
use App\Filament\Resources\Vehicles\Pages\ListVehicles;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\SeatLayoutService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Kendaraan';

    protected static ?string $modelLabel = 'Kendaraan';

    protected static ?string $pluralModelLabel = 'Kendaraan';

    protected static ?string $recordTitleAttribute = 'name';

    /** Kendaraan dirujuk pemesanan dan jadwal: nonaktifkan (is_active), jangan hapus. */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->label('Jenis')->required()->live()
                ->options(collect(ServiceType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()]))
                // Mengganti jenis setelah dibuat merusak kursi/jadwal/pemesanan.
                ->disabled(fn (string $operation) => $operation === 'edit')
                ->dehydrated(),
            Select::make('category_id')->label('Kategori')->required()
                ->options(fn (Get $get) => VehicleCategory::where('service_type', $get('type'))->orderBy('name')->pluck('name', 'id')),
            TextInput::make('name')->label('Nama')->required()->maxLength(100),
            TextInput::make('plate_number')->label('Plat nomor')->maxLength(20)
                ->unique(ignoreRecord: true)
                ->validationMessages(['unique' => 'Plat nomor ini sudah terdaftar.']),

            // Mobil
            TextInput::make('capacity')->label('Kapasitas (penumpang)')->numeric()->minValue(1)->maxValue(20)
                ->required(fn (Get $get) => $get('type') === ServiceType::Car->value)
                ->visible(fn (Get $get) => $get('type') === ServiceType::Car->value),
            TextInput::make('price_per_day')->label('Tarif per hari')->numeric()->prefix('Rp')->minValue(1)
                ->required(fn (Get $get) => $get('type') === ServiceType::Car->value)
                ->visible(fn (Get $get) => $get('type') === ServiceType::Car->value),

            // Bus: kursi dibuat dari baris x kolom saat bus pertama disimpan.
            TextInput::make('seat_rows')->label('Jumlah baris kursi')->numeric()
                ->minValue(1)->maxValue(SeatLayoutService::MAX_ROWS)
                ->required(fn (Get $get, string $operation) => $operation === 'create' && $get('type') === ServiceType::Bus->value)
                ->visible(fn (Get $get, string $operation) => $operation === 'create' && $get('type') === ServiceType::Bus->value)
                ->dehydrated(false),
            TextInput::make('seat_cols')->label('Kursi per baris')->numeric()
                ->minValue(1)->maxValue(SeatLayoutService::MAX_COLS)
                ->helperText('Contoh: 4 kolom = 2 kursi kiri dan 2 kursi kanan dengan lorong di tengah.')
                ->required(fn (Get $get, string $operation) => $operation === 'create' && $get('type') === ServiceType::Bus->value)
                ->visible(fn (Get $get, string $operation) => $operation === 'create' && $get('type') === ServiceType::Bus->value)
                ->dehydrated(false),
            TextInput::make('capacity_readonly')->label('Jumlah kursi')
                ->visible(fn (Get $get, string $operation) => $operation === 'edit' && $get('type') === ServiceType::Bus->value)
                ->disabled()->dehydrated(false)
                ->afterStateHydrated(fn (TextInput $component, ?Model $record) => $component->state($record?->capacity))
                ->helperText('Ubah lewat tombol "Atur ulang kursi" di bagian atas halaman.'),

            TagsInput::make('facilities')->label('Fasilitas')->placeholder('Ketik lalu Enter'),
            FileUpload::make('photo_path')->label('Foto')->image()
                ->disk('public')->directory('vehicles')->visibility('public')
                ->maxSize(2048)->helperText('JPG/PNG/WEBP, maksimal 2 MB.'),
            Toggle::make('is_active')->label('Aktif (tampil di situs)')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo_path')->label('Foto')->disk('public')->square(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('type')->label('Jenis')->badge()
                    ->formatStateUsing(fn (ServiceType $state) => $state->label()),
                TextColumn::make('category.name')->label('Kategori'),
                TextColumn::make('plate_number')->label('Plat')->placeholder('-')->searchable(),
                TextColumn::make('capacity')->label('Kapasitas')
                    ->formatStateUsing(fn ($state, $record) => $state.($record->type === ServiceType::Bus ? ' kursi' : ' orang')),
                TextColumn::make('price_per_day')->label('Tarif/hari')->placeholder('-')
                    ->formatStateUsing(fn ($state) => Money::rupiah($state))
                    // Bus ditarif per kursi di setiap jadwal, jadi kolom ini hanya untuk tab Mobil.
                    ->visible(fn ($livewire) => ($livewire->activeTab ?? null) !== 'bus'),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->defaultSort('name')
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVehicles::route('/'),
            'create' => CreateVehicle::route('/create'),
            'edit' => EditVehicle::route('/{record}/edit'),
        ];
    }
}
