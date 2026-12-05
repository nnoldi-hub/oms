<?php

namespace App\Filament\Pages;

use App\Models\MenuSuggestion;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Sugestiile membrilor echipei, pentru administrator. Acceptarea marcheaza
 * doar sugestia ca primita: orice modificare a meniului o faci tu in calendar.
 */
class SugestiiEchipa extends Page
{
    protected string $view = 'filament.pages.sugestii-echipa';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Sugestii echipă';

    protected static ?string $title = 'Sugestii de la echipă';

    protected static string|\UnitEnum|null $navigationGroup = 'Planificare';

    protected static ?int $navigationSort = 4;

    public ?int $resolvingId = null;

    public string $resolutionNote = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canAccess()) {
            return null;
        }

        $count = MenuSuggestion::query()->where('status', MenuSuggestion::STATUS_PENDING)->count();

        return $count > 0 ? (string) $count : null;
    }

    /** @return Collection<int, MenuSuggestion> */
    public function getSuggestionsProperty(): Collection
    {
        return MenuSuggestion::query()
            ->with(['dailyMeal.menu', 'dailyMeal.cookingCongregation', 'user', 'resolver'])
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();
    }

    public function accept(int $id): void
    {
        $this->resolve($id, MenuSuggestion::STATUS_ACCEPTED, 'Sugestia a fost marcată ca acceptată.');
    }

    public function reject(int $id): void
    {
        $this->resolve($id, MenuSuggestion::STATUS_REJECTED, 'Sugestia a fost respinsă.');
    }

    private function resolve(int $id, string $status, string $message): void
    {
        abort_unless(static::canAccess(), 403);

        $suggestion = MenuSuggestion::query()->findOrFail($id);
        $suggestion->update([
            'status' => $status,
            'resolved_by' => auth()->id(),
            'resolved_at' => now(),
            'resolution_note' => filled($this->resolutionNote) ? trim($this->resolutionNote) : null,
        ]);

        $this->resolvingId = null;
        $this->resolutionNote = '';

        Notification::make()->title($message)->success()->send();
    }
}
