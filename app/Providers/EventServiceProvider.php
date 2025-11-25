<?php

namespace App\Providers;

use App\Events\PartnerStatusChanged;
use App\Events\SubscriptionCreated;
use App\Events\UserRegistered;
use App\Events\ValidationCreated;
use App\Listeners\CreateNotificationListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        UserRegistered::class => [
            CreateNotificationListener::class . '@handleUserRegistered',
        ],
        SubscriptionCreated::class => [
            CreateNotificationListener::class . '@handleSubscriptionCreated',
        ],
        ValidationCreated::class => [
            CreateNotificationListener::class . '@handleValidationCreated',
        ],
        PartnerStatusChanged::class => [
            CreateNotificationListener::class . '@handlePartnerStatusChanged',
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}

