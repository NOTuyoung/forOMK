<?php

namespace App\Providers;

use App\Services\JwtService;
use Illuminate\Support\ServiceProvider;

class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(JwtService::class, function () {
            $secret = (string) config('jwt.secret');

            if ($secret === '') {
                throw new \RuntimeException('JWT_SECRET is empty. Set it in .env');
            }

            return new JwtService(
                secret: $secret,
                issuer: (string) config('jwt.issuer', 'auth-service'),
            );
        });
    }
}
