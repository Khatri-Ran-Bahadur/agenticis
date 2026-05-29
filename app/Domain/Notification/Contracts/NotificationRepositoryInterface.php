<?php

namespace App\Domain\Notification\Contracts;

use App\Models\Notification;
use App\Domain\Notification\DTOs\CreateNotificationDTO;
use Illuminate\Support\Collection;

interface NotificationRepositoryInterface
{
    /**
     * Create a new notification.
     */
    public function create(CreateNotificationDTO $dto): Notification;

    /**
     * Find a notification by ID.
     */
    public function find(int $id): ?Notification;

    /**
     * Update the status and attempts of a notification.
     */
    public function updateStatus(int $id, string $status, int $attempts = 0): bool;

    /**
     * Get recent notifications.
     */
    public function getRecent(int $limit = 50): Collection;

    /**
     * Get summary statistics of notifications.
     */
    public function getSummaryStats(): array;

    /**
     * Get all failed notifications.
     */
    public function getFailed(): Collection;

    /**
     * Bulk delete notifications by IDs.
     */
    public function bulkDelete(array $ids): int;
}
