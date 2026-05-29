<?php

namespace App\Domain\Notification\Jobs;

use App\Domain\Notification\Contracts\NotificationRepositoryInterface;
use App\Domain\Notification\Services\NotificationChannelFactory;
use App\Domain\Notification\ValueObjects\NotificationType;
use App\Support\TenantContext;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Job may be attempted.
     */
    public int $tries = 3;

    /**
     * wating time in second
     */
    public array $backoff = [10, 30, 60];

    /**
     * Create a new constructor
     */
    public function __construct(
        public readonly string $tenantId,
        public readonly int $notificationId
    ) {}

    /**
     * Execute the job.
     */
    public function handle(
        NotificationRepositoryInterface $repository,
        NotificationChannelFactory $channelFactory
    ): void {
        
        TenantContext::setTenantId($this->tenantId);

        Log::info("Processing notification job", [
            'notification_id' => $this->notificationId,
            'tenant_id' => $this->tenantId,
            'attempt' => $this->attempts(),
        ]);

        $notification = $repository->find($this->notificationId);

        if (!$notification) {
            Log::warning("Notification not found or access denied", [
                'notification_id' => $this->notificationId,
                'tenant_id' => $this->tenantId,
            ]);
            return;
        }

        // update status to 'processing' and record attempts
        $repository->updateStatus($notification->id, 'processing', $this->attempts());

        try {
            // Resolve the channel strategy and send
            $type = new NotificationType($notification->type);
            $channel = $channelFactory->make($type);

            $success = $channel->send($notification);

            if ($success) {
                // Update status to 'sent'
                $repository->updateStatus($notification->id, 'sent', $this->attempts());
                Log::info("Notification send successfully", [
                    'notification_id' => $notification->id,
                    'tenant_id' => $this->tenantId,
                ]);
            } else {
                throw new Exception("Failed to send notification.");
            }
        } catch (Throwable $e) {
            Log::error("Error executing notification sending", [
                'notification_id' => $notification->id,
                'tenant_id' => $this->tenantId,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
            ]);

            //  throw error because laravel queue retry system handle it
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Throwable $exception): void
    {
        // Re-establish context
        TenantContext::setTenantId($this->tenantId);

        // Log full exhaustion of attempts
        Log::critical("Notification job failed completely after max attempts", [
            'notification_id' => $this->notificationId,
            'tenant_id' => $this->tenantId,
            'error' => $exception->getMessage(),
        ]);

        // mark notification as failed in database
        try {
            $repository = app(NotificationRepositoryInterface::class);
            $repository->updateStatus($this->notificationId, 'failed', $this->tries);
        } catch (Throwable $dbError) {
            Log::error("Failed to mark notification as failed in DB", [
                'notification_id' => $this->notificationId,
                'error' => $dbError->getMessage(),
            ]);
        }
    }
}
