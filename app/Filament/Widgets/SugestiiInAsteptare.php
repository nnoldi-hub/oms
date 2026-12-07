<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\SugestiiEchipa;
use App\Models\MenuSuggestion;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

/**
 * Pe prima pagina: sugestiile echipei in asteptare, pentru administrator si pentru
 * coordonatorul congregatiei care gateste, ca sa le vada fara sa le caute.
 */
class SugestiiInAsteptare extends Widget
{
    protected string $view = 'filament.widgets.sugestii-in-asteptare';

    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        if ($user === null || ! SugestiiEchipa::canAccess()) {
            return false;
        }

        return MenuSuggestion::query()->visibleTo($user)->pending()->exists();
    }

    /** @return Collection<int, MenuSuggestion> */
    public function getSuggestionsProperty(): Collection
    {
        return MenuSuggestion::query()
            ->visibleTo(auth()->user())
            ->pending()
            ->with(['dailyMeal.menu', 'user'])
            ->orderBy('created_at')
            ->limit(5)
            ->get();
    }

    public function getTotalProperty(): int
    {
        return MenuSuggestion::query()->visibleTo(auth()->user())->pending()->count();
    }

    public function getUrlProperty(): string
    {
        return SugestiiEchipa::getUrl(panel: 'admin');
    }
}
