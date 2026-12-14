<?php

namespace App\Providers;

use App\Contracts\StrategicObjectiveProvider;
use App\Models\RiskPeriod;
use App\Models\SystemNotification;
use App\Models\SystemSetting;
use App\Services\LocalExcelObjectiveProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(StrategicObjectiveProvider::class, function () {
            // Saat API Triwulan siap, tambahkan cabang 'api' => new TriwulanApiObjectiveProvider(...)
            return match (config('triwulan.driver', 'excel')) {
                default => new LocalExcelObjectiveProvider(),
            };
        });
    }

    public function boot(): void
    {
        if ($this->app->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        View::composer(['layouts.app', 'layouts.navigation', 'layouts.sidebar'], function ($view): void {
            if (! Auth::check()) {
                return;
            }

            $user = Auth::user();
            $activePeriod = Schema::hasTable('risk_periods')
                ? RiskPeriod::current()
                : null;
            $unreadCount = 0;
            $recentNotifications = collect();

            if (Schema::hasTable('system_notifications')) {
                $bellQuery = SystemNotification::activeInBell($user);
                $unreadCount = (clone $bellQuery)->count();
                $recentNotifications = (clone $bellQuery)->latest()->limit(8)->get();
            }

            $view->with([
                'navActivePeriod' => $activePeriod,
                'navUnreadCount' => $unreadCount,
                'navRecentNotifications' => $recentNotifications,
                'navMaintenanceEnabled' => SystemSetting::isMaintenanceEnabled(),
            ]);
        });
    }
}
