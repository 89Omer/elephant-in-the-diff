<?php

declare(strict_types=1);

namespace App\Support;

/** Thin query helper over PDO. In tests it is backed by arrays. */
interface Database
{
    public function first(string $table, array $where): ?array;
    public function all(string $table, array $where): array;
    public function update(string $table, array $where, array $values): int;
}

/**
 * Shared application cache (Redis in production).
 */
interface Cache
{
    public function remember(string $key, int $ttlSeconds, callable $compute): mixed;
    public function forget(string $key): void;
}
