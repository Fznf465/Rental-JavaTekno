<?php

namespace App\Filament\Resources\Schedules;

use App\Enums\ServiceType;
use App\Filament\Resources\Schedules\Pages\CreateSchedule;
use App\Filament\Resources\Schedules\Pages\EditSchedule;
use App\Filament\Resources\Schedules\Pages\ListSchedules;
use App\Models\Schedule;
use App\Models\TravelRoute;
use App\Models\Vehicle;
use App\Support\Money;
use BackedEnum;
use Carbon\Carbon;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ScheduleResource extends Resource
{
    public const STATUSES = ['open' => 'Dibuka', 'closed' => 'Ditutup', 'departed' => 'Sudah berangkat'];

    protected static ?string $model = Schedule::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Jadwal bus';

    protected static ?string $modelLabel = 'Jadwal';

    protected static ?string $pluralModelLabel = 'Jadwal bus';

    /** Jadwal punya riwayat pemesanan: tutup saja (status), jangan hapus. */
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
        return parent::getEloquentQuery()->with(['vehicle', 'route'])->withCount('bookingSeats');
    }

    /** Jadwal yang sudah punya pemesanan: kendaraan/rute/waktu dikunci agar pemesanan tidak jadi janggal. */
    private static function locked(?Schedule $record): bool
    {
        return $record?->bookingSeats()->exists() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('vehicle_id')->label('Bus')->required()
                ->options(fn () => Vehicle::active()->ofType(ServiceType::Bus)->orderBy('name')->pluck('name', 'id'))
                ->disabled(fn (?Schedule $record) => self::locked($record))
                ->dehydrated(),
            Select::make('route_id')->label('Rute')->required()
                ->options(fn () => TravelRoute::where('is_active', true)->orderBy('origin')->get()
                    ->mapWithKeys(fn ($r) => [$r->id => $r->origin.' → '.$r->destination]))
                ->disabled(fn (?Schedule $record) => self::locked($record))
                ->dehydrated(),
            DatePicker::make('departure_date')->label('Tanggal berangkat')->required()
                ->minDate(fn (string $operation) => $operation === 'create' ? today() : null)
                ->disabled(fn (?Schedule $record) => self::locked($record))
                ->dehydrated(),
            TimePicker::make('departure_time')->label('Jam berangkat')->required()
                ->dehydrateStateUsing(fn ($state) => $state ? Carbon::parse($state)->format('H:i:s') : null)
                ->disabled(fn (?Schedule $record) => self::locked($record))
                ->dehydrated()
                ->rules([
                    fn (Get $get, ?Schedule $record) => function (string $attribute, mixed $value, Closure $fail) use ($get, $record) {
                        $duplicate = Schedule::query()
                            ->where('vehicle_id', $get('vehicle_id'))
                            ->whereDate('departure_date', $get('departure_date'))
                            ->where('departure_time', Carbon::parse($value)->format('H:i:s'))
                            ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                            ->exists();

                        if ($duplicate) {
                            $fail('Bus ini sudah punya jadwal pada tanggal dan jam yang sama.');
                        }
                    },
                ]),
            TextInput::make('price_per_seat')->label('Tarif per kursi')->numeric()->prefix('Rp')->required()->minValue(1)
                ->helperText('Perubahan tarif hanya berlaku untuk pemesanan baru.'),
            Select::make('status')->label('Status')->required()->default('open')->options(self::STATUSES),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('departure_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('departure_time')->label('Jam')->formatStateUsing(fn ($state) => substr((string) $state, 0, 5)),
                TextColumn::make('vehicle.name')->label('Bus')->searchable(),
                TextColumn::make('route')->label('Rute')
                    ->state(fn (Schedule $record) => $record->route->origin.' → '.$record->route->destination),
                TextColumn::make('price_per_seat')->label('Tarif/kursi')->formatStateUsing(fn ($state) => Money::rupiah($state)),
                TextColumn::make('booking_seats_count')->label('Kursi terisi'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => self::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'open' => 'success',
                        'closed' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('departure_date', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Status')->options(self::STATUSES),
                SelectFilter::make('vehicle_id')->label('Bus')
                    ->options(fn () => Vehicle::ofType(ServiceType::Bus)->orderBy('name')->pluck('name', 'id')),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSchedules::route('/'),
            'create' => CreateSchedule::route('/create'),
            'edit' => EditSchedule::route('/{record}/edit'),
        ];
    }
}
