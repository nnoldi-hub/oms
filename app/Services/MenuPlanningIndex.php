<?php

namespace App\Services;

use App\Models\DailyMeal;
use Carbon\CarbonImmutable;

/**
 * Index de folosire a retetelor, construit dintr-o SINGURA interogare pe
 * daily_meals si apoi interogat in memorie. Este sursa de adevar a
 * Planificatorului (ultima servire, numar de aparitii, aparitii viitoare, scor).
 *
 * Reguli de numarare:
 * - zilele libere nu se numara;
 * - pe o zi bifata ca gatita cu "fel real" se numara felul real, nu cel planificat;
 * - zilele comandate (catering) numara felul planificat.
 */
class MenuPlanningIndex
{
    /** Cate zile fara folosire inseamna scor maxim (100). */
    public const FULL_SCORE_DAYS = 60;

    public const FUTURE_PENALTY = 15;

    /** @var array<int, list<array{meal_id: int, date: string, week_number: ?int, role: string}>>|null */
    private ?array $byMenu = null;

    /** @return array<int, list<array{meal_id: int, date: string, week_number: ?int, role: string}>> */
    public function all(): array
    {
        if ($this->byMenu !== null) {
            return $this->byMenu;
        }

        $index = [];

        DailyMeal::query()
            ->leftJoin('weeks', 'weeks.id', '=', 'daily_meals.week_id')
            ->where('daily_meals.is_free_day', false)
            ->get([
                'daily_meals.id',
                'daily_meals.meal_date',
                'daily_meals.menu_id',
                'daily_meals.soup_menu_id',
                'daily_meals.dessert_menu_id',
                'daily_meals.is_cooked',
                'daily_meals.actual_menu_id',
                'weeks.week_number as week_number',
            ])
            ->each(function (DailyMeal $meal) use (&$index): void {
                $date = CarbonImmutable::parse($meal->meal_date)->toDateString();
                $weekNumber = $meal->week_number === null ? null : (int) $meal->week_number;
                $main = ($meal->is_cooked && $meal->actual_menu_id !== null) ? $meal->actual_menu_id : $meal->menu_id;

                foreach (['main' => $main, 'soup' => $meal->soup_menu_id, 'dessert' => $meal->dessert_menu_id] as $role => $menuId) {
                    if ($menuId === null) {
                        continue;
                    }

                    $index[(int) $menuId][] = [
                        'meal_id' => (int) $meal->id,
                        'date' => $date,
                        'week_number' => $weekNumber,
                        'role' => $role,
                    ];
                }
            });

        foreach ($index as &$usages) {
            usort($usages, fn (array $a, array $b): int => [$a['date'], $a['meal_id']] <=> [$b['date'], $b['meal_id']]);
        }
        unset($usages);

        return $this->byMenu = $index;
    }

    /** @return list<array{meal_id: int, date: string, week_number: ?int, role: string}> */
    public function usagesOf(int $menuId, ?int $excludeMealId = null): array
    {
        $usages = $this->all()[$menuId] ?? [];

        if ($excludeMealId === null) {
            return $usages;
        }

        return array_values(array_filter($usages, fn (array $usage): bool => $usage['meal_id'] !== $excludeMealId));
    }

    /**
     * Statistici ale unei retete raportate la o data (de obicei ziua in care
     * este planificata), excluzand ziua respectiva din calcul.
     *
     * @return array{days_ago: ?int, last_served: ?string, total: int, future: int, color: string, score: int, label: string}
     */
    public function stats(int $menuId, string $date, ?int $excludeMealId = null): array
    {
        $reference = CarbonImmutable::parse($date)->startOfDay();
        $usages = $this->usagesOf($menuId, $excludeMealId);

        $last = null;
        $future = 0;

        foreach ($usages as $usage) {
            if ($usage['date'] < $reference->toDateString()) {
                $last = $usage['date'];
            } elseif ($usage['date'] > $reference->toDateString()) {
                $future++;
            }
        }

        $daysAgo = $last === null ? null : (int) CarbonImmutable::parse($last)->diffInDays($reference);

        return [
            'days_ago' => $daysAgo,
            'last_served' => $last,
            'total' => count($usages),
            'future' => $future,
            'color' => self::colorFor($daysAgo),
            'score' => self::scoreFor($daysAgo, $future),
            'label' => self::labelFor($daysAgo),
        ];
    }

    /** Verde peste 30 zile (sau niciodata), galben 14-30, rosu sub 14. */
    public static function colorFor(?int $daysAgo): string
    {
        return match (true) {
            $daysAgo === null, $daysAgo > 30 => 'green',
            $daysAgo >= 14 => 'yellow',
            default => 'red',
        };
    }

    /** 100 = nefolosita de mult timp, 0 = servita recent; apariile viitoare scad scorul. */
    public static function scoreFor(?int $daysAgo, int $future = 0): int
    {
        $recency = $daysAgo === null ? 100 : min(100, (int) round($daysAgo / self::FULL_SCORE_DAYS * 100));

        return max(0, min(100, $recency - $future * self::FUTURE_PENALTY));
    }

    public static function labelFor(?int $daysAgo): string
    {
        return match (true) {
            $daysAgo === null => 'nefolosită până acum',
            $daysAgo === 0 => 'servită azi',
            $daysAgo === 1 => 'servită acum 1 zi',
            default => 'servită acum '.$daysAgo.' zile',
        };
    }
}
