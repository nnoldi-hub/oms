<?php

namespace App\Services;

use App\Models\DailyMeal;
use App\Models\Week;

/**
 * Starea de planificare a unei saptamani (zilele libere nu se numara).
 * O zi lucratoare cere felul principal; ciorba este ceruta doar pe pozitiile
 * cu slot de ciorba (aceleasi ca in MealRotation). Desertul nu este obligatoriu.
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

        $required = 0;
        $filled = 0;
        $plannedDays = 0;
        $anyContent = false;
        $allHandled = $meals->isNotEmpty();
        $days = [];

        foreach ($meals as $position => $meal) {
            $needsSoup = in_array($position % MealRotation::MEALS_PER_WEEK, MealRotation::SOUP_SLOTS_PER_WEEK, true);
            $hasMain = $meal->menu_id !== null;
            $hasSoup = $meal->soup_menu_id !== null;
            $dayRequired = 1 + ($needsSoup ? 1 : 0);
            $dayFilled = ($hasMain ? 1 : 0) + ($needsSoup && $hasSoup ? 1 : 0);

            $required += $dayRequired;
            $filled += $dayFilled;

            $dayComplete = $dayFilled === $dayRequired;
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
