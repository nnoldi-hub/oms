<?php

namespace App\Services;

use App\Models\DailyMeal;
use App\Models\User;
use App\Models\Week;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * Anunta responsabilul (coordonatorul congregatiei care gateste) ca o saptamana
 * nu are retete alese. Daca congregatia nu are coordonator, merge la administratori.
 */
class EmptyWeekReminder
{
    /**
     * Zilele de masa de azi incolo, fara nicio reteta aleasa.
     *
     * @return Collection<int, DailyMeal>
     */
    public function daysWithoutRecipes(Week $week): Collection
    {
        return DailyMeal::query()
            ->where('week_id', $week->id)
            ->where('is_free_day', false)
            ->whereDate('meal_date', '>=', CarbonImmutable::today()->toDateString())
            ->whereNull('menu_id')
            ->whereNull('soup_menu_id')
            ->whereNull('dessert_menu_id')
            ->orderBy('meal_date')
            ->get();
    }

    /**
     * @return array{missing: int, recipients: list<string>, fallback_to_admins: bool}
     */
    public function remind(Week $week): array
    {
        $missing = $this->daysWithoutRecipes($week);

        if ($missing->isEmpty()) {
            return ['missing' => 0, 'recipients' => [], 'fallback_to_admins' => false];
        }

        $recipients = User::query()
            ->where('role', 'coordinator')
            ->where('congregation_id', $week->congregation_id)
            ->get();
        $fallback = $recipients->isEmpty();

        if ($fallback) {
            $recipients = User::query()->where('role', 'admin')->get();
        }

        $dates = $missing->map(fn (DailyMeal $meal): string => $meal->meal_date->translatedFormat('D d.m'))->implode(', ');

        Notification::make()
            ->title(sprintf('Alege rețetele pentru săptămâna %d', $week->week_number))
            ->body(sprintf(
                'Zilele fără rețete: %s. Intră în Calendar și alege felurile la care v-ați gândit să gătiți.',
                $dates,
            ))
            ->warning()
            ->sendToDatabase($recipients, true);

        $week->forceFill(['recipes_reminded_at' => now()])->save();

        return [
            'missing' => $missing->count(),
            'recipients' => $recipients->pluck('name')->all(),
            'fallback_to_admins' => $fallback,
        ];
    }

    /**
     * Pentru rulare zilnica: saptamanile care incep in urmatoarele zile (sau sunt
     * in curs), fara retete, reamintite cel mult o data la $everyDays zile.
     */
    public function remindDue(int $daysAhead = 10, int $everyDays = 2): int
    {
        $today = CarbonImmutable::today();
        $count = 0;

        $weeks = Week::query()
            ->whereDate('start_date', '<=', $today->addDays($daysAhead)->toDateString())
            ->whereDate('start_date', '>=', $today->subDays(6)->toDateString())
            ->where(fn ($query) => $query
                ->whereNull('recipes_reminded_at')
                ->orWhere('recipes_reminded_at', '<=', now()->subDays($everyDays)))
            ->orderBy('start_date')
            ->get();

        foreach ($weeks as $week) {
            if ($this->remind($week)['missing'] > 0) {
                $count++;
            }
        }

        return $count;
    }
}
