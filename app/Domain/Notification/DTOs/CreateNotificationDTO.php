<?php

namespace App\Domain\Notification\DTOs;

use App\Domain\Notification\ValueObjects\NotificationType;

class CreateNotificationDTO
{
    public function __construct(
        public readonly int $userId,
        public readonly NotificationType $type,
        public readonly string $message
    ) {}

    /**
     * Create DTO from an associative array.
     *
     * @throws \App\Domain\Notification\Exceptions\InvalidNotificationTypeException
     */
    public static function fromArray(array $data): self
    {
        return new self(
            userId: (int) $data['user_id'],
            type: new NotificationType($data['type']),
            message: $data['message']
        );
    }

    /**
     * Convert DTO back to array form.
     */
    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'type' => $this->type->getValue(),
            'message' => $this->message,
        ];
    }
}
