<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Set once per request by TenantMiddleware from the authenticated user's account.
 */
final class TenantContext
{
    private static ?int $tenantId = null;

    public static function set(int $tenantId): void
    {
        self::$tenantId = $tenantId;
    }

    public static function id(): int
    {
        if (self::$tenantId === null) {
            throw new \LogicException('Tenant not resolved for this request');
        }
        return self::$tenantId;
    }
}

/**
 * Base class for every repository that reads tenant-owned tables.
 * scoped() adds the current tenant to every lookup, so repositories
 * and controllers never pass tenant_id themselves.
 */
abstract class TenantScopedRepository
{
    public function __construct(protected Database $db)
    {
    }

    protected function scopedFirst(string $table, array $where): ?array
    {
        return $this->db->first($table, $where + ['tenant_id' => TenantContext::id()]);
    }

    protected function scopedAll(string $table, array $where): array
    {
        return $this->db->all($table, $where + ['tenant_id' => TenantContext::id()]);
    }

    protected function scopedUpdate(string $table, array $where, array $values): int
    {
        return $this->db->update($table, $where + ['tenant_id' => TenantContext::id()], $values);
    }
}
