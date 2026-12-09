<?php

namespace App\Filament\Pages;

use App\Models\DailyMeal;
use App\Models\MenuSuggestion;
use App\Models\Week;
use App\Services\MenuPlanningIndex;
use App\Services\SuggestionNotifier;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Meniul zilelor, fara costuri si fara numere de persoane, pentru membrii
 * echipei. Permite sugestii de schimbare, decise de administrator.
 */
class MeniuEchipa extends Page
{
    private const MAX_PENDING_PER_USER = 10;

    protected string $view = 'filament.pages.meniu-echipa';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Meniul zilelor';

    protected static ?string $title = 'Meniul zilelor';

    protected static string|\UnitEnum|null $navigationGroup = 'Echipa';

    protected static ?int $navigationSort = 1;

    public string $weekFilter = '';

    public ?int $suggestingMealId = null;

    public string $suggestionText = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return ($user?->isTeamMember() ?? false) || ($user?->isAdmin() ?? false);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->weekFilter = (string) (Week::query()
            ->whereDate('start_date', '>=', now()->startOfWeek()->toDateString())
            ->orderBy('start_date')
            ->value('id')
            ?? Week::query()->orderByDesc('start_date')->value('id') ?? '');
    }

    /** @return array<string, string> */
    public function getWeekOptionsProperty(): array
    {
        $options = [];

        foreach (Week::query()->orderBy('start_date')->get() as $week) {
            $options[(string) $week->id] = sprintf('Săptămâna %d (%s)', $week->week_number, $week->periodLabel());
        }

        return $options;
    }

    /** @return Collection<int, DailyMeal> */
    public function getMealsProperty(): Collection
    {
        if ($this->weekFilter === '') {
            return collect();
        }

        return DailyMeal::query()
            ->where('week_id', (int) $this->weekFilter)
            ->with(['menu', 'soupMenu', 'dessertMenu', 'actualMenu', 'cookingCongregation'])
            ->orderBy('meal_date')
            ->get();
    }

    public function getIndexProperty(): MenuPlanningIndex
    {
        return new MenuPlanningIndex;
    }

    /**
     * Ultimele mese dinaintea saptamanii afisate, in ordine cronologica.
     *
     * @return Collection<int, DailyMeal>
     */
    public function getRecentMealsProperty(): Collection
    {
        $first = $this->meals->first()?->meal_date;

        if ($first === null) {
            return collect();
        }

        return DailyMeal::query()
            ->where('is_free_day', false)
            ->whereDate('meal_date', '<', $first->toDateString())
            ->with(['menu', 'soupMenu', 'actualMenu'])
            ->orderByDesc('meal_date')
            ->limit(7)
            ->get()
            ->reverse()
            ->values();
    }

    /**
     * Primele mese de dupa saptamana afisata.
     *
     * @return Collection<int, DailyMeal>
     */
    public function getUpcomingMealsProperty(): Collection
    {
        $last = $this->meals->last()?->meal_date;

        if ($last === null) {
            return collect();
        }

        return DailyMeal::query()
            ->where('is_free_day', false)
            ->whereDate('meal_date', '>', $last->toDateString())
            ->with(['menu', 'soupMenu'])
            ->orderBy('meal_date')
            ->limit(5)
            ->get();
    }

    /**
     * Cand a mai fost servita reteta fata de ziua data si cand mai apare dupa ea.
     *
     * @return array{label: string, color: string, last: ?string, next: ?string}|null
     */
    public function dishInfo(?int $menuId, DailyMeal $meal): ?array
    {
        if ($menuId === null) {
            return null;
        }

        $date = $meal->meal_date->toDateString();
        $stats = $this->index->stats($menuId, $date, (int) $meal->id);
        $next = null;

        foreach ($this->index->usagesOf($menuId, (int) $meal->id) as $usage) {
            if ($usage['date'] > $date) {
                $next = $usage['date'];

                break;
            }
        }

        return [
            'label' => $stats['label'],
            'color' => $stats['color'],
            'last' => $stats['last_served'] === null ? null : \Carbon\CarbonImmutable::parse($stats['last_served'])->format('d.m'),
            'next' => $next === null ? null : \Carbon\CarbonImmutable::parse($next)->format('d.m'),
        ];
    }

    /** @return Collection<int, Collection<int, MenuSuggestion>> */
    public function getMySuggestionsProperty(): Collection
    {
        return MenuSuggestion::query()
            ->where('user_id', auth()->id())
            ->whereIn('daily_meal_id', $this->meals->pluck('id'))
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('daily_meal_id');
    }

    public function startSuggestion(int $mealId): void
    {
        abort_unless(static::canAccess(), 403);

        $this->suggestingMealId = $mealId;
        $this->suggestionText = '';
        $this->resetErrorBag();
    }

    public function cancelSuggestion(): void
    {
        $this->suggestingMealId = null;
        $this->suggestionText = '';
    }

    public function submitSuggestion(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->validate([
            'suggestionText' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'suggestionText.required' => 'Scrie sugestia.',
            'suggestionText.min' => 'Sugestia e prea scurtă.',
            'suggestionText.max' => 'Sugestia poate avea cel mult 1000 de caractere.',
        ]);

        $meal = DailyMeal::query()
            ->whereKey($this->suggestingMealId)
            ->where('week_id', (int) $this->weekFilter)
            ->firstOrFail();

        $pending = MenuSuggestion::query()
            ->where('user_id', auth()->id())
            ->where('status', MenuSuggestion::STATUS_PENDING)
            ->count();

        if ($pending >= self::MAX_PENDING_PER_USER) {
            Notification::make()
                ->title('Ai deja '.self::MAX_PENDING_PER_USER.' sugestii în așteptare. Așteaptă răspunsul administratorului.')
                ->warning()
                ->send();

            return;
        }

        $suggestion = MenuSuggestion::create([
            'daily_meal_id' => $meal->id,
            'user_id' => auth()->id(),
            'body' => trim($this->suggestionText),
            'status' => MenuSuggestion::STATUS_PENDING,
        ]);

        app(SuggestionNotifier::class)->notifyNew($suggestion);

        $this->cancelSuggestion();

        Notification::make()->title('Sugestia a fost trimisă administratorului.')->success()->send();
    }
}
