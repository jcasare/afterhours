<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfile;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Route;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile(EditProfile::class, isSimple: false)
            // Opt-in, suggested by a banner. STAFF_MFA_REQUIRED=true enforces it. Off entirely in local development.
            ->multiFactorAuthentication(
                app()->isLocal() ? [] : [AppAuthentication::make()->recoverable()],
                isRequired: ! app()->isLocal() && (bool) config('auth.staff_mfa_required'),
            )
            ->renderHook(PanelsRenderHook::CONTENT_START, fn () => view('filament.two-factor-suggestion', [
                'show' => ! app()->isLocal()
                    && auth()->user()?->getAppAuthenticationSecret() === null
                    && ! session('two_factor_suggestion_dismissed'),
                'setupUrl' => EditProfile::getUrl(),
                'laterUrl' => route('filament.admin.two-factor-later'),
            ]))
            ->authenticatedRoutes(function () {
                Route::get('two-factor/later', function () {
                    session(['two_factor_suggestion_dismissed' => true]);

                    return back();
                })->name('two-factor-later');
            })
            ->colors(config('design_tokens.colors'))
            ->font(config('design_tokens.font'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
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
