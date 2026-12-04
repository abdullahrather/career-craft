<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Admin\Access;
use App\Admin\Presence;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Vite;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The admin panel at /admin, for accounts made admin with `php artisan careercraft:admin`.
 * It has no sign-in of its own: people sign in to CareerCraft, with two-factor login if
 * they set it up, and the panel checks they are an admin (User::canAccessPanel()).
 */
final class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('CareerCraft')
            ->colors([
                'primary' => Color::Teal,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->navigationItems([
                NavigationItem::make(fn (): string => __('AI settings'))
                    ->url(fn (): string => route('admin.ai'))
                    ->visible(fn (): bool => auth()->user()?->can(Access::SETTINGS) ?? false)
                    ->icon(Heroicon::OutlinedSparkles)
                    ->sort(90),
                NavigationItem::make(fn (): string => __('How the app is running'))
                    ->url(fn (): string => route('pulse'))
                    ->visible(fn (): bool => auth()->user()?->can(Access::OPERATIONS) ?? false)
                    ->icon(Heroicon::OutlinedSignal)
                    ->sort(95),
                NavigationItem::make(fn (): string => __('Back to CareerCraft'))
                    ->url(fn (): string => route('dashboard'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->sort(100),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // The panel joins "Online now" too, which its widget then reads.
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => Presence::joins() ? (string) app(Vite::class)('resources/js/online.js') : '')
            ->authMiddleware([
                Authenticate::class,
                EnsureEmailIsVerified::class,
            ]);
    }
}
