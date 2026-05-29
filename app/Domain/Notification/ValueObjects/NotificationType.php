<?php

namespace App\Domain\Notification\ValueObjects;

use App\Domain\Notification\Exceptions\InvalidNotificationTypeException;

class NotificationType
{
    public const EMAIL = 'email';
    public const SMS = 'sms';
    public const PUSH = 'push';

    protected string $value;

    /**
     * NotificationType constructor.
     *
     * @throws InvalidNotificationTypeException
     */
    public function __construct(string $value)
    {
        $value = strtolower(trim($value));

        if (!in_array($value, [self::EMAIL, self::SMS, self::PUSH], true)) {
            throw new InvalidNotificationTypeException("Unsupported notification type: {$value}");
        }

        $this->value = $value;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(NotificationType $other): bool
    {
        return $this->value === $other->getValue();
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
