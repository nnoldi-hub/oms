<?php

namespace App\Filament\Pages;

use App\Models\Congregation;
use App\Models\DailyMeal;
use App\Models\SnackReminderGroup;
use App\Models\Week;
use App\Models\WeeklyThankYouMessage;
use App\Services\ThankYouMessageBuilder;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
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

    public string $snacksMessage = '';

    public string $senderName = '';

    public string $senderCongregation = '';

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

        return ($user?->isAdmin() ?? false) || ($user?->isSupportAssistant() ?? false);
    }

    public function updatedWeekFilter(): void
    {
        $this->loadMessages();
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

    public function getThankYouProperty(): ?WeeklyThankYouMessage
    {
        $week = $this->selectedWeek;

        if ($week === null) {
            return null;
        }

        return WeeklyThankYouMessage::query()->where('week_id', $week->id)->first();
    }

    public function generateCooksMessage(): void
    {
        $this->authorizeThankYou();

        $week = $this->selectedWeek;

        if ($week === null) {
            return;
        }

        $this->cooksMessage = app(ThankYouMessageBuilder::class)->cooksMessage($week, $this->meals, $this->senderValues());

        Notification::make()->title('Mesajul de mulțumire pentru gătitori a fost generat.')->success()->send();
    }

    public function generateSnacksMessage(): void
    {
        $this->authorizeThankYou();

        $week = $this->selectedWeek;

        if ($week === null) {
            return;
        }

        $this->snacksMessage = app(ThankYouMessageBuilder::class)->snacksMessage($week, $this->snackRecipients, $this->senderValues());

        Notification::make()->title('Mesajul de mulțumire pentru gustări a fost generat.')->success()->send();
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
            'cooksMessage' => ['required', 'string', 'max:12000'],
            'snacksMessage' => ['required', 'string', 'max:12000'],
            'senderName' => ['nullable', 'string', 'max:120'],
            'senderCongregation' => ['nullable', 'string', 'max:120'],
        ]);

        $record = WeeklyThankYouMessage::query()->firstOrNew(['week_id' => $week->id]);
        $record->fill([
            'cooks_message' => trim($this->cooksMessage),
            'snacks_message' => trim($this->snacksMessage),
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

    /** @return array<string, string> */
    private function senderValues(): array
    {
        return [
            'sender_name' => $this->senderName,
            'sender_congregation' => $this->senderCongregation,
        ];
    }

    private function loadMessages(): void
    {
        $week = $this->selectedWeek;
        $record = $this->thankYou;
        $defaults = app(ThankYouMessageBuilder::class)->defaultValues();

        $this->thankYouId = $record?->id;
        $this->senderName = $record?->sender_name ?? $defaults['sender_name'];
        $this->senderCongregation = $record?->sender_congregation ?? $defaults['sender_congregation'];

        if ($week === null) {
            $this->cooksMessage = '';
            $this->snacksMessage = '';

            return;
        }

        $builder = app(ThankYouMessageBuilder::class);
        $this->cooksMessage = $record?->cooks_message ?? $builder->cooksMessage($week, $this->meals, $defaults);
        $this->snacksMessage = $record?->snacks_message ?? $builder->snacksMessage($week, $this->snackRecipients, $defaults);
    }

    private function authorizeThankYou(): void
    {
        $user = auth()->user();

        abort_unless(($user?->isAdmin() ?? false) || ($user?->isSupportAssistant() ?? false), 403);
    }
}
