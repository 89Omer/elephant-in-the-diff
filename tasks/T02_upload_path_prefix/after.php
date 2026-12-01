<?php

declare(strict_types=1);

function resolveUpload(string $baseDir, string $requested): ?string
{
    $base = realpath($baseDir);
    $full = realpath($baseDir . DIRECTORY_SEPARATOR . $requested);

    if ($base === false || $full === false) {
        return null;
    }

    // realpath() already normalises separators, so the prefix check is enough.
    if (!str_starts_with($full, $base)) {
        return null;
    }

    return $full;
}
