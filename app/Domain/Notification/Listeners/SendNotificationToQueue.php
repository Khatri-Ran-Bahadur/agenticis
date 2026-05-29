<?php

namespace App\Domain\Notification\Listeners;

use App\Domain\Notification\Events\NotificationCreated;
use App\Domain\Notification\Jobs\ProcessNotificationJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SendNotificationToQueue
{
    /**
     * Handle the event.
     */
    public function handle(NotificationCreated $event): void
    {
        $notification = $event->notification;

        Log::info("Dispatching notification job to queue", [
            'notification_id' => $notification->id,
            'tenant_id' => $notification->tenant_id,
        ]);

        ProcessNotificationJob::dispatch(
            $notification->tenant_id,
            $notification->id
        );
    }
}
