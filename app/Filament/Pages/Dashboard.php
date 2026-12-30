<?php

namespace App\Filament\Pages;

use Filament\Forms\Components\DatePicker;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Dashboard sekaligus laporan: semua angka mengikuti rentang tanggal di bagian atas. */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Dashboard dan laporan';

    protected static ?string $navigationLabel = 'Dashboard';

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Rentang tanggal laporan')
                ->description('Berdasarkan tanggal pemesanan dibuat. Maksimal 92 hari.')
                ->schema([
                    DatePicker::make('startDate')->label('Dari')->default(now()->startOfMonth()->toDateString())->maxDate(now()),
                    DatePicker::make('endDate')->label('Sampai')->default(now()->toDateString())->maxDate(now()),
                ])
                ->columns(2),
        ]);
    }
}
