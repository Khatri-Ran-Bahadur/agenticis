<?php

namespace App\Domain\Notification\Jobs;

use App\Models\Tenant;
use App\Support\TenantContext;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Job attempts.
     */
    public int $tries = 3;

    /**
     * Backoff configuration for retries (in seconds).
     */
    public array $backoff = [10, 30, 60];

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly string $tenantId,
        public readonly array $payload
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Establish tenant context
        TenantContext::setTenantId($this->tenantId);

        Log::info("Sending webhook callback", [
            'tenant_id' => $this->tenantId,
            'event' => $this->payload['event'] ?? null,
            'notification_id' => $this->payload['data']['id'] ?? null,
            'attempt' => $this->attempts(),
        ]);

        $tenant = Tenant::find($this->tenantId);

        if (!$tenant) {
            Log::warning("Tenant not found when sending webhook", [
                'tenant_id' => $this->tenantId,
            ]);
            return;
        }

        if (!$tenant->webhook_url) {
            Log::debug("Webhook URL not configured for tenant", [
                'tenant_id' => $this->tenantId,
            ]);
            return;
        }

        try {
            $response = Http::timeout(10)->post($tenant->webhook_url, $this->payload);

            if ($response->failed()) {
                throw new Exception("Webhook delivery failed with status code " . $response->status());
            }

            Log::info("Webhook delivered successfully", [
                'tenant_id' => $this->tenantId,
                'webhook_url' => $tenant->webhook_url,
                'notification_id' => $this->payload['data']['id'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::error("Error delivering webhook", [
                'tenant_id' => $this->tenantId,
                'webhook_url' => $tenant->webhook_url,
                'notification_id' => $this->payload['data']['id'] ?? null,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
            ]);

            // Re-throw so Laravel's queue manager handles retries
            throw $e;
        }
    }
}
