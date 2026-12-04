<?php

namespace App\Filament\Pages;

use App\Services\CongregationReportBuilder;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class RaportCongregatii extends Page
{
    protected string $view = 'filament.pages.raport-congregatii';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?string $navigationLabel = 'Raport congregații';

    protected static ?string $title = 'Raport pe congregații';

    protected static string|\UnitEnum|null $navigationGroup = 'Rapoarte';

    protected static ?int $navigationSort = 11;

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
        return app(CongregationReportBuilder::class)->build();
    }
}
