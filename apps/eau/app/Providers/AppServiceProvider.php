<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Product;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        Blade::directive('money', function (string $expression) {
            return "<?php echo e(\\App\\Support\\Money::format($expression)); ?>";
        });

        try {
            if (DB::getDriverName() === 'sqlite') {
                DB::statement('PRAGMA busy_timeout = 5000');
            }

            if (Schema::hasTable('settings')) {
                $timezone = Setting::get('timezone');
                if (is_string($timezone) && in_array($timezone, timezone_identifiers_list(), true)) {
                    config(['app.timezone' => $timezone]);
                    date_default_timezone_set($timezone);
                }
            }
        } catch (\Throwable) {
            // La base n'est pas encore disponible pendant certaines commandes.
        }

        View::composer('layouts.app', function ($view): void {
            $lowStock = 0;
            $company = config('app.name');

            try {
                if (Schema::hasTable('products')) {
                    $lowStock = Product::query()
                        ->where('is_active', true)
                        ->whereColumn('stock_quantity', '<=', 'min_stock')
                        ->count();
                }
                if (Schema::hasTable('settings')) {
                    $company = Setting::get('company_name', $company) ?: $company;
                }
            } catch (\Throwable) {
                $lowStock = 0;
            }

            $view->with([
                'lowStockCount' => $lowStock,
                'companyName' => $company,
            ]);
        });
    }
}
