<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use App\Models\Setting;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);

        // Composer and Artisan commands boot the app before migrations may have
        // created this table. Keep the configured app name as the fallback.
        $settings = [];
        if (!$this->app->runningInConsole() && Schema::hasTable('settings')) {
            $settings = Setting::query()->get(['key', 'value'])
                ->pluck('value', 'key')
                ->toArray();
        }

        config(['settings' => $settings]);
        if (!empty($settings['app_name'])) {
            config(['app.name' => $settings['app_name']]);
        }
    }
}
