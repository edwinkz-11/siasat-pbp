<?php

namespace App\Providers;

use App\Database\KoneksiSqlite;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Connection::resolverFor('sqlite', fn (...$argumen): KoneksiSqlite => new KoneksiSqlite(...$argumen));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        Model::preventLazyLoading(! app()->isProduction());

        RateLimiter::for('login', function (Request $request): Limit {
            // Arrays reach the limiter before validation does, so only strings are used as the key.
            $username = $request->input('username');
            $identifier = Str::lower(trim(is_string($username) ? $username : 'guest'));

            return Limit::perMinute(10)->by($identifier.'|'.$request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request): Limit {
            $input = $request->input('email');
            $email = Str::lower(trim(is_string($input) ? $input : 'guest'));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
    }
}
