<?php

namespace App\Providers;

use App\Services\Ai\CardGenerator;
use App\Services\Ai\GeminiCardGenerator;
use App\Services\Ai\GenerationLimiter;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter as CacheRateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
            $app->make(CacheRateLimiter::class),
            max(0, (int) config('services.gemini.daily_limit', 0)),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureSecurity();
    }

    /**
     * Rate limits, HTTPS and the CSP nonce helper. See also App\Http\Middleware\SecurityHeaders.
     */
    protected function configureSecurity(): void
    {
        // Every web request (pages and Livewire actions) counts toward this, per signed-in user,
        // or per IP address for guests. Far above what a person clicks; it stops scripts and floods.
        RateLimiter::for('web', function (Request $request) {
            $user = $request->user();

            return $user
                ? Limit::perMinute((int) config('app.rate_limits.user'))->by('user:'.$user->getAuthIdentifier())
                : Limit::perMinute((int) config('app.rate_limits.guest'))->by('ip:'.$request->ip());
        });

        // See config app.trusted_proxies.
        $proxies = trim((string) config('app.trusted_proxies'));

        if ($proxies !== '') {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Production links and redirects always use https.
        if (app()->isProduction()) {
            URL::forceHttps();
        }

        // @nonce prints nonce="..." on an inline <script>, so the Content-Security-Policy allows it.
        Blade::directive('nonce', fn () => '<?php echo \App\Http\Middleware\SecurityHeaders::nonceAttribute(); ?>');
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
