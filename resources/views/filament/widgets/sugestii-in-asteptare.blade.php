<x-filament-widgets::widget>
    <div style="background:#fef2f2;border:1px solid #fca5a5;border-radius:8px;padding:14px;display:grid;gap:8px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
            <strong style="color:#991b1b;font-size:15px;">
                {{ $this->total }} {{ $this->total === 1 ? 'sugestie de la echipă așteaptă' : 'sugestii de la echipă așteaptă' }} răspuns
            </strong>
            <a href="{{ $this->url }}" style="background:#b91c1c;border-radius:6px;color:#fff;font-size:12px;font-weight:700;padding:8px 14px;text-decoration:none;">Vezi și răspunde</a>
        </div>

        @foreach ($this->suggestions as $suggestion)
            <div style="background:#fff;border-left:3px solid {{ $suggestion->created_at->lt(now()->subDay()) ? '#b91c1c' : '#f59e0b' }};padding:6px 10px;font-size:13px;">
                <div style="color:#66756e;font-size:12px;">
                    {{ $suggestion->dailyMeal?->meal_date?->translatedFormat('l d.m') ?? '—' }}
                    · {{ $suggestion->dailyMeal?->menu?->name ?? 'fără meniu' }}
                    · {{ $suggestion->user?->name ?? '—' }}
                    · de {{ $suggestion->created_at->diffForHumans(null, true) }}
                    @if ($suggestion->created_at->lt(now()->subDay()))
                        <strong style="color:#b91c1c;">· fără răspuns de peste o zi</strong>
                    @endif
                </div>
                <div>{{ \Illuminate\Support\Str::limit($suggestion->body, 220) }}</div>
            </div>
        @endforeach
    </div>
</x-filament-widgets::widget>
