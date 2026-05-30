<?php

namespace App\Domain\Notification\Listeners;

use App\Domain\Notification\Events\NotificationStatusChanged;
use App\Domain\Notification\Jobs\SendWebhookJob;
use Illuminate\Support\Facades\Log;

class DispatchWebhookListener
{
    /**
     * Handle the event.
     */
    public function handle(NotificationStatusChanged $event): void
    {
        $notification = $event->notification;
        $status = $event->status;

        Log::info("Status changed for notification, queuing webhook dispatch", [
            'notification_id' => $notification->id,
            'tenant_id' => $notification->tenant_id,
            'status' => $status,
        ]);

        $payload = [
            'event' => 'notification.status_changed',
            'data' => [
                'id' => $notification->id,
                'user_id' => $notification->user_id,
                'type' => $notification->type,
                'status' => $status,
                'attempts' => $notification->attempts,
            ],
            'timestamp' => now()->toIso8601String(),
        ];

        SendWebhookJob::dispatch(
            $notification->tenant_id,
            $payload
        );
    }
}
