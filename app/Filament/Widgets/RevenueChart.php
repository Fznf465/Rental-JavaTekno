<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ResolvesReportRange;
use App\Services\ReportService;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    use ResolvesReportRange;

    protected ?string $heading = 'Pendapatan per hari';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        [$from, $to] = $this->reportRange();
        $days = app(ReportService::class)->revenueByDay($from, $to);

        return [
            'datasets' => [['label' => 'Pendapatan (Rp)', 'data' => array_values($days)]],
            'labels' => array_map(fn (string $d) => Carbon::parse($d)->format('d M'), array_keys($days)),
        ];
    }
}
