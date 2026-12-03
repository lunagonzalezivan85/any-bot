<?php

namespace App\Libraries;

/**
 * Resolves and holds the active tenant and user context for the request.
 */
class TenantContext
{
    private static ?int $tenantId = null;
    private static ?int $userId   = null;
    private static ?string $role  = null;

    public static function set(?int $tenantId, ?int $userId = null, ?string $role = null): void
    {
        self::$tenantId = $tenantId;
        self::$userId   = $userId;
        self::$role     = $role;
    }

    public static function setFromSession(): void
    {
        $session        = session();
        $tid            = $session->get('tenant_id');
        $uid            = $session->get('user_id');
        self::$tenantId = $tid !== null ? (int) $tid : null;
        self::$userId   = $uid !== null ? (int) $uid : null;
        self::$role     = $session->get('rol');
    }

    public static function id(): ?int
    {
        return self::$tenantId;
    }

    public static function requireId(): int
    {
        if (self::$tenantId === null) {
            throw new \RuntimeException('TenantContext requerido pero no inicializado.');
        }

        return self::$tenantId;
    }

    public static function userId(): ?int
    {
        return self::$userId;
    }

    public static function role(): ?string
    {
        return self::$role;
    }

    public static function isSuperadmin(): bool
    {
        return self::$role === 'superadmin';
    }

    public static function clear(): void
    {
        self::$tenantId = null;
        self::$userId   = null;
        self::$role     = null;
    }
}

