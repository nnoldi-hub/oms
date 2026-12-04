<?php

namespace App\Filament\Pages;

use App\Models\Congregation;
use App\Models\DailyMeal;
use App\Models\SnackReminderGroup;
use App\Models\Week;
use App\Models\WeeklyThankYouMessage;
use App\Services\ThankYouMessageBuilder;
use App\Support\CongregationAccess;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class Multumiri extends Page
{
    protected string $view = 'filament.pages.multumiri';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?string $navigationLabel = 'Mulțumiri';

    protected static string|\UnitEnum|null $navigationGroup = 'Aprovizionare';

    protected static ?int $navigationSort = 8;

    public string $weekFilter = '';

    public ?int $thankYouId = null;

    public string $cooksMessage = '';

    /** @var array<int, string> */
    public array $snackMessages = [];

    public string $senderName = '';

    public string $senderCongregation = '';

    public string $tone = ThankYouMessageBuilder::TONE_WARM;

    public bool $includeDayNotes = false;

    /** @var array<int, array{actual: string|null, note: string|null}> */
    public array $dateRows = [];

    public bool $cooksEdited = false;

    /** @var array<int, bool> */
    public array $snacksEdited = [];

    public bool $pendingCooksOverwrite = false;

    /** @var array<int, bool> */
    public array $pendingSnackOverwrite = [];

    public function mount(): void
    {
        $this->authorizeThankYou();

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

        $this->loadMessages();
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return ($user?->isAdmin() ?? false)
            || ($user?->isSupportAssistant() ?? false)
            || ($user?->isCoordinator() ?? false);
    }

    public function updatedWeekFilter(): void
    {
        $this->loadMessages();
    }

    public function updatedIncludeDayNotes(): void
    {
        $this->refreshMessagesFromData();
    }

    public function updatedTone(): void
    {
        $this->refreshMessagesFromData();
    }

    public function updatedCooksMessage(): void
    {
        $this->cooksEdited = true;
    }

    public function updatedSnackMessages(mixed $value, ?string $key = null): void
    {
        $id = (int) preg_replace('/^snackMessages\./', '', (string) $key);

        if ($id > 0) {
            $this->snacksEdited[$id] = true;
        }
    }

    public function updatedDateRows(mixed $value, ?string $key = null): void
    {
        $normalized = preg_replace('/^dateRows\./', '', (string) $key);
        $mealId = (int) explode('.', $normalized)[0];

        if ($mealId > 0) {
            $this->updateRealData($mealId);
        }
    }

    /** @return array<string, string> */
    public function getWeekOptionsProperty(): array
    {
        $options = [];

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
        return $this->weekFilter === ''
            ? null
            : Week::query()->find((int) $this->weekFilter);
    }

    /** @return Collection<int, DailyMeal> */
    public function getMealsProperty(): Collection
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return collect();
        }

        return $week->dailyMeals()
            ->with(['menu', 'cookingCongregation', 'contributingCongregations'])
            ->orderBy('meal_date')
            ->get();
    }

    public function getHasEstimatedDaysProperty(): bool
    {
        return $this->meals->contains(fn (DailyMeal $meal): bool => ! $meal->hasRealAttendees());
    }

    /** @return Collection<int, Congregation> */
    public function getCookRecipientsProperty(): Collection
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return collect();
        }

        $recipients = $this->meals
            ->map(fn (DailyMeal $meal): ?Congregation => $meal->cookingCongregation)
            ->filter()
            ->values();

        if ($week->congregation !== null) {
            $recipients->push($week->congregation);
        }

        return $recipients->unique('id')->values();
    }

    /** @return Collection<int, Congregation> */
    public function getSnackRecipientsProperty(): Collection
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return collect();
        }

        $mealIds = $this->meals->pluck('id');
        $recipients = SnackReminderGroup::query()
            ->with('congregations')
            ->whereIn('daily_meal_id', $mealIds)
            ->get()
            ->flatMap(fn (SnackReminderGroup $group): Collection => $group->congregations)
            ->unique('id')
            ->values();

        if ($recipients->isEmpty()) {
            $recipients = $this->meals
                ->flatMap(fn (DailyMeal $meal): Collection => $meal->contributingCongregations)
                ->unique('id')
                ->values();
        }

        return $recipients;
    }

    /**
     * Zilele relevante pentru o congregatie care aduce gustari: zilele din
     * grupurile salvate sau, daca nu exista grup, zilele in care contribuie.
     *
     * @return Collection<int, DailyMeal>
     */
    public function snackMealsFor(Congregation $congregation): Collection
    {
        $mealIds = $this->meals->pluck('id');

        if ($mealIds->isEmpty()) {
            return collect();
        }

        $groupMealIds = SnackReminderGroup::query()
            ->whereIn('daily_meal_id', $mealIds)
            ->whereHas('congregations', fn (Builder $query): Builder => $query->whereKey($congregation->id))
            ->pluck('daily_meal_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($groupMealIds !== []) {
            return $this->meals
                ->whereIn('id', $groupMealIds)
                ->values();
        }

        return $this->meals
            ->filter(fn (DailyMeal $meal): bool => $meal->hasContributingCongregation((int) $congregation->id))
            ->values();
    }

    public function getThankYouProperty(): ?WeeklyThankYouMessage
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return null;
        }

        return WeeklyThankYouMessage::query()->where('week_id', $week->id)->first();
    }

    public function canEditMeal(DailyMeal $meal): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isCoordinator() && CongregationAccess::canManageMeal($user, $meal);
    }

    public function canEditAnyMeal(): bool
    {
        return $this->meals->contains(fn (DailyMeal $meal): bool => $this->canEditMeal($meal));
    }

    public function updateRealData(int $mealId): void
    {
        $this->authorizeThankYou();

        $meal = $this->meals->firstWhere('id', $mealId);

        if ($meal === null) {
            return;
        }

        if (! $this->canEditMeal($meal)) {
            Notification::make()
                ->title('Doar administratorul sau coordonatorul poate edita datele reale.')
                ->warning()
                ->send();

            return;
        }

        $actual = $this->dateRows[$mealId]['actual'] ?? null;
        $note = $this->dateRows[$mealId]['note'] ?? null;

        $actual = ($actual === '' || $actual === null) ? null : (string) $actual;
        $note = $note === null ? null : trim((string) $note);
        $note = $note === '' ? null : $note;

        $this->dateRows[$mealId]['actual'] = $actual;
        $this->dateRows[$mealId]['note'] = $note;

        $this->validate([
            "dateRows.$mealId.actual" => ['nullable', 'integer', 'min:0'],
            "dateRows.$mealId.note" => ['nullable', 'string', 'max:300'],
        ]);

        $meal->confirmed_people = $actual === null ? null : (int) $actual;
        $meal->thanks_note = $note;
        $meal->save();

        unset($this->meals, $this->hasEstimatedDays);

        $this->refreshMessagesFromData();
    }

    public function generateCooksMessage(): void
    {
        $this->authorizeThankYou();

        if ($this->selectedWeek === null) {
            return;
        }

        if ($this->cooksEdited) {
            $this->pendingCooksOverwrite = true;
            $this->notifyOverwriteNeeded();

            return;
        }

        $this->cooksMessage = $this->generatedCooksMessage();
        $this->cooksEdited = false;
        $this->pendingCooksOverwrite = false;

        Notification::make()->title('Mesajul de mulțumire pentru gătitori a fost generat.')->success()->send();
    }

    public function confirmCooksOverwrite(): void
    {
        $this->authorizeThankYou();

        if ($this->selectedWeek === null) {
            return;
        }

        $this->cooksMessage = $this->generatedCooksMessage();
        $this->cooksEdited = false;
        $this->pendingCooksOverwrite = false;

        Notification::make()->title('Mesajul pentru gătitori a fost regenerat.')->success()->send();
    }

    public function cancelCooksOverwrite(): void
    {
        $this->pendingCooksOverwrite = false;
    }

    public function generateSnackMessage(int $congregationId): void
    {
        $this->authorizeThankYou();

        $week = $this->selectedWeek;
        $congregation = $this->snackRecipients->firstWhere('id', $congregationId);

        if ($week === null || $congregation === null) {
            return;
        }

        if ($this->snacksEdited[$congregationId] ?? false) {
            $this->pendingSnackOverwrite[$congregationId] = true;
            $this->notifyOverwriteNeeded();

            return;
        }

        $this->snackMessages[$congregationId] = $this->generatedSnackMessage($week, $congregation);
        $this->snacksEdited[$congregationId] = false;
        $this->pendingSnackOverwrite[$congregationId] = false;

        Notification::make()->title('Mesajul pentru gustări a fost generat.')->success()->send();
    }

    public function confirmSnackOverwrite(int $congregationId): void
    {
        $this->authorizeThankYou();

        $week = $this->selectedWeek;
        $congregation = $this->snackRecipients->firstWhere('id', $congregationId);

        if ($week === null || $congregation === null) {
            return;
        }

        $this->snackMessages[$congregationId] = $this->generatedSnackMessage($week, $congregation);
        $this->snacksEdited[$congregationId] = false;
        $this->pendingSnackOverwrite[$congregationId] = false;

        Notification::make()->title('Mesajul pentru gustări a fost regenerat.')->success()->send();
    }

    public function cancelSnackOverwrite(int $congregationId): void
    {
        $this->pendingSnackOverwrite[$congregationId] = false;
    }

    public function save(): void
    {
        $this->authorizeThankYou();

        $week = $this->selectedWeek;

        if ($week === null) {
            Notification::make()->title('Selectează o săptămână.')->warning()->send();

            return;
        }

        $this->validate([
            'cooksMessage' => ['nullable', 'string', 'max:12000'],
            'snackMessages' => ['array'],
            'snackMessages.*' => ['nullable', 'string', 'max:12000'],
            'senderName' => ['nullable', 'string', 'max:120'],
            'senderCongregation' => ['nullable', 'string', 'max:120'],
            'tone' => ['required', 'in:'.ThankYouMessageBuilder::TONE_WARM.','.ThankYouMessageBuilder::TONE_SHORT],
            'includeDayNotes' => ['boolean'],
        ]);

        $snackMessages = [];

        foreach ($this->snackRecipients as $congregation) {
            $id = (int) $congregation->id;
            $message = trim((string) ($this->snackMessages[$id] ?? ''));

            if ($message !== '') {
                $snackMessages[$id] = $message;
            }
        }

        $record = WeeklyThankYouMessage::query()->firstOrNew(['week_id' => $week->id]);
        $record->fill([
            'cooks_message' => trim($this->cooksMessage),
            'snacks_message' => $snackMessages === [] ? '' : reset($snackMessages),
            'snack_messages' => $snackMessages,
            'tone' => $this->tone,
            'include_day_notes' => $this->includeDayNotes,
            'sender_name' => trim($this->senderName) ?: null,
            'sender_congregation' => trim($this->senderCongregation) ?: null,
        ]);

        if (! $record->exists) {
            $record->created_by = auth()->id();
        }

        $record->save();
        $this->thankYouId = $record->id;

        Notification::make()->title('Mulțumirile au fost salvate pentru această săptămână.')->success()->send();
    }

    public function markSent(string $type): void
    {
        $this->authorizeThankYou();

        if (! in_array($type, ['cooks', 'snacks'], true)) {
            return;
        }

        $record = $this->thankYou;

        if ($record === null) {
            Notification::make()->title('Salvează mai întâi mesajele.')->warning()->send();

            return;
        }

        $record->markSent($type);

        Notification::make()->title($type === 'cooks'
            ? 'Mulțumirea pentru gătitori a fost marcată ca trimisă.'
            : 'Mulțumirea pentru gustări a fost marcată ca trimisă.')->success()->send();
    }

    public function notifyMessageCopied(): void
    {
        Notification::make()->title('Mesajul a fost copiat.')->success()->send();
    }

    /** @return array<string, mixed> */
    private function builderValues(): array
    {
        return [
            'sender_name' => $this->senderName,
            'sender_congregation' => $this->senderCongregation,
            'tone' => $this->tone,
            'include_notes' => $this->includeDayNotes,
        ];
    }

    private function generatedCooksMessage(): string
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return '';
        }

        return app(ThankYouMessageBuilder::class)->cooksMessage($week, $this->meals, $this->builderValues());
    }

    private function generatedSnackMessage(Week $week, Congregation $congregation): string
    {
        return app(ThankYouMessageBuilder::class)->snacksMessage(
            $week,
            $congregation,
            $this->snackMealsFor($congregation),
            $this->builderValues(),
        );
    }

    /**
     * Regenereaza previzualizarile dupa schimbarea numerelor sau a optiunilor.
     * Textele editate manual nu sunt suprascrise; se cere confirmare.
     */
    private function refreshMessagesFromData(): void
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return;
        }

        if ($this->cooksEdited) {
            $this->pendingCooksOverwrite = true;
        } else {
            $this->cooksMessage = $this->generatedCooksMessage();
            $this->pendingCooksOverwrite = false;
        }

        foreach ($this->snackRecipients as $congregation) {
            $id = (int) $congregation->id;

            if ($this->snacksEdited[$id] ?? false) {
                $this->pendingSnackOverwrite[$id] = true;

                continue;
            }

            $this->snackMessages[$id] = $this->generatedSnackMessage($week, $congregation);
            $this->pendingSnackOverwrite[$id] = false;
        }
    }

    private function loadMessages(): void
    {
        $week = $this->selectedWeek;
        $record = $this->thankYou;
        $builder = app(ThankYouMessageBuilder::class);
        $defaults = $builder->defaultValues();

        $this->thankYouId = $record?->id;
        $this->senderName = $record?->sender_name ?? $defaults['sender_name'];
        $this->senderCongregation = $record?->sender_congregation ?? $defaults['sender_congregation'];
        $this->tone = $record?->tone ?? ThankYouMessageBuilder::TONE_WARM;
        $this->includeDayNotes = $record?->include_day_notes ?? false;

        $this->cooksMessage = '';
        $this->snackMessages = [];
        $this->dateRows = [];
        $this->cooksEdited = false;
        $this->snacksEdited = [];
        $this->pendingCooksOverwrite = false;
        $this->pendingSnackOverwrite = [];

        if ($week === null) {
            return;
        }

        foreach ($this->meals as $meal) {
            $this->dateRows[$meal->id] = [
                'actual' => $meal->confirmed_people === null ? null : (string) $meal->confirmed_people,
                'note' => $meal->thanks_note,
            ];
        }

        $savedSnackMessages = $record?->snack_messages ?? [];
        $generatedCooks = $this->generatedCooksMessage();

        $this->cooksMessage = $record?->cooks_message ?? $generatedCooks;
        $this->cooksEdited = $record?->cooks_message !== null
            && trim((string) $record->cooks_message) !== trim($generatedCooks);

        foreach ($this->snackRecipients as $congregation) {
            $id = (int) $congregation->id;
            $generated = $this->generatedSnackMessage($week, $congregation);
            $saved = $savedSnackMessages[$id] ?? null;

            $this->snackMessages[$id] = $saved ?? $generated;
            $this->snacksEdited[$id] = $saved !== null && trim((string) $saved) !== trim($generated);
        }
    }

    private function notifyOverwriteNeeded(): void
    {
        Notification::make()
            ->title('Mesajul a fost editat manual. Confirmă dacă vrei să îl suprascrii.')
            ->warning()
            ->send();
    }

    private function authorizeThankYou(): void
    {
        abort_unless(static::canAccess(), 403);
    }
}
