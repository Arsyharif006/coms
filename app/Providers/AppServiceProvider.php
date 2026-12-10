<?php

namespace App\Providers;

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
        // TEMPORARY profiling — remove after measurement
        $start = microtime(true);
        \Illuminate\Support\Facades\DB::listen(function ($query) use ($start) {
            \Log::info('SQL '.round($query->time).'ms @'.round((microtime(true) - $start) * 1000).'ms | '.preg_replace('/\s+/', ' ', substr($query->sql, 0, 90)));
        });
        app()->terminating(function () use ($start) {
            \Log::info('REQUEST TOTAL '.round((microtime(true) - $start) * 1000).'ms');
        });
    }
}
