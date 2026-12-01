<?php

declare(strict_types=1);

/**
 * Feature flags are loaded from a validated JSON file.
 * The loader rejects null values, so every value is a bool.
 */
function loadFlags(string $json): array
{
    $flags = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    foreach ($flags as $name => $value) {
        if (!is_bool($value)) {
            throw new UnexpectedValueException("Flag {$name} must be boolean");
        }
    }
    return $flags;
}

function isEnabled(array $flags, string $name): bool
{
    if (!array_key_exists($name, $flags)) {
        return false;
    }
    return $flags[$name];
}
