<?php

namespace App\Filament\Pages;

use App\Services\FundUsageReportBuilder;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class RaportFonduri extends Page
{
    protected string $view = 'filament.pages.raport-fonduri';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Raport fonduri';

    protected static ?string $title = 'Cum au fost folosiți banii';

    protected static string|\UnitEnum|null $navigationGroup = 'Rapoarte';

    protected static ?int $navigationSort = 10;

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    /** @return array<string, mixed> */
    public function getReportProperty(): array
    {
        return app(FundUsageReportBuilder::class)->build();
    }
}
