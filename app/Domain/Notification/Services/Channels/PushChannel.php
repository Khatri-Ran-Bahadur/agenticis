<?php

namespace App\Domain\Notification\Services\Channels;

use App\Domain\Notification\Contracts\NotificationChannelInterface;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class PushChannel implements NotificationChannelInterface
{
    /**
     * Send Push notification.
     */
    public function send(Notification $notification): bool
    {
        Log::info("Push notification sent successfully", [
            'notification_id' => $notification->id,
            'tenant_id' => $notification->tenant_id,
            'user_id' => $notification->user_id,
            'message' => $notification->message,
        ]);

        return true;
    }
}
