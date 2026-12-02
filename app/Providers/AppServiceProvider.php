<?php

namespace App\Providers;

use App\Support\Activity;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        // Audit trail for authentication
        Event::listen(function (Login $event) {
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            Activity::log('login', 'Connexion réussie', user: $event->user);
        });

        Event::listen(function (Logout $event) {
            if ($event->user) {
                Activity::log('logout', 'Déconnexion', user: $event->user);
            }
        });

        Event::listen(function (Failed $event) {
            Activity::log('login_failed', 'Tentative de connexion échouée : '.($event->credentials['email'] ?? '?'), user: $event->user);
        });
    }
}
