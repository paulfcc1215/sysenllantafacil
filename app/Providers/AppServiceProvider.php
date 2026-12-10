<?php

    namespace App\Providers;

    use Dedoc\Scramble\Scramble;
    use Dedoc\Scramble\Support\Generator\OpenApi;
    use Dedoc\Scramble\Support\Generator\SecurityScheme;
    use Illuminate\Cache\RateLimiting\Limit;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Gate;
    use Illuminate\Support\Facades\RateLimiter;
    use Illuminate\Support\Facades\URL;
    use Illuminate\Support\ServiceProvider;
    use Laravel\Passport\Passport;

    class AppServiceProvider extends ServiceProvider
    {
        public function register(): void
        {
            //
        }

        public function boot(): void
        {
            Passport::enablePasswordGrant();
            Passport::tokensExpireIn(now()->addMinutes(60));
            Passport::refreshTokensExpireIn(now()->addDays(30));

            if (app()->environment('production')) {
                URL::forceScheme('https');
            }

            // 120 peticiones por minuto por usuario (o por IP si no hay sesión)
            RateLimiter::for('api-user', fn (Request $request) => Limit::perMinute(120)
                ->by($request->user()?->id ?: $request->ip()));

            // Documentación de la API
            Gate::define('viewApiDocs', fn ($user = null) => (bool) config('app.api_docs'));

            Scramble::afterOpenApiGenerated(function (OpenApi $openApi) {
                $openApi->secure(SecurityScheme::http('bearer'));
            });
        }
    }