<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SnackReminderGroup extends Model
{
    protected $fillable = [
        'daily_meal_id',
        'name',
        'message',
        'volunteers_count',
        'delivery_time',
        'location',
        'sender_name',
        'sender_congregation',
        'created_by',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'volunteers_count' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function dailyMeal(): BelongsTo
    {
        return $this->belongsTo(DailyMeal::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function congregations(): BelongsToMany
    {
        return $this->belongsToMany(Congregation::class, 'snack_reminder_group_congregation')
            ->withPivot(['position', 'notified_at'])
            ->withTimestamps()
            ->orderBy('snack_reminder_group_congregation.position')
            ->orderBy('congregations.id');
    }

    /**
     * @param  list<int>  $congregationIds
     */
    public function syncCongregations(array $congregationIds): void
    {
        $ids = array_values(array_unique(array_filter(
            $congregationIds,
            fn ($id): bool => $id !== null && $id !== '',
        )));

        $existing = $this->exists
            ? $this->congregations()->newPivotQuery()->get(['congregation_id', 'notified_at'])->keyBy('congregation_id')
            : collect();

        $sync = [];
        foreach ($ids as $position => $id) {
            $sync[$id] = [
                'position' => $position,
                'notified_at' => $existing->has($id) ? $existing->get($id)->notified_at : null,
            ];
        }

        $this->congregations()->sync($sync);
        $this->unsetRelation('congregations');
    }

    public function markSent(?int $congregationId = null): void
    {
        $this->sent_at ??= now();
        $this->save();

        $query = $this->congregations()->newPivotQuery();

        if ($congregationId !== null) {
            $query->where('congregation_id', $congregationId);
        }

        $query->update(['notified_at' => now()]);
        $this->unsetRelation('congregations');
    }
}
