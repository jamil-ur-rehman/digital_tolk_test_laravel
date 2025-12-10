<?php

namespace App\Providers;

use App\Contracts\TranslationExportServiceInterface;
use App\Contracts\TranslationServiceInterface;
use App\Services\TranslationExportService;
use App\Services\TranslationService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TranslationServiceInterface::class, TranslationService::class);
        $this->app->bind(TranslationExportServiceInterface::class, TranslationExportService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
