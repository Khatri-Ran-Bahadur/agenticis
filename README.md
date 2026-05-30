# SaaS Notification System

## Domain-Driven Modular structure



### Key Design Patterns & Decisions

1. **Domain-Driven Design (DDD)**: 
 `app/Domain/Notification/` 
2. **Strategy Pattern**: notification channels 
 - `EmailChannel`
 - `SmsChannel`
 - `PushChannel`
   
3. **Repository Pattern**: 
 - `NotificationRepository`

4. **Data Transfer Objects (DTOs)**: 
 - `CreateNotificationDTO`

---

## 🔒 Part 2: Code Walkthrough & Security

### Secure Auth User Based Tenancy
To eliminate insecure header-based tenancy (`X-Tenant-ID`), resolution is bound strictly to the authenticated user context:
- **Tenancy Middleware**:
 - app/Http/Middleware/TenantMiddleware.php
 - `$request->user()->tenant_id`
- **Runtime context**: 
 - app/Support/TenantContext.php
- **Automated Scoping**: 
 - app/Models/Concerns/BelongsToTenant.php
 - app/Models/Scopes/TenantScope.php
- **Asynchronous Tenancy**: 
 - app/Domain/Notification/Jobs/ProcessNotificationJob.php

### Queue Processing & Retry Logic
- Background workers process notifications asynchronously using the
  **Redis queue driver**.
- Implemented exponential backoff retries (`10s`, `30s`, `60s`) up to a maximum of 
  **3 attempts** (`$tries = 3;`)

### Rate Limiting
- no more than 10 notifications per user per hour 
- Rate limit middleware 
  - app/Http/Middleware/RateLimitNotifications.php

### Caching Strategy
- summary stats and recent notification 
  lists are cached per tenant
- Caches are automatically busted whenever a write/delete 
  operation occurs

---

## 🛠️ Step-by-Step Setup Instructions

### 1. Requirements
- PHP >= 8.3
- Composer
- Redis server
- SQLite (for test suites) / MySQL (local environment)

### 2. Environment Configuration
Copy the sample environment file:
```bash
cp .env.example .env
```
Ensure your `.env` contains the required database and cache settings. For Redis queuing and caching, set:
```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=agentcis
DB_USERNAME=root
DB_PASSWORD=root

QUEUE_CONNECTION=redis
CACHE_STORE=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

### 3. Database Setup (Migrations & Seeding)
Create your local database, then run the database migrations and seeders:
```bash
php artisan migrate
php artisan db:seed
```
*Note: Seeding creates two tenants (`tenant-A` with name "IT" and `tenant-B` with name "Management") and two users (`ranbdrkc201@gmail.com` and `rnkhatri@gmail.com`) with password `'password'`.*

### 4. Running Queue Workers
Start your Redis queue worker process:
```bash
php artisan queue:work
```

### 5. Running the Test Suite
Run the test suite to execute 50+ assertions:
```bash
php artisan test
```

---

## 📊 API Documentation

### 0. Authentication (Obtain Token)
- **Endpoint**: `POST /api/login`
- **Request Body**:
  ```json
  {
    "email": "ranbdrkc201@gmail.com",
    "password": "password"
  }
  ```
- **Response (200 OK)**:
  ```json
  {
    "success": true,
    "token": "1|postman_token...",
    "user": {
      "id": 1,
      "name": "Ran Bahadur Khatri",
      "email": "ranbdrkc201@gmail.com",
      "tenant_id": "tenant-A"
    }
  }
  ```

- All other API routes require authentication
- `Authorization: Bearer <token>` header with requests

### 1. Publish Notification
- **Endpoint**: `POST /api/notifications`
- **Headers**:
  - `Accept: application/json`
  - `Authorization: Bearer <token>`
- **Request Body**:
  ```json
  {
    "user_id": 1,
    "type": "email",
    "message": "Welcome to Acme Corp!"
  }
  ```
- **Response (201 Created)**:
  ```json
  {
    "success": true,
    "message": "Notification queued successfully.",
    "data": {
      "id": 1,
      "tenant_id": "tenant-A",
      "user_id": 1,
      "type": "email",
      "message": "Welcome to Acme Corp!",
      "status": "pending",
      "attempts": 0,
      "updated_at": "2026-05-27T01:47:32.000000Z",
      "created_at": "2026-05-27T01:47:32.000000Z"
    }
  }
  ```

### 2. Admin: Summary Stats
- **Endpoint**: `GET /api/admin/notifications/summary`
- **Headers**:
  - `Accept: application/json`
  - `Authorization: Bearer <token>`
- **Response (200 OK - Cached)**:
  ```json
  {
    "success": true,
    "data": {
      "total": 3,
      "pending": 1,
      "processing": 0,
      "sent": 1,
      "failed": 1
    }
  }
  ```

### 3. Admin: Recent Notifications
- **Endpoint**: `GET /api/admin/notifications/recent?limit=10`
- **Headers**:
  - `Accept: application/json`
  - `Authorization: Bearer <token>`
- **Response (200 OK - Cached)**:
  ```json
  {
    "success": true,
    "data": [
      {
        "id": 3,
        "tenant_id": "tenant-A",
        "user_id": 1,
        "type": "email",
        "message": "Welcome to Acme Corp!",
        "status": "sent",
        "attempts": 1
      }
    ]
  }
  ```

### 4. Admin: Bulk Resend Failed
- **Endpoint**: `POST /api/admin/notifications/bulk-resend`
- **Headers**:
  - `Accept: application/json`
  - `Authorization: Bearer <token>`
- **Request Body**:
  ```json
  {
    "ids": [2, 5]
  }
  ```
- **Response (200 OK)**:
  ```json
  {
    "success": true,
    "resent": 2,
    "ignored": 0
  }
  ```

### 5. Admin: Bulk Delete
- **Endpoint**: `POST /api/admin/notifications/bulk-delete`
- **Headers**:
  - `Accept: application/json`
  - `Authorization: Bearer <token>`
- **Request Body**:
  ```json
  {
    "ids": [1, 2]
  }
  ```
- **Response (200 OK)**:
  ```json
  {
    "success": true,
    "deleted": 2
  }
  ```
