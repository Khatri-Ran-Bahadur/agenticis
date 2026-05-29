<?php

namespace App\Domain\Notification\Services;

use App\Domain\Notification\Contracts\NotificationChannelInterface;
use App\Domain\Notification\Services\Channels\EmailChannel;
use App\Domain\Notification\Services\Channels\PushChannel;
use App\Domain\Notification\Services\Channels\SmsChannel;
use App\Domain\Notification\ValueObjects\NotificationType;
use InvalidArgumentException;

class NotificationChannelFactory
{
    /**
     * Resolve the appropriate notification channel strategy.
     */
    public function make(NotificationType $type): NotificationChannelInterface
    {
        return match ($type->getValue()) {
            NotificationType::EMAIL => new EmailChannel(),
            NotificationType::SMS => new SmsChannel(),
            NotificationType::PUSH => new PushChannel(),
            default => throw new InvalidArgumentException("Unknown notification type: {$type->getValue()}"),
        };
    }
}
