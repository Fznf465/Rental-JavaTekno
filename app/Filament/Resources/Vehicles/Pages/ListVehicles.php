<?php

namespace App\Filament\Resources\Vehicles\Pages;

use App\Enums\ServiceType;
use App\Filament\Resources\Vehicles\VehicleResource;
use App\Models\Vehicle;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListVehicles extends ListRecords
{
    protected static string $resource = VehicleResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    /** Bus dan mobil ditampilkan terpisah: kolom dan aturannya berbeda. */
    public function getTabs(): array
    {
        return [
            'bus' => Tab::make('Bus')
                ->icon('heroicon-o-truck')
                ->badge(Vehicle::ofType(ServiceType::Bus)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', ServiceType::Bus->value)),
            'mobil' => Tab::make('Mobil')
                ->icon('heroicon-o-key')
                ->badge(Vehicle::ofType(ServiceType::Car)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', ServiceType::Car->value)),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'bus';
    }
}
