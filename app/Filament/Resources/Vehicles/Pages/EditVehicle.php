<?php

namespace App\Filament\Resources\Vehicles\Pages;

use App\Filament\Resources\Vehicles\VehicleResource;
use Filament\Resources\Pages\EditRecord;
use App\Enums\ServiceType;
use App\Exceptions\SeatLayoutException;
use App\Services\SeatLayoutService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

class EditVehicle extends EditRecord
{
    protected static string $resource = VehicleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('resetSeats')
                ->label('Atur ulang kursi')
                ->icon('heroicon-o-squares-2x2')
                ->color('gray')
                ->visible(fn () => $this->record->type === ServiceType::Bus)
                ->modalDescription('Hanya bisa selama kursi bus ini belum pernah dipesan. Semua kursi lama diganti.')
                ->schema([
                    TextInput::make('rows')->label('Jumlah baris')->numeric()->required()
                        ->minValue(1)->maxValue(SeatLayoutService::MAX_ROWS),
                    TextInput::make('cols')->label('Kursi per baris')->numeric()->required()
                        ->minValue(1)->maxValue(SeatLayoutService::MAX_COLS),
                ])
                ->action(function (array $data) {
                    try {
                        $count = app(SeatLayoutService::class)->generate($this->record, (int) $data['rows'], (int) $data['cols']);
                    } catch (SeatLayoutException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();

                        return;
                    }

                    $this->record->refresh();
                    $this->fillForm();
                    Notification::make()->title("{$count} kursi dibuat ulang.")->success()->send();
                }),
        ];
    }
}
