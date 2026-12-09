<?php

namespace App\Services;

use App\Models\DailyMeal;
use App\Models\Menu;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class RecipePlanningAnalyticsService
{
    /**
     * @return Collection<int, array{id:int,date:string,congregation:string,week_number:?int}>
     */
    private function usages(int $menuId, ?DailyMeal $excludeDay = null): Collection
    {
        return DailyMeal::query()
            ->where('is_free_day', false)
            ->where(function ($query) use ($menuId): void {
                $query
                    ->where('menu_id', $menuId)
                    ->orWhere('soup_menu_id', $menuId)
                    ->orWhere('dessert_menu_id', $menuId)
                    ->orWhere(fn ($cooked) => $cooked->where('is_cooked', true)->where('actual_menu_id', $menuId));
            })
            ->when($excludeDay?->exists, fn ($query) => $query->whereKeyNot($excludeDay->id))
            ->leftJoin('congregations', 'congregations.id', '=', 'daily_meals.congregation_id')
            ->leftJoin('weeks', 'weeks.id', '=', 'daily_meals.week_id')
            ->orderBy('daily_meals.meal_date')
            ->get(['daily_meals.id', 'daily_meals.meal_date', 'congregations.name as congregation_name', 'weeks.week_number'])
            ->map(fn (DailyMeal $meal): array => [
                'id' => (int) $meal->id,
                'date' => CarbonImmutable::parse($meal->meal_date)->toDateString(),
                'congregation' => (string) ($meal->congregation_name ?? 'Nealocata'),
                'week_number' => $meal->week_number === null ? null : (int) $meal->week_number,
            ]);
    }

    public function getLastServedDate(Menu|int $menu, ?CarbonImmutable $referenceDate = null, ?DailyMeal $excludeDay = null): ?CarbonImmutable
    {
        $referenceDate ??= CarbonImmutable::today();
        $menuId = $menu instanceof Menu ? (int) $menu->getKey() : (int) $menu;

        $last = $this->usages($menuId, $excludeDay)
            ->filter(fn (array $usage): bool => CarbonImmutable::parse($usage['date'])->lte($referenceDate))
            ->sortByDesc('date')
            ->first();

        return $last === null ? null : CarbonImmutable::parse($last['date']);
    }

    public function getLastServedDaysAgo(Menu|int $menu, ?CarbonImmutable $referenceDate = null, ?DailyMeal $excludeDay = null): ?int
    {
        $referenceDate ??= CarbonImmutable::today();
        $last = $this->getLastServedDate($menu, $referenceDate, $excludeDay);

        return $last === null ? null : (int) $last->diffInDays($referenceDate);
    }

    public function getUsageCount(Menu|int $menu, ?DailyMeal $excludeDay = null): int
    {
        $menuId = $menu instanceof Menu ? (int) $menu->getKey() : (int) $menu;

        return $this->usages($menuId, $excludeDay)->count();
    }

    public function getFuturePlannedCount(Menu|int $menu, ?CarbonImmutable $referenceDate = null, ?DailyMeal $excludeDay = null): int
    {
        $referenceDate ??= CarbonImmutable::today();
        $menuId = $menu instanceof Menu ? (int) $menu->getKey() : (int) $menu;

        return $this->usages($menuId, $excludeDay)
            ->filter(fn (array $usage): bool => CarbonImmutable::parse($usage['date'])->gt($referenceDate))
            ->count();
    }

    /**
     * Scor mai mare = reteta mai potrivita pentru diversitate.
     * Nu penalizeaza retetele noi; foloseste recenta + frecventa + planificari viitoare.
     */
    public function getRecipeDiversityScore(Menu|int $menu, ?CarbonImmutable $referenceDate = null, ?DailyMeal $excludeDay = null): float
    {
        $referenceDate ??= CarbonImmutable::today();
        $daysAgo = $this->getLastServedDaysAgo($menu, $referenceDate, $excludeDay);
        $usageCount = $this->getUsageCount($menu, $excludeDay);
        $futureCount = $this->getFuturePlannedCount($menu, $referenceDate, $excludeDay);

        $recencyScore = $daysAgo === null ? 120.0 : min(120.0, (float) $daysAgo);
        $frequencyPenalty = min(60.0, $usageCount * 4.0);
        $futurePenalty = $futureCount * 35.0;
        $neverUsedBonus = $daysAgo === null ? 15.0 : 0.0;

        return round($recencyScore + $neverUsedBonus - $frequencyPenalty - $futurePenalty, 2);
    }

    /**
     * @return array{days_ago:?int,last_served:?string,usage_count:int,future_count:int,score:float,color:string,label:string}
     */
    public function statsForMenu(Menu|int $menu, ?CarbonImmutable $referenceDate = null, ?DailyMeal $excludeDay = null): array
    {
        $referenceDate ??= CarbonImmutable::today();
        $lastServed = $this->getLastServedDate($menu, $referenceDate, $excludeDay);
        $daysAgo = $this->getLastServedDaysAgo($menu, $referenceDate, $excludeDay);
        $usageCount = $this->getUsageCount($menu, $excludeDay);
        $futureCount = $this->getFuturePlannedCount($menu, $referenceDate, $excludeDay);
        $score = $this->getRecipeDiversityScore($menu, $referenceDate, $excludeDay);

        $color = $this->colorForDaysAgo($daysAgo);
        $label = $this->labelForDaysAgo($daysAgo, $usageCount);

        return [
            'days_ago' => $daysAgo,
            'last_served' => $lastServed?->toDateString(),
            'usage_count' => $usageCount,
            'future_count' => $futureCount,
            'score' => $score,
            'color' => $color,
            'label' => $label,
        ];
    }

    public function colorForDaysAgo(?int $daysAgo): string
    {
        return match (true) {
            $daysAgo === null, $daysAgo > 30 => 'green',
            $daysAgo >= 14 => 'yellow',
            default => 'red',
        };
    }

    public function labelForDaysAgo(?int $daysAgo, ?int $usageCount = null): string
    {
        $usage = $usageCount === null ? '' : ' �?� '.($usageCount === 1 ? '1 apari?ie' : $usageCount.' apari?ii');

        if ($daysAgo === null) {
            return 'nefolosita pana acum'.$usage;
        }

        if ($daysAgo === 0) {
            return 'servita azi'.$usage;
        }

        if ($daysAgo === 1) {
            return 'servita acum 1 zi'.$usage;
        }

        return 'servita acum '.$daysAgo.' zile'.$usage;
    }

    /**
     * @return Collection<int, array{menu:Menu,stats:array<string,mixed>}>
     */
    public function getRecommendedRecipes(string $type, ?CarbonImmutable $referenceDate = null, int $limit = 5): Collection
    {
        $referenceDate ??= CarbonImmutable::today();

        return Menu::query()
            ->where('type', $type)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Menu $menu): array => [
                'menu' => $menu,
                'stats' => $this->statsForMenu($menu, $referenceDate),
            ])
            ->filter(fn (array $row): bool => ($row['stats']['future_count'] ?? 0) === 0)
            ->sortByDesc(fn (array $row): float => (float) ($row['stats']['score'] ?? -9999))
            ->take($limit)
            ->values();
    }

    /**
     * @param Collection<int, Menu> $menus
     * @return array<int, array<string,mixed>>
     */
    public function statsForMenus(Collection $menus, ?CarbonImmutable $referenceDate = null, ?DailyMeal $excludeDay = null): array
    {
        $referenceDate ??= CarbonImmutable::today();
        $stats = [];

        foreach ($menus as $menu) {
            $stats[(int) $menu->id] = $this->statsForMenu($menu, $referenceDate, $excludeDay);
        }

        return $stats;
    }
}
