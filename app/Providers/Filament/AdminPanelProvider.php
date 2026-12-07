<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\DonationStatsOverview;
use App\Filament\Widgets\OmsStatsOverview;
use App\Filament\Widgets\RecentMealChanges;
use App\Filament\Widgets\SupplyStatsOverview;
use App\Filament\Widgets\TomorrowMealOverview;
use App\Filament\Widgets\TomorrowMessageWidget;
use App\Filament\Widgets\SugestiiInAsteptare;
use App\Filament\Widgets\WeeklyScheduleSummary;
use App\Models\Menu;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('OMS')
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString(implode('', [
                    '<link rel="manifest" href="'.asset('manifest.json').'">',
                    '<meta name="theme-color" content="#047857">',
                    '<link rel="apple-touch-icon" href="'.asset('icons/icon-192.png').'">',
                ])),
            )
            ->login()
            ->darkMode()
            ->themeSwitcher()
            ->databaseNotifications()
            ->colors([
                'primary' => Color::Emerald,
                'gray' => Color::Zinc,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->navigationItems([
                NavigationItem::make('Feluri principale')
                    ->group('Bucatarie')
                    ->icon('heroicon-o-squares-2x2')
                    ->url('/admin/menus?type=main')
                    ->visible(fn (): bool => auth()->user()?->can('viewAny', Menu::class) ?? false),
                NavigationItem::make('Ciorbe')
                    ->group('Bucatarie')
                    ->icon('heroicon-o-fire')
                    ->url('/admin/menus?type=soup')
                    ->visible(fn (): bool => auth()->user()?->can('viewAny', Menu::class) ?? false),
                NavigationItem::make('Deserturi / gustari')
                    ->group('Bucatarie')
                    ->icon('heroicon-o-cake')
                    ->url('/admin/menus?type=dessert')
                    ->visible(fn (): bool => auth()->user()?->can('viewAny', Menu::class) ?? false),
            ])
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                SugestiiInAsteptare::class,
                WeeklyScheduleSummary::class,
                TomorrowMealOverview::class,
                TomorrowMessageWidget::class,
                OmsStatsOverview::class,
                SupplyStatsOverview::class,
                DonationStatsOverview::class,
                RecentMealChanges::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
