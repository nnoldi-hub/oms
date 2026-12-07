<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sugestie de schimbare propusa de un membru al echipei. Nu modifica nimic
 * singura: administratorul o accepta sau o respinge.
 */
class MenuSuggestion extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'daily_meal_id',
        'user_id',
        'body',
        'status',
        'resolved_by',
        'resolved_at',
        'resolution_note',
        'last_reminded_at',
    ];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime', 'last_reminded_at' => 'datetime'];
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Administratorul vede toate sugestiile; coordonatorul doar pe cele ale zilelor
     * pregatite de congregatia lui; ceilalti nu vad nimic.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if (! $user->isCoordinator() || $user->congregation_id === null) {
            return $query->whereRaw('1 = 0');
        }

        $congregationId = (int) $user->congregation_id;

        return $query->whereHas('dailyMeal', fn (Builder $meal) => $meal->where(fn (Builder $inner) => $inner
            ->where('congregation_id', $congregationId)
            ->orWhereHas('week', fn (Builder $week) => $week->where('congregation_id', $congregationId))));
    }

    public function dailyMeal(): BelongsTo
    {
        return $this->belongsTo(DailyMeal::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
