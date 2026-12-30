<?php

namespace App\Filament\Resources\Vehicles\Pages;

use App\Filament\Resources\Vehicles\VehicleResource;
use Filament\Resources\Pages\CreateRecord;
use App\Enums\ServiceType;
use App\Exceptions\SeatLayoutException;
use App\Services\SeatLayoutService;
use Filament\Notifications\Notification;

class CreateVehicle extends CreateRecord
{
    protected static string $resource = VehicleResource::class;

    /** Bus: kapasitas dihitung dari baris x kolom, bukan diketik. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (($data['type'] ?? null) === ServiceType::Bus->value) {
            $state = $this->form->getRawState();
            $data['capacity'] = (int) ($state['seat_rows'] ?? 0) * (int) ($state['seat_cols'] ?? 0);
            $data['price_per_day'] = null;
        }

        return $data;
    }

    /** Setelah bus tersimpan, buat kursinya. */
    protected function afterCreate(): void
    {
        if ($this->record->type !== ServiceType::Bus) {
            return;
        }

        $state = $this->form->getRawState();

        try {
            app(SeatLayoutService::class)->generate($this->record, (int) $state['seat_rows'], (int) $state['seat_cols']);
        } catch (SeatLayoutException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }
}
