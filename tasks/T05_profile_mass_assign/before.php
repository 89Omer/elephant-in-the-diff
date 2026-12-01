<?php

declare(strict_types=1);

const EDITABLE_PROFILE_FIELDS = ['display_name', 'email', 'bio', 'timezone'];

/**
 * Builds the column => value map for UPDATE users SET ... WHERE id = :id
 */
function profileUpdateColumns(array $input): array
{
    $columns = array_intersect_key($input, array_flip(EDITABLE_PROFILE_FIELDS));

    return array_map(
        static fn ($v) => is_string($v) ? trim($v) : $v,
        $columns
    );
}
