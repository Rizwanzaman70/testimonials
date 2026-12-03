<?php

namespace App\Providers;

use App\Models\Space;
use App\Models\Subscription;
use App\Policies\SpacePolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The application's signed, idempotent webhook is the only subscription writer.
        Cashier::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureCashierModels();
        $this->configurePolicies();
    }

    /**
     * Authorise the owner-facing space operations against the owning account.
     */
    protected function configurePolicies(): void
    {
        Gate::policy(Space::class, SpacePolicy::class);
    }

    /**
     * Use the application's own Subscription model so that the plan reference
     * and the billing period columns added by this application are reachable
     * from Cashier's relationships.
     */
    protected function configureCashierModels(): void
    {
        Cashier::useSubscriptionModel(Subscription::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
