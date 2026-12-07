<?php

namespace App\Models;

use Database\Factories\WeekFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Week extends Model
{
    /** @use HasFactory<WeekFactory> */
    use HasFactory;

    protected $fillable = ['week_number', 'start_date', 'include_saturday', 'congregation_id', 'recipes_reminded_at'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'include_saturday' => 'boolean', 'recipes_reminded_at' => 'datetime'];
    }

    /**
     * Congregatia saptamanii, care pregateste masa in toate zilele acesteia.
     */
    public function cookingCongregation(): BelongsTo
    {
        return $this->belongsTo(Congregation::class, 'congregation_id');
    }

    /**
     * Alias pentru compatibilitate cu codul existent pe coloana congregation_id.
     */
    public function congregation(): BelongsTo
    {
        return $this->cookingCongregation();
    }

    public function dailyMeals(): HasMany
    {
        return $this->hasMany(DailyMeal::class);
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(WeekChangeRequest::class);
    }

    /**
     * Perioada raportului: de la prima la ultima masa programata, nu saptamana calendaristica.
     */
    public function periodLabel(): string
    {
        $meals = $this->dailyMeals
            ->filter(fn (DailyMeal $meal): bool => $meal->meal_date !== null)
            ->sortBy(fn (DailyMeal $meal): int => $meal->meal_date->getTimestamp());

        $start = $meals->first()?->meal_date ?? $this->start_date;
        $end = $meals->last()?->meal_date ?? $start;

        return $start->translatedFormat('j F Y').' – '.$end->translatedFormat('j F Y');
    }
}
