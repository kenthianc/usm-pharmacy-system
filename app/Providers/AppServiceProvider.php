<?php

namespace App\Providers;

use App\Models\Medicine;
use App\Models\Patient;
use App\Services\RiskPredictionService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(RiskPredictionService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::before(function ($user, $ability) {
            return $user->hasRole('admin') ? true : null;
        });

        View::composer('prescriptions.partials.modal-create', function ($view) {
            $data = $view->getData();
            if (! isset($data['patients'])) {
                $view->with('patients', Patient::with('user')->get()->sortBy('name'));
            }
            if (! isset($data['medicines'])) {
                $medicines = Medicine::with('stockBatches')->get()->map(function ($medicine) {
                    return [
                        'id' => $medicine->id,
                        'name' => $medicine->name,
                        'generic_name' => $medicine->generic_name,
                        'unit' => $medicine->unit,
                        'unit_price' => (float) $medicine->unit_price,
                        'available_stock' => $medicine->available_stock,
                    ];
                });
                $view->with('medicines', $medicines);
            }
        });
    }
}
