<?php

namespace App\Filament\Pages;

use App\Models\DailyMeal;
use App\Models\Donation;
use App\Models\Ingredient;
use App\Models\SnackReminderGroup;
use App\Models\Week;
use App\Services\IngredientCoverageService;
use App\Services\SnackReminderMessageBuilder;
use App\Services\SupportPlanService;
use App\Support\ContactStatus;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PlanSprijin extends Page
{
    protected string $view = 'filament.pages.plan-sprijin';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Plan sprijin';

    protected static string|\UnitEnum|null $navigationGroup = 'Aprovizionare';

    protected static ?int $navigationSort = 7;

    public string $weekFilter = '';

    /** @var array<string, string> cheie „mealId:congregationId” => notite */
    public array $contactNotes = [];

    public ?int $addingMealId = null;

    public ?int $addingCongregationId = null;

    public string $newKind = Donation::KIND_SWEET_SNACK;

    public string $newDescription = '';

    public string $newQuantity = '';

    public string $newUnit = '';

    public ?int $newIngredientId = null;

    public string $newStorage = '';

    public string $newDeliveryUntil = '';

    public ?int $allocationDonationId = null;

    public ?int $allocationMealId = null;

    public bool $showSnackGroupForm = false;

    public ?int $snackGroupMealId = null;

    public ?int $snackGroupId = null;

    public string $snackGroupName = '';

    public string $snackGroupMessage = '';

    /** @var list<int> */
    public array $snackGroupCongregationIds = [];

    public string $snackGroupVolunteers = '';

    public string $snackGroupDeliveryTime = '';

    public string $snackGroupLocation = '';

    public string $snackGroupSenderName = '';

    public string $snackGroupSenderCongregation = '';

    public function mount(): void
    {
        $requested = request()->query('week');

        if (filled($requested) && Week::query()->whereKey($requested)->exists()) {
            $this->weekFilter = (string) $requested;
        } else {
            $nextMonday = CarbonImmutable::now()->startOfWeek()->addWeek()->toDateString();
            $this->weekFilter = (string) (Week::query()
                ->whereDate('start_date', '>=', $nextMonday)
                ->orderBy('start_date')
                ->value('id')
                ?? Week::query()->orderByDesc('start_date')->value('id') ?? '');
        }

        $this->loadContactNotes();
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return ($user?->isAdmin() ?? false) || ($user?->isSupportAssistant() ?? false);
    }

    public function updatedWeekFilter(): void
    {
        $this->closeAddContribution();
        $this->closeAllocate();
        $this->closeSnackGroupForm();
        $this->loadContactNotes();
    }

    public function updatedNewKind(): void
    {
        if ($this->newKind !== Donation::KIND_FOOD) {
            $this->newIngredientId = null;
            $this->newStorage = '';
            $this->newDeliveryUntil = '';
        }
    }

    /** @return array<string, string> */
    public function getWeekOptionsProperty(): array
    {
        $options = ['all' => 'Toată perioada'];

        foreach (Week::query()->orderByDesc('start_date')->get() as $week) {
            $options[(string) $week->id] = sprintf(
                'Săptămâna %d (%s – %s)',
                $week->week_number,
                $week->start_date->translatedFormat('d.m'),
                $week->start_date->copy()->addDays(6)->translatedFormat('d.m'),
            );
        }

        return $options;
    }

    public function getSelectedWeekProperty(): ?Week
    {
        return $this->weekFilter === 'all' || $this->weekFilter === ''
            ? null
            : Week::query()->find((int) $this->weekFilter);
    }

    /** @return array<string, mixed> */
    public function getPlanProperty(): array
    {
        return app(SupportPlanService::class)->build($this->selectedWeek);
    }

    /** @return array<string, string> */
    public function getKindOptionsProperty(): array
    {
        return Donation::CONTRIBUTION_CATEGORIES;
    }

    /** @return array<string, string> */
    public function getIngredientOptionsProperty(): array
    {
        return Ingredient::query()
            ->where(function ($query): void {
                $query->where('is_active', true)->orWhereNull('is_active');
            })
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Ingredient $ingredient): array => [
                (string) $ingredient->id => $ingredient->name.' ('.$ingredient->unit.')',
            ])
            ->all();
    }

    /** @return array<string, string> */
    public function getStorageOptionsProperty(): array
    {
        return Donation::STORAGE_OPTIONS;
    }

    /** @return Collection<int, SnackReminderGroup> */
    public function getSnackGroupsProperty(): Collection
    {
        $mealIds = $this->snackMealsQuery()->pluck('daily_meals.id');

        return SnackReminderGroup::query()
            ->with(['congregations', 'dailyMeal'])
            ->whereIn('daily_meal_id', $mealIds)
            ->get()
            ->keyBy('daily_meal_id');
    }

    public function getSnackGroupMealProperty(): ?DailyMeal
    {
        if ($this->snackGroupMealId === null) {
            return null;
        }

        return $this->snackMealsQuery()->with('contributingCongregations')->find($this->snackGroupMealId);
    }

    /** @return Collection<int, \App\Models\Congregation> */
    public function getSnackGroupCongregationOptionsProperty(): Collection
    {
        $meal = $this->snackGroupMeal;

        if ($meal === null) {
            return collect();
        }

        $options = $meal->contributingCongregations;

        if ($this->snackGroupId !== null) {
            $saved = SnackReminderGroup::query()
                ->with('congregations')
                ->find($this->snackGroupId)?->congregations
                ?? collect();

            $options = $options->merge($saved)->values()->unique('id')->values();
        }

        if ($options->isEmpty() && $meal->cookingCongregation !== null) {
            $options = collect([$meal->cookingCongregation]);
        }

        return $options;
    }

    public function openSnackGroupForm(int $mealId): void
    {
        $this->authorizeSupportPlan();

        $this->loadSnackGroupForm($mealId);
    }

    public function updatedSnackGroupMealId(): void
    {
        $this->authorizeSupportPlan();

        if ($this->snackGroupMealId === null) {
            $this->closeSnackGroupForm();

            return;
        }

        $this->loadSnackGroupForm($this->snackGroupMealId);
    }

    private function loadSnackGroupForm(int $mealId): void
    {
        $meal = $this->snackMealsQuery()->with('contributingCongregations', 'cookingCongregation')->findOrFail($mealId);
        $group = SnackReminderGroup::query()
            ->with('congregations')
            ->where('daily_meal_id', $meal->id)
            ->first();
        $defaults = app(SnackReminderMessageBuilder::class)->defaultValues($meal);

        $this->snackGroupMealId = $meal->id;
        $this->snackGroupId = $group?->id;
        $this->snackGroupName = $group?->name ?? (string) $defaults['name'];
        $defaultCongregationIds = $meal->contributingCongregationIds();

        if ($defaultCongregationIds === [] && $meal->cookingCongregation !== null) {
            $defaultCongregationIds = [(int) $meal->cookingCongregation_id];
        }

        $this->snackGroupCongregationIds = $group !== null
            ? $group->congregations->pluck('id')->map(fn ($id): int => (int) $id)->all()
            : $defaultCongregationIds;
        $this->snackGroupMessage = $group?->message ?? app(SnackReminderMessageBuilder::class)->build($meal, array_merge(
            $defaults,
            ['congregation_names' => $this->selectedSnackCongregationNames()],
        ));
        $this->snackGroupVolunteers = (string) ($group?->volunteers_count ?? $defaults['volunteers_count']);
        $this->snackGroupDeliveryTime = (string) ($group?->delivery_time ?? $defaults['delivery_time']);
        $this->snackGroupLocation = (string) ($group?->location ?? $defaults['location']);
        $this->snackGroupSenderName = (string) ($group?->sender_name ?? $defaults['sender_name']);
        $this->snackGroupSenderCongregation = (string) ($group?->sender_congregation ?? $defaults['sender_congregation']);
        $this->showSnackGroupForm = true;
    }

    public function regenerateSnackGroupMessage(): void
    {
        $this->authorizeSupportPlan();

        $meal = $this->snackGroupMeal;

        if ($meal === null) {
            return;
        }

        $this->snackGroupMessage = app(SnackReminderMessageBuilder::class)->build($meal, [
            'volunteers_count' => $this->snackGroupVolunteers,
            'delivery_time' => $this->snackGroupDeliveryTime,
            'location' => $this->snackGroupLocation,
            'sender_name' => $this->snackGroupSenderName,
            'sender_congregation' => $this->snackGroupSenderCongregation,
            'congregation_names' => $this->selectedSnackCongregationNames(),
        ]);

        Notification::make()->title('Mesajul a fost regenerat pentru ziua aleasă.')->success()->send();
    }

    /**
     * Pune textul curent din Sabloane mesaje pe toate grupurile netrimise
     * din toate saptamanile. Grupurile marcate ca trimise nu se ating.
     */
    public function applyTemplateToUnsentGroups(): void
    {
        $this->authorizeSupportPlan();

        $count = 0;

        $this->scopedSnackGroupQuery()->whereNull('sent_at')->with('dailyMeal')->get()
            ->each(function (SnackReminderGroup $group) use (&$count): void {
                if ($group->dailyMeal === null) {
                    return;
                }

                $group->update(['message' => app(SnackReminderMessageBuilder::class)->build($group->dailyMeal)]);
                $count++;
            });

        if ($this->showSnackGroupForm && $this->snackGroupMeal !== null) {
            $this->snackGroupMessage = app(SnackReminderMessageBuilder::class)->build($this->snackGroupMeal);
        }

        Notification::make()->title("Mesajul curent a fost aplicat pe {$count} grupuri netrimise.")->success()->send();
    }

    public function regenerateSnackGroupInvitation(): void
    {
        $this->authorizeSupportPlan();

        $meal = $this->snackGroupMeal;

        if ($meal === null) {
            return;
        }

        $this->snackGroupMessage = app(SnackReminderMessageBuilder::class)->buildInvitation($meal, [
            'volunteers_count' => $this->snackGroupVolunteers,
            'delivery_time' => $this->snackGroupDeliveryTime,
            'location' => $this->snackGroupLocation,
            'sender_name' => $this->snackGroupSenderName,
            'sender_congregation' => $this->snackGroupSenderCongregation,
            'congregation_names' => $this->selectedSnackCongregationNames(),
        ]);

        Notification::make()->title('Mesajul cu detaliile zilei a fost generat.')->success()->send();
    }

    public function saveSnackGroup(): void
    {
        $this->authorizeSupportPlan();

        $this->validate([
            'snackGroupMealId' => ['required', 'integer', 'exists:daily_meals,id'],
            'snackGroupName' => ['required', 'string', 'max:120'],
            'snackGroupMessage' => ['required', 'string', 'max:12000'],
            'snackGroupCongregationIds' => ['required', 'array', 'min:1'],
            'snackGroupCongregationIds.*' => ['integer', 'exists:congregations,id'],
            'snackGroupVolunteers' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'snackGroupDeliveryTime' => ['nullable', 'string', 'max:50'],
            'snackGroupLocation' => ['nullable', 'string', 'max:255'],
            'snackGroupSenderName' => ['nullable', 'string', 'max:120'],
            'snackGroupSenderCongregation' => ['nullable', 'string', 'max:120'],
        ]);

        $mealId = (int) $this->snackGroupMealId;
        $this->snackMealsQuery()->findOrFail($mealId);

        $allowedIds = $this->snackGroupCongregationOptions
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $selectedIds = array_values(array_unique(array_map('intval', $this->snackGroupCongregationIds)));

        if (array_diff($selectedIds, $allowedIds) !== []) {
            $this->addError('snackGroupCongregationIds', 'Selectați doar congregațiile programate în această zi.');

            return;
        }

        $group = SnackReminderGroup::query()->firstOrNew(['daily_meal_id' => $mealId]);
        $group->fill([
            'name' => trim($this->snackGroupName),
            'message' => trim($this->snackGroupMessage),
            'volunteers_count' => $this->snackGroupVolunteers === '' ? null : (int) $this->snackGroupVolunteers,
            'delivery_time' => trim($this->snackGroupDeliveryTime) ?: null,
            'location' => trim($this->snackGroupLocation) ?: null,
            'sender_name' => trim($this->snackGroupSenderName) ?: null,
            'sender_congregation' => trim($this->snackGroupSenderCongregation) ?: null,
        ]);

        if (! $group->exists) {
            $group->created_by = auth()->id();
        }

        $group->save();
        $group->syncCongregations($selectedIds);

        $this->snackGroupId = $group->id;
        $this->closeSnackGroupForm();

        Notification::make()->title('Grupul de gustări a fost salvat.')->success()->send();
    }

    public function prepareSnackGroupsForWeek(): void
    {
        $this->authorizeSupportPlan();

        if ($this->weekFilter === '' || $this->weekFilter === 'all') {
            Notification::make()->title('Selectează o săptămână pentru a pregăti grupurile.')->warning()->send();

            return;
        }

        $mealIds = $this->snackMealsQuery()->pluck('daily_meals.id');
        $existingIds = SnackReminderGroup::query()
            ->whereIn('daily_meal_id', $mealIds)
            ->pluck('daily_meal_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $builder = app(SnackReminderMessageBuilder::class);
        $created = 0;

        $meals = $this->snackMealsQuery()
            ->with(['contributingCongregations', 'cookingCongregation'])
            ->orderBy('meal_date')
            ->get();

        foreach ($meals as $meal) {
            if (in_array((int) $meal->id, $existingIds, true)) {
                continue;
            }

            $congregationIds = $meal->contributingCongregationIds();

            if ($congregationIds === [] && $meal->cookingCongregation !== null) {
                $congregationIds = [(int) $meal->cookingCongregation_id];
            }

            if ($congregationIds === []) {
                continue;
            }

            $defaults = $builder->defaultValues($meal);
            $congregationNames = $this->congregationNamesForMeal($meal, $congregationIds);

            $group = new SnackReminderGroup([
                'daily_meal_id' => $meal->id,
                'name' => (string) $defaults['name'],
                'message' => $builder->build($meal, array_merge(
                    $defaults,
                    ['congregation_names' => $congregationNames],
                )),
                'volunteers_count' => $defaults['volunteers_count'] === '' ? null : (int) $defaults['volunteers_count'],
                'delivery_time' => (string) $defaults['delivery_time'],
                'location' => (string) $defaults['location'],
                'sender_name' => (string) $defaults['sender_name'],
                'sender_congregation' => (string) $defaults['sender_congregation'],
                'created_by' => auth()->id(),
            ]);
            $group->save();
            $group->syncCongregations($congregationIds);
            $created++;
        }

        Notification::make()
            ->title($created === 0
                ? 'Toate zilele au deja grup salvat.'
                : sprintf('Au fost pregătite %d grupuri pentru săptămâna aleasă.', $created))
            ->success()
            ->send();
    }

    public function markSnackGroupSent(int $groupId, ?int $congregationId = null): void
    {
        $this->authorizeSupportPlan();

        $group = $this->scopedSnackGroupQuery()->findOrFail($groupId);
        $group->markSent($congregationId);

        Notification::make()->title($congregationId === null
            ? 'Grupul a fost marcat ca trimis.'
            : 'Congregația a fost marcată ca notificată.')->success()->send();
    }

    public function notifySnackMessageCopied(): void
    {
        Notification::make()->title('Mesajul a fost copiat.')->success()->send();
    }

    public function closeSnackGroupForm(): void
    {
        $this->showSnackGroupForm = false;
        $this->snackGroupMealId = null;
        $this->snackGroupId = null;
        $this->snackGroupName = '';
        $this->snackGroupMessage = '';
        $this->snackGroupCongregationIds = [];
        $this->snackGroupVolunteers = '';
        $this->snackGroupDeliveryTime = '';
        $this->snackGroupLocation = '';
        $this->snackGroupSenderName = '';
        $this->snackGroupSenderCongregation = '';
    }

    /**
     * @param  list<int>  $congregationIds
     */
    private function congregationNamesForMeal(DailyMeal $meal, array $congregationIds): string
    {
        $names = $meal->contributingCongregations
            ->filter(fn ($congregation): bool => in_array((int) $congregation->id, $congregationIds, true))
            ->pluck('name')
            ->implode(', ');

        if ($names === '' && $meal->cookingCongregation !== null
            && in_array((int) $meal->cookingCongregation_id, $congregationIds, true)) {
            $names = $meal->cookingCongregation->name;
        }

        return $names;
    }

    private function selectedSnackCongregationNames(): string
    {
        $selectedIds = array_map('intval', $this->snackGroupCongregationIds);

        return $this->snackGroupCongregationOptions
            ->filter(fn ($congregation): bool => in_array((int) $congregation->id, $selectedIds, true))
            ->pluck('name')
            ->implode(', ');
    }

    private function snackMealsQuery(): Builder
    {
        $query = DailyMeal::query();

        if ($this->weekFilter !== '' && $this->weekFilter !== 'all') {
            $query->where('daily_meals.week_id', (int) $this->weekFilter);
        }

        return $query;
    }

    private function scopedSnackGroupQuery(): Builder
    {
        return SnackReminderGroup::query()
            ->whereIn('daily_meal_id', $this->snackMealsQuery()->select('daily_meals.id'));
    }

    /** @return array{name: string, unit: string, need: float, covered: float, remaining: float, label: string}|null */
    public function getIngredientCoverageProperty(): ?array
    {
        if ($this->addingMealId === null || $this->newIngredientId === null) {
            return null;
        }

        $meal = DailyMeal::query()->find($this->addingMealId);
        $ingredient = Ingredient::query()->find($this->newIngredientId);

        if ($meal === null || $ingredient === null) {
            return null;
        }

        return app(IngredientCoverageService::class)->forIngredient($meal, $ingredient);
    }

    public function getOfferWarningProperty(): ?string
    {
        if ($this->newKind !== Donation::KIND_FOOD || $this->newQuantity === '') {
            return null;
        }

        return app(IngredientCoverageService::class)->overOffer(
            $this->ingredientCoverage,
            (float) $this->newQuantity,
        );
    }

    /** @return array<string, string> */
    public function getContactStatusOptionsProperty(): array
    {
        return ContactStatus::options();
    }

    public function setContactStatus(int $mealId, int $congregationId, string $status): void
    {
        $this->authorizeSupportPlan();

        if (! array_key_exists($status, ContactStatus::options())) {
            return;
        }

        $meal = DailyMeal::query()->findOrFail($mealId);
        $meal->updateContributorContact($congregationId, $status, null, $status !== ContactStatus::NOT_CONTACTED);

        Notification::make()->title('Statusul contactului a fost salvat.')->success()->send();
    }

    public function markContacted(int $mealId, int $congregationId): void
    {
        $this->setContactStatus($mealId, $congregationId, ContactStatus::CONTACTED);
    }

    public function saveContactNotes(int $mealId, int $congregationId): void
    {
        $this->authorizeSupportPlan();

        $meal = DailyMeal::query()->with('contributingCongregations')->findOrFail($mealId);
        $congregation = $meal->contributingCongregations()->whereKey($congregationId)->first();

        if ($congregation === null) {
            return;
        }

        $status = (string) ($congregation->pivot->contact_status ?? ContactStatus::NOT_CONTACTED);
        $notes = (string) ($this->contactNotes[$this->noteKey($mealId, $congregationId)] ?? '');

        $meal->updateContributorContact($congregationId, $status, $notes !== '' ? $notes : null);
    }

    public function openAddContribution(int $mealId, int $congregationId): void
    {
        $this->authorizeSupportPlan();

        $this->addingMealId = $mealId;
        $this->addingCongregationId = $congregationId;
        $this->newKind = Donation::KIND_SWEET_SNACK;
        $this->newDescription = '';
        $this->newQuantity = '';
        $this->newUnit = '';
        $this->newIngredientId = null;
        $this->newStorage = '';
        $this->newDeliveryUntil = '';
    }

    public function closeAddContribution(): void
    {
        $this->addingMealId = null;
        $this->addingCongregationId = null;
    }

    public function saveContribution(): void
    {
        $this->authorizeSupportPlan();

        $this->validate([
            'addingMealId' => ['required', 'integer', 'exists:daily_meals,id'],
            'addingCongregationId' => ['required', 'integer', 'exists:congregations,id'],
            'newKind' => ['required', 'in:'.implode(',', array_keys(Donation::CONTRIBUTION_CATEGORIES))],
            'newDescription' => ['nullable', 'string', 'max:255'],
            'newQuantity' => ['nullable', 'numeric', 'min:0'],
            'newUnit' => ['nullable', 'string', 'max:20'],
            'newIngredientId' => ['nullable', 'exists:ingredients,id'],
            'newStorage' => ['nullable', 'in:'.implode(',', array_keys(Donation::STORAGE_OPTIONS))],
            'newDeliveryUntil' => ['nullable', 'date'],
        ]);

        $meal = DailyMeal::query()->findOrFail($this->addingMealId);
        $ingredient = $this->newIngredientId === null
            ? null
            : Ingredient::query()->findOrFail($this->newIngredientId);
        $description = trim($ingredient?->name ?? $this->newDescription);

        if ($description === '') {
            $this->addError('newDescription', 'Alege un ingredient sau scrie ce aduce congregația.');

            return;
        }

        Donation::query()->create([
            'congregation_id' => $this->addingCongregationId,
            'donor_congregation_id' => $this->addingCongregationId,
            'daily_meal_id' => $meal->id,
            'date' => $meal->meal_date?->toDateString(),
            'kind' => $this->newKind,
            'status' => Donation::STATUS_PROMISED,
            'description' => $description,
            'food_type' => $ingredient?->name,
            'ingredient_id' => $ingredient?->id,
            'quantity' => $this->newQuantity !== '' ? (float) $this->newQuantity : null,
            'unit' => $ingredient?->unit ?? ($this->newUnit !== '' ? $this->newUnit : null),
            'storage_method' => $this->newStorage !== '' ? $this->newStorage : null,
            'delivery_until' => $this->newDeliveryUntil !== ''
                ? CarbonImmutable::parse($this->newDeliveryUntil)->toDateTimeString()
                : null,
            'recorded_by' => auth()->id(),
        ]);

        $this->closeAddContribution();
        $this->newDescription = '';
        $this->newQuantity = '';
        $this->newUnit = '';
        $this->newIngredientId = null;
        $this->newStorage = '';
        $this->newDeliveryUntil = '';

        Notification::make()->title('Contribuția a fost adăugată ca promisă.')->success()->send();
    }

    public function markReceived(int $donationId): void
    {
        $this->authorizeSupportPlan();

        $donation = Donation::query()->findOrFail($donationId);

        if ($donation->status === Donation::STATUS_PROMISED) {
            $donation->status = Donation::STATUS_RECEIVED;
            $donation->save();
        }

        Notification::make()->title('Contribuția a fost marcată primită.')->success()->send();
    }

    public function openAllocate(int $donationId): void
    {
        $this->authorizeSupportPlan();

        $donation = Donation::query()->findOrFail($donationId);
        $date = $donation->date?->toDateString() ?? $donation->donation_date?->toDateString();

        $suggested = $date === null
            ? null
            : DailyMeal::query()->whereDate('meal_date', $date)->value('id');
        $firstDay = collect($this->plan['allocation_days'])->first();

        $this->allocationDonationId = $donationId;
        $this->allocationMealId = (int) ($suggested ?? $firstDay['id'] ?? 0) ?: null;
    }

    public function closeAllocate(): void
    {
        $this->allocationDonationId = null;
        $this->allocationMealId = null;
    }

    public function allocateDonation(): void
    {
        $this->authorizeSupportPlan();

        $this->validate([
            'allocationDonationId' => ['required', 'integer', 'exists:donations,id'],
            'allocationMealId' => ['required', 'integer', 'exists:daily_meals,id'],
        ]);

        $donation = Donation::query()->findOrFail($this->allocationDonationId);
        $meal = DailyMeal::query()->findOrFail($this->allocationMealId);

        $donation->daily_meal_id = $meal->id;
        $donation->date = $meal->meal_date?->toDateString();
        $donation->donation_date = $meal->meal_date?->toDateString();
        $donation->save();

        $this->closeAllocate();

        Notification::make()->title('Donația a fost alocată zilei alese.')->success()->send();
    }

    private function noteKey(int $mealId, int $congregationId): string
    {
        return $mealId.'_'.$congregationId;
    }

    private function loadContactNotes(): void
    {
        $this->contactNotes = [];

        if ($this->weekFilter === '') {
            return;
        }

        $meals = $this->selectedWeek !== null
            ? $this->selectedWeek->dailyMeals()->with('contributingCongregations')->get()
            : DailyMeal::query()->with('contributingCongregations')->get();

        foreach ($meals as $meal) {
            foreach ($meal->contributingCongregations as $congregation) {
                $this->contactNotes[$this->noteKey($meal->id, $congregation->id)] = (string) ($congregation->pivot->contact_notes ?? '');
            }
        }
    }

    private function authorizeSupportPlan(): void
    {
        $user = auth()->user();

        abort_unless(($user?->isAdmin() ?? false) || ($user?->isSupportAssistant() ?? false), 403);
    }
}
