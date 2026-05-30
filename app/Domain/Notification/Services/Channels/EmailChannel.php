<?php

namespace App\Domain\Notification\Services\Channels;

use App\Domain\Notification\Contracts\NotificationChannelInterface;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class EmailChannel implements NotificationChannelInterface
{
    /**
     * Send email notification.
     */
    public function send(Notification $notification): bool
    {
        if (str_contains(strtoupper($notification->message), 'FAIL')) {
            throw new \Exception("Simulated SMTP/Email service connection timeout.");
        }

        Log::info("Email notification sent successfully", [
            'notification_id' => $notification->id,
            'tenant_id' => $notification->tenant_id,
            'user_id' => $notification->user_id,
            'message' => $notification->message,
        ]);

        return true;
    }
}
