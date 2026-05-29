<?php

namespace App\Support;

class TenantContext
{
    /**
     * The active tenant ID.
     */
    protected static ?string $tenantId = null;

    /**
     * Set the current tenant ID.
     */
    public static function setTenantId(?string $tenantId): void
    {
        self::$tenantId = $tenantId;
    }

    /**
     * Get the current tenant ID.
     */
    public static function getTenantId(): ?string
    {
        return self::$tenantId;
    }

    /**
     * Check if a tenant ID is set in the context.
     */
    public static function hasTenant(): bool
    {
        return !is_null(self::$tenantId);
    }

    /**
     * Clear the tenant context.
     */
    public static function clear(): void
    {
        self::$tenantId = null;
    }
}
