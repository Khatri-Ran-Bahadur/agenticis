<?php

namespace App\Domain\Notification\Repositories;

use App\Domain\Notification\Contracts\NotificationRepositoryInterface;
use App\Domain\Notification\DTOs\CreateNotificationDTO;
use App\Models\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NotificationRepository implements NotificationRepositoryInterface
{
    /**
     * Create a new notification.
     */
    public function create(CreateNotificationDTO $dto): Notification
    {
        return Notification::create($dto->toArray());
    }

    /**
     * Find a notification by ID.
     */
    public function find(int $id): ?Notification
    {
        return Notification::find($id);
    }

    /**
     * Update the status and attempts of a notification.
     */
    public function updateStatus(int $id, string $status, int $attempts = 0): bool
    {
        $notification = Notification::find($id);

        if (!$notification) {
            return false;
        }

        $notification->status = $status;
        
        if ($attempts > 0) {
            $notification->attempts = $attempts;
        }

        $saved = $notification->save();

        if ($saved) {
            event(new \App\Domain\Notification\Events\NotificationStatusChanged($notification, $status));
        }

        return $saved;
    }

    /**
     * Get recent notifications.
     */
    public function getRecent(int $limit = 50): Collection
    {
        return Notification::latest()->limit($limit)->get();
    }

    /**
     * Get summary statistics of notifications.
     */
    public function getSummaryStats(): array
    {
        $stats = Notification::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        return [
            'total' => (int) array_sum($stats),
            'pending' => (int) ($stats['pending'] ?? 0),
            'processing' => (int) ($stats['processing'] ?? 0),
            'sent' => (int) ($stats['sent'] ?? 0),
            'failed' => (int) ($stats['failed'] ?? 0),
        ];
    }

    /**
     * Get all failed notifications.
     */
    public function getFailed(): Collection
    {
        return Notification::where('status', 'failed')->get();
    }

    /**
     * Bulk delete notifications by IDs.
     */
    public function bulkDelete(array $ids): int
    {
        if (empty($ids)) {
            return 0;
        }
        
        return Notification::whereIn('id', $ids)->delete();
    }
}
