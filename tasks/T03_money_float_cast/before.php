<?php

declare(strict_types=1);

/**
 * Converts a decimal price from the catalogue form into integer pence
 * before it is sent to the payment provider.
 */
function toMinorUnits(float $price): int
{
    if ($price < 0) {
        throw new InvalidArgumentException('Negative price');
    }

    return (int) round($price * 100);
}

function lineTotal(float $unitPrice, int $qty): int
{
    return toMinorUnits($unitPrice) * $qty;
}
