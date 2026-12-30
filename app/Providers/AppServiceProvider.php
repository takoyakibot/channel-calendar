<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\TwitchService::class, function () {
            return new \App\Services\TwitchService(config('services.twitch.client_id'), config('services.twitch.client_secret'));
        });
        $this->app->singleton(\App\Services\YouTubeService::class, function ($app) {
            $client = new \Google\Client();
            $client->setDeveloperKey($app->make(\App\Support\YouTubeApiKey::class)->resolve() ?? '');
            $youtube = new \Google\Service\YouTube($client);
            return new \App\Services\YouTubeService($youtube);
        });
        // Not a singleton: the key can be replaced from the admin page.
        $this->app->bind(\App\Services\GoogleCalendarService::class, function ($app) {
            $key = $app->make(\App\Support\GoogleCalendarKey::class)->resolve();
            if ($key === null) {
                return new \App\Services\GoogleCalendarService(null);
            }
            $client = new \Google\Client();
            $client->setAuthConfig($key);
            $client->setScopes([\Google\Service\Calendar::CALENDAR]);
            $client->setHttpClient(new \GuzzleHttp\Client(['timeout' => 20, 'http_errors' => false]));

            return new \App\Services\GoogleCalendarService(new \Google\Service\Calendar($client));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
