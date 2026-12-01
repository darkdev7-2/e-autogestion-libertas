<?php

namespace App\Providers;

use App\View\Composers\AdminLayoutComposer;
use App\View\Composers\ClientLayoutComposer;
use Illuminate\Cache\RateLimiter as CacheRateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

use App\Models\Document;
use App\Models\User;
use App\Models\Vehicle;
use App\Observers\GlobalObserver;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use App\Models\ActivityLog;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\App\Interfaces\SmsServiceInterface::class, \App\Services\Notification\TwilioSmsService::class);
        $this->app->bind(\App\Interfaces\WhatsAppServiceInterface::class, \App\Services\Notification\WhatsAppService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \App\Models\Document::observe(\App\Observers\DocumentObserver::class);

        Paginator::useBootstrapFive();

        // Register Observers
        User::observe(GlobalObserver::class);
        Vehicle::observe(GlobalObserver::class);
        Document::observe(GlobalObserver::class);

        // Listen for Login
        Event::listen(Login::class, function ($event) {
            ActivityLog::create([
                'user_id' => $event->user->id,
                'action' => 'login',
                'description' => 'User logged in',
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        // Listen for Logout
        Event::listen(Logout::class, function ($event) {
            if ($event->user) {
                ActivityLog::create([
                    'user_id' => $event->user->id,
                    'action' => 'logout',
                    'description' => 'User logged out',
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);
            }
        });

        // Enforce Password Defaults (Sec 16.4)
        \Illuminate\Validation\Rules\Password::defaults(function () {
            $rule = \Illuminate\Validation\Rules\Password::min(8)
                ->mixedCase()
                ->numbers();

            return $this->app->isProduction()
                ? $rule->uncompromised()
                : $rule;
        });

        // Rate Limiting (Sec 16.9)
        $this->app->afterResolving(CacheRateLimiter::class, function (CacheRateLimiter $rateLimiter): void {
            $rateLimiter->for('login', function (\Illuminate\Http\Request $request) {
                return \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by($request->email . $request->ip());
            });

            $rateLimiter->for('api', function (\Illuminate\Http\Request $request) {
                return \Illuminate\Cache\RateLimiting\Limit::perMinute(60)->by(optional($request->user())->id ?: $request->ip());
            });
        });

        // Additional Observers (Sec 16.11)
        \App\Models\Payment::observe(GlobalObserver::class);

        // Share Notifications with Layouts
        View::composer(['layouts.admin', 'layouts.client'], function ($view) {
            $latestNotifications = [];
            if (auth()->check()) {
                $query = \App\Models\NotificationLog::query();
                if (!auth()->user()->isBackofficeUser()) {
                    $query->where('client_id', auth()->id());
                }
                $latestNotifications = $query->orderBy('created_at', 'desc')
                    ->take(5)
                    ->get();
            }
            $view->with('latestNotifications', $latestNotifications);
        });

        View::composer('layouts.admin', AdminLayoutComposer::class);
        View::composer('layouts.client', ClientLayoutComposer::class);
    }
}
