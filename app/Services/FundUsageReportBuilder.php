<?php

namespace App\Services;

use App\Models\DailyMeal;
use App\Models\Donation;
use App\Models\FoodFundTransaction;
use App\Models\Week;
use Carbon\CarbonImmutable;

/**
 * Raport „Cum au fost folosiți banii”: intrări, cheltuieli, sold, comparație cu
 * costul real al meselor și o proiecție pentru zilele rămase. Doar pentru admin.
 * Nu afișează nume de donatori.
 */
class FundUsageReportBuilder
{
    /** @var array<string, string> */
    public const CATEGORY_LABELS = [
        'donation' => 'Donații / fonduri primite',
        'food' => 'Alimente',
        'water' => 'Apă',
        'snacks' => 'Gustări / deserturi',
        'transport' => 'Transport',
        'other' => 'Altele',
    ];

    /**
     * @return array<string, mixed>
     */
    public function build(): array
    {
        $transactions = FoodFundTransaction::query()->orderBy('transaction_date')->get();
        $income = $transactions->where('type', 'income');
        $expense = $transactions->where('type', 'expense');

        $incomeTotal = round((float) $income->sum('amount'), 2);
        $expenseTotal = round((float) $expense->sum('amount'), 2);

        $meals = DailyMeal::query()->where('exclude_from_reports', false)->get();
        $pricedMeals = $meals->filter(fn (DailyMeal $meal): bool => $meal->hasRealCost());
        $mealCost = round((float) $pricedMeals->sum(fn (DailyMeal $meal): float => (float) $meal->actual_cost), 2);

        $inKind = (float) Donation::query()
            ->whereIn('status', [Donation::STATUS_RECEIVED, Donation::STATUS_USED])
            ->where('kind', '!=', Donation::KIND_MONEY)
            ->get()
            ->sum(fn (Donation $donation): float => (float) ($donation->estimated_value ?? $donation->amount_ron ?? 0));

        $balance = round($incomeTotal - $expenseTotal, 2);

        return [
            'income_total' => $incomeTotal,
            'expense_total' => $expenseTotal,
            'balance' => $balance,
            'in_kind_value' => round($inKind, 2),
            'income_by_category' => $this->byCategory($income),
            'expense_by_category' => $this->byCategory($expense),
            'meal_cost_total' => $mealCost,
            'meal_gap' => round($mealCost - $expenseTotal, 2),
            'priced_days' => $pricedMeals->count(),
            'weeks' => $this->weeks($transactions),
            'projection' => $this->projection($meals->count(), $pricedMeals->count(), $mealCost, $balance),
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, FoodFundTransaction>  $rows
     * @return list<array{label: string, amount: float, count: int}>
     */
    private function byCategory($rows): array
    {
        return $rows
            ->groupBy(fn (FoodFundTransaction $row): string => $row->category ?: 'other')
            ->map(fn ($group, string $key): array => [
                'label' => self::CATEGORY_LABELS[$key] ?? ucfirst($key),
                'amount' => round((float) $group->sum('amount'), 2),
                'count' => $group->count(),
            ])
            ->sortByDesc('amount')
            ->values()
            ->all();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, FoodFundTransaction>  $transactions
     * @return list<array<string, mixed>>
     */
    private function weeks($transactions): array
    {
        $rows = [];
        $running = 0.0;

        $weeks = Week::query()
            ->with(['dailyMeals' => fn ($query) => $query->where('exclude_from_reports', false)])
            ->orderBy('start_date')
            ->get();

        foreach ($weeks as $week) {
            $start = CarbonImmutable::parse($week->start_date)->startOfDay();
            $end = $start->addDays(6)->endOfDay();

            $inWeek = $transactions->filter(function (FoodFundTransaction $row) use ($start, $end): bool {
                $date = CarbonImmutable::parse($row->transaction_date);

                return $date->betweenIncluded($start, $end);
            });

            $income = round((float) $inWeek->where('type', 'income')->sum('amount'), 2);
            $expense = round((float) $inWeek->where('type', 'expense')->sum('amount'), 2);
            $priced = $week->dailyMeals->filter(fn (DailyMeal $meal): bool => $meal->hasRealCost());
            $mealCost = round((float) $priced->sum(fn (DailyMeal $meal): float => (float) $meal->actual_cost), 2);

            if ($income === 0.0 && $expense === 0.0 && $priced->isEmpty()) {
                continue;
            }

            $running = round($running + $income - $expense, 2);

            $rows[] = [
                'week' => $week,
                'label' => sprintf('Săptămâna %d (%s)', $week->week_number, $week->periodLabel()),
                'income' => $income,
                'expense' => $expense,
                'meal_cost' => $mealCost,
                'gap' => round($mealCost - $expense, 2),
                'balance' => $running,
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(int $totalDays, int $pricedDays, float $mealCost, float $balance): array
    {
        if ($pricedDays === 0) {
            return ['available' => false];
        }

        $remainingDays = max(0, $totalDays - $pricedDays);
        $avgDay = $mealCost / $pricedDays;
        $remainingCost = round($avgDay * $remainingDays, 2);

        return [
            'available' => true,
            'avg_day_cost' => round($avgDay, 2),
            'remaining_days' => $remainingDays,
            'remaining_cost' => $remainingCost,
            'balance_after' => round($balance - $remainingCost, 2),
            'days_covered_by_balance' => $avgDay > 0 ? (int) floor(max(0, $balance) / $avgDay) : null,
        ];
    }
}
