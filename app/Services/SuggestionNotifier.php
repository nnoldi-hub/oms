<?php

namespace App\Services;

use App\Filament\Pages\SugestiiEchipa;
use App\Models\MenuSuggestion;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * Sugestiile membrilor echipei trebuie sa ajunga imediat la cine decide:
 * coordonatorul congregatiei care gateste in ziua respectiva si administratorii.
 */
class SuggestionNotifier
{
    /**
     * @return Collection<int, User>
     */
    public function responsibles(MenuSuggestion $suggestion): Collection
    {
        $meal = $suggestion->dailyMeal()->with('week')->first();
        $congregationId = $meal?->congregation_id ?? $meal?->week?->congregation_id;

        $coordinators = $congregationId === null
            ? collect()
            : User::query()->where('role', 'coordinator')->where('congregation_id', $congregationId)->get();

        return $coordinators
            ->merge(User::query()->where('role', 'admin')->get())
            ->unique('id')
            ->values();
    }

    public function notifyNew(MenuSuggestion $suggestion): void
    {
        $suggestion->loadMissing(['dailyMeal.menu', 'user']);
        $meal = $suggestion->dailyMeal;

        Notification::make()
            ->title(sprintf(
                'Sugestie nouă de la %s pentru %s',
                $suggestion->user?->name ?? 'un membru al echipei',
                $meal?->meal_date?->translatedFormat('l d.m') ?? 'o zi',
            ))
            ->body($suggestion->body.' — Cere răspuns cât mai repede.')
            ->warning()
            ->persistent()
            ->actions([$this->openAction()])
            ->sendToDatabase($this->responsibles($suggestion), true);
    }

    public function notifyAnswered(MenuSuggestion $suggestion): void
    {
        $author = $suggestion->user;

        if ($author === null) {
            return;
        }

        $accepted = $suggestion->status === MenuSuggestion::STATUS_ACCEPTED;

        Notification::make()
            ->title($accepted ? 'Sugestia ta a fost acceptată' : 'Sugestia ta a primit răspuns')
            ->body(trim(($accepted ? 'Mulțumim! ' : 'Mulțumim pentru idee. ').($suggestion->resolution_note ?? '')))
            ->status($accepted ? 'success' : 'info')
            ->sendToDatabase($author, true);
    }

    /**
     * Sugestii in asteptare de cel putin $hours ore, reamintite cel mult o data la 24 de ore.
     */
    public function remindOverdue(int $hours = 24): int
    {
        $count = 0;

        $overdue = MenuSuggestion::query()
            ->pending()
            ->where('created_at', '<=', now()->subHours($hours))
            ->where(fn ($query) => $query->whereNull('last_reminded_at')->orWhere('last_reminded_at', '<=', now()->subDay()))
            ->with(['dailyMeal.menu', 'user'])
            ->get();

        foreach ($overdue as $suggestion) {
            Notification::make()
                ->title('Sugestie fără răspuns de peste '.$hours.' de ore')
                ->body(sprintf(
                    '%s, pentru %s: %s',
                    $suggestion->user?->name ?? 'echipă',
                    $suggestion->dailyMeal?->meal_date?->translatedFormat('l d.m') ?? 'o zi',
                    $suggestion->body,
                ))
                ->danger()
                ->persistent()
                ->actions([$this->openAction()])
                ->sendToDatabase($this->responsibles($suggestion), true);

            $suggestion->forceFill(['last_reminded_at' => now()])->save();
            $count++;
        }

        return $count;
    }

    private function openAction(): Action
    {
        return Action::make('open')
            ->label('Vezi și răspunde')
            ->url(SugestiiEchipa::getUrl(panel: 'admin'));
    }
}
