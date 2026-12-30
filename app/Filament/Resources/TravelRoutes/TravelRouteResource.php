<?php

namespace App\Filament\Resources\TravelRoutes;

use App\Filament\Resources\TravelRoutes\Pages\CreateTravelRoute;
use App\Filament\Resources\TravelRoutes\Pages\EditTravelRoute;
use App\Filament\Resources\TravelRoutes\Pages\ListTravelRoutes;
use App\Models\TravelRoute;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class TravelRouteResource extends Resource
{
    protected static ?string $model = TravelRoute::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Rute';

    protected static ?string $modelLabel = 'Rute';

    protected static ?string $pluralModelLabel = 'Rute';

    /** Rute dipakai jadwal (FK restrict): nonaktifkan, jangan hapus. */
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
            TextInput::make('origin')->label('Asal')->required()->maxLength(100),
            TextInput::make('destination')->label('Tujuan')->required()->maxLength(100)
                ->different('origin')
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('origin', $get('origin')))
                ->validationMessages([
                    'unique' => 'Rute asal-tujuan ini sudah ada.',
                    'different' => 'Tujuan tidak boleh sama dengan asal.',
                ]),
            TextInput::make('distance_km')->label('Jarak (km)')->numeric()->minValue(1)->maxValue(5000),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('origin')->label('Asal')->searchable()->sortable(),
                TextColumn::make('destination')->label('Tujuan')->searchable()->sortable(),
                TextColumn::make('distance_km')->label('Jarak')->suffix(' km')->placeholder('-'),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->defaultSort('origin')
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTravelRoutes::route('/'),
            'create' => CreateTravelRoute::route('/create'),
            'edit' => EditTravelRoute::route('/{record}/edit'),
        ];
    }
}
