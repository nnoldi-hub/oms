<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeeklyThankYouMessage extends Model
{
    protected $fillable = [
        'week_id',
        'cooks_message',
        'snacks_message',
        'snack_messages',
        'tone',
        'include_day_notes',
        'sender_name',
        'sender_congregation',
        'created_by',
        'cooks_sent_at',
        'snacks_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'snack_messages' => 'array',
            'include_day_notes' => 'boolean',
            'cooks_sent_at' => 'datetime',
            'snacks_sent_at' => 'datetime',
        ];
    }

    public function week(): BelongsTo
    {
        return $this->belongsTo(Week::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function markSent(string $type): void
    {
        if (! in_array($type, ['cooks', 'snacks'], true)) {
            return;
        }

        $this->{$type.'_sent_at'} ??= now();
        $this->save();
    }
}
