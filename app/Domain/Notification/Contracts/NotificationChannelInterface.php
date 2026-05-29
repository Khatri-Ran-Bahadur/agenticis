<?php

namespace App\Domain\Notification\Contracts;

use App\Models\Notification;

interface NotificationChannelInterface
{
    /**
     * Send the notification.
     *
     * @param \App\Models\Notification $notification
     * @return bool True if successful, false otherwise.
     */
    public function send(Notification $notification): bool;
}
