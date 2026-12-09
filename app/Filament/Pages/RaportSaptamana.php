<?php

namespace App\Filament\Pages;

use App\Models\Week;
use App\Services\WeeklyAnalysisReportBuilder;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class RaportSaptamana extends Page
{
    protected string $view = 'filament.pages.raport-saptamana';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?string $navigationLabel = 'Raport saptamana';

    protected static ?string $title = 'Raport saptamana - Dashboard executiv';

    protected static string|UnitEnum|null $navigationGroup = 'Rapoarte';

    protected static ?int $navigationSort = 1;

    public ?int $weekId = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->weekId = $this->weeksQuery()->orderByDesc('start_date')->value('id');
    }

    public function updatedWeekId(): void
    {
        // Reluare automata prin proprietate calculata.
    }

    public function getWeeksProperty(): Collection
    {
        return $this->weeksQuery()->orderByDesc('start_date')->get();
    }

    public function getWeekOptionsProperty(): array
    {
        return $this->weeks
            ->mapWithKeys(fn (Week $week): array => [$week->id => $this->weekLabel($week)])
            ->all();
    }

    public function getReportProperty(): ?array
    {
        $week = $this->selectedWeek();
        if ($week === null) {
            return null;
        }

        return app(WeeklyAnalysisReportBuilder::class)->build($week);
    }

    public function pdfUrl(): ?string
    {
        $week = $this->selectedWeek();

        return $week ? route('weekly-analysis-reports.pdf', $week) : null;
    }

    public function printUrl(): ?string
    {
        $week = $this->selectedWeek();

        return $week ? route('weekly-analysis-reports.pdf', ['week' => $week, 'print' => 1]) : null;
    }

    public function selectedWeek(): ?Week
    {
        $query = $this->weeksQuery();

        if ($this->weekId !== null) {
            $week = (clone $query)->whereKey($this->weekId)->first();
            if ($week !== null) {
                return $week;
            }
        }

        return $query->orderByDesc('start_date')->first();
    }

    private function weekLabel(Week $week): string
    {
        $label = 'S'.((int) $week->week_number).'  -  '.$week->date_range;

        return $week->label ? $label.' ('.$week->label.')' : $label;
    }

    private function weeksQuery()
    {
        return Week::query();
    }
}
