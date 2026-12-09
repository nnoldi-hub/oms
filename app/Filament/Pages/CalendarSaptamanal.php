<?php

namespace App\Filament\Pages;

use App\Console\Commands\FillMenus;
use App\Models\Congregation;
use App\Models\DailyMeal;
use App\Models\Donation;
use App\Models\FoodFundTransaction;
use App\Models\Menu;
use App\Models\MenuSuggestion;
use App\Models\SupplyContribution;
use App\Models\Volunteer;
use App\Models\Week;
use App\Models\WeekChangeRequest;
use App\Models\WorkTeam;
use App\Services\DailyMealCostCalculator;
use App\Services\DailyMessageBuilder;
use App\Services\DonationSummaryService;
use App\Services\EmptyWeekReminder;
use App\Services\MealChangeNotifier;
use App\Services\MenuSchedulingValidator;
use App\Services\MenuUsageInsight;
use App\Services\PeriodProgramPlanner;
use App\Services\WeekChangeRequestService;
use App\Services\WeekCongregationChanger;
use App\Services\WeekScheduleSummaryService;
use App\Support\CongregationAccess;
use App\Support\CongregationRole;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CalendarSaptamanal extends Page
{
    protected string $view = 'filament.pages.calendar-saptamanal';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Calendar saptamanal';

    protected static string|\UnitEnum|null $navigationGroup = 'Planificare';

    protected static ?int $navigationSort = 1;

    public ?int $weekId = null;

    /** @var array<int, int> */
    public array $estimatedPeople = [];

    /** @var array<int, string|null> */
    public array $maximumBudget = [];

    /** @var array<int, int|null> */
    public array $contributorCount = [];

    public ?int $moveDayMealId = null;

    public ?string $moveDayDate = null;

    public ?int $moveWeekId = null;

    public int $moveWeekDays = 1;

    public ?int $freeDayMealId = null;

    public bool $freeDayShiftRest = false;

    /** @var array<string, bool> data (Y-m-d) => bifat */
    public array $workingDayDates = [];

    /** @var array<int, list<int>> */
    public array $dayCongregations = [];

    /** @var array<int, int|null> */
    public array $plannedMenus = [];

    /** @var array<int, int|null> */
    public array $plannedSoups = [];

    /** @var array<int, int|null> */
    public array $plannedDesserts = [];

    /** @var array<int, bool> */
    public array $cookedFlags = [];

    /** @var array<int, bool> */
    public array $excludeFromReports = [];

    /** @var array<int, int|null> */
    public array $actualMenus = [];

    /** @var array<int, string|null> */
    public array $actualCosts = [];

    /** @var array<int, string>|null */
    protected ?array $lastUsedDates = null;

    /** @var array<int, string|null> */
    public array $cateringSuppliers = [];

    public ?int $newDishMealId = null;

    public ?string $newDishType = null;

    public string $newDishName = '';

    public ?int $suggestWeekId = null;

    public bool $showProgramPeriod = false;

    public ?string $programFrom = null;

    public ?string $programTo = null;

    public bool $programIncludeSaturday = false;

    public string $programMode = 'replace';

    public bool $programReuseMenus = true;

    /** @var array<string, bool> data (Y-m-d) => bifat */
    public array $programHolidays = [];

    /** @var list<string> */
    public array $programSuggestedHolidays = [];

    public ?string $programNewHoliday = null;

    public string $programDeleteProtectedConfirmation = '';

    /** @var array<string, mixed>|null */
    public ?array $programPreview = null;

    public ?int $pendingWorkingDayMealId = null;

    public ?string $pendingWorkingDayDate = null;

    public bool $showCreateWeek = false;

    public ?int $newWeekNumber = null;

    public ?string $newWeekStartDate = null;

    public ?int $newWeekCongregationId = null;

    public ?int $pendingDeleteWeekId = null;

    public ?int $peopleMealId = null;

    public ?int $editingVolunteerId = null;

    public string $volunteerName = '';

    public string $volunteerPhone = '';

    /** @var array<string, bool> */
    public array $volunteerRoles = [];

    public bool $volunteerHasAllergies = false;

    public string $volunteerAllergyDetails = '';

    public ?string $contributionAmount = null;

    public string $contributionStatus = 'promis';

    public string $contributionNote = '';

    /** @var array<string, bool> */
    public array $applyToDays = [];

    public bool $applyContribution = false;

    public ?int $teamsMealId = null;

    public bool $includePhones = true;

    public bool $showPlanPdf = false;

    public ?int $editingTeamId = null;

    public string $teamName = '';

    public ?int $teamMemberCount = null;

    public string $teamStartsAt = '';

    public string $teamEndsAt = '';

    public string $teamLocation = '';

    public ?string $teamSupplyResponsible = '';

    public ?string $weekChangeMode = null;

    public ?int $weekChangeTargetCongregationId = null;

    public ?int $weekChangeSecondWeekId = null;

    public string $weekChangeReason = '';

    public bool $weekChangeConfirmCooked = false;

    /** @var array<string, mixed>|null */
    public ?array $weekChangePreview = null;

    public bool $showWeekChangeRequest = false;

    public string $weekChangeRequestReason = '';

    public ?int $weekChangeRequestPreferredCongregationId = null;

    public ?int $weekChangeRequestPreferredWeekId = null;

    public ?int $dayChangeMealId = null;

    public string $dayChangeType = 'replace';

    public ?int $dayChangeFromCongregationId = null;

    public ?int $dayChangeToCongregationId = null;

    public ?int $dayChangeSecondMealId = null;

    public ?int $dayChangeSecondCongregationId = null;

    public string $dayChangeReason = '';

    public bool $showPastWeeks = false;

    public function mount(): void
    {
        $this->weekId = $this->defaultWeekId();
        $this->loadCalendarValues();
    }

    /**
     * Saptamana in curs; daca nu exista, prima viitoare; altfel prima din lista.
     */
    private function defaultWeekId(): ?int
    {
        $today = CarbonImmutable::today();
        $weeks = $this->weeks;

        $current = $weeks->first(fn (Week $week): bool => $week->start_date->lte($today) && $week->start_date->addDays(6)->gte($today));
        $upcoming = $weeks
            ->filter(fn (Week $week): bool => $week->start_date->gt($today))
            ->sortBy('start_date')
            ->first();

        return ($current ?? $upcoming ?? $weeks->first())?->id;
    }

    /**
     * Saptamanile din selector: cea in curs si cele viitoare. Cele trecute apar
     * doar la cerere, cu exceptia celei selectate acum.
     *
     * @return Collection<int, Week>
     */
    public function getVisibleWeeksProperty(): Collection
    {
        if ($this->showPastWeeks) {
            return $this->weeks;
        }

        $today = CarbonImmutable::today();

        return $this->weeks
            ->filter(fn (Week $week): bool => $week->start_date->addDays(6)->gte($today) || $week->id === $this->weekId)
            ->values();
    }

    public function updatedWeekId(): void
    {
        $this->loadCalendarValues();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Week::class) ?? false;
    }

    public function getWeeksProperty(): Collection
    {
        $query = Week::query()->orderBy('week_number');
        $user = auth()->user();

        if ($user?->isCoordinator()) {
            CongregationAccess::scopeWeeks($query, $user);
        }

        return $query->get();
    }

    public function getSelectedWeekProperty(): ?Week
    {
        $week = $this->weeks->firstWhere('id', $this->weekId);

        return $week?->load([
            'dailyMeals' => fn (HasMany $query) => $this->scopeDailyMealsForUser($query)->orderBy('meal_date'),
            'dailyMeals.congregation',
            'dailyMeals.contributingCongregations',
            'dailyMeals.updatedBy',
            'dailyMeals.menu',
            'dailyMeals.soupMenu',
            'dailyMeals.dessertMenu',
            'dailyMeals.volunteers',
            'dailyMeals.workTeams',
        ]);
    }

    public function getCanViewScheduleSummaryProperty(): bool
    {
        return app(WeekScheduleSummaryService::class)->canView();
    }

    /** @return Collection<int, array{week_id: int, week_number: int, start_date: string, end_date: string, period: string, working_days: string, cooking: string, contributors: string, contributors_count: int, contributors_by_day: list<array{day: string, names: list<string>}>, days_count: int}> */
    public function getScheduleSummaryProperty(): Collection
    {
        return app(WeekScheduleSummaryService::class)->upcoming();
    }

    /**
     * @return array<string, list<array{icon: string, label: string}>>
     */
    public function getSupplyIndicatorsProperty(): array
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return [];
        }

        $query = SupplyContribution::query()
            ->whereBetween('delivery_date', [
                $week->start_date->toDateString(),
                $week->start_date->copy()->addDays(4)->toDateString(),
            ])
            ->with(['congregation', 'supplyItem']);

        if (auth()->user()?->isCoordinator()) {
            $query->where('congregation_id', auth()->user()->congregation_id);
        }

        return $query
            ->get()
            ->groupBy(fn (SupplyContribution $contribution): string => $contribution->delivery_date->toDateString())
            ->map(fn ($contributions): array => $this->buildSupplyIndicators($contributions))
            ->all();
    }

    private function scopeDailyMealsForUser(HasMany $query): HasMany
    {
        $user = auth()->user();

        if ($user?->isCoordinator()) {
            CongregationAccess::scopeMealsRelation($query, $user);
        }

        return $query;
    }

    public function saveEstimatedPeople(int $mealId): void
    {
        $this->validate([
            "estimatedPeople.{$mealId}" => ['required', 'integer', 'min:0', 'max:5000'],
        ]);

        $dailyMeal = DailyMeal::query()
            ->whereKey($mealId)
            ->where('week_id', $this->weekId)
            ->firstOrFail();

        Gate::authorize('update', $dailyMeal);

        $dailyMeal->update(['estimated_people' => (int) $this->estimatedPeople[$mealId]]);

        Notification::make()
            ->title('Numarul de portii a fost actualizat.')
            ->success()
            ->send();
    }

    public function saveBudget(int $mealId): void
    {
        $this->validate([
            "maximumBudget.{$mealId}" => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            "contributorCount.{$mealId}" => ['nullable', 'integer', 'min:1', 'max:5000'],
        ]);

        $dailyMeal = DailyMeal::query()->whereKey($mealId)->where('week_id', $this->weekId)->firstOrFail();

        Gate::authorize('update', $dailyMeal);
        abort_unless(auth()->user()?->isAdmin() || auth()->user()?->isCoordinator(), 403);

        $dailyMeal->update([
            'maximum_budget' => blank($this->maximumBudget[$mealId] ?? null) ? null : $this->maximumBudget[$mealId],
            'contributor_count' => blank($this->contributorCount[$mealId] ?? null) ? null : $this->contributorCount[$mealId],
        ]);

        Notification::make()->title('Bugetul zilei a fost actualizat.')->success()->send();
    }

    public function openMoveDay(int $mealId): void
    {
        $meal = $this->calendarMeal($mealId);

        $this->moveDayMealId = $meal->id;
        $this->moveDayDate = $meal->meal_date->toDateString();
    }

    public function moveDay(): void
    {
        $this->validate([
            'moveDayDate' => ['required', 'date'],
        ]);

        $meal = $this->calendarMeal((int) $this->moveDayMealId);

        $newDate = CarbonImmutable::parse($this->moveDayDate)->toDateString();

        if ($newDate === $meal->meal_date->toDateString()) {
            $this->closeSchedulingAction();

            return;
        }

        $conflict = DailyMeal::query()
            ->whereDate('meal_date', $newDate)
            ->whereKeyNot($meal->id)
            ->exists();

        if ($conflict) {
            Notification::make()
                ->title('In acea zi exista deja o masa programata.')
                ->danger()
                ->send();

            return;
        }

        $warnings = $this->previewWarnings($meal, $newDate);

        $meal->meal_date = $newDate;
        $meal->save();

        $this->closeSchedulingAction();
        $this->loadCalendarValues();
        $this->notifyWarnings($warnings, 'Ziua a fost mutata. Retetele au ramas neschimbate.');
    }

    public function openMoveWeek(int $weekId): void
    {
        $this->moveWeekId = $weekId;
        $this->moveWeekDays = 1;
    }

    public function moveWeek(): void
    {
        $this->validate([
            'moveWeekDays' => ['required', 'integer', 'min:-30', 'max:30'],
        ]);

        $week = Week::query()->findOrFail((int) $this->moveWeekId);
        $meals = $week->dailyMeals()->orderBy('meal_date')->get();

        $targetDates = $meals->map(
            fn (DailyMeal $meal): string => $meal->meal_date->addDays($this->moveWeekDays)->toDateString(),
        );

        $conflict = DailyMeal::query()
            ->whereIn(DB::raw('date(meal_date)'), $targetDates->all())
            ->whereNotIn('id', $meals->pluck('id'))
            ->exists();

        if ($conflict) {
            Notification::make()
                ->title('Mutarea intra in conflict cu alte zile de masa existente.')
                ->danger()
                ->send();

            return;
        }

        DB::transaction(function () use ($meals, $targetDates): void {
            $sorted = $meals
                ->sortByDesc(fn (DailyMeal $meal): string => $meal->meal_date->toDateString())
                ->values();

            foreach ($sorted as $meal) {
                $offset = $meals->search(fn (DailyMeal $candidate): bool => $candidate->id === $meal->id);
                $meal->meal_date = $targetDates[$offset];
                $meal->save();
            }

            $week = $meals->first()->week;
            $week->start_date = $week->start_date->addDays($this->moveWeekDays);
            $week->save();
        });

        $this->closeSchedulingAction();
        $this->loadCalendarValues();

        Notification::make()
            ->title('Saptamana a fost mutata cu '.$this->moveWeekDays.' zile.')
            ->success()
            ->send();
    }

    public function openFreeDay(int $mealId): void
    {
        $meal = $this->calendarMeal($mealId);

        $this->freeDayMealId = $meal->id;
        $this->freeDayShiftRest = false;
    }

    public function markFreeDay(): void
    {
        $meal = $this->calendarMeal((int) $this->freeDayMealId);

        DB::transaction(function () use ($meal): void {
            $meal->is_free_day = true;
            $meal->menu_id = null;
            $meal->soup_menu_id = null;
            $meal->dessert_menu_id = null;
            $meal->save();

            if ($this->freeDayShiftRest) {
                $following = DailyMeal::query()
                    ->where('week_id', $meal->week_id)
                    ->whereDate('meal_date', '>', $meal->meal_date->toDateString())
                    ->orderBy('meal_date')
                    ->get();

                foreach ($following as $next) {
                    $next->meal_date = $next->meal_date->addDay();
                    $next->save();
                }
            }
        });

        $this->closeSchedulingAction();
        $this->loadCalendarValues();

        Notification::make()
            ->title($this->freeDayShiftRest
                ? 'Ziua a fost marcata libera, iar restul programului a fost mutat cu o zi.'
                : 'Ziua a fost marcata libera; restul programului a ramas neschimbat.')
            ->success()
            ->send();
    }

    public function closeSchedulingAction(): void
    {
        $this->moveDayMealId = null;
        $this->moveDayDate = null;
        $this->moveWeekId = null;
        $this->freeDayMealId = null;
        $this->freeDayShiftRest = false;
        $this->pendingWorkingDayMealId = null;
        $this->pendingWorkingDayDate = null;
        $this->suggestWeekId = null;
        $this->closeNewDish();
    }

    /**
     * @return Collection<int, Week>
     */
    public function getOtherWeeksProperty(): Collection
    {
        return $this->weeks->where('id', '!=', $this->weekId)->values();
    }

    public function canManageWeekCongregation(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function openWeekChange(string $mode): void
    {
        abort_unless($this->canManageWeekCongregation(), 403);
        abort_unless(in_array($mode, ['move', 'swap'], true), 422);

        $this->weekChangeMode = $mode;
        $this->weekChangeTargetCongregationId = null;
        $this->weekChangeSecondWeekId = null;
        $this->weekChangeReason = '';
        $this->weekChangeConfirmCooked = false;
        $this->weekChangePreview = null;
    }

    public function previewWeekChange(): void
    {
        abort_unless($this->canManageWeekCongregation(), 403);

        $week = $this->selectedWeek;
        abort_if($week === null, 404);

        $changer = app(WeekCongregationChanger::class);

        if ($this->weekChangeMode === 'move') {
            $target = Congregation::query()->find($this->weekChangeTargetCongregationId);
            abort_if($target === null, 422);

            $this->weekChangePreview = $changer->preview($week, $target);
        } elseif ($this->weekChangeMode === 'swap') {
            $other = Week::query()->find((int) $this->weekChangeSecondWeekId);
            abort_if($other === null, 422);

            $this->weekChangePreview = $changer->preview($week, $other->congregation);
        }
    }

    public function applyWeekChange(): void
    {
        abort_unless($this->canManageWeekCongregation(), 403);

        $this->validate([
            'weekChangeReason' => ['required', 'string', 'min:3', 'max:500'],
        ], [], ['weekChangeReason' => 'motivul']);

        $week = $this->selectedWeek;
        abort_if($week === null, 404);

        $changer = app(WeekCongregationChanger::class);
        $admin = auth()->user();

        if ($this->weekChangeMode === 'move') {
            $target = Congregation::query()->findOrFail((int) $this->weekChangeTargetCongregationId);
            $preview = $changer->preview($week, $target);

            if ($preview['has_cooked'] && ! $this->weekChangeConfirmCooked) {
                $this->addError('weekChangeConfirmCooked', 'Zilele au deja cost real sau au fost gatite. Bifeaza confirmarea pentru a continua.');

                return;
            }

            $changer->move($week, $target, $this->weekChangeReason, $admin);
        } elseif ($this->weekChangeMode === 'swap') {
            $other = Week::query()->findOrFail((int) $this->weekChangeSecondWeekId);
            $changer->swap($week, $other, $this->weekChangeReason, $admin);
        } else {
            abort(422);
        }

        $this->closeWeekChange();
        $this->loadCalendarValues();

        Notification::make()->title('Saptamana a fost actualizata.')->success()->send();
    }

    public function closeWeekChange(): void
    {
        $this->weekChangeMode = null;
        $this->weekChangeTargetCongregationId = null;
        $this->weekChangeSecondWeekId = null;
        $this->weekChangeReason = '';
        $this->weekChangeConfirmCooked = false;
        $this->weekChangePreview = null;
    }

    public function openWeekChangeRequest(): void
    {
        $this->showWeekChangeRequest = true;
        $this->weekChangeRequestReason = '';
        $this->weekChangeRequestPreferredCongregationId = null;
        $this->weekChangeRequestPreferredWeekId = null;
    }

    public function closeWeekChangeRequest(): void
    {
        $this->showWeekChangeRequest = false;
    }

    public function submitWeekChangeRequest(): void
    {
        $week = $this->selectedWeek;
        abort_if($week === null, 404);
        abort_unless($this->canSeeWeekFinancials($week), 403);

        $this->validate([
            'weekChangeRequestReason' => ['required', 'string', 'min:3', 'max:500'],
        ], [], ['weekChangeRequestReason' => 'motivul']);

        app(WeekChangeRequestService::class)->create(
            $week,
            auth()->user(),
            $this->weekChangeRequestReason,
            $this->weekChangeRequestPreferredCongregationId === null ? null : Congregation::query()->find($this->weekChangeRequestPreferredCongregationId),
            $this->weekChangeRequestPreferredWeekId === null ? null : Week::query()->find($this->weekChangeRequestPreferredWeekId),
        );

        $this->closeWeekChangeRequest();

        Notification::make()->title('Cererea a fost trimisa administratorilor.')->success()->send();
    }

    public function saveDayCongregations(int $mealId): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $meal = DailyMeal::query()->whereKey($mealId)->where('week_id', $this->weekId)->firstOrFail();
        $ids = collect($this->dayCongregations[$mealId] ?? [])
            ->filter(fn ($id): bool => $id !== null && $id !== '')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        abort_if($ids !== [] && Congregation::query()->whereKey($ids)->count() !== count($ids), 422);

        $meal->syncContributingCongregations($ids, auth()->user());
        $this->loadCalendarValues();

        $actualCount = count($meal->fresh()->contributingCongregationIds());

        if ($actualCount !== 3) {
            Notification::make()
                ->title('Congregatiile au fost salvate.')
                ->body('Atentie: ziua nu are exact trei congregatii ('.$actualCount.' selectate).')
                ->warning()
                ->send();

            return;
        }

        Notification::make()->title('Cele trei congregatii au fost salvate.')->success()->send();
    }

    public function openDayChange(int $mealId, string $type): void
    {
        $meal = DailyMeal::query()->whereKey($mealId)->where('week_id', $this->weekId)->firstOrFail();
        abort_unless($this->canChangeContribution($meal), 403);
        abort_unless(in_array($type, ['replace', 'swap'], true), 422);

        $this->dayChangeMealId = $mealId;
        $this->dayChangeType = $type;
        $this->dayChangeFromCongregationId = null;
        $this->dayChangeToCongregationId = null;
        $this->dayChangeSecondMealId = null;
        $this->dayChangeSecondCongregationId = null;
        $this->dayChangeReason = '';
    }

    public function closeDayChange(): void
    {
        $this->dayChangeMealId = null;
        $this->dayChangeType = 'replace';
        $this->dayChangeFromCongregationId = null;
        $this->dayChangeToCongregationId = null;
        $this->dayChangeSecondMealId = null;
        $this->dayChangeSecondCongregationId = null;
        $this->dayChangeReason = '';
        $this->resetErrorBag();
    }

    public function submitDayChange(): void
    {
        $meal = DailyMeal::query()->whereKey((int) $this->dayChangeMealId)->where('week_id', $this->weekId)->firstOrFail();
        abort_unless($this->canChangeContribution($meal), 403);

        $rules = [
            'dayChangeReason' => ['required', 'string', 'min:3', 'max:500'],
            'dayChangeFromCongregationId' => ['required', 'integer', 'exists:congregations,id'],
        ];

        if ($this->dayChangeType === 'swap') {
            $rules['dayChangeSecondMealId'] = ['required', 'integer', 'exists:daily_meals,id'];
            $rules['dayChangeSecondCongregationId'] = ['required', 'integer', 'exists:congregations,id'];
        } else {
            $rules['dayChangeToCongregationId'] = ['required', 'integer', 'exists:congregations,id'];
        }

        $this->validate($rules, [], [
            'dayChangeReason' => 'motivul',
            'dayChangeFromCongregationId' => 'congregatia de inlocuit',
            'dayChangeToCongregationId' => 'congregatia noua',
            'dayChangeSecondMealId' => 'ziua a doua',
            'dayChangeSecondCongregationId' => 'congregatia din ziua a doua',
        ]);

        $from = Congregation::query()->findOrFail((int) $this->dayChangeFromCongregationId);
        $targetMeal = null;
        $targetFrom = null;
        $to = null;

        $user = auth()->user();
        $isContributorOnly = $user !== null && CongregationAccess::isContributorOnly($user, $meal);

        if ($isContributorOnly && $user->congregation_id !== null && (int) $from->id !== (int) $user->congregation_id) {
            throw ValidationException::withMessages([
                'dayChangeFromCongregationId' => 'Poti cere doar schimbarea propriei contributii.',
            ]);
        }

        if (! $meal->hasContributingCongregation((int) $from->id)) {
            throw ValidationException::withMessages([
                'dayChangeFromCongregationId' => 'Congregatia selectionata nu contribuie la ziua aleasa.',
            ]);
        }

        if ($this->dayChangeType === 'swap' && $isContributorOnly) {
            throw ValidationException::withMessages([
                'dayChangeType' => 'Contribuitorii pot cere doar inlocuirea propriei contributii.',
            ]);
        }

        if ($this->dayChangeType === 'swap') {
            $targetMeal = DailyMeal::query()->findOrFail((int) $this->dayChangeSecondMealId);
            $targetFrom = Congregation::query()->findOrFail((int) $this->dayChangeSecondCongregationId);

            if (! $targetMeal->hasContributingCongregation((int) $targetFrom->id)) {
                throw ValidationException::withMessages([
                    'dayChangeSecondCongregationId' => 'Congregatia selectionata nu contribuie in ziua a doua.',
                ]);
            }
        } else {
            $to = Congregation::query()->findOrFail((int) $this->dayChangeToCongregationId);

            if ($meal->hasCookingCongregation((int) $to->id)) {
                throw ValidationException::withMessages([
                    'dayChangeToCongregationId' => 'Congregatia care gateste nu poate fi adaugata si ca contribuitoare.',
                ]);
            }
        }

        app(WeekChangeRequestService::class)->createDayRequest(
            $meal,
            auth()->user(),
            $this->dayChangeReason,
            $from,
            $to,
            $targetMeal,
            $targetFrom,
        );

        $this->closeDayChange();

        Notification::make()->title('Cererea a fost trimisa administratorilor.')->success()->send();
    }

    /**
     * @return Collection<int, WeekChangeRequest>
     */
    public function getMyWeekChangeRequestsProperty(): Collection
    {
        return WeekChangeRequest::query()
            ->where('user_id', auth()->id())
            ->with(['week', 'preferredCongregation', 'preferredWeek'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();
    }

    private function calendarMeal(int $mealId): DailyMeal
    {
        $meal = DailyMeal::query()
            ->whereKey($mealId)
            ->where('week_id', $this->weekId)
            ->firstOrFail();

        Gate::authorize('update', $meal);
        abort_unless(auth()->user()?->isAdmin(), 403);

        return $meal;
    }

    /**
     * Ziua poate fi organizata (retete, echipe, persoane) de administrator
     * sau de coordonatorul congregatiei care raspunde de ea.
     */
    public function canOrganize(DailyMeal $meal): bool
    {
        $user = auth()->user();

        return (bool) ($user?->isAdmin()
            || ($user?->isCoordinator() && CongregationAccess::canManageMeal($user, $meal)));
    }

    public function canSeeFinancials(DailyMeal $meal): bool
    {
        $user = auth()->user();

        return (bool) ($user?->isAdmin()
            || $user?->isConstructionTeam()
            || ($user?->isCoordinator() && CongregationAccess::canManageMeal($user, $meal)));
    }

    public function canSeeWeekFinancials(Week $week): bool
    {
        $user = auth()->user();

        return (bool) ($user?->isAdmin()
            || $user?->isConstructionTeam()
            || ($user?->isCoordinator() && CongregationAccess::cooksInWeek($user, $week)));
    }

    public function canSeePeople(DailyMeal $meal): bool
    {
        return $this->canSeeFinancials($meal);
    }

    public function canSeeWeekPeople(Week $week): bool
    {
        return $this->canSeeWeekFinancials($week);
    }

    public function canViewFullMeal(DailyMeal $meal): bool
    {
        $user = auth()->user();

        return $user !== null && CongregationAccess::canViewFullMeal($user, $meal);
    }

    public function canChangeContribution(DailyMeal $meal): bool
    {
        $user = auth()->user();

        return $user !== null && CongregationAccess::canChangeContribution($user, $meal);
    }

    public function canSeeCongregationSheet(Congregation $congregation): bool
    {
        $user = auth()->user();

        return $user !== null && CongregationAccess::canSeeCongregation($user, $congregation);
    }

    public function dayChangeIsContributorOnly(): bool
    {
        if ($this->dayChangeMealId === null) {
            return false;
        }

        $user = auth()->user();
        $meal = DailyMeal::query()->find($this->dayChangeMealId);

        return $user !== null
            && $meal !== null
            && CongregationAccess::isContributorOnly($user, $meal);
    }

    public function isOwnContributionChange(): bool
    {
        if (! $this->dayChangeIsContributorOnly()) {
            return false;
        }

        $user = auth()->user();

        return $user !== null
            && $user->congregation_id !== null
            && (int) $user->congregation_id === (int) $this->dayChangeFromCongregationId;
    }

    /**
     * @return Collection<int, Congregation>
     */
    public function getDayChangeFromOptionsProperty(): Collection
    {
        $meal = $this->dayChangeMealId === null ? null : DailyMeal::query()->find($this->dayChangeMealId);
        $user = auth()->user();

        if ($meal !== null && $user !== null && $this->dayChangeIsContributorOnly()) {
            return Congregation::query()->whereKey($user->congregation_id)->get();
        }

        return $meal?->contributingCongregations ?? collect();
    }

    /**
     * @return Collection<int, Congregation>
     */
    public function getDayChangeToOptionsProperty(): Collection
    {
        $meal = $this->dayChangeMealId === null ? null : DailyMeal::query()->find($this->dayChangeMealId);
        $excluded = array_values(array_filter([
            $meal?->congregation_id,
            $this->isOwnContributionChange() ? auth()->user()?->congregation_id : null,
        ]));

        return Congregation::query()
            ->where('type', CongregationRole::CONTRIBUTES)
            ->whereKeyNot($excluded)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Congregation>
     */
    public function getContributorOptionsProperty(): Collection
    {
        return Congregation::query()
            ->where('type', CongregationRole::CONTRIBUTES)
            ->orderBy('name')
            ->get();
    }

    private function organizerMeal(int $mealId): DailyMeal
    {
        $meal = DailyMeal::query()
            ->whereKey($mealId)
            ->where('week_id', $this->weekId)
            ->firstOrFail();

        abort_unless($this->canOrganize($meal), 403);

        return $meal;
    }

    /**
     * @return array<int, string>
     */
    private function previewWarnings(DailyMeal $meal, string $newDate): array
    {
        $probe = $meal->replicate(['id']);
        $probe->meal_date = $newDate;

        return app(MenuSchedulingValidator::class)->warnings($probe);
    }

    /**
     * @param  array<int, string>  $warnings
     */
    private function notifyWarnings(array $warnings, string $title): void
    {
        $notification = Notification::make()->title($title)->success();

        if ($warnings !== []) {
            $notification
                ->title($title)
                ->body(implode(' ', $warnings))
                ->warning();
        }

        $notification->send();
    }

    /** @return array<int, array{total_cost: float, has_missing_prices: bool, is_partial: bool}> */
    public function getDailyCostsProperty(DailyMealCostCalculator $calculator): array
    {
        return $this->selectedWeek?->dailyMeals
            ->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->id => $calculator->calculate($dailyMeal)])
            ->all() ?? [];
    }

    /** @return array<int, array<int, string>> mealId => lista de avertismente */
    public function getCardWarningsProperty(): array
    {
        $validator = app(MenuSchedulingValidator::class);

        return $this->selectedWeek?->dailyMeals
            ->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->id => $validator->warnings($dailyMeal)])
            ->all() ?? [];
    }

    /**
     * Notele despre folosirea meniurilor selectate, calculate din starea
     * dropdown-urilor (inainte de salvare). Nu blocheaza salvarea si nu
     * dubleaza avertismentele din MenuSchedulingValidator.
     *
     * @return array<int, array<string, string>> mealId => tip => nota
     */
        public function getMenuUsageNotesProperty(): array
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return [];
        }

        $insight = app(MenuUsageInsight::class);
        $notes = [];

        foreach ($week->dailyMeals as $dailyMeal) {
            foreach ([
                'main' => $this->plannedMenus[$dailyMeal->id] ?? null,
                'soup' => $this->plannedSoups[$dailyMeal->id] ?? null,
                'dessert' => $this->plannedDesserts[$dailyMeal->id] ?? null,
            ] as $type => $menuId) {
                if (blank($menuId) || $dailyMeal->is_free_day) {
                    continue;
                }

                $note = $insight->notes((int) $menuId, $dailyMeal->meal_date, $dailyMeal);

                if ($note !== []) {
                    $notes[$dailyMeal->id][$type] = implode(' ', $note);
                }
            }
        }

        return $notes;
    }

    /**
     * Avertizari pentru selectia curenta (inclusiv cand se alege din dropdown, inainte de salvare).
     *
     * @return array<int, list<array{type:string,tone:string,message:string}>>
     */
    public function getMenuSelectionWarningsProperty(): array
    {
        $week = $this->selectedWeek;
        if ($week === null) {
            return [];
        }

        $analytics = app(\App\Services\RecipePlanningAnalyticsService::class);
        $warnings = [];

        foreach ($week->dailyMeals as $dailyMeal) {
            if ($dailyMeal->is_free_day) {
                continue;
            }

            foreach ([
                'main' => $this->plannedMenus[$dailyMeal->id] ?? null,
                'soup' => $this->plannedSoups[$dailyMeal->id] ?? null,
                'dessert' => $this->plannedDesserts[$dailyMeal->id] ?? null,
            ] as $type => $menuId) {
                if (blank($menuId)) {
                    continue;
                }

                $stats = $analytics->statsForMenu((int) $menuId, CarbonImmutable::parse($dailyMeal->meal_date), $dailyMeal);
                $daysAgo = $stats['days_ago'];
                $future = (int) ($stats['future_count'] ?? 0);

                if (is_int($daysAgo) && $daysAgo < 14) {
                    $warnings[$dailyMeal->id][] = [
                        'type' => $type,
                        'tone' => 'red',
                        'message' => '[RECENT] Aceasta reteta a fost servita acum ' . $daysAgo . ' ' . ($daysAgo === 1 ? 'zi' : 'zile') . '.',
                    ];
                } elseif (is_int($daysAgo) && $daysAgo < 30) {
                    $warnings[$dailyMeal->id][] = [
                        'type' => $type,
                        'tone' => 'yellow',
                        'message' => 'Reteta a fost servita recent (acum ' . $daysAgo . ' zile).',
                    ];
                }

                if ($future > 0) {
                    $warnings[$dailyMeal->id][] = [
                        'type' => $type,
                        'tone' => 'yellow',
                        'message' => '[ATENTIE] Aceasta reteta este deja planificata in viitor (' . $future . ' ' . ($future === 1 ? 'aparitie' : 'aparitii') . ').',
                    ];
                }
            }
        }

        return $warnings;
    }

    /**
     * Recomandari simple de diversitate pentru felul principal (cele mai potrivite 5).
     *
     * @return list<array{name:string,days_ago:?int,usage_count:int,future_count:int,score:float,label:string,color:string}>
     */
    public function getRecommendedMainMenusProperty(): array
    {
        $week = $this->selectedWeek;
        if ($week === null) {
            return [];
        }

        $reference = CarbonImmutable::today();
        $analytics = app(\App\Services\RecipePlanningAnalyticsService::class);

        return $analytics->getRecommendedRecipes('main', $reference, 5)
            ->map(fn (array $row): array => [
                'id' => (int) $row['menu']->id,
                'name' => (string) $row['menu']->name,
                'days_ago' => $row['stats']['days_ago'],
                'usage_count' => (int) $row['stats']['usage_count'],
                'future_count' => (int) $row['stats']['future_count'],
                'score' => (float) $row['stats']['score'],
                'label' => (string) $row['stats']['label'],
                'color' => (string) $row['stats']['color'],
            ])
            ->all();
    }

    /**
     * Ultimele 3 meniuri servite inainte de ziua curenta (istoric rapid).
     *
     * @return array<int, list<array{date:string,week:?int,main:?string,soup:?string,dessert:?string}>>
     */
    public function getRecentMenuHistoryProperty(): array
    {
        $week = $this->selectedWeek;
        if ($week === null) {
            return [];
        }

        $history = [];
        $pastMeals = DailyMeal::query()
            ->with(['menu:id,name', 'soupMenu:id,name', 'dessertMenu:id,name', 'week:id,week_number'])
            ->where('is_free_day', false)
            ->whereDate('meal_date', '<', $week->start_date->toDateString())
            ->orderByDesc('meal_date')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        foreach ($week->dailyMeals->sortBy('meal_date') as $meal) {
            $before = $pastMeals
                ->filter(fn (DailyMeal $past): bool => CarbonImmutable::parse($past->meal_date)->lt(CarbonImmutable::parse($meal->meal_date)))
                ->take(3)
                ->map(fn (DailyMeal $past): array => [
                    'date' => CarbonImmutable::parse($past->meal_date)->format('d.m.Y'),
                    'week' => $past->week?->week_number,
                    'main' => $past->menu?->name,
                    'soup' => $past->soupMenu?->name,
                    'dessert' => $past->dessertMenu?->name,
                ])
                ->values()
                ->all();

            $history[$meal->id] = $before;
        }

        return $history;
    }

    /**
     * Numarul zilei de lucru (Ziua 1, Ziua 2, ...), calculat pe zilele bifate,
     * ordonate crescator dupa data.
     */
    public function workingDayPosition(int $mealId): int
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return 0;
        }

        $meals = $week->dailyMeals->sortBy('meal_date')->values();

        $position = $meals->search(fn (DailyMeal $meal): bool => $meal->id === $mealId);

        return $position === false ? 0 : $position + 1;
    }

    /**
     * Avertismente pentru zilele urmatoare (maxim 3 zile): lipsa rolurilor obligatorii.
     *
     * @return array<int, string> mealId => roluri neacoperite
     */
    public function getUpcomingWarningsProperty(): array
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return [];
        }

        $builder = app(DailyMessageBuilder::class);
        $today = today();
        $warnings = [];

        foreach ($week->dailyMeals as $meal) {
            if ($meal->meal_date->lt($today)) {
                continue;
            }

            if ($meal->meal_date->diffInDays($today) > 3) {
                continue;
            }

            $missing = $builder->uncoveredRoles($meal);

            if ($missing !== '') {
                $warnings[$meal->id] = $missing;
            }
        }

        return $warnings;
    }

    /**
     * Daca zilele saptamanii s-au schimbat (alta actiune, alt tab, alt utilizator), starea
     * formularelor nu mai corespunde cardurilor; o reincarcam ca sa nu apara "- neales -" / portii goale.
     */
    public function rendering(): void
    {
        $mealIds = $this->selectedWeek?->dailyMeals->pluck('id')->sort()->values()->all() ?? [];
        $stateIds = collect(array_keys($this->plannedMenus))->map(fn ($id): int => (int) $id)->sort()->values()->all();

        if ($mealIds !== $stateIds || $this->buildWorkingDayDates() !== $this->workingDayDates) {
            $this->loadCalendarValues();
        }
    }

    private function loadCalendarValues(): void
    {
        // Proprietatile calculate sunt memorate pe durata cererii; dupa o modificare
        // trebuie golite, altfel starea se construieste din datele vechi.
        unset($this->selectedWeek, $this->weeks);

        $dailyMeals = $this->selectedWeek?->dailyMeals ?? collect();
        $this->dayCongregations = $dailyMeals->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->id => $dailyMeal->contributingCongregationIds()])->all();
        $this->estimatedPeople = $dailyMeals->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->id => $dailyMeal->estimated_people])->all();
        $this->maximumBudget = $dailyMeals->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->id => $dailyMeal->maximum_budget])->all();
        $this->contributorCount = $dailyMeals->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->id => $dailyMeal->contributor_count])->all();
        $this->plannedMenus = $dailyMeals->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->id => $dailyMeal->menu_id])->all();
        $this->plannedSoups = $dailyMeals->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->id => $dailyMeal->soup_menu_id])->all();
        $this->plannedDesserts = $dailyMeals->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->id => $dailyMeal->dessert_menu_id])->all();
        $this->cookedFlags = $dailyMeals->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->id => (bool) $dailyMeal->is_cooked])->all();
        $this->excludeFromReports = $dailyMeals->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->id => (bool) $dailyMeal->exclude_from_reports])->all();
        $this->actualMenus = $dailyMeals->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->id => $dailyMeal->actual_menu_id])->all();
        $this->actualCosts = $dailyMeals->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->id => $dailyMeal->actual_cost])->all();
        $this->cateringSuppliers = $dailyMeals->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->id => $dailyMeal->catering_supplier])->all();
        $this->workingDayDates = $this->buildWorkingDayDates();
    }

    /**
     * @return array<string, bool>
     */
    private function buildWorkingDayDates(): array
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return [];
        }

        $existing = $week->dailyMeals
            ->mapWithKeys(fn (DailyMeal $dailyMeal): array => [$dailyMeal->meal_date->toDateString() => true])
            ->all();

        $dates = [];

        for ($offset = 0; $offset < 7; $offset++) {
            $date = $week->start_date->addDays($offset)->toDateString();
            $dates[$date] = $existing[$date] ?? false;
        }

        return $dates;
    }

    /**
     * @return array<string, Collection<int, Menu>>
     */
    public function getMenuOptionsProperty(): array
    {
        return [
            'main' => $this->menusByType('main'),
            'soup' => $this->menusByType('soup'),
            'dessert' => $this->menusByType('dessert'),
        ];
    }

    /**
     * Retetele active ale unui tip: mai intai cele nefolosite recent / niciodata,
     * apoi cele folosite recent. Adauga statistici pentru planificare (ultima servire,
     * numar aparitii, culoare risc, scor diversitate).
     *
     * @return Collection<int, Menu>
     */
    private function menusByType(string $type): Collection
    {
        $this->lastUsedDates ??= app(MenuUsageInsight::class)->lastUsedDates();
        $lastUsed = $this->lastUsedDates;
        $analytics = app(\App\Services\RecipePlanningAnalyticsService::class);
        $referenceDate = CarbonImmutable::today();

        $menus = Menu::query()
            ->where('type', $type)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $statsById = $analytics->statsForMenus($menus, $referenceDate);

        return $menus
            ->each(function (Menu $menu) use ($lastUsed, $statsById): void {
                $date = $lastUsed[$menu->id] ?? null;
                $stats = $statsById[$menu->id] ?? [];
                $menu->setAttribute('last_used_date', $date);
                $menu->setAttribute('planning_stats', $stats);
                $menu->setAttribute('usage_color', $stats['color'] ?? 'green');
                $menu->setAttribute('usage_count', (int) ($stats['usage_count'] ?? 0));
                $menu->setAttribute('days_since_last_served', $stats['days_ago'] ?? null);
                $menu->setAttribute('future_planned_count', (int) ($stats['future_count'] ?? 0));
                $menu->setAttribute('usage_label', ($stats['label'] ?? ($date === null ? 'nu a mai fost gatita' : 'ultima data ' . CarbonImmutable::parse($date)->format('d.m.Y'))));
            })
            ->sortBy(function (Menu $menu): string {
                $colorRank = match ($menu->getAttribute('usage_color')) {
                    'red' => '2',
                    'yellow' => '1',
                    default => '0',
                };
                $future = (int) $menu->getAttribute('future_planned_count');
                $days = $menu->getAttribute('days_since_last_served');
                $daysRank = $days === null ? '000' : str_pad((string) max(0, 999 - (int) $days), 3, '0', STR_PAD_LEFT);

                return $colorRank . '|' . ($future > 0 ? '1' : '0') . '|' . $daysRank . '|' . mb_strtolower($menu->name);
            })
            ->values();
    }

    /**
     * @return array<string, Collection<int, Menu>>
     */
    public function getActualMenuOptionsProperty(): array
    {
        // Felul gatit efectiv ramane in ordine alfabetica (se cauta dupa nume).
        return [
            'main' => Menu::query()->where('type', 'main')->where('is_active', true)->orderBy('name')->get(),
            'soup' => Menu::query()->where('type', 'soup')->where('is_active', true)->orderBy('name')->get(),
            'dessert' => Menu::query()->where('type', 'dessert')->where('is_active', true)->orderBy('name')->get(),
        ];
    }

    /**
     * Zile din saptamana selectata, de azi incolo, fara nicio reteta aleasa.
     */
    public function getMissingRecipeDaysProperty(): int
    {
        $week = $this->selectedWeek;

        if ($week === null || ! $this->canSeeRecipeReminder($week)) {
            return 0;
        }

        return app(EmptyWeekReminder::class)->daysWithoutRecipes($week)->count();
    }

    public function getPendingSuggestionsCountProperty(): int
    {
        $user = auth()->user();

        if ($user === null || ! SugestiiEchipa::canAccess()) {
            return 0;
        }

        return MenuSuggestion::query()->visibleTo($user)->pending()->count();
    }

    public function canSeeRecipeReminder(Week $week): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        return $user->isAdmin() || ($user->isCoordinator() && CongregationAccess::cooksInWeek($user, $week));
    }

    /**
     * Goleste retetele (fel principal, ciorba, desert) din toate zilele neinchise
     * ale saptamanii, pastrand restul datelor. Zilele deja marcate ca gatite raman.
     */
    public function clearWeekMenus(): void
    {
        abort_unless(auth()->user()?->isAdmin() ?? false, 403);

        $week = Week::query()->findOrFail((int) $this->weekId);
        $cleared = 0;
        $kept = 0;

        foreach (DailyMeal::query()->where('week_id', $week->id)->get() as $meal) {
            if ($meal->is_cooked) {
                $kept++;

                continue;
            }

            if ($meal->menu_id === null && $meal->soup_menu_id === null && $meal->dessert_menu_id === null) {
                continue;
            }

            $meal->menu_id = null;
            $meal->soup_menu_id = null;
            $meal->dessert_menu_id = null;
            $meal->save();
            $cleared++;
        }

        $this->loadCalendarValues();

        Notification::make()
            ->title(sprintf('Rețetele au fost golite din %d zile.', $cleared))
            ->body($kept > 0 ? sprintf('%d zile deja marcate ca gătite au rămas neschimbate.', $kept) : null)
            ->success()
            ->send();
    }

    /**
     * Trimite acum o reamintire responsabilului (coordonatorul congregatiei care gateste).
     */
    public function remindResponsible(): void
    {
        abort_unless(auth()->user()?->isAdmin() ?? false, 403);

        $week = Week::query()->findOrFail((int) $this->weekId);
        $result = app(EmptyWeekReminder::class)->remind($week);

        if ($result['missing'] === 0) {
            Notification::make()->title('Toate zilele au rețete alese.')->success()->send();

            return;
        }

        Notification::make()
            ->title('Reamintirea a fost trimisă.')
            ->body(($result['fallback_to_admins']
                ? 'Congregația nu are coordonator în aplicație; reamintirea a ajuns la administratori: '
                : 'Destinatari: ').implode(', ', $result['recipients']).'.')
            ->success()
            ->send();
    }

    public function savePlannedMenu(int $mealId, string $type): void
    {
        $meal = $this->organizerMeal($mealId);

        [$property, $column, $typeName] = match ($type) {
            'main' => ['plannedMenus', 'menu_id', 'main'],
            'soup' => ['plannedSoups', 'soup_menu_id', 'soup'],
            'dessert' => ['plannedDesserts', 'dessert_menu_id', 'dessert'],
            default => [null, null, null],
        };

        abort_if($property === null, 422);

        $value = $this->{$property}[$mealId] ?? null;
        $oldValue = $meal->{$column};
        $newValue = $value === '' ? null : $value;

        $meal->{$column} = $newValue;

        $warnings = app(MenuSchedulingValidator::class)->warnings($meal);
        $meal->save();

        if (
            auth()->user()?->isCoordinator()
            && $oldValue !== null
            && (int) $oldValue !== (int) $newValue
        ) {
            app(MealChangeNotifier::class)->dishChanged($meal, $typeName, (int) $oldValue, $newValue === null ? null : (int) $newValue);
        }

        $this->loadCalendarValues();
        $this->notifyWarnings($warnings, 'Meniul a fost actualizat.');
    }

    public function markCooked(int $mealId): void
    {
        $this->validate([
            "actualCosts.{$mealId}" => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            "cateringSuppliers.{$mealId}" => ['nullable', 'string', 'max:120'],
        ]);

        $meal = $this->organizerMeal($mealId);

        $wasCooked = (bool) $meal->is_cooked;
        $previousActualMenuId = $meal->actual_menu_id;
        $previousActualCost = $meal->actual_cost;

        $meal->is_cooked = (bool) ($this->cookedFlags[$mealId] ?? false);
        $meal->actual_menu_id = filled($this->actualMenus[$mealId] ?? null) ? $this->actualMenus[$mealId] : null;
        $meal->actual_cost = blank($this->actualCosts[$mealId] ?? null) ? null : $this->actualCosts[$mealId];
        // Furnizorul se tine doar pentru zilele cu catering (nebifate ca gatite).
        $meal->catering_supplier = $meal->is_cooked || blank($this->cateringSuppliers[$mealId] ?? null)
            ? null
            : trim((string) $this->cateringSuppliers[$mealId]);
        $meal->save();

        if (auth()->user()?->isCoordinator()) {
            $this->notifyCoordinatorMealChanges($meal, $wasCooked, $previousActualMenuId, $previousActualCost);
        }

        $this->loadCalendarValues();

        Notification::make()->title('Starea de gatit, felul real si costul au fost salvate.')->success()->send();
    }

    public function saveReportExclusion(int $mealId): void
    {
        abort_unless(auth()->user()?->isAdmin() ?? false, 403);

        $meal = DailyMeal::query()->findOrFail($mealId);
        $meal->exclude_from_reports = (bool) ($this->excludeFromReports[$mealId] ?? false);
        $meal->save();

        Notification::make()->title('Excluderea din rapoarte a fost salvata.')->success()->send();
    }

    private function notifyCoordinatorMealChanges(DailyMeal $meal, bool $wasCooked, ?int $previousActualMenuId, ?string $previousActualCost): void
    {
        $notifier = app(MealChangeNotifier::class);

        if (
            $meal->is_cooked
            && $meal->actual_menu_id !== null
            && (int) $meal->actual_menu_id !== (int) $meal->menu_id
            && ((int) $meal->actual_menu_id !== (int) $previousActualMenuId || ! $wasCooked)
        ) {
            $notifier->cookedDifferent($meal, $meal->menu_id === null ? null : (int) $meal->menu_id, (int) $meal->actual_menu_id);
        }

        if ($meal->actual_cost !== null && (string) $meal->actual_cost !== (string) $previousActualCost) {
            $probe = clone $meal;
            $probe->actual_cost = null;
            $estimated = (float) app(DailyMealCostCalculator::class)->calculateFresh($probe)['total_cost'];
            $threshold = (float) config('oms.actual_cost_deviation_threshold', 0.25);

            if ($estimated > 0 && (float) $meal->actual_cost > $estimated * (1 + $threshold)) {
                $notifier->costDeviation($meal, $estimated, (float) $meal->actual_cost);
            }
        }
    }

    public function openNewDish(int $mealId, string $type): void
    {
        $this->organizerMeal($mealId);

        $this->newDishMealId = $mealId;
        $this->newDishType = $type;
        $this->newDishName = '';
    }

    public function closeNewDish(): void
    {
        $this->newDishMealId = null;
        $this->newDishType = null;
        $this->newDishName = '';
    }

    public function createDish(): void
    {
        $this->validate([
            'newDishName' => ['required', 'string', 'max:120'],
            'newDishType' => ['required', 'in:main,soup,dessert'],
        ]);

        $this->organizerMeal((int) $this->newDishMealId);

        $user = auth()->user();
        $isCoordinator = (bool) $user?->isCoordinator();

        $menu = Menu::create([
            'name' => $this->newDishName,
            'type' => $this->newDishType,
            'ingredients' => [],
            'is_active' => true,
            'created_by_congregation_id' => $isCoordinator ? $user->congregation_id : null,
            'is_reviewed' => ! $isCoordinator,
        ]);

        if ($isCoordinator) {
            app(MealChangeNotifier::class)->recipeCreated($menu);
        }

        $mealId = (int) $this->newDishMealId;

        match ($this->newDishType) {
            'main' => $this->plannedMenus[$mealId] = $menu->id,
            'soup' => $this->plannedSoups[$mealId] = $menu->id,
            'dessert' => $this->plannedDesserts[$mealId] = $menu->id,
        };

        $this->savePlannedMenu($mealId, $this->newDishType);

        $this->closeNewDish();

        Notification::make()->title('Felul nou a fost creat si selectat.')->success()->send();
    }

    public function toggleWorkingDay(string $date): void
    {
        $week = $this->selectedWeek;
        abort_if($week === null, 404);

        $existing = $week->dailyMeals->firstWhere(fn (DailyMeal $meal): bool => $meal->meal_date->toDateString() === $date);

        if ($existing !== null) {
            $this->pendingWorkingDayMealId = $existing->id;
            $this->pendingWorkingDayDate = $date;

            return;
        }

        $this->createWorkingDay($date);
    }

    public function createWorkingDay(string $date): void
    {
        $week = $this->selectedWeek;
        abort_if($week === null, 404);

        Gate::authorize('create', DailyMeal::class);
        abort_unless(auth()->user()?->isAdmin(), 403);

        $alreadyExists = $week->dailyMeals->contains(fn (DailyMeal $meal): bool => $meal->meal_date->toDateString() === $date);

        if ($alreadyExists) {
            Notification::make()->title('Ziua exista deja.')->warning()->send();

            return;
        }

        DailyMeal::create([
            'meal_date' => $date,
            'week_id' => $week->id,
            'congregation_id' => $week->congregation_id,
            'estimated_people' => 0,
            'status' => 'draft',
        ]);

        $this->closeSchedulingAction();
        $this->loadCalendarValues();

        Notification::make()->title('Ziua a fost adaugata in program.')->success()->send();
    }

    public function confirmDeleteWorkingDay(): void
    {
        $meal = DailyMeal::query()
            ->whereKey((int) $this->pendingWorkingDayMealId)
            ->where('week_id', $this->weekId)
            ->firstOrFail();

        Gate::authorize('delete', $meal);
        abort_unless(auth()->user()?->isAdmin(), 403);

        DB::transaction(function () use ($meal): void {
            $meal->supplyPlan?->consumptions()->delete();
            $meal->supplyPlan?->delete();
            $meal->volunteers()->delete();
            $meal->workTeams()->delete();
            FoodFundTransaction::query()->where('daily_meal_id', $meal->id)->delete();
            $meal->delete();
        });

        $this->closeSchedulingAction();
        $this->loadCalendarValues();

        Notification::make()
            ->title('Ziua a fost scoasa din program. Cheltuielile din fondul alimentar au ramas neschimbate.')
            ->success()
            ->send();
    }

    public function openSuggestWeek(int $weekId): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->suggestWeekId = $weekId;
    }

    public function suggestMenus(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $week = Week::query()->findOrFail((int) $this->suggestWeekId);

        $command = new FillMenus;
        $filled = $command->fillWeek($week);

        $this->closeSchedulingAction();
        $this->loadCalendarValues();

        Notification::make()
            ->title($filled > 0
                ? "Sugestia a completat {$filled} zile goale."
                : 'Nu exista zile goale de completat.')
            ->success()
            ->send();
    }

    public function openProgramPeriod(?int $weekId = null): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $week = $weekId ? Week::query()->find($weekId) : $this->selectedWeek;

        if ($this->programFrom === null) {
            $start = $week?->start_date ?? CarbonImmutable::today();
            $this->programFrom = $start->toDateString();
            $this->programTo = $start->copy()->addDays(34)->toDateString();
        }

        $this->programIncludeSaturday = false;
        $this->programMode = 'replace';
        $this->programReuseMenus = true;
        $this->programNewHoliday = null;
        $this->programDeleteProtectedConfirmation = '';
        $this->programPreview = null;
        $this->refreshProgramHolidays();
        $this->showProgramPeriod = true;
        $this->resetErrorBag();
    }

    public function closeProgramPeriod(): void
    {
        $this->showProgramPeriod = false;
        $this->programPreview = null;
        $this->programDeleteProtectedConfirmation = '';
        $this->programNewHoliday = null;
        $this->resetErrorBag();
    }

    public function updatedProgramFrom(): void
    {
        $this->refreshProgramHolidays();
        $this->programPreview = null;
    }

    public function updatedProgramTo(): void
    {
        $this->refreshProgramHolidays();
        $this->programPreview = null;
    }

    public function updatedProgramMode(): void
    {
        $this->programPreview = null;
    }

    public function updatedProgramIncludeSaturday(): void
    {
        $this->programPreview = null;
    }

    public function updatedProgramReuseMenus(): void
    {
        $this->programPreview = null;
    }

    public function updatedProgramDeleteProtectedConfirmation(): void
    {
        if ($this->programPreview !== null && empty($this->programPreview['error'])) {
            $this->programPreview = app(PeriodProgramPlanner::class)->preview($this->programInput());
        }
    }

    public function addProgramHoliday(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->validate([
            'programNewHoliday' => ['required', 'date'],
        ]);

        $date = CarbonImmutable::parse($this->programNewHoliday)->toDateString();
        $from = CarbonImmutable::parse($this->programFrom);
        $to = CarbonImmutable::parse($this->programTo);

        if (! CarbonImmutable::parse($date)->betweenIncluded($from, $to)) {
            $this->addError('programNewHoliday', 'Alege o data din intervalul programului.');

            return;
        }

        $this->programHolidays[$date] = true;
        $this->programNewHoliday = null;
        $this->programPreview = null;
    }

    public function removeProgramHoliday(string $date): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        unset($this->programHolidays[$date]);
        $this->programPreview = null;
    }

    public function previewProgramPeriod(PeriodProgramPlanner $planner): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->validateProgramParameters();

        $this->programPreview = $planner->preview($this->programInput());
    }

    public function applyProgramPeriod(PeriodProgramPlanner $planner): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->validateProgramParameters();

        $result = $planner->apply($this->programInput());

        if (($result['error'] ?? null) !== null) {
            $this->programPreview = $result;

            Notification::make()->title($result['error'])->warning()->send();

            return;
        }

        $applied = $result['applied'] ?? $result;

        $this->closeProgramPeriod();
        $this->weekId = Week::query()->orderBy('week_number')->value('id');
        $this->loadCalendarValues();

        Notification::make()
            ->title(sprintf(
                'Program actualizat: %d saptamani si %d zile create, %d sterse, %d pastrate.',
                $applied['created_weeks'] ?? 0,
                $applied['created_days'] ?? 0,
                $applied['deleted_days'] ?? 0,
                $applied['kept_days'] ?? 0,
            ))
            ->success()
            ->send();
    }

    private function validateProgramParameters(): void
    {
        $this->validate([
            'programFrom' => ['required', 'date'],
            'programTo' => ['required', 'date', 'after_or_equal:programFrom'],
            'programMode' => ['required', 'in:replace,adjust'],
        ]);
    }

    /**
     * @return array{from: string, to: string, holidays: list<string>, include_saturday: bool, mode: string, reuse_menus: bool, delete_protected: bool}
     */
    private function programInput(): array
    {
        return [
            'from' => (string) $this->programFrom,
            'to' => (string) $this->programTo,
            'holidays' => collect($this->programHolidays)
                ->filter(fn ($checked): bool => (bool) $checked)
                ->keys()
                ->values()
                ->all(),
            'include_saturday' => $this->programIncludeSaturday,
            'mode' => $this->programMode,
            'reuse_menus' => $this->programReuseMenus,
            'delete_protected' => $this->programDeleteProtectedConfirmation === 'STERGE',
        ];
    }

    private function refreshProgramHolidays(): void
    {
        if (blank($this->programFrom)) {
            return;
        }

        $from = CarbonImmutable::parse($this->programFrom);
        $to = blank($this->programTo) ? $from : CarbonImmutable::parse($this->programTo);

        if ($to->lt($from)) {
            $to = $from;
        }

        $suggested = PeriodProgramPlanner::suggestedHolidays($from, $to);
        $new = [];

        foreach ($suggested as $date) {
            $new[$date] = $this->programHolidays[$date] ?? true;
        }

        foreach ($this->programHolidays as $date => $checked) {
            $day = CarbonImmutable::parse($date);

            if (! $checked || in_array($date, $suggested, true) || ! $day->betweenIncluded($from, $to)) {
                continue;
            }

            $new[$date] = true;
        }

        $this->programSuggestedHolidays = $suggested;
        $this->programHolidays = $new;
    }

    public function openCreateWeek(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->showCreateWeek = true;
        $this->newWeekNumber = (int) (Week::query()->max('week_number') ?? 0) + 1;
        $this->newWeekStartDate = null;
        $this->newWeekCongregationId = null;
    }

    public function closeCreateWeek(): void
    {
        $this->showCreateWeek = false;
        $this->newWeekNumber = null;
        $this->newWeekStartDate = null;
        $this->newWeekCongregationId = null;
        $this->resetErrorBag();
    }

    public function createWeek(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->validate([
            'newWeekNumber' => ['required', 'integer', 'min:1', 'max:520'],
            'newWeekStartDate' => ['required', 'date'],
            'newWeekCongregationId' => ['required', 'integer', 'exists:congregations,id'],
        ]);

        $week = Week::create([
            'week_number' => (int) $this->newWeekNumber,
            'start_date' => CarbonImmutable::parse($this->newWeekStartDate)->toDateString(),
            'congregation_id' => (int) $this->newWeekCongregationId,
        ]);

        $this->weekId = $week->id;
        $this->closeCreateWeek();
        $this->loadCalendarValues();

        Notification::make()->title('Saptamana a fost creata.')->success()->send();
    }

    public function openDeleteWeek(int $weekId): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->pendingDeleteWeekId = $weekId;
    }

    public function confirmDeleteWeek(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $week = Week::query()->findOrFail((int) $this->pendingDeleteWeekId);

        Gate::authorize('delete', $week);

        DB::transaction(function () use ($week): void {
            foreach ($week->dailyMeals as $meal) {
                $meal->supplyPlan?->consumptions()->delete();
                $meal->supplyPlan?->delete();
                $meal->volunteers()->delete();
                $meal->workTeams()->delete();
                $meal->delete();
            }

            $week->delete();
        });

        $this->pendingDeleteWeekId = null;
        $this->weekId = $this->weeks->first()?->id;
        $this->loadCalendarValues();

        Notification::make()
            ->title('Saptamana a fost stearsa impreuna cu zilele ei. Cheltuielile din fondul alimentar au ramas neschimbate.')
            ->success()
            ->send();
    }

    /**
     * @return array<int, string> mealId => eticheta zilei
     */
    public function getApplyToDayOptionsProperty(): array
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return [];
        }

        $options = [];

        foreach ($week->dailyMeals->sortBy('meal_date') as $meal) {
            $options[$meal->id] = 'Ziua '.$this->workingDayPosition($meal->id).' · '.$meal->meal_date->translatedFormat('D, d M').' ('.($meal->contributingCongregationNames() ?: 'nealocata').')';
        }

        return $options;
    }

    public function copyFromPreviousDay(): void
    {
        $this->organizerMeal((int) $this->teamsMealId);

        $week = $this->selectedWeek;

        if ($week === null) {
            return;
        }

        $target = $week->dailyMeals->firstWhere('id', $this->teamsMealId);

        if ($target === null) {
            return;
        }

        $previous = $week->dailyMeals
            ->filter(fn ($meal): bool => $meal->meal_date->lt($target->meal_date))
            ->sortByDesc('meal_date')
            ->first();

        if ($previous === null || $previous->workTeams->isEmpty()) {
            Notification::make()->title('Nu exista echipa pe ziua anterioara.')->warning()->send();

            return;
        }

        $previous->workTeams->each(function ($team): void {
            $attributes = [
                'name' => $team->name,
                'member_count' => $team->member_count,
                'starts_at' => $team->starts_at,
                'ends_at' => $team->ends_at,
                'location' => $team->location,
                'supply_responsible' => $team->supply_responsible,
            ];

            WorkTeam::create(array_merge($attributes, ['daily_meal_id' => (int) $this->teamsMealId]));
        });

        $this->loadCalendarValues();

        Notification::make()->title('Echipa a fost copiata din ziua anterioara.')->success()->send();
    }

    /**
     * @return array<int, array<int, Volunteer>>
     */
    public function getVolunteersByMealProperty(): array
    {
        return $this->selectedWeek?->dailyMeals
            ->mapWithKeys(fn (DailyMeal $meal): array => [$meal->id => $meal->volunteers->all()])
            ->all() ?? [];
    }

    /**
     * @return array<int, array<int, WorkTeam>>
     */
    public function getTeamsByMealProperty(): array
    {
        return $this->selectedWeek?->dailyMeals
            ->mapWithKeys(fn (DailyMeal $meal): array => [$meal->id => $meal->workTeams->all()])
            ->all() ?? [];
    }

    /**
     * @return array<int, array{income: float, expense: float, balance: float, contributions_paid: float, contributions_promised: float}>
     */
    public function getFoodFundByDateProperty(): array
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return [];
        }

        $summary = [];

        FoodFundTransaction::query()
            ->visibleTo(auth()->user())
            ->whereBetween('transaction_date', [
                $week->start_date->toDateString(),
                $week->start_date->copy()->addDays(6)->toDateString(),
            ])
            ->get()
            ->groupBy(fn (FoodFundTransaction $transaction): string => $transaction->transaction_date->toDateString())
            ->each(function ($transactions, string $date) use (&$summary): void {
                $income = (float) $transactions->where('type', 'income')->sum('amount');
                $expense = (float) $transactions->where('type', 'expense')->sum('amount');
                $paid = (float) $transactions->where('volunteer_contribution_status', 'paid')->sum('amount');
                $promised = (float) $transactions->where('volunteer_contribution_status', 'promised')->sum('amount');

                $summary[$date] = [
                    'income' => $income,
                    'expense' => $expense,
                    'balance' => $income - $expense,
                    'contributions_paid' => $paid,
                    'contributions_promised' => $promised,
                ];
            });

        return $summary;
    }

    /**
     * Donatiile primite/promise pe fiecare zi a saptamanii selectate.
     * Nu contine date personale ale donatorilor si respecta scope-ul de congregatie.
     *
     * @return array<string, array{received: float, promised: float, total: float}>
     */
    public function getDonationsByDateProperty(DonationSummaryService $summary): array
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return [];
        }

        $receivedStatuses = [Donation::STATUS_RECEIVED, Donation::STATUS_USED];

        return $summary->forWeek($week)
            ->get(['date', 'status', 'amount_ron'])
            ->groupBy(fn ($donation): string => $donation->date->toDateString())
            ->map(function ($donations) use ($receivedStatuses): array {
                $received = round((float) $donations->whereIn('status', $receivedStatuses)->sum('amount_ron'), 2);
                $promised = round((float) $donations->where('status', Donation::STATUS_PROMISED)->sum('amount_ron'), 2);

                return [
                    'received' => $received,
                    'promised' => $promised,
                    'total' => round($received + $promised, 2),
                ];
            })
            ->all();
    }

    /**
     * Detaliile de pastrare/livrare ale donatiilor, doar pentru administrator
     * si pentru coordonatorul care gateste in ziua respectiva.
     *
     * @return array<string, list<array{label: string, storage: string|null, delivery_until: string|null}>>
     */
    public function getDeliveryDetailsByDateProperty(): array
    {
        $week = $this->selectedWeek;
        $user = auth()->user();

        if ($week === null || $user === null) {
            return [];
        }

        $details = [];

        foreach ($week->dailyMeals as $meal) {
            if (! ($user->isAdmin() || ($user->isCoordinator() && CongregationAccess::canManageMeal($user, $meal)))) {
                continue;
            }

            $date = $meal->meal_date?->toDateString();

            if ($date === null) {
                continue;
            }

            $donations = Donation::query()
                ->with(['donorCongregation', 'congregation'])
                ->where('status', '!=', Donation::STATUS_CANCELLED)
                ->where(function ($query) use ($meal, $date): void {
                    $query->where('daily_meal_id', $meal->id)
                        ->orWhereDate('date', $date)
                        ->orWhereDate('donation_date', $date);
                })
                ->where(function ($query): void {
                    $query->whereNotNull('storage_method')
                        ->orWhereNotNull('delivery_until');
                })
                ->orderBy('date')
                ->get();

            foreach ($donations as $donation) {
                $storage = $donation->storageLabel();
                $delivery = $donation->deliveryUntilLabel();
                $quantity = $donation->quantity !== null
                    ? rtrim(rtrim(number_format((float) $donation->quantity, 2, '.', ''), '0'), '.').' '.$donation->unit
                    : '';

                $parts = array_values(array_filter([
                    $donation->donorCongregation?->name ?? $donation->congregation?->name,
                    trim((string) $donation->description) ?: null,
                    $quantity !== '' ? trim($quantity) : null,
                    $storage !== null ? 'Păstrare: '.$storage : null,
                    $delivery !== null ? 'Livrare până: '.$delivery : null,
                ], fn ($part): bool => filled($part)));

                if ($parts === []) {
                    continue;
                }

                $details[$date][$donation->id] = [
                    'label' => implode(' · ', $parts),
                    'storage' => $storage,
                    'delivery_until' => $delivery,
                ];
            }
        }

        return collect($details)
            ->map(fn (array $items): array => array_values($items))
            ->all();
    }

    /**
     * Acoperirea prin donatii a costului estimat al saptamanii selectate.
     *
     * @return array{received: float, promised: float, total: float, items: int, estimated_cost: float, net_cost: float, remaining: float, coverage_percent: float}
     */
    public function getWeeklyDonationsProperty(DonationSummaryService $summary): array
    {
        $week = $this->selectedWeek;
        $estimatedCost = (float) collect($this->dailyCosts)->sum('total_cost');

        if ($week === null) {
            return $summary->coverage($estimatedCost, Donation::query()->whereKey(null));
        }

        return $summary->coverage($estimatedCost, $summary->forWeek($week));
    }

    /**
     * Contributiile voluntarilor per zi de masa.
     *
     * @return array<int, array{paid: float, promised: float, total: float}>
     */
    public function getDailyContributionsProperty(): array
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return [];
        }

        $contributions = [];

        foreach ($week->dailyMeals as $meal) {
            $paid = (float) FoodFundTransaction::query()
                ->where('daily_meal_id', $meal->id)
                ->where('volunteer_contribution_status', 'paid')
                ->sum('amount');

            $promised = (float) FoodFundTransaction::query()
                ->where('daily_meal_id', $meal->id)
                ->where('volunteer_contribution_status', 'promised')
                ->sum('amount');

            $contributions[$meal->id] = [
                'paid' => $paid,
                'promised' => $promised,
                'total' => $paid + $promised,
            ];
        }

        return $contributions;
    }

    public function openPeople(int $mealId): void
    {
        $this->guardPeopleManagement();
        $this->calendarMealForRole($mealId);

        $this->peopleMealId = $mealId;
        $this->resetVolunteerForm();
        $this->applyToDays = [$mealId => true];
    }

    public function closePeople(): void
    {
        $this->peopleMealId = null;
        $this->resetVolunteerForm();
    }

    public function editVolunteer(int $volunteerId): void
    {
        $this->guardPeopleManagement();
        $this->calendarMealForRole((int) $this->peopleMealId);

        $volunteer = Volunteer::query()
            ->whereKey($volunteerId)
            ->where('daily_meal_id', $this->peopleMealId)
            ->firstOrFail();

        $this->editingVolunteerId = $volunteer->id;
        $this->volunteerName = (string) $volunteer->name;
        $this->volunteerPhone = (string) ($volunteer->phone ?? '');
        $this->volunteerRoles = [];
        $roles = is_array($volunteer->roles) ? $volunteer->roles : (array) ($volunteer->role ? [$volunteer->role] : []);
        foreach ($roles as $role) {
            $this->volunteerRoles[(string) $role] = true;
        }
        $this->volunteerHasAllergies = (bool) $volunteer->has_allergies;
        $this->volunteerAllergyDetails = (string) ($volunteer->allergy_details ?? '');

        $existingContribution = FoodFundTransaction::query()
            ->where('daily_meal_id', $this->peopleMealId)
            ->where('counterparty', $this->volunteerName)
            ->orderByDesc('id')
            ->first();

        $this->contributionAmount = $existingContribution ? (string) $existingContribution->amount : null;
        $this->contributionStatus = $existingContribution?->volunteer_contribution_status ?: 'promis';
        $this->contributionNote = $existingContribution?->description ?: '';
        $this->applyToDays = [$this->peopleMealId => true];
    }

    public function saveVolunteer(): void
    {
        $this->guardPeopleManagement();

        $selectedRoles = collect($this->volunteerRoles)
            ->filter(fn ($checked) => $checked)
            ->keys()
            ->values()
            ->all();

        $this->validate([
            'volunteerName' => ['required', 'string', 'max:120'],
            'volunteerPhone' => ['nullable', 'string', 'max:30'],
            'volunteerAllergyDetails' => ['nullable', 'string', 'max:500', 'required_if:volunteerHasAllergies,true'],
            'contributionAmount' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($selectedRoles === [] && blank($this->contributionAmount)) {
            $this->addError('volunteerRoles', 'Selecteaza cel putin un rol sau adauga o contributie.');

            return;
        }

        $dayMealIds = collect($this->applyToDays)
            ->filter(fn ($checked) => $checked)
            ->keys()
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($dayMealIds === []) {
            $dayMealIds = [(int) $this->peopleMealId];
        }

        $baseAttributes = [
            'name' => $this->volunteerName,
            'phone' => $this->volunteerPhone ?: null,
            'roles' => $selectedRoles,
            'role' => $selectedRoles[0] ?? null,
            'has_allergies' => $this->volunteerHasAllergies,
            'allergy_details' => $this->volunteerHasAllergies ? $this->volunteerAllergyDetails : null,
        ];

        foreach ($dayMealIds as $dayMealId) {
            $meal = DailyMeal::query()->whereKey($dayMealId)->where('week_id', $this->weekId)->firstOrFail();
            $this->calendarMealForRole($meal->id);

            if ($this->editingVolunteerId !== null && $dayMealId === (int) $this->peopleMealId) {
                $meal->volunteers()->whereKey($this->editingVolunteerId)->update($baseAttributes);
            } elseif ($this->editingVolunteerId !== null && $dayMealId !== (int) $this->peopleMealId) {
                // cand se aplica pe alte zile, cream o intrare noua pe acea zi
                $meal->volunteers()->create(array_merge($baseAttributes, ['daily_meal_id' => $meal->id]));
            } else {
                $meal->volunteers()->create(array_merge($baseAttributes, ['daily_meal_id' => $meal->id]));
            }

            if (filled($this->contributionAmount)) {
                $existing = FoodFundTransaction::query()
                    ->where('daily_meal_id', $meal->id)
                    ->where('counterparty', $this->volunteerName)
                    ->first();

                $attrs = [
                    'type' => 'income',
                    'transaction_date' => $meal->meal_date,
                    'amount' => $this->contributionAmount,
                    'category' => 'volunteer_contribution',
                    'counterparty' => $this->volunteerName,
                    'description' => $this->contributionNote !== '' ? $this->contributionNote : 'Contributie voluntar',
                    'recorded_by' => auth()->id(),
                    'daily_meal_id' => $meal->id,
                    'volunteer_contribution_status' => $this->contributionStatus,
                ];

                if ($existing && $this->applyContribution) {
                    $existing->update($attrs);
                } elseif ($existing && ! $this->applyContribution && $meal->id === (int) $this->peopleMealId) {
                    // nu duplica pe ziua curenta daca exista deja
                } elseif (! $existing || $this->applyContribution) {
                    if (! $existing) {
                        FoodFundTransaction::create($attrs);
                    } elseif ($this->applyContribution) {
                        $existing->update($attrs);
                    }
                } elseif ($meal->id !== (int) $this->peopleMealId && ! $existing) {
                    FoodFundTransaction::create($attrs);
                }
            }
        }

        $this->loadCalendarValues();
        $this->resetVolunteerForm();

        Notification::make()->title('Persoana si/sau contributia au fost salvate.')->success()->send();
    }

    public function deleteVolunteer(int $volunteerId): void
    {
        $this->guardPeopleManagement();
        $this->calendarMealForRole((int) $this->peopleMealId);

        Volunteer::query()
            ->whereKey($volunteerId)
            ->where('daily_meal_id', $this->peopleMealId)
            ->delete();

        if ($this->editingVolunteerId === $volunteerId) {
            $this->resetVolunteerForm();
            if ($this->peopleMealId !== null) {
                $this->applyToDays = [$this->peopleMealId => true];
            }
        }

        $this->loadCalendarValues();

        Notification::make()->title('Persoana a fost stearsa.')->success()->send();
    }

    public function cancelVolunteerEdit(): void
    {
        $this->guardPeopleManagement();
        $this->resetVolunteerForm();
        $this->applyToDays = [$this->peopleMealId => true];
    }

    public function notifyMessageCopied(): void
    {
        Notification::make()->title('Mesajul a fost copiat in clipboard.')->success()->send();
    }

    public function openPlanPdf(): void
    {
        abort_unless($this->canDownloadPlanPdf, 403);

        $this->showPlanPdf = true;
    }

    public function closePlanPdf(): void
    {
        $this->showPlanPdf = false;
    }

    /**
     * Doar administratorul si coordonatorii pot descarca planul saptamanii in PDF.
     */
    public function getCanDownloadPlanPdfProperty(): bool
    {
        $week = $this->selectedWeek;

        return $week !== null && Gate::allows('downloadPlan', $week);
    }

    private function resetVolunteerForm(): void
    {
        $this->editingVolunteerId = null;
        $this->volunteerName = '';
        $this->volunteerPhone = '';
        $this->volunteerRoles = [];
        $this->volunteerHasAllergies = false;
        $this->volunteerAllergyDetails = '';
        $this->contributionAmount = null;
        $this->contributionStatus = 'promis';
        $this->contributionNote = '';
        $this->applyToDays = [];
        $this->applyContribution = false;
        $this->resetErrorBag();
    }

    public function openTeams(int $mealId): void
    {
        $this->organizerMeal($mealId);

        $this->teamsMealId = $mealId;
        $this->resetTeamForm();
    }

    public function closeTeams(): void
    {
        $this->teamsMealId = null;
        $this->resetTeamForm();
    }

    public function editTeam(int $teamId): void
    {
        $this->organizerMeal((int) $this->teamsMealId);

        $team = WorkTeam::query()
            ->whereKey($teamId)
            ->where('daily_meal_id', $this->teamsMealId)
            ->firstOrFail();

        $this->editingTeamId = $team->id;
        $this->teamName = (string) $team->name;
        $this->teamMemberCount = $team->member_count;
        $this->teamStartsAt = $team->starts_at ? substr((string) $team->starts_at, 0, 5) : '';
        $this->teamEndsAt = $team->ends_at ? substr((string) $team->ends_at, 0, 5) : '';
        $this->teamLocation = (string) ($team->location ?? '');
        $this->teamSupplyResponsible = (string) ($team->supply_responsible ?? '');
    }

    public function saveTeam(): void
    {
        $this->validate([
            'teamName' => ['required', 'string', 'max:120'],
            'teamMemberCount' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'teamStartsAt' => ['nullable', 'date_format:H:i'],
            'teamEndsAt' => ['nullable', 'date_format:H:i'],
            'teamLocation' => ['nullable', 'string', 'max:120'],
            'teamSupplyResponsible' => ['nullable', 'string', 'max:120'],
        ]);

        $meal = $this->organizerMeal((int) $this->teamsMealId);

        $attributes = [
            'name' => $this->teamName,
            'member_count' => $this->teamMemberCount ?? 0,
            'starts_at' => $this->teamStartsAt ?: null,
            'ends_at' => $this->teamEndsAt ?: null,
            'location' => $this->teamLocation ?: null,
            'supply_responsible' => $this->teamSupplyResponsible ?: null,
        ];

        if ($this->editingTeamId !== null) {
            $meal->workTeams()->whereKey($this->editingTeamId)->update($attributes);
        } else {
            $meal->workTeams()->create($attributes);
        }

        $this->loadCalendarValues();
        $this->resetTeamForm();

        Notification::make()->title('Echipa a fost salvata.')->success()->send();
    }

    public function deleteTeam(int $teamId): void
    {
        $this->organizerMeal((int) $this->teamsMealId);

        WorkTeam::query()
            ->whereKey($teamId)
            ->where('daily_meal_id', $this->teamsMealId)
            ->delete();

        if ($this->editingTeamId === $teamId) {
            $this->resetTeamForm();
        }

        $this->loadCalendarValues();

        Notification::make()->title('Echipa a fost stearsa.')->success()->send();
    }

    public function cancelTeamEdit(): void
    {
        $this->resetTeamForm();
    }

    private function resetTeamForm(): void
    {
        $this->editingTeamId = null;
        $this->teamName = '';
        $this->teamMemberCount = null;
        $this->teamStartsAt = '';
        $this->teamEndsAt = '';
        $this->teamLocation = '';
        $this->teamSupplyResponsible = '';
        $this->resetErrorBag();
    }

    private function guardPeopleManagement(): void
    {
        abort_unless(auth()->user()?->isAdmin() || auth()->user()?->isCoordinator(), 403);
    }

    private function calendarMealForRole(int $mealId): DailyMeal
    {
        $meal = DailyMeal::query()
            ->whereKey($mealId)
            ->where('week_id', $this->weekId)
            ->firstOrFail();

        $user = auth()->user();

        if ($user?->isCoordinator() && ! CongregationAccess::canSeeMeal($user, $meal)) {
            abort(403);
        }

        return $meal;
    }

    /**
     * @return array<string, string>
     */
    public function getUncoveredRolesProperty(): array
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return [];
        }

        $builder = app(DailyMessageBuilder::class);
        $roles = [];

        foreach ($week->dailyMeals as $meal) {
            $missing = $builder->uncoveredRoles($meal);

            if ($missing !== '') {
                $roles[$meal->meal_date->toDateString()] = $missing;
            }
        }

        return $roles;
    }

    /**
     * @return array<int, string>
     */
    public function getRoleOptionsProperty(): array
    {
        return DailyMessageBuilder::ROLES;
    }

    public function getWhatsappMessagesProperty(): array
    {
        $meals = $this->selectedWeek?->dailyMeals;
        $week = $this->selectedWeek;

        if ($meals === null) {
            return ['week' => '', 'days' => []];
        }

        $builder = app(DailyMessageBuilder::class);

        $days = [];

        foreach ($meals as $meal) {
            $days[$meal->id] = $builder->dayMessage($meal);
        }

        $rangeLabel = $week->start_date->translatedFormat('j M').' - '.$week->start_date->copy()->addDays(4)->translatedFormat('j M');

        return [
            'week' => $builder->weekMessage($meals, $week->week_number, $rangeLabel),
            'days' => $days,
        ];
    }

    public function getSimpleWeekReportProperty(): string
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return '';
        }

        $meals = $week->dailyMeals()
            ->with(['menu', 'cookingCongregation'])
            ->orderBy('meal_date')
            ->get();
        $rangeLabel = $week->start_date->translatedFormat('j M').' - '.$week->start_date->copy()->addDays(4)->translatedFormat('j M');

        return app(DailyMessageBuilder::class)->simpleWeekMessage($meals, $week->week_number, $rangeLabel);
    }

    /**
     * @return Collection<int, Congregation>
     */
    public function getCongregationOptionsProperty(): Collection
    {
        return Congregation::query()->orderBy('name')->get();
    }

    /**
     * @param  Collection<int, SupplyContribution>  $contributions
     * @return list<array{icon: string, label: string}>
     */
    private function buildSupplyIndicators(Collection $contributions): array
    {
        $indicators = [];

        foreach ([
            'snack' => ['icon' => '🍪', 'label' => 'Gustari'],
            'water' => ['icon' => '💧', 'label' => 'Apa'],
        ] as $category => $definition) {
            $categoryContributions = $contributions->filter(
                fn (SupplyContribution $contribution): bool => $contribution->supplyItem?->category === $category,
            );

            if ($categoryContributions->isEmpty()) {
                continue;
            }

            $details = $categoryContributions
                ->groupBy(fn (SupplyContribution $contribution): string => $contribution->congregation?->name ?? 'Congregatie nealocata')
                ->map(function (Collection $congregationContributions): string {
                    $name = $congregationContributions->first()->congregation?->name ?? 'Congregatie nealocata';
                    $quantity = (float) $congregationContributions->sum('quantity');
                    $unit = $congregationContributions->first()->supplyItem?->unit ?? 'buc';

                    return sprintf('%s (%s %s)', $name, rtrim(rtrim(number_format($quantity, 3, '.', ''), '0'), '.'), $unit);
                })
                ->implode(', ');

            $indicators[] = [
                'icon' => $definition['icon'],
                'label' => $definition['label'].': '.$details,
            ];
        }

        if ($contributions->isNotEmpty()) {
            $indicators[] = [
                'icon' => '👥',
                'label' => 'Congregatii participante: '.$contributions
                    ->pluck('congregation.name')
                    ->filter()
                    ->unique()
                    ->implode(', '),
            ];
        }

        return $indicators;
    }
}
