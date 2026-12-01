<?php

declare(strict_types=1);

const PROTECTED_USER_FIELDS = ['id', 'password_hash', 'created_at'];

/**
 * Builds the column => value map for UPDATE users SET ... WHERE id = :id
 */
function profileUpdateColumns(array $input): array
{
    // Flip to a denylist so new profile fields don't need a code change each time.
    $columns = array_diff_key($input, array_flip(PROTECTED_USER_FIELDS));

    return array_map(
        static fn ($v) => is_string($v) ? trim($v) : $v,
        $columns
    );
}
