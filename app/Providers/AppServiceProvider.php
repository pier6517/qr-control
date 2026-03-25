<?php

namespace App\Providers;

use App\Services\QrService;
use App\Services\AttendanceService;
use App\Services\ReportService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(QrService::class);
        $this->app->singleton(AttendanceService::class);
        $this->app->singleton(ReportService::class);
    }
/**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}

    

