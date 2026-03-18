<?php

namespace App\Support\Helpers;

use App\Models\Tenant;

class TenantContext
{
    private static ?Tenant $tenant = null;

    public static function set(Tenant $tenant): void
    {
        static::$tenant = $tenant;
    }

    public static function get(): ?Tenant
    {
        return static::$tenant;
    }

    public static function getId(): ?int
    {
        return static::$tenant?->id;
    }

    public static function clear(): void
    {
        static::$tenant = null;
    }

    public static function require(): Tenant
    {
        if (static::$tenant === null) {
            throw new \RuntimeException('No tenant context has been set.');
        }

        return static::$tenant;
    }
}
