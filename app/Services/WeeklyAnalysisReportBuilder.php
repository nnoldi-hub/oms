<?php

namespace App\Services;

use App\Models\DailyMeal;
use App\Models\Donation;
use App\Models\Week;
use Illuminate\Support\Collection;

/**
 * Construiește datele pentru raportul financiar „Analiza săptămânii”.
 *
 * Reguli importante:
 * - costul real există doar când a fost introdus explicit în `actual_cost`;
 * - zilele fără cost real nu sunt tratate ca având costul egal cu estimarea;
 * - toate zilele excluse din rapoarte sunt ignorate.
 */
class WeeklyAnalysisReportBuilder
{
    private const THRESHOLD_CONFIG_KEY = 'oms.cost_variance_threshold_percent';

    public function __construct(
        private DailyMealCostCalculator $costCalculator,
        private DailyMessageBuilder $messageBuilder,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(Week $week): array
    {
        $week->loadMissing([
            'dailyMeals' => fn ($query) => $query->orderBy('meal_date'),
            'dailyMeals.menu',
            'dailyMeals.soupMenu',
            'dailyMeals.dessertMenu',
        ]);

        $meals = $week->dailyMeals
            ->reject(fn (DailyMeal $meal): bool => (bool) $meal->exclude_from_reports)
            ->values();

        $days = $meals->map(fn (DailyMeal $meal): array => $this->dayData($meal))->all();
        $includedIds = $meals->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $report = [
            'week' => $week,
            'days' => $days,
            'summary' => $this->summary($days),
            'types' => $this->typeComparison($days),
            'catering_suppliers' => $this->cateringBySupplier($days),
            'deviations' => $this->deviations($days),
            'missing_real_cost_days' => collect($days)->reject(fn (array $day): bool => $day['has_real_cost'])->values()->all(),
            'threshold' => $this->thresholdPercent(),
            'donations' => $this->donations($week, $includedIds, $days),
            'uncoveredRoles' => $this->uncoveredRoles($meals),
            'cumulative' => $this->cumulative(),
        ];

        // Păstrat pentru compatibilitate (teste/alte consumatoare).
        $report['insights'] = app(WeeklyInsightsBuilder::class)->build($week, $report);
        // Dashboard executiv (KPI, proiecții, concluzii, recomandări).
        $report['executive'] = app(WeeklyReportAnalyticsService::class)->build($report);

        return $report;
    }

    /**
     * @return array<string, mixed>
     */
    private function dayData(DailyMeal $meal): array
    {
        $portions = $meal->servedPeopleCount();
        $hasRealCost = $meal->hasRealCost();
        $estimateProbe = clone $meal;
        $estimateProbe->actual_cost = null;
        $estimatedCost = $this->costCalculator->calculateFresh($estimateProbe);
        $estimatedTotal = round((float) $estimatedCost['total_cost'], 2);
        $realTotal = $hasRealCost ? round((float) $meal->actual_cost, 2) : null;

        $deviationRon = null;
        $deviationPercent = null;
        $exceedsThreshold = false;

        // Cu estimat partial (preturi lipsa) abaterea ar fi falsa: nu o calculam.
        if ($realTotal !== null && $estimatedTotal > 0 && ! (bool) $estimatedCost['is_partial']) {
            $deviationRon = round($realTotal - $estimatedTotal, 2);
            $deviationPercent = round(abs($deviationRon) / $estimatedTotal * 100, 2);
            $exceedsThreshold = $deviationPercent > $this->thresholdPercent();
        }

        return [
            'id' => (int) $meal->id,
            'date' => $meal->meal_date,
            'label' => $meal->meal_date?->copy()->locale('ro')->translatedFormat('D, d.m.Y') ?? '—',
            'type' => (bool) $meal->is_cooked ? 'gatit' : 'catering',
            'type_label' => (bool) $meal->is_cooked ? 'Gătit' : 'Catering',
            'portions' => $portions,
            'portions_source' => $meal->hasRealAttendees() ? 'real' : 'estimat',
            'catering_supplier' => (bool) $meal->is_cooked ? null : ($meal->catering_supplier ?: null),
            'has_real_cost' => $hasRealCost,
            'real_cost' => $realTotal,
            'estimated_cost' => $estimatedTotal,
            'estimated_is_partial' => (bool) $estimatedCost['is_partial'],
            'deviation_ron' => $deviationRon,
            'deviation_percent' => $deviationPercent,
            'exceeds_threshold' => $exceedsThreshold,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $days
     * @return array<string, mixed>
     */
    private function summary(array $days): array
    {
        $cookedDays = collect($days)->filter(fn (array $day): bool => $day['type'] === 'gatit');
        $cateringDays = collect($days)->filter(fn (array $day): bool => $day['type'] === 'catering');
        $pricedDays = collect($days)->filter(fn (array $day): bool => $day['has_real_cost'] && $day['portions'] > 0);
        $totalCost = round(collect($days)->sum(fn (array $day): float => (float) ($day['real_cost'] ?? 0)), 2);
        $pricedPortions = (int) $pricedDays->sum('portions');

        return [
            'days' => count($days),
            'cooked_days' => $cookedDays->count(),
            'catering_days' => $cateringDays->count(),
            'total_portions' => (int) collect($days)->sum('portions'),
            'estimated_portions' => (int) collect($days)->sum(fn (array $day): int => $day['portions_source'] === 'estimat' ? $day['portions'] : 0),
            'total_real_cost' => $totalCost,
            'cost_per_portion' => $pricedPortions > 0 ? round($totalCost / $pricedPortions, 2) : null,
            'priced_days' => $pricedDays->count(),
            'missing_real_cost_days' => count($days) - collect($days)->filter(fn (array $day): bool => $day['has_real_cost'])->count(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $days
     * @return array<string, mixed>
     */
    private function typeComparison(array $days): array
    {
        $groups = [];

        foreach (['gatit', 'catering'] as $type) {
            $typeDays = collect($days)->filter(fn (array $day): bool => $day['type'] === $type);
            $priced = $typeDays->filter(fn (array $day): bool => $day['has_real_cost'] && $day['portions'] > 0);
            $cost = round($typeDays->sum(fn (array $day): float => (float) ($day['real_cost'] ?? 0)), 2);
            $portions = (int) $priced->sum('portions');

            $groups[$type] = [
                'days' => $typeDays->count(),
                'cost' => $cost,
                'portions' => $portions,
                'cost_per_portion' => $portions > 0 ? round($cost / $portions, 2) : null,
                'missing_real_cost_days' => $typeDays->reject(fn (array $day): bool => $day['has_real_cost'])->count(),
            ];
        }

        $cookedCostPerPortion = $groups['gatit']['cost_per_portion'];
        $cateringCostPerPortion = $groups['catering']['cost_per_portion'];
        $difference = $cookedCostPerPortion !== null && $cateringCostPerPortion !== null
            ? round($cateringCostPerPortion - $cookedCostPerPortion, 2)
            : null;
        $theoreticalSaving = $cookedCostPerPortion !== null && $groups['catering']['portions'] > 0
            ? round(max(0, $groups['catering']['cost'] - ($cookedCostPerPortion * $groups['catering']['portions'])), 2)
            : null;

        return [
            'groups' => $groups,
            'cost_per_portion_difference' => $difference,
            'theoretical_saving' => $theoreticalSaving,
        ];
    }

    /**
     * Zilele cu catering grupate pe furnizor, ca sa se poata compara preturile.
     *
     * @param  list<array<string, mixed>>  $days
     * @return list<array<string, mixed>>
     */
    private function cateringBySupplier(array $days): array
    {
        return collect($days)
            ->filter(fn (array $day): bool => $day['type'] === 'catering')
            ->groupBy(fn (array $day): string => $day['catering_supplier'] ?? '')
            ->map(function ($group, string $supplier): array {
                $priced = $group->filter(fn (array $day): bool => $day['has_real_cost'] && $day['portions'] > 0);
                $cost = round((float) $priced->sum(fn (array $day): float => (float) $day['real_cost']), 2);
                $portions = (int) $priced->sum('portions');

                return [
                    'supplier' => $supplier === '' ? null : $supplier,
                    'days' => $group->count(),
                    'portions' => $portions,
                    'cost' => $cost,
                    'cost_per_portion' => $portions > 0 ? round($cost / $portions, 2) : null,
                ];
            })
            ->sortBy(fn (array $row): float => $row['cost_per_portion'] ?? PHP_FLOAT_MAX)
            ->values()
            ->all();
    }

    /**
     * @param  list<array<string, mixed>>  $days
     * @return list<array<string, mixed>>
     */
    private function deviations(array $days): array
    {
        return collect($days)
            ->filter(fn (array $day): bool => $day['has_real_cost'])
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $includedMealIds
     * @param  list<array<string, mixed>>  $days
     * @return array<string, float>
     */
    private function donations(Week $week, array $includedMealIds, array $days): array
    {
        $start = $week->start_date->copy()->startOfDay();
        $end = $start->copy()->addDays(6)->endOfDay();

        $all = Donation::query()
            ->whereIn('status', [Donation::STATUS_RECEIVED, Donation::STATUS_USED])
            ->where(function ($query) use ($start, $end): void {
                $query->whereBetween('date', [$start, $end])
                    ->orWhere(function ($query) use ($start, $end): void {
                        $query->whereNull('date')->whereBetween('donation_date', [$start, $end]);
                    });
            })
            ->get();

        $included = $all->reject(
            fn (Donation $donation): bool => $donation->daily_meal_id !== null
                && ! in_array((int) $donation->daily_meal_id, $includedMealIds, true),
        );

        $money = (float) $included
            ->filter(fn (Donation $donation): bool => $donation->kind === Donation::KIND_MONEY)
            ->sum(fn (Donation $donation): float => (float) ($donation->amount_ron ?? 0));

        $inKind = (float) $included
            ->reject(fn (Donation $donation): bool => $donation->kind === Donation::KIND_MONEY)
            ->sum(fn (Donation $donation): float => (float) ($donation->estimated_value ?? $donation->amount_ron ?? 0));

        $cookedCost = (float) ($this->typeComparison($days)['groups']['gatit']['cost'] ?? 0);

        $fundSpent = round((float) collect($days)->sum(fn (array $day): float => (float) ($day['real_cost'] ?? 0)), 2);

        return [
            'money' => round($money, 2),
            'in_kind' => round($inKind, 2),
            'fund_spent' => $fundSpent,
            'cooked_cost_without_in_kind' => $cookedCost,
            'cooked_cost_with_in_kind' => round(max(0, $cookedCost - $inKind), 2),
        ];
    }

    /**
     * @param  Collection<int, DailyMeal>  $meals
     * @return list<array<string, mixed>>
     */
    private function uncoveredRoles(Collection $meals): array
    {
        return $meals
            ->map(function (DailyMeal $meal): array {
                $roles = $this->messageBuilder->uncoveredRoleList($meal);

                return [
                    'date' => $meal->meal_date,
                    'label' => $meal->meal_date?->copy()->locale('ro')->translatedFormat('D, d.m.Y') ?? '—',
                    'roles' => $roles,
                ];
            })
            ->filter(fn (array $item): bool => $item['roles'] !== [])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function cumulative(): array
    {
        $meals = DailyMeal::query()
            ->where('exclude_from_reports', false)
            ->with(['menu', 'soupMenu', 'dessertMenu'])
            ->orderBy('meal_date')
            ->get();

        $pricedDays = $meals->filter(fn (DailyMeal $meal): bool => $meal->hasRealCost());
        $totalCost = round((float) $pricedDays->sum(fn (DailyMeal $meal): float => (float) $meal->actual_cost), 2);
        // Portiile cumulate se numara doar pe zilele cu cost real (zilele trecute/inchise),
        // nu pe toate cele 80 de zile planificate.
        $pricedPortions = (int) $pricedDays->sum(fn (DailyMeal $meal): int => $meal->servedPeopleCount());
        $totalPortions = $pricedPortions;

        return [
            'days' => $meals->count(),
            'priced_days' => $pricedDays->count(),
            'total_cost' => $totalCost,
            'total_portions' => $totalPortions,
            'cost_per_portion' => $pricedPortions > 0 ? round($totalCost / $pricedPortions, 2) : null,
            'projection_days' => 80,
            'projected_cost' => $pricedDays->count() > 0
                ? round($totalCost / $pricedDays->count() * 80, 2)
                : null,
            'projected_portions' => $pricedDays->count() > 0
                ? (int) round($pricedPortions / $pricedDays->count() * 80)
                : null,
        ];
    }

    private function thresholdPercent(): float
    {
        $value = config(self::THRESHOLD_CONFIG_KEY, 15);

        return is_numeric($value) ? (float) $value : 15.0;
    }
}
