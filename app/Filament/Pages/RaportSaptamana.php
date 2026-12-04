<?php

namespace App\Filament\Pages;

use App\Models\Week;
use App\Services\WeeklyAnalysisReportBuilder;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class RaportSaptamana extends Page
{
    protected string $view = 'filament.pages.raport-saptamana';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Raport săptămână';

    protected static ?string $title = 'Analiza săptămânii';

    protected static string|\UnitEnum|null $navigationGroup = 'Rapoarte';

    protected static ?int $navigationSort = 9;

    public string $weekFilter = '';

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $requested = request()->query('week');

        if (filled($requested) && Week::query()->whereKey($requested)->exists()) {
            $this->weekFilter = (string) $requested;
        } else {
            $nextMonday = CarbonImmutable::now()->startOfWeek()->addWeek()->toDateString();
            $this->weekFilter = (string) (Week::query()
                ->whereDate('start_date', '>=', $nextMonday)
                ->orderBy('start_date')
                ->value('id')
                ?? Week::query()->orderByDesc('start_date')->value('id') ?? '');
        }
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function updatedWeekFilter(): void
    {
        unset($this->report, $this->selectedWeek);
    }

    /** @return array<string, string> */
    public function getWeekOptionsProperty(): array
    {
        $options = [];

        foreach (Week::query()->orderByDesc('start_date')->get() as $week) {
            $options[(string) $week->id] = sprintf(
                'Săptămâna %d (%s – %s)',
                $week->week_number,
                $week->start_date->translatedFormat('d.m'),
                $week->start_date->copy()->addDays(6)->translatedFormat('d.m'),
            );
        }

        return $options;
    }

    public function getSelectedWeekProperty(): ?Week
    {
        return $this->weekFilter === '' ? null : Week::query()->find((int) $this->weekFilter);
    }

    /** @return array<string, mixed> */
    public function getReportProperty(): array
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return [
                'week' => null,
                'days' => [],
                'summary' => [
                    'days' => 0,
                    'cooked_days' => 0,
                    'catering_days' => 0,
                    'total_portions' => 0,
                    'estimated_portions' => 0,
                    'total_real_cost' => 0.0,
                    'cost_per_portion' => null,
                    'priced_days' => 0,
                    'missing_real_cost_days' => 0,
                ],
                'types' => [
                    'groups' => [
                        'gatit' => ['days' => 0, 'cost' => 0.0, 'portions' => 0, 'cost_per_portion' => null, 'missing_real_cost_days' => 0],
                        'catering' => ['days' => 0, 'cost' => 0.0, 'portions' => 0, 'cost_per_portion' => null, 'missing_real_cost_days' => 0],
                    ],
                    'cost_per_portion_difference' => null,
                    'theoretical_saving' => null,
                ],
                'deviations' => [],
                'missing_real_cost_days' => [],
                'threshold' => (float) config('oms.cost_variance_threshold_percent', 15),
                'donations' => ['money' => 0.0, 'in_kind' => 0.0, 'fund_spent' => 0.0, 'cooked_cost_without_in_kind' => 0.0, 'cooked_cost_with_in_kind' => 0.0],
                'uncoveredRoles' => [],
                'cumulative' => [
                    'days' => 0,
                    'priced_days' => 0,
                    'total_cost' => 0.0,
                    'total_portions' => 0,
                    'cost_per_portion' => null,
                    'projection_days' => 80,
                    'projected_cost' => null,
                    'projected_portions' => null,
                ],
            ];
        }

        return app(WeeklyAnalysisReportBuilder::class)->build($week);
    }

    public function pdfUrl(): ?string
    {
        $week = $this->selectedWeek;

        return $week === null ? null : route('weekly-analysis-reports.pdf', $week);
    }

    public function printUrl(): ?string
    {
        return $this->pdfUrl() === null ? null : $this->pdfUrl().'?print=1';
    }
}
