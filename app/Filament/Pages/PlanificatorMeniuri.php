<?php

namespace App\Filament\Pages;

use App\Models\DailyMeal;
use App\Models\Menu;
use App\Models\Week;
use App\Services\MealChangeNotifier;
use App\Services\MenuSchedulingValidator;
use App\Support\CongregationAccess;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;
use App\Services\MenuPlanningIndex;
use App\Services\PlannerWeekStatus;
use App\Services\RepetitionDetector;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Planificator pe 8 saptamani. Editare directa a felurilor si observatiilor pe
 * saptamana deschisa. Fara costuri, persoane sau contacte. Se incarca doar cele 8 saptamani afisate si un index agregat.
 */
class PlanificatorMeniuri extends Page
{
    public const WEEKS_PER_WINDOW = 8;

    protected string $view = 'filament.pages.planificator-meniuri';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static ?string $navigationLabel = 'Planificator 8 săptămâni';

    protected static ?string $title = 'Planificator meniuri';

    protected static string|\UnitEnum|null $navigationGroup = 'Planificare';

    protected static ?int $navigationSort = 1;

    /** Deplasarea ferestrei, in blocuri de 8 saptamani fata de saptamana curenta. */
    public int $windowPage = 0;

    public ?int $expandedWeekId = null;

    /**
     * Ciorne de editare pentru saptamana deschisa: mealId => [menu_id, soup_menu_id, dessert_menu_id, notes].
     *
     * @var array<int, array<string, mixed>>
     */
    public array $draft = [];

    /** Momentul incarcarii fiecarei zile (updated_at), pentru a detecta modificari intre timp. */
    public array $draftStamps = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return ($user?->isAdmin() ?? false) || ($user?->isCoordinator() ?? false);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function previousWindow(): void
    {
        if ($this->canGoBack) {
            $this->windowPage--;
            $this->expandedWeekId = null;
            $this->forgetComputed();
            $this->loadDraft();
        }
    }

    public function nextWindow(): void
    {
        if ($this->canGoForward) {
            $this->windowPage++;
            $this->expandedWeekId = null;
            $this->forgetComputed();
            $this->loadDraft();
        }
    }

    public function toggleWeek(int $weekId): void
    {
        $this->expandedWeekId = $this->expandedWeekId === $weekId ? null : $weekId;
        $this->forgetComputed();
        $this->loadDraft();
    }

    private function loadDraft(): void
    {
        $this->draft = [];
        $this->draftStamps = [];

        foreach ($this->expandedWeek?->dailyMeals ?? [] as $meal) {
            $this->draft[$meal->id] = [
                'menu_id' => $meal->menu_id,
                'soup_menu_id' => $meal->soup_menu_id,
                'dessert_menu_id' => $meal->dessert_menu_id,
                'notes' => $meal->notes,
            ];
            $this->draftStamps[$meal->id] = (int) $meal->updated_at?->getTimestamp();
        }
    }

    /** Admin sau coordonatorul congregatiei care gateste; zilele libere si cele gatite nu se editeaza. */
    public function canEditMeal(DailyMeal $meal): bool
    {
        $user = auth()->user();

        if ($user === null || $meal->is_free_day || $meal->is_cooked) {
            return false;
        }

        return $user->isAdmin() || ($user->isCoordinator() && CongregationAccess::canManageMeal($user, $meal));
    }

    /** Bifa „Meniu confirmat" pentru o zi; se pune doar pe ce e deja salvat. */
    public function toggleVerified(int $mealId): void
    {
        $week = $this->expandedWeek;
        $meal = $week?->dailyMeals->firstWhere('id', $mealId);
        abort_unless($meal !== null && $this->canVerifyMeal($meal), 403);

        $input = $this->draft[$meal->id] ?? [];
        $dirty = collect(['menu_id', 'soup_menu_id', 'dessert_menu_id'])->contains(
            fn (string $column): bool => (blank($input[$column] ?? null) ? null : (int) $input[$column])
                !== ($meal->{$column} === null ? null : (int) $meal->{$column})
        );

        if ($dirty) {
            Notification::make()->title('Salvează mai întâi modificările zilei, apoi confirmă meniul.')->warning()->send();

            return;
        }

        if ($meal->menu_verified_at === null && $meal->menu_id === null) {
            Notification::make()->title('Alege felul principal înainte de a confirma meniul.')->warning()->send();

            return;
        }

        $verified = $meal->menu_verified_at === null;
        $meal->menu_verified_at = $verified ? now() : null;
        $meal->menu_verified_by = $verified ? auth()->id() : null;
        $meal->save();

        $this->forgetComputed();
        $this->draftStamps[$meal->id] = (int) $meal->fresh()->updated_at?->getTimestamp();
    }

    /** Admin sau coordonatorul congregatiei zilei; nu pentru zile libere. */
    public function canVerifyMeal(DailyMeal $meal): bool
    {
        $user = auth()->user();

        if ($user === null || $meal->is_free_day) {
            return false;
        }

        return $user->isAdmin() || ($user->isCoordinator() && CongregationAccess::canManageMeal($user, $meal));
    }

    private function normalizeNotes(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    public function saveWeek(): void
    {
        $week = $this->expandedWeek;
        abort_unless($week !== null && static::canAccess(), 403);

        $user = auth()->user();
        $validator = app(MenuSchedulingValidator::class);
        $columns = ['menu_id' => 'main', 'soup_menu_id' => 'soup', 'dessert_menu_id' => 'dessert'];
        $saved = 0;
        $problems = [];
        $warnings = [];

        foreach ($week->dailyMeals as $meal) {
            $input = $this->draft[$meal->id] ?? null;

            if ($input === null || ! $this->canEditMeal($meal)) {
                continue;
            }

            $changes = [];

            foreach ($columns as $column => $type) {
                $new = blank($input[$column] ?? null) ? null : (int) $input[$column];
                $old = $meal->{$column} === null ? null : (int) $meal->{$column};

                if ($new !== $old) {
                    $changes[$column] = [$type, $old, $new];
                }
            }

            $notes = $this->normalizeNotes($input['notes'] ?? null);
            $notesChanged = $notes !== $this->normalizeNotes($meal->notes);

            if ($changes === [] && ! $notesChanged) {
                continue;
            }

            $label = $meal->meal_date->translatedFormat('l d.m');

            if ((int) $meal->updated_at?->getTimestamp() !== (int) ($this->draftStamps[$meal->id] ?? 0)) {
                $problems[] = $label.': ziua a fost modificată între timp de altcineva; nu am salvat. Redeschide săptămâna.';

                continue;
            }

            foreach ($changes as $column => [, , $new]) {
                $meal->{$column} = $new;
            }

            if ($notesChanged) {
                $meal->notes = $notes;
            }

            try {
                foreach ($validator->warnings($meal) as $warning) {
                    $warnings[] = $label.': '.$warning;
                }

                $meal->save();
            } catch (ValidationException $exception) {
                $problems[] = $label.': '.collect($exception->errors())->flatten()->first();
                $meal->refresh();

                continue;
            }

            $saved++;

            if ($user->isCoordinator()) {
                foreach ($changes as [$type, $old, $new]) {
                    if ($old !== null) {
                        app(MealChangeNotifier::class)->dishChanged($meal, $type, $old, $new);
                    }
                }
            }
        }

        $this->forgetComputed();
        $this->loadDraft();

        if ($saved > 0) {
            Notification::make()->title($saved === 1 ? 'Ziua a fost salvată.' : "{$saved} zile au fost salvate.")->success()->send();
        } elseif ($problems === []) {
            Notification::make()->title('Nu există modificări de salvat.')->send();
        }

        if ($warnings !== []) {
            Notification::make()->title('Atenție la repetiții')->body(implode("\n", $warnings))->warning()->persistent()->send();
        }

        if ($problems !== []) {
            Notification::make()->title('Unele zile nu au fost salvate')->body(implode("\n", $problems))->danger()->persistent()->send();
        }
    }

    /**
     * Retetele active pe tipuri, cele nefolosite de cel mai mult timp primele.
     *
     * @return array{options: array<string, list<array{id: int, label: string}>>, names: array<int, string>}
     */
    public function getMenuCatalogProperty(): array
    {
        $today = CarbonImmutable::today()->toDateString();
        $lastUsed = [];

        foreach ($this->index->all() as $menuId => $usages) {
            foreach ($usages as $usage) {
                if ($usage['date'] <= $today) {
                    $lastUsed[$menuId] = $usage['date'];
                }
            }
        }

        $menus = Menu::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'type']);
        $options = ['main' => [], 'soup' => [], 'dessert' => []];

        foreach ($menus->sortBy(fn (Menu $menu): string => ($lastUsed[$menu->id] ?? '0000-00-00').'|'.mb_strtolower($menu->name)) as $menu) {
            $date = $lastUsed[$menu->id] ?? null;
            $suffix = $date === null
                ? 'nefolosită'
                : 'acum '.(int) CarbonImmutable::parse($date)->diffInDays(CarbonImmutable::today()).' zile';

            $options[$menu->type][] = ['id' => (int) $menu->id, 'label' => $menu->name.' · '.$suffix];
        }

        return ['options' => $options, 'names' => $menus->pluck('name', 'id')->all()];
    }

    /**
     * Proprietatile calculate sunt memorate pe durata cererii; dupa schimbarea
     * ferestrei sau a cardului extins trebuie golite, altfel se afiseaza datele vechi.
     */
    private function forgetComputed(): void
    {
        unset(
            $this->window,
            $this->canGoBack,
            $this->canGoForward,
            $this->weeks,
            $this->repetitions,
            $this->cards,
            $this->summary,
            $this->expandedWeek,
            $this->expandedDays,
            $this->index,
            $this->menuCatalog,
        );
    }

    /** @return array{ids: list<int>, start: int, total: int} */
    public function getWindowProperty(): array
    {
        $weeks = Week::query()->orderBy('start_date')->orderBy('id')->get(['id', 'start_date'])->values();
        $thisMonday = CarbonImmutable::today()->startOfWeek()->toDateString();

        $anchor = $weeks->search(fn (Week $week): bool => $week->start_date->toDateString() >= $thisMonday);
        $anchor = $anchor === false ? max(0, $weeks->count() - self::WEEKS_PER_WINDOW) : $anchor;

        $start = max(0, $anchor + $this->windowPage * self::WEEKS_PER_WINDOW);

        return [
            'ids' => $weeks->slice($start, self::WEEKS_PER_WINDOW)->pluck('id')->map(fn ($id): int => (int) $id)->all(),
            'start' => $start,
            'total' => $weeks->count(),
        ];
    }

    public function getCanGoBackProperty(): bool
    {
        return $this->window['start'] > 0;
    }

    public function getCanGoForwardProperty(): bool
    {
        return $this->window['start'] + self::WEEKS_PER_WINDOW < $this->window['total'];
    }

    /** @return Collection<int, Week> */
    public function getWeeksProperty(): Collection
    {
        if ($this->window['ids'] === []) {
            return collect();
        }

        return Week::query()
            ->whereIn('id', $this->window['ids'])
            ->orderBy('start_date')
            ->orderBy('id')
            ->with([
                'cookingCongregation:id,name',
                'dailyMeals' => fn (HasMany $query) => $query->orderBy('meal_date')->orderBy('id'),
                'dailyMeals.menu:id,name',
                'dailyMeals.soupMenu:id,name',
                'dailyMeals.dessertMenu:id,name',
            ])
            ->get();
    }

    public function getIndexProperty(): MenuPlanningIndex
    {
        return app(MenuPlanningIndex::class);
    }

    /** @return array{all: list<array<string, mixed>>, by_meal: array<int, list<string>>} */
    public function getRepetitionsProperty(): array
    {
        return app(RepetitionDetector::class)->detect($this->weeks);
    }

    /**
     * Cardurile saptamanilor din fereastra.
     *
     * @return list<array<string, mixed>>
     */
    public function getCardsProperty(): array
    {
        $statusService = app(PlannerWeekStatus::class);
        $repetitions = collect($this->repetitions['all']);

        return $this->weeks->values()->map(function (Week $week, int $position) use ($statusService, $repetitions): array {
            $summary = $statusService->summarize($week);
            $first = $week->dailyMeals->first()?->meal_date ?? $week->start_date;
            $last = $week->dailyMeals->last()?->meal_date ?? $first;

            return $summary + [
                'id' => $week->id,
                'position' => $position + 1,
                'week_number' => $week->week_number,
                'period' => $first->translatedFormat('d M').' – '.$last->translatedFormat('d M'),
                'congregation' => $week->cookingCongregation?->name ?? 'Nealocată',
                'warnings' => $repetitions->where('week_id', $week->id)->count(),
            ];
        })->all();
    }

    /**
     * Indicatori de sus: progres, sumar pe statusuri si indicatori culinari.
     *
     * @return array<string, mixed>
     */
    public function getSummaryProperty(): array
    {
        $cards = collect($this->cards);
        $required = (int) $cards->sum('required_slots');
        $filled = (int) $cards->sum('filled_slots');

        $today = CarbonImmutable::today()->toDateString();
        $scores = [];

        foreach ($this->weeks as $week) {
            foreach ($week->dailyMeals->reject(fn (DailyMeal $meal): bool => (bool) $meal->is_free_day) as $meal) {
                foreach ([$meal->menu_id, $meal->soup_menu_id] as $menuId) {
                    if ($menuId !== null) {
                        $scores[] = $this->index->stats((int) $menuId, $meal->meal_date->toDateString(), (int) $meal->id)['score'];
                    }
                }
            }
        }

        $usage = collect($this->index->all())->map(fn (array $usages): array => [
            'total' => count($usages),
            'last' => end($usages)['date'],
        ]);

        $names = $usage->isEmpty() ? collect() : Menu::query()->whereIn('id', $usage->keys())->pluck('name', 'id');
        $labelled = fn (Collection $rows): array => $rows->map(fn (array $row, int|string $id): array => [
            'name' => (string) ($names[$id] ?? '#'.$id),
            'total' => $row['total'],
        ])->values()->all();

        return [
            'weeks' => $cards->count(),
            'complete' => $cards->whereIn('status', [PlannerWeekStatus::COMPLETE, PlannerWeekStatus::FINISHED])->count(),
            'partial' => $cards->where('status', PlannerWeekStatus::PARTIAL)->count(),
            'empty' => $cards->where('status', PlannerWeekStatus::EMPTY)->count(),
            'percent' => $required === 0 ? 0 : (int) round($filled / $required * 100),
            'recipes_used' => $usage->count(),
            'top_frequent' => $labelled($usage->sortByDesc(fn (array $row): int => $row['total'])->take(5)),
            'top_rare' => $labelled($usage->sortBy(fn (array $row): string => str_pad((string) $row['total'], 6, '0', STR_PAD_LEFT).'|'.$row['last'])->take(5)),
            'diversity' => $scores === [] ? null : (int) round(array_sum($scores) / count($scores)),
            'weeks_ahead' => $cards->filter(fn (array $card): bool => in_array($card['status'], [PlannerWeekStatus::COMPLETE], true)
                && ($this->weeks->firstWhere('id', $card['id'])?->start_date?->toDateString() ?? '') > $today)->count(),
            'unplanned_days' => (int) $cards->where('status', '!=', PlannerWeekStatus::FINISHED)->sum('unplanned_days'),
        ];
    }

    public function getExpandedWeekProperty(): ?Week
    {
        return $this->expandedWeekId === null ? null : $this->weeks->firstWhere('id', $this->expandedWeekId);
    }

    /**
     * Zilele saptamanii extinse, cu statistici de diversitate si repetitii.
     *
     * @return list<array<string, mixed>>
     */
    public function getExpandedDaysProperty(): array
    {
        $week = $this->expandedWeek;

        if ($week === null) {
            return [];
        }

        $status = app(PlannerWeekStatus::class)->summarize($week);
        $repetitions = $this->repetitions['by_meal'];

        $names = $this->menuCatalog['names'];

        return $week->dailyMeals->map(function (DailyMeal $meal) use ($status, $repetitions, $names): array {
            $date = $meal->meal_date->toDateString();
            $editable = $this->canEditMeal($meal);
            $pick = function (string $column, ?string $savedName) use ($meal, $editable, $names): array {
                $id = $editable ? ($this->draft[$meal->id][$column] ?? null) : $meal->{$column};
                $id = blank($id) ? null : (int) $id;

                return [$id, $id === null ? null : ($editable ? ($names[$id] ?? $savedName) : $savedName)];
            };
            $cell = function (string $column, ?string $savedName) use ($pick, $meal, $date): ?array {
                [$id, $name] = $pick($column, $savedName);

                return $id === null ? null : ['name' => (string) $name] + $this->index->stats($id, $date, (int) $meal->id);
            };

            return [
                'id' => $meal->id,
                'date' => $meal->meal_date->translatedFormat('l d.m'),
                'is_free_day' => (bool) $meal->is_free_day,
                'is_cooked' => (bool) $meal->is_cooked,
                'editable' => $editable,
                'can_verify' => $this->canVerifyMeal($meal),
                'verified_at' => $meal->menu_verified_at?->format('d.m H:i'),
                'verified_by' => $meal->menu_verified_by === null ? null : \App\Models\User::find($meal->menu_verified_by)?->name,
                'needs_soup' => $status['days'][$meal->id]['needs_soup'] ?? false,
                'main' => $cell('menu_id', $meal->menu?->name),
                'soup' => $cell('soup_menu_id', $meal->soupMenu?->name),
                'dessert' => $cell('dessert_menu_id', $meal->dessertMenu?->name),
                'notes' => $meal->notes,
                'warnings' => $repetitions[$meal->id] ?? [],
            ];
        })->all();
    }
}
