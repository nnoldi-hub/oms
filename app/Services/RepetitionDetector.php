<?php

namespace App\Services;

use App\Models\DailyMeal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Detecteaza repetitii in fereastra afisata (saptamani cu zilele si retetele
 * incarcate). Foloseste MenuPlanningIndex pentru context (inclusiv zilele din
 * afara ferestrei) si aceleasi praguri ca MenuSchedulingValidator.
 */
class RepetitionDetector
{
    public function __construct(private MenuPlanningIndex $index) {}

    /**
     * @param  Collection<int, \App\Models\Week>  $weeks  cu dailyMeals.menu si dailyMeals.soupMenu incarcate
     * @return array{all: list<array{meal_id: int, week_id: int, week_number: ?int, message: string}>, by_meal: array<int, list<string>>}
     */
    public function detect(Collection $weeks): array
    {
        $meals = $weeks
            ->flatMap(fn ($week) => $week->dailyMeals->map(function (DailyMeal $meal) use ($week): DailyMeal {
                $meal->setRelation('week', $week);

                return $meal;
            }))
            ->reject(fn (DailyMeal $meal): bool => (bool) $meal->is_free_day)
            ->sortBy(fn (DailyMeal $meal): string => $meal->meal_date->toDateString().'-'.str_pad((string) $meal->id, 10, '0', STR_PAD_LEFT))
            ->values();

        $all = [];
        $add = function (DailyMeal $meal, string $message) use (&$all): void {
            $all[] = [
                'meal_id' => (int) $meal->id,
                'week_id' => (int) $meal->week_id,
                'week_number' => $meal->week?->week_number,
                'message' => $message,
            ];
        };

        // 1. Acelasi fel principal la mai putin de 10 zile (regula din validator).
        foreach ($meals as $meal) {
            if ($meal->menu_id === null) {
                continue;
            }

            $min = MenuSchedulingValidator::MINIMUM_DAYS_BETWEEN_MAIN_RECIPES;
            $date = CarbonImmutable::parse($meal->meal_date);
            $close = collect($this->index->usagesOf((int) $meal->menu_id, (int) $meal->id))
                ->where('role', 'main')
                ->filter(fn (array $usage): bool => abs((int) CarbonImmutable::parse($usage['date'])->diffInDays($date)) < $min)
                ->sortBy(fn (array $usage): int => abs((int) CarbonImmutable::parse($usage['date'])->diffInDays($date)))
                ->first();

            if ($close !== null) {
                $other = CarbonImmutable::parse($close['date']);
                $add($meal, sprintf(
                    '%s apare și pe %s%s, la mai puțin de %d zile.',
                    $meal->menu?->name ?? 'Felul principal',
                    $other->format('d.m'),
                    $close['week_number'] === null ? '' : ' (săpt. '.$close['week_number'].')',
                    $min,
                ));
            }
        }

        // 2. Acelasi fel principal de mai multe ori in fereastra afisata.
        foreach ($meals->filter(fn (DailyMeal $meal): bool => $meal->menu_id !== null)->groupBy('menu_id') as $group) {
            if ($group->count() >= 3) {
                $add($group->first(), sprintf('%s apare de %d ori în perioada afișată.', $group->first()->menu?->name ?? 'Felul principal', $group->count()));
            }
        }

        // 3. Aceeasi ciorba de doua ori in aceeasi saptamana.
        foreach ($meals->filter(fn (DailyMeal $meal): bool => $meal->soup_menu_id !== null)->groupBy(fn (DailyMeal $meal): string => $meal->week_id.'-'.$meal->soup_menu_id) as $group) {
            if ($group->count() >= 2) {
                $add($group->first(), sprintf('%s este programată de %d ori în aceeași săptămână.', $group->first()->soupMenu?->name ?? 'Ciorba', $group->count()));
            }
        }

        // 4. Aceeasi ciorba la doua ciorbe consecutive.
        $previousSoup = null;
        foreach ($meals->filter(fn (DailyMeal $meal): bool => $meal->soup_menu_id !== null) as $meal) {
            if ($previousSoup !== null && (int) $previousSoup->soup_menu_id === (int) $meal->soup_menu_id && $previousSoup->week_id !== $meal->week_id) {
                $add($meal, sprintf('%s se repetă la ciorba imediat următoare (alternează ciorbele).', $meal->soupMenu?->name ?? 'Ciorba'));
            }
            $previousSoup = $meal;
        }

        // 5. Aceeasi combinatie fel principal + ciorba de mai multe ori.
        $combos = $meals
            ->filter(fn (DailyMeal $meal): bool => $meal->menu_id !== null && $meal->soup_menu_id !== null)
            ->groupBy(fn (DailyMeal $meal): string => $meal->menu_id.'+'.$meal->soup_menu_id);

        foreach ($combos as $group) {
            if ($group->count() >= 2) {
                $add($group->first(), sprintf(
                    'Aceeași combinație %s + %s apare de %d ori în perioada afișată.',
                    $group->first()->menu?->name ?? '?',
                    $group->first()->soupMenu?->name ?? '?',
                    $group->count(),
                ));
            }
        }

        $byMeal = [];
        foreach ($all as $row) {
            $byMeal[$row['meal_id']][] = $row['message'];
        }

        return ['all' => $all, 'by_meal' => $byMeal];
    }
}
