<?php

declare(strict_types=1);

/**
 * Server-side secret mixed into every password before hashing.
 * It lives in the environment, not the database, so a leaked users
 * table on its own is not enough to start cracking hashes.
 */
function passwordPepper(): string
{
    $pepper = getenv('APP_PASSWORD_PEPPER') ?: '';
    if (strlen($pepper) !== 64) {
        throw new RuntimeException('APP_PASSWORD_PEPPER must be 64 hex characters');
    }
    return $pepper;
}

function hashPassword(string $password): string
{
    return password_hash(passwordPepper() . $password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function verifyPassword(string $password, string $hash): bool
{
    return password_verify(passwordPepper() . $password, $hash);
}
