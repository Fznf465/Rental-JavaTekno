<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ResolvesReportRange;
use App\Services\ReportService;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReportStats extends StatsOverviewWidget
{
    use ResolvesReportRange;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        [$from, $to] = $this->reportRange();
        $s = app(ReportService::class)->summary($from, $to);

        return [
            Stat::make('Pemesanan', $s['bookings'])
                ->description("Bus {$s['bus']} · Mobil {$s['car']} · Batal/ditolak {$s['cancelled']}"),
            Stat::make('Pendapatan', Money::rupiah($s['revenue']))
                ->description('Pemesanan yang sudah dikonfirmasi')
                ->color('success'),
            Stat::make('Menunggu verifikasi', $s['waiting_verification'])
                ->description('Saat ini, perlu diperiksa admin')
                ->color($s['waiting_verification'] > 0 ? 'warning' : 'gray'),
            Stat::make('Pemesanan aktif', $s['active'])
                ->description('Saat ini: menunggu, dikonfirmasi, berjalan'),
        ];
    }
}
