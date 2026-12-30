<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ResolvesReportRange;
use App\Models\Vehicle;
use App\Services\ReportService;
use App\Support\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Laporan: pendapatan dan jumlah pemesanan per kendaraan pada rentang terpilih. */
class VehicleRevenueTable extends TableWidget
{
    use ResolvesReportRange;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        [$from, $to] = $this->reportRange();
        $statuses = app(ReportService::class)->revenueValues();

        $constraint = fn ($q) => $q->whereBetween('created_at', [$from, $to])->whereIn('status', $statuses);

        return $table
            ->heading('Pendapatan per kendaraan')
            ->query(
                Vehicle::query()
                    ->with('category')
                    ->withCount(['bookings as confirmed_count' => $constraint])
                    ->withSum(['bookings as revenue' => $constraint], 'total_price')
                    ->having('confirmed_count', '>', 0)
                    ->orderByDesc('revenue')
            )
            ->columns([
                TextColumn::make('name')->label('Kendaraan'),
                TextColumn::make('category.name')->label('Kategori'),
                TextColumn::make('confirmed_count')->label('Pemesanan'),
                TextColumn::make('revenue')->label('Pendapatan')->formatStateUsing(fn ($state) => Money::rupiah((int) $state)),
            ])
            ->emptyStateHeading('Belum ada pendapatan pada rentang ini')
            ->paginated(false);
    }
}
