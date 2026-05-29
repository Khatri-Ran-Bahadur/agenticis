<?php

namespace App\Domain\Notification\Services;

use App\Domain\Notification\Contracts\NotificationRepositoryInterface;
use App\Domain\Notification\DTOs\CreateNotificationDTO;
use App\Domain\Notification\Events\NotificationCreated;
use App\Domain\Notification\Exceptions\RateLimitExceededException;
use App\Domain\Notification\Jobs\ProcessNotificationJob;
use App\Models\Notification;
use App\Support\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class NotificationService
{
    public function __construct(
        protected readonly NotificationRepositoryInterface $repository
    ) {}

    /**
     * Create and dispatch a new notification.
     *
     * @throws RateLimitExceededException
     */
    public function createNotification(CreateNotificationDTO $dto): Notification
    {
        $tenantId = TenantContext::getTenantId();
        $userId = $dto->userId;

        // 1. Check Tenant-specific User Rate Limiting (Max 10 per user per hour per tenant)
        $rateLimitKey = "tenant:{$tenantId}:user:{$userId}:notifications";
        
        if (RateLimiter::tooManyAttempts($rateLimitKey, 10)) {
            Log::warning("Rate limit exceeded for notification dispatch", [
                'tenant_id' => $tenantId,
                'user_id' => $userId,
            ]);
            throw new RateLimitExceededException("Rate limit exceeded. Maximum of 10 notifications per user per hour.");
        }

        // Increment rate limit attempts (1 hour = 3600 seconds)
        RateLimiter::hit($rateLimitKey, 3600);

        // 2. Persist notification to DB using the Repository
        // Note: The global TenantObserver automatically assigns tenant_id upon creation
        $notification = $this->repository->create($dto);

        // 3. Clear tenant caches
        $this->clearTenantCache($tenantId);

        // 4. Dispatch the NotificationCreated event to trigger queue pipeline
        event(new NotificationCreated($notification));

        return $notification;
    }

    /**
     * Get cached recent notifications.
     */
    public function getRecentNotifications(int $limit = 50): Collection
    {
        $tenantId = TenantContext::getTenantId();
        $cacheKey = "tenant:{$tenantId}:notifications:recent";

        return Cache::remember($cacheKey, 3600, function () use ($limit) {
            return $this->repository->getRecent($limit);
        });
    }

    /**
     * Get cached summary statistics.
     */
    public function getSummaryStats(): array
    {
        $tenantId = TenantContext::getTenantId();
        $cacheKey = "tenant:{$tenantId}:notifications:summary";

        return Cache::remember($cacheKey, 3600, function () {
            return $this->repository->getSummaryStats();
        });
    }

    /**
     * Bulk resend notifications.
     */
    public function bulkResend(array $ids): array
    {
        $tenantId = TenantContext::getTenantId();
        $resentCount = 0;
        $failedCount = 0;

        foreach ($ids as $id) {
            // Find notification to verify ownership/existence inside current tenant
            $notification = $this->repository->find($id);

            if ($notification) {
                // Reset status to pending
                $this->repository->updateStatus($notification->id, 'pending', 0);
                
                // Re-queue job
                ProcessNotificationJob::dispatch($tenantId, $notification->id);
                $resentCount++;
            } else {
                $failedCount++;
            }
        }

        if ($resentCount > 0) {
            $this->clearTenantCache($tenantId);
        }

        return [
            'success' => true,
            'resent' => $resentCount,
            'ignored' => $failedCount,
        ];
    }

    /**
     * Bulk delete notifications.
     */
    public function bulkDelete(array $ids): array
    {
        $tenantId = TenantContext::getTenantId();
        
        $deleted = $this->repository->bulkDelete($ids);

        if ($deleted > 0) {
            $this->clearTenantCache($tenantId);
        }

        return [
            'success' => true,
            'deleted' => $deleted,
        ];
    }

    /**
     * Helper method to clear the tenant cache.
     */
    protected function clearTenantCache(string $tenantId): void
    {
        Cache::forget("tenant:{$tenantId}:notifications:recent");
        Cache::forget("tenant:{$tenantId}:notifications:summary");
        
        Log::debug("Cleared cache for tenant", ['tenant_id' => $tenantId]);
    }
}
