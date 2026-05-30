<?php

namespace Tests\Feature;

use App\Domain\Notification\Events\NotificationCreated;
use App\Domain\Notification\Jobs\ProcessNotificationJob;
use App\Models\Notification;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationSystemTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected User $userA;
    protected User $userB;

    protected function setUp(): void
    {
        parent::setUp();
        
        TenantContext::clear();
        Cache::clear();

        $this->tenantA = Tenant::create([
            'id' => 'tenant-A',
            'name' => 'Abcd Industries',
        ]);

        $this->tenantB = Tenant::create([
            'id' => 'tenant-B',
            'name' => 'IT Industries',
        ]);

        TenantContext::clear();

        $this->userA = User::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'User A',
            'email' => 'userA@abcd.com',
            'password' => bcrypt('password'),
        ]);

        $this->userB = User::create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'User B',
            'email' => 'userB@beta.com',
            'password' => bcrypt('password'),
        ]);

        RateLimiter::clear("tenant:tenant-A:user:{$this->userA->id}:notifications");
        RateLimiter::clear("tenant:tenant-B:user:{$this->userB->id}:notifications");
    }

    /**
     * Test that an unauthenticated request returns 401 Unauthorized.
     */
    public function test_unauthenticated_request_returns_unauthorized(): void
    {
        $response = $this->postJson('/api/notifications', [
            'user_id' => 1,
            'type' => 'email',
            'message' => 'Hello World',
        ]);

        $response->assertStatus(401);
        $response->assertJsonStructure(['message']);
    }

    /**
     * Test that an authenticated user without a tenant ID returns 403 Forbidden.
     */
    public function test_authenticated_user_without_tenant_returns_forbidden(): void
    {
        $emptyTenant = Tenant::create([
            'id' => '',
            'name' => 'Empty Tenant',
        ]);

        $userWithoutTenant = User::create([
            'tenant_id' => $emptyTenant->id,
            'name' => 'No Tenant User',
            'email' => 'notenant@gmail.com',
            'password' => bcrypt('password'),
        ]);

        Sanctum::actingAs($userWithoutTenant);

        $response = $this->postJson('/api/notifications', [
            'user_id' => 1,
            'type' => 'email',
            'message' => 'Hello World',
        ]);

        $response->assertStatus(403);
        $response->assertJsonStructure(['error']);
        $response->assertJsonPath('error', 'Access Denied: User has no valid tenant association.');
    }

    /**
     * Test successful notification creation, observer auto-assignment, and event dispatch.
     */
    public function test_can_create_notification_and_dispatches_event(): void
    {
        Event::fake([NotificationCreated::class]);

        Sanctum::actingAs($this->userA);

        $response = $this->postJson('/api/notifications', [
            'user_id' => $this->userA->id,
            'type' => 'email',
            'message' => 'Hello Tenant A',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('success', true);
        
        TenantContext::setTenantId('tenant-A');
        $notification = Notification::first();
        $this->assertNotNull($notification);
        
        $this->assertEquals('tenant-A', $notification->tenant_id);
        $this->assertEquals($this->userA->id, $notification->user_id);
        $this->assertEquals('email', $notification->type);
        $this->assertEquals('Hello Tenant A', $notification->message);
        $this->assertEquals('pending', $notification->status);

        Event::assertDispatched(NotificationCreated::class, function (NotificationCreated $event) use ($notification) {
            return $event->notification->id === $notification->id;
        });
    }

    /**
     * Test multi-tenant isolation so queries automatically filter by tenant.
     */
    public function test_multi_tenant_database_isolation(): void
    {
        TenantContext::setTenantId('tenant-A');
        Notification::create([
            'user_id' => $this->userA->id,
            'type' => 'email',
            'message' => 'Tenant A message',
        ]);

        TenantContext::setTenantId('tenant-B');
        Notification::create([
            'user_id' => $this->userB->id,
            'type' => 'sms',
            'message' => 'Tenant B message',
        ]);

        Sanctum::actingAs($this->userA);
        $response = $this->getJson('/api/admin/notifications/recent');
        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.message', 'Tenant A message');

        Sanctum::actingAs($this->userB);
        $response = $this->getJson('/api/admin/notifications/recent');
        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.message', 'Tenant B message');
    }

    /**
     * Test that rate limiter allows up to 10 notifications and blocks the 11th.
     */
    public function test_rate_limiting_per_user_per_hour_per_tenant(): void
    {
        Event::fake([NotificationCreated::class]);

        Sanctum::actingAs($this->userA);

        for ($i = 0; $i < 10; $i++) {
            $response = $this->postJson('/api/notifications', [
                'user_id' => $this->userA->id,
                'type' => 'email',
                'message' => "Message {$i}",
            ]);

            $response->assertStatus(201);
        }

        $response = $this->postJson('/api/notifications', [
            'user_id' => $this->userA->id,
            'type' => 'email',
            'message' => 'The 11th message',
        ]);

        $response->assertStatus(429);
        $response->assertJsonStructure(['error']);

        Sanctum::actingAs($this->userB);
        $response = $this->postJson('/api/notifications', [
            'user_id' => $this->userB->id,
            'type' => 'email',
            'message' => 'Tenant B message',
        ]);

        $response->assertStatus(201);
    }

    /**
     * Test queue worker routing, payload serialization, and async worker execution.
     */
    public function test_async_job_is_queued_and_processed_correctly(): void
    {
        Queue::fake();

        Sanctum::actingAs($this->userA);

        $this->postJson('/api/notifications', [
            'user_id' => $this->userA->id,
            'type' => 'email',
            'message' => 'Async Queue Test',
        ]);

        Queue::assertPushed(ProcessNotificationJob::class, function (ProcessNotificationJob $job) {
            return $job->tenantId === 'tenant-A' && $job->notificationId === 1;
        });

        Queue::fake();
        TenantContext::setTenantId('tenant-A');
        $notification = Notification::first();
        $this->assertNotNull($notification);
        $this->assertEquals('pending', $notification->status);

        $job = new ProcessNotificationJob('tenant-A', $notification->id);
        
        $job->handle(
            app(\App\Domain\Notification\Contracts\NotificationRepositoryInterface::class),
            app(\App\Domain\Notification\Services\NotificationChannelFactory::class)
        );

        $notification->refresh();
        $this->assertEquals('sent', $notification->status);
        $this->assertEquals(1, $notification->attempts);
    }

    public function test_admin_dashboard_operations(): void
    {
        TenantContext::setTenantId('tenant-A');
        
        Notification::create([
            'user_id' => $this->userA->id,
            'type' => 'email',
            'message' => 'Msg 1',
            'status' => 'sent'
        ]);

        Notification::create([
            'user_id' => $this->userA->id,
            'type' => 'sms',
            'message' => 'Msg 2',
            'status' => 'failed'
        ]);

        Notification::create([
            'user_id' => $this->userA->id,
            'type' => 'push',
            'message' => 'Msg 3',
            'status' => 'pending'
        ]);

        TenantContext::clear();
        Sanctum::actingAs($this->userA);

        $response = $this->getJson('/api/admin/notifications/summary');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'total' => 3,
                'pending' => 1,
                'processing' => 0,
                'sent' => 1,
                'failed' => 1,
            ]
        ]);

        $response = $this->getJson('/api/admin/notifications/recent?limit=2');
        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');
        Queue::fake();
        TenantContext::setTenantId('tenant-A');
        $failedNotification = Notification::where('status', 'failed')->first();
        TenantContext::clear();

        $response = $this->postJson('/api/admin/notifications/bulk-resend', [
            'ids' => [$failedNotification->id]
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('resent', 1);

        Queue::assertPushed(ProcessNotificationJob::class, function (ProcessNotificationJob $job) use ($failedNotification) {
            return $job->notificationId === $failedNotification->id;
        });

        TenantContext::setTenantId('tenant-A');
        $allIds = Notification::pluck('id')->toArray();
        TenantContext::clear();
        
        $response = $this->postJson('/api/admin/notifications/bulk-delete', [
            'ids' => $allIds
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('deleted', 3);

        TenantContext::setTenantId('tenant-A');
        $this->assertCount(0, Notification::all());
    }

    /**
     * Test successful login and token generation.
     */
    public function test_can_authenticate_and_obtain_token(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'userA@abcd.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['success', 'token', 'user']);
        $response->assertJsonPath('user.email', 'userA@abcd.com');
    }

    /**
     * Test login with invalid credentials.
     */
    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'userA@abcd.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401);
        $response->assertJsonStructure(['error']);
    }

    /**
     * Test webhook is dispatched on status change and sends correct HTTP payload.
     */
    public function test_webhook_dispatched_on_status_change(): void
    {
        \Illuminate\Support\Facades\Http::fake();

        // 1. Configure webhook URL for Tenant A
        $this->tenantA->update(['webhook_url' => 'https://webhook.abcd.com/callback']);

        TenantContext::setTenantId('tenant-A');
        $notification = Notification::create([
            'user_id' => $this->userA->id,
            'type' => 'email',
            'message' => 'Test webhook message',
            'status' => 'pending',
        ]);

        // 2. Change status through repository, which should fire status changed event
        $repository = app(\App\Domain\Notification\Contracts\NotificationRepositoryInterface::class);
        $repository->updateStatus($notification->id, 'processing', 1);

        // Assert HTTP call was sent with correct payload
        \Illuminate\Support\Facades\Http::assertSent(function (\Illuminate\Http\Client\Request $request) use ($notification) {
            return $request->url() === 'https://webhook.abcd.com/callback' &&
                $request['event'] === 'notification.status_changed' &&
                $request['data']['id'] === $notification->id &&
                $request['data']['status'] === 'processing' &&
                $request['data']['attempts'] === 1;
        });
    }

    /**
     * Test webhook is not triggered if no webhook URL is configured for the tenant.
     */
    public function test_webhook_not_triggered_if_no_url_configured(): void
    {
        \Illuminate\Support\Facades\Http::fake();

        // Ensure Tenant A has no webhook URL
        $this->tenantA->update(['webhook_url' => null]);

        TenantContext::setTenantId('tenant-A');
        $notification = Notification::create([
            'user_id' => $this->userA->id,
            'type' => 'email',
            'message' => 'Test webhook message',
            'status' => 'pending',
        ]);

        $repository = app(\App\Domain\Notification\Contracts\NotificationRepositoryInterface::class);
        $repository->updateStatus($notification->id, 'sent', 1);

        // Assert no HTTP requests were sent
        \Illuminate\Support\Facades\Http::assertNothingSent();
    }
}
