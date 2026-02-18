<?php

declare(strict_types=1);

namespace TouchEstate\Sdk;

use Illuminate\Support\ServiceProvider;

/**
 * Laravel service provider for TouchEstate SDK
 *
 * Integrates TouchEstate SDK with Laravel's service container.
 *
 * Installation:
 *   1. Add to config/app.php providers array:
 *      TouchEstate\Sdk\TouchEstateServiceProvider::class
 *
 *   2. Publish config:
 *      php artisan vendor:publish --tag=touchestate-config
 *
 *   3. Set environment variables in .env:
 *      TOUCHESTATE_PUBLIC_KEY=pk_live_...
 *      TOUCHESTATE_SECRET_KEY=sk_live_...
 *
 * Usage:
 *   // Via dependency injection
 *   public function index(TouchEstateClient $client) {
 *       $properties = $client->properties()->list();
 *   }
 *
 *   // Via facade
 *   $properties = TouchEstate::properties()->list();
 *
 *   // Via app helper
 *   $client = app('touchestate');
 */
class TouchEstateServiceProvider extends ServiceProvider
{
    /**
     * Register services in the container
     *
     * @return void
     */
    public function register(): void
    {
        // Merge package config with app config
        $this->mergeConfigFrom(
            __DIR__ . '/../config/touchestate.php',
            'touchestate'
        );

        // Register TouchEstateClient as singleton (one instance per application)
        $this->app->singleton(TouchEstateClient::class, function ($app) {
            $config = $app['config']['touchestate'];

            return new TouchEstateClient([
                'public_key'      => $config['public_key'],
                'secret_key'      => $config['secret_key'],
                'base_url'        => $config['base_url'],
                'timeout'         => $config['timeout'] ?? 30,
                'connect_timeout' => $config['connect_timeout'] ?? 10,
                'logger'          => $app['log'],
                // Pass custom Guzzle client with SSL verification setting
                // Set TOUCHESTATE_VERIFY_SSL=false in .env on Windows local dev
                'http_client'     => new \TouchEstate\Sdk\HttpClient\GuzzleClient([
                    'verify'          => $config['verify_ssl'] ?? true,
                    'timeout'         => $config['timeout'] ?? 30,
                    'connect_timeout' => $config['connect_timeout'] ?? 10,
                ]),
            ]);
        });

        // Register alias for easier access: app('touchestate')
        $this->app->alias(TouchEstateClient::class, 'touchestate');
    }

    /**
     * Bootstrap services
     *
     * @return void
     */
    public function boot(): void
    {
        // Publish config file for customization
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/touchestate.php' => config_path('touchestate.php'),
            ], 'touchestate-config');
        }
    }

    /**
     * Get the services provided by the provider
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [
            TouchEstateClient::class,
            'touchestate',
        ];
    }
}
