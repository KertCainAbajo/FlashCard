<?php

namespace App\Providers;

use App\Services\Ai\CardGenerator;
use App\Services\Ai\GeminiCardGenerator;
use App\Services\Ai\GenerationLimiter;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // AI flashcard generator: swap the implementation here to use another provider.
        $this->app->bind(CardGenerator::class, fn (Application $app) => new GeminiCardGenerator(
            $app->make(HttpFactory::class),
            (array) config('services.gemini'),
        ));

        $this->app->bind(GenerationLimiter::class, fn (Application $app) => new GenerationLimiter(
            $app->make(RateLimiter::class),
            max(1, (int) config('services.gemini.daily_limit', 10)),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Outside production, throw on lazy loading (N+1 queries), on reading
        // attributes that were not selected, and on silently dropped mass-assignment.
        Model::shouldBeStrict(! app()->isProduction());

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
