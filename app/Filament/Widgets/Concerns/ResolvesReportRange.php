<?php

namespace App\Filament\Widgets\Concerns;

use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/** Membaca rentang tanggal dari filter dashboard (dengan nilai bawaan dan pembatasan). */
trait ResolvesReportRange
{
    use InteractsWithPageFilters;

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    protected function reportRange(): array
    {
        return app(ReportService::class)->range(
            $this->pageFilters['startDate'] ?? null,
            $this->pageFilters['endDate'] ?? null,
        );
    }
}
