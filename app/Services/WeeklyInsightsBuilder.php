<?php

namespace App\Services;

use App\Models\DailyMeal;
use App\Models\FoodFundTransaction;
use App\Models\Week;

/**
 * Concluzii simple, bazate pe reguli, pentru raportul „Analiza săptămânii”.
 *
 * Nu inventează nimic: fiecare frază vine din cifre existente în raport sau în
 * baza de date. Include și o estimare a poverii financiare pe congregațiile
 * care gătesc (câte ture are fiecare în proiect).
 */
class WeeklyInsightsBuilder
{
    private const EXPENSIVE_FACTOR = 1.3;

    private const ABOVE_AVERAGE_FACTOR = 1.15;

    /**
     * @param  array<string, mixed>  $report
     * @return array{done: list<string>, improve: list<string>, burden: array<string, mixed>}
     */
    public function build(Week $week, array $report): array
    {
        $burden = $this->burden($report);

        return [
            'done' => $this->done($week, $report),
            'improve' => $this->improve($week, $report, $burden),
            'burden' => $burden,
        ];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return list<string>
     */
    private function done(Week $week, array $report): array
    {
        $summary = $report['summary'] ?? [];
        $lines = [];

        $lines[] = sprintf(
            'Săptămâna %d: %d zile gătite și %d cu catering, %d porții servite.',
            $week->week_number,
            (int) ($summary['cooked_days'] ?? 0),
            (int) ($summary['catering_days'] ?? 0),
            (int) ($summary['total_portions'] ?? 0),
        );

        if (($summary['cost_per_portion'] ?? null) !== null) {
            $lines[] = sprintf(
                'Cost real: %s RON, în medie %s RON pe porție.',
                $this->money((float) $summary['total_real_cost']),
                $this->money((float) $summary['cost_per_portion']),
            );
        }

        $inKind = (float) ($report['donations']['in_kind'] ?? 0);
        $money = (float) ($report['donations']['money'] ?? 0);

        if ($money > 0 || $inKind > 0) {
            $lines[] = sprintf(
                'Sprijin primit în săptămână: %s RON în bani și produse în valoare de %s RON.',
                $this->money($money),
                $this->money($inKind),
            );
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $burden
     * @return list<string>
     */
    private function improve(Week $week, array $report, array $burden): array
    {
        $lines = [];
        $summary = $report['summary'] ?? [];
        $days = collect($report['days'] ?? []);
        $weekAverage = $summary['cost_per_portion'] ?? null;
        $projectAverage = $report['cumulative']['cost_per_portion'] ?? null;

        if (($summary['missing_real_cost_days'] ?? 0) > 0) {
            $lines[] = sprintf(
                '%d zile nu au cost real introdus. Completează-l ca analiza să fie corectă.',
                (int) $summary['missing_real_cost_days'],
            );
        }

        if ($weekAverage !== null && $projectAverage !== null && $report['cumulative']['priced_days'] > ($summary['priced_days'] ?? 0)
            && $weekAverage > $projectAverage * self::ABOVE_AVERAGE_FACTOR) {
            $lines[] = sprintf(
                'Costul pe porție al săptămânii (%s RON) este peste media proiectului (%s RON).',
                $this->money((float) $weekAverage),
                $this->money((float) $projectAverage),
            );
        }

        if ($weekAverage !== null) {
            $expensive = $days
                ->filter(fn (array $day): bool => $day['has_real_cost'] && $day['portions'] > 0)
                ->map(fn (array $day): array => $day + ['per_portion' => (float) $day['real_cost'] / $day['portions']])
                ->filter(fn (array $day): bool => $day['per_portion'] > (float) $weekAverage * self::EXPENSIVE_FACTOR)
                ->sortByDesc('per_portion');

            foreach ($expensive as $day) {
                $isCatering = $day['type'] === 'catering';
                $lines[] = sprintf(
                    '%s (%s): %s RON pe porție la %d persoane (media săptămânii: %s RON). %s',
                    $day['label'],
                    $isCatering ? 'catering'.($day['catering_supplier'] ? ', '.$day['catering_supplier'] : '') : 'gătit',
                    $this->money($day['per_portion']),
                    $day['portions'],
                    $this->money((float) $weekAverage),
                    $isCatering
                        ? 'Compară cu alți furnizori sau caută cine să gătească în ziua aceasta.'
                        : 'Verifică dacă s-a cumpărat pentru mai mulți decât au venit sau dacă meniul poate fi mai ieftin.',
                );
            }
        }

        $groups = $report['types']['groups'] ?? [];
        $cateringPerPortion = $groups['catering']['cost_per_portion'] ?? null;
        $cookedPerPortion = $groups['gatit']['cost_per_portion'] ?? null;

        if ($cateringPerPortion !== null && $cookedPerPortion !== null && $cateringPerPortion > $cookedPerPortion) {
            $lines[] = sprintf(
                'Cateringul costă cu %s RON mai mult pe porție decât gătitul. Dacă este posibil, caută o congregație care să gătească în aceste zile.',
                $this->money((float) $cateringPerPortion - (float) $cookedPerPortion),
            );
        }

        $withoutSupplier = collect($report['catering_suppliers'] ?? [])->firstWhere('supplier', null);

        if ($withoutSupplier !== null) {
            $lines[] = sprintf(
                '%d zile cu catering nu au furnizorul completat. Notează de unde s-a comandat ca să putem compara prețurile.',
                $withoutSupplier['days'],
            );
        }

        if ((float) ($report['donations']['in_kind'] ?? 0) <= 0 && $weekAverage !== null) {
            $lines[] = 'Nu s-au înregistrat donații în natură în această săptămână. Produsele aduse de congregațiile de sprijin (fructe, gustări, legume) reduc direct costul.';
        }

        if (count($report['uncoveredRoles'] ?? []) > 0) {
            $lines[] = sprintf('%d zile au roluri neacoperite; acoperirea lor evită cumpărături și transport de urgență.', count($report['uncoveredRoles']));
        }

        if (($burden['available'] ?? false) && ($burden['deficit'] ?? 0) > 0) {
            $lines[] = sprintf(
                'La ritmul actual proiectul ar costa aproximativ %s RON, iar sumele primite în fond sunt %s RON. Lipsesc aproximativ %s RON; dacă nu se strâng donații, diferența ajunge la congregațiile care gătesc.',
                $this->money((float) $burden['projected_total']),
                $this->money((float) $burden['fund_income']),
                $this->money((float) $burden['deficit']),
            );
        }

        $cooking = $week->cookingCongregation;

        if ($cooking !== null && ($burden['available'] ?? false)) {
            $row = collect($burden['rows'])->firstWhere('congregation_id', $cooking->id);

            if ($row !== null) {
                $lines[] = sprintf(
                    '%s gătește de %d ori în proiect. Cost mediu estimat pe tură: %s RON.',
                    $cooking->name,
                    $row['turns'],
                    $this->money((float) $burden['avg_week_cost']),
                );
            }
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<string, mixed>
     */
    private function burden(array $report): array
    {
        $priced = (int) ($report['cumulative']['priced_days'] ?? 0);

        if ($priced === 0) {
            return ['available' => false, 'rows' => []];
        }

        $weeks = Week::query()->with('cookingCongregation')->get();
        $totalWeeks = max(1, $weeks->count());
        $totalDays = DailyMeal::query()->where('exclude_from_reports', false)->count();
        $avgDayCost = (float) $report['cumulative']['total_cost'] / $priced;
        $avgWeekCost = $avgDayCost * ($totalDays / $totalWeeks);
        $projectedTotal = $avgDayCost * $totalDays;
        $fundIncome = (float) FoodFundTransaction::query()->where('type', 'income')->sum('amount');
        $deficit = max(0.0, $projectedTotal - $fundIncome);
        $deficitPerWeek = $deficit / $totalWeeks;

        $rows = $weeks
            ->filter(fn (Week $week): bool => $week->congregation_id !== null)
            ->groupBy('congregation_id')
            ->map(fn ($group): array => [
                'congregation_id' => (int) $group->first()->congregation_id,
                'name' => $group->first()->cookingCongregation?->name ?? '—',
                'turns' => $group->count(),
                'estimated_cost' => round($avgWeekCost * $group->count(), 2),
                'uncovered_share' => round($deficitPerWeek * $group->count(), 2),
            ])
            ->sortByDesc('turns')
            ->values()
            ->all();

        return [
            'available' => true,
            'avg_week_cost' => round($avgWeekCost, 2),
            'projected_total' => round($projectedTotal, 2),
            'fund_income' => round($fundIncome, 2),
            'deficit' => round($deficit, 2),
            'deficit_per_week' => round($deficitPerWeek, 2),
            'rows' => $rows,
        ];
    }

    private function money(float $value): string
    {
        return number_format($value, 2, '.', ' ');
    }
}
