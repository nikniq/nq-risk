<?php

namespace App\Providers;

use App\Support\GuestPlayer;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Email, OAuth and post-registration sign-ins all fire Login: keep the guest's campaigns.
        Event::listen(function (Login $event) {
            if (app()->bound('session') && request()->hasSession()) {
                GuestPlayer::claim(request()->session(), $event->user->getAuthIdentifier());
            }
        });
    }
}
