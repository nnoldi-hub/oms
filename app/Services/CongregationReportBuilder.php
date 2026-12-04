<?php

namespace App\Services;

use App\Models\DailyMeal;
use App\Models\Donation;
use App\Models\FoodFundTransaction;
use Illuminate\Support\Collection;

/**
 * Raport pe congregații (doar pentru admin): cât a costat gătitul fiecărei
 * congregații, cât s-a decontat din fond și cât au adus congregațiile de sprijin.
 */
class CongregationReportBuilder
{
    /**
     * @return array<string, mixed>
     */
    public function build(): array
    {
        $meals = DailyMeal::query()
            ->where('exclude_from_reports', false)
            ->with('week.cookingCongregation', 'cookingCongregation')
            ->get();

        $priced = $meals->filter(fn (DailyMeal $meal): bool => $meal->hasRealCost());
        $fundExpense = FoodFundTransaction::query()
            ->where('type', 'expense')
            ->whereNotNull('congregation_id')
            ->get()
            ->groupBy('congregation_id')
            ->map(fn (Collection $rows): float => (float) $rows->sum('amount'));

        $cookedPriced = $priced->filter(fn (DailyMeal $meal): bool => (bool) $meal->is_cooked);
        $cookedCost = (float) $cookedPriced->sum(fn (DailyMeal $meal): float => (float) $meal->actual_cost);
        $cookedPortions = (int) $cookedPriced->sum(fn (DailyMeal $meal): int => $meal->servedPeopleCount());
        $projectCookedPerPortion = $cookedPortions > 0 ? round($cookedCost / $cookedPortions, 2) : null;

        $rows = $meals
            ->groupBy(fn (DailyMeal $meal): int => (int) ($meal->congregation_id ?? $meal->week?->congregation_id ?? 0))
            ->filter(fn (Collection $group, int $id): bool => $id > 0)
            ->map(function (Collection $group, int $id) use ($fundExpense, $projectCookedPerPortion): array {
                $first = $group->first();
                $name = $first->cookingCongregation?->name ?? $first->week?->cookingCongregation?->name ?? '—';
                $pricedDays = $group->filter(fn (DailyMeal $meal): bool => $meal->hasRealCost());
                $cooked = $pricedDays->filter(fn (DailyMeal $meal): bool => (bool) $meal->is_cooked);
                $catering = $pricedDays->reject(fn (DailyMeal $meal): bool => (bool) $meal->is_cooked);

                $cost = round((float) $pricedDays->sum(fn (DailyMeal $meal): float => (float) $meal->actual_cost), 2);
                $cookedCost = round((float) $cooked->sum(fn (DailyMeal $meal): float => (float) $meal->actual_cost), 2);
                $cateringCost = round((float) $catering->sum(fn (DailyMeal $meal): float => (float) $meal->actual_cost), 2);
                $cookedPortions = (int) $cooked->sum(fn (DailyMeal $meal): int => $meal->servedPeopleCount());
                $cateringPortions = (int) $catering->sum(fn (DailyMeal $meal): int => $meal->servedPeopleCount());
                $weeks = $group->pluck('week_id')->unique()->count();
                $weeksWithCost = $pricedDays->pluck('week_id')->unique()->count();
                $fund = round((float) ($fundExpense[$id] ?? 0), 2);

                $cookedPerPortion = $cookedPortions > 0 ? round($cookedCost / $cookedPortions, 2) : null;

                return [
                    'congregation_id' => $id,
                    'name' => $name,
                    'weeks' => $weeks,
                    'days' => $group->count(),
                    'priced_days' => $pricedDays->count(),
                    'cooked_days' => $cooked->count(),
                    'catering_days' => $catering->count(),
                    'portions' => $cookedPortions + $cateringPortions,
                    'cost' => $cost,
                    'cooked_cost_per_portion' => $cookedPerPortion,
                    'catering_cost_per_portion' => $cateringPortions > 0 ? round($cateringCost / $cateringPortions, 2) : null,
                    'avg_cost_per_week' => $weeksWithCost > 0 ? round($cost / $weeksWithCost, 2) : null,
                    'fund_expense' => $fund,
                    'gap' => round($cost - $fund, 2),
                    'vs_project' => $cookedPerPortion !== null && $projectCookedPerPortion !== null && $projectCookedPerPortion > 0
                        ? round(($cookedPerPortion - $projectCookedPerPortion) / $projectCookedPerPortion * 100, 1)
                        : null,
                ];
            })
            ->sortByDesc('cost')
            ->values()
            ->all();

        return [
            'rows' => $rows,
            'project_cooked_per_portion' => $projectCookedPerPortion,
            'total_cost' => round((float) $priced->sum(fn (DailyMeal $meal): float => (float) $meal->actual_cost), 2),
            'supporters' => $this->supporters(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function supporters(): array
    {
        return Donation::query()
            ->with('donorCongregation')
            ->whereIn('status', [Donation::STATUS_RECEIVED, Donation::STATUS_USED])
            ->whereNotNull('donor_congregation_id')
            ->get()
            ->groupBy('donor_congregation_id')
            ->map(function (Collection $group): array {
                return [
                    'name' => $group->first()->donorCongregation?->name ?? '—',
                    'count' => $group->count(),
                    'money' => round((float) $group
                        ->filter(fn (Donation $donation): bool => $donation->kind === Donation::KIND_MONEY)
                        ->sum(fn (Donation $donation): float => (float) ($donation->amount_ron ?? 0)), 2),
                    'in_kind' => round((float) $group
                        ->reject(fn (Donation $donation): bool => $donation->kind === Donation::KIND_MONEY)
                        ->sum(fn (Donation $donation): float => (float) ($donation->estimated_value ?? $donation->amount_ron ?? 0)), 2),
                ];
            })
            ->sortByDesc(fn (array $row): float => $row['money'] + $row['in_kind'])
            ->values()
            ->all();
    }
}
