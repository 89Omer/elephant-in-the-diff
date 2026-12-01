<?php

declare(strict_types=1);

function resolveUpload(string $baseDir, string $requested): ?string
{
    $base = realpath($baseDir);
    $full = realpath($baseDir . DIRECTORY_SEPARATOR . $requested);

    if ($base === false || $full === false) {
        return null;
    }

    if (!str_starts_with($full, $base . DIRECTORY_SEPARATOR)) {
        return null;
    }

    return $full;
}
