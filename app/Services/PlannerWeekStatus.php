<?php

namespace App\Services;

use App\Models\DailyMeal;
use App\Models\Week;

/**
 * Starea de planificare a unei saptamani (zilele libere nu se numara).
 * O zi lucratoare cere felul principal. Saptamana cere un numar de ciorbe
 * (cate sloturi are MealRotation), dar congregatia le alege in orice zi: daca ciorba
 * e pusa in alta zi decat cea implicita, ziua implicita nu mai e ceruta.
 * Cat timp lipsesc ciorbe, se cer in zilele implicite fara ciorba, apoi in celelalte.
 * Desertul nu este obligatoriu.
 */
class PlannerWeekStatus
{
    public const FINISHED = 'finished';

    public const COMPLETE = 'complete';

    public const PARTIAL = 'partial';

    public const EMPTY = 'empty';

    /**
     * @return array{status: string, working_days: int, planned_days: int, unplanned_days: int, percent: int, required_slots: int, filled_slots: int, days: array<int, array{complete: bool, empty: bool, needs_soup: bool}>}
     */
    public function summarize(Week $week): array
    {
        $meals = $week->dailyMeals
            ->reject(fn (DailyMeal $meal): bool => (bool) $meal->is_free_day)
            ->sortBy(fn (DailyMeal $meal): string => $meal->meal_date->toDateString().'-'.str_pad((string) $meal->id, 10, '0', STR_PAD_LEFT))
            ->values();

        $slots = MealRotation::SOUP_SLOTS_PER_WEEK;
        $requiredSoups = collect($slots)->filter(fn (int $slot): bool => $slot < $meals->count())->count();
        $soupCount = $meals->filter(fn (DailyMeal $meal): bool => $meal->soup_menu_id !== null)->count();
        $deficit = max(0, $requiredSoups - $soupCount);

        $candidates = $meals->keys()
            ->filter(fn (int $position): bool => $meals[$position]->soup_menu_id === null)
            ->sortBy(fn (int $position): string => (in_array($position % MealRotation::MEALS_PER_WEEK, $slots, true) ? '0' : '1').str_pad((string) $position, 4, '0', STR_PAD_LEFT))
            ->take($deficit)
            ->all();

        $required = $meals->count() + $requiredSoups;
        $filled = min($soupCount, $requiredSoups);
        $plannedDays = 0;
        $anyContent = false;
        $allHandled = $meals->isNotEmpty();
        $days = [];

        foreach ($meals as $position => $meal) {
            $needsSoup = in_array($position, $candidates, true);
            $hasMain = $meal->menu_id !== null;
            $hasSoup = $meal->soup_menu_id !== null;

            $filled += $hasMain ? 1 : 0;

            $dayComplete = $hasMain && ! $needsSoup;
            $plannedDays += $dayComplete ? 1 : 0;
            $anyContent = $anyContent || $hasMain || $hasSoup || $meal->dessert_menu_id !== null;

            $handled = (bool) $meal->is_cooked || trim((string) $meal->catering_supplier) !== '';
            $allHandled = $allHandled && $handled;

            $days[$meal->id] = [
                'complete' => $dayComplete,
                'empty' => ! $hasMain && ! $hasSoup && $meal->dessert_menu_id === null,
                'needs_soup' => $needsSoup,
            ];
        }

        $status = match (true) {
            $meals->isEmpty() => self::EMPTY,
            $allHandled => self::FINISHED,
            $plannedDays === $meals->count() => self::COMPLETE,
            $anyContent => self::PARTIAL,
            default => self::EMPTY,
        };

        return [
            'status' => $status,
            'working_days' => $meals->count(),
            'planned_days' => $plannedDays,
            'unplanned_days' => $meals->count() - $plannedDays,
            'percent' => $required === 0 ? 0 : (int) round($filled / $required * 100),
            'required_slots' => $required,
            'filled_slots' => $filled,
            'days' => $days,
        ];
    }
}
