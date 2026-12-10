<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        View::composer('layout.header', function ($view) {
            if (!auth()->check()) {
                $view->with('headerAlerts', collect())
                    ->with('headerAlertCount', 0)
                    ->with('headerOrganizations', collect())
                    ->with('activeOrganizationId', null);
                return;
            }

            $user = auth()->user();
            if ($user->isSuperAdmin()) {
                $view->with('headerOrganizations', \App\Models\Organization::where('is_active', true)->orderBy('name')->get())
                    ->with('activeOrganizationId', \App\Support\OrganizationContext::activeId());
            } else {
                $view->with('headerOrganizations', collect())
                    ->with('activeOrganizationId', $user->organization_id);
            }

            try {
                cache()->remember('workshop-alert-sync:' . $user->id, 120, function () use ($user) {
                    app(\App\Services\AlertService::class)->syncFor($user);
                    return 1;
                });
                $view->with('headerAlertCount', \App\Models\WorkshopAlert::where('user_id', $user->id)->whereNull('read_at')->count());
                $view->with('headerAlerts', \App\Models\WorkshopAlert::where('user_id', $user->id)->whereNull('read_at')->latest('id')->limit(6)->get());
            } catch (\Throwable $e) {
                report($e);
                $view->with('headerAlerts', collect())->with('headerAlertCount', 0);
            }
        });
    }
}
