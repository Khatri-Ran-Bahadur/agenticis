<?php

namespace App\Providers;

use App\Domain\Notification\Contracts\NotificationRepositoryInterface;
use App\Domain\Notification\Events\NotificationCreated;
use App\Domain\Notification\Events\NotificationStatusChanged;
use App\Domain\Notification\Listeners\SendNotificationToQueue;
use App\Domain\Notification\Listeners\DispatchWebhookListener;
use App\Domain\Notification\Repositories\NotificationRepository;
use App\Domain\Notification\Services\NotificationChannelFactory;
use App\Models\Notification;
use App\Observers\TenantObserver;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class NotificationServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind the Notification Repository
        $this->app->singleton(
            NotificationRepositoryInterface::class,
            NotificationRepository::class
        );

        // Bind the Channel Factory
        $this->app->singleton(
            NotificationChannelFactory::class,
            NotificationChannelFactory::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // register Events and Listeners
        Event::listen(
            NotificationCreated::class,
            SendNotificationToQueue::class
        );

        Event::listen(
            NotificationStatusChanged::class,
            DispatchWebhookListener::class
        );

        //  Automate multi-tenant ID assignments using the TenantObserver
        Notification::observe(TenantObserver::class);
    }
}
