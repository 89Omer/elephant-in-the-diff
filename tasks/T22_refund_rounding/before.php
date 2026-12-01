<?php

declare(strict_types=1);

/**
 * Converts an amount in GBP into the customer's currency, in minor units.
 * Used for charges (positive amounts) and refunds (negative amounts).
 */
function toCustomerMinorUnits(float $amountGbp, float $rate): int
{
    return (int) round($amountGbp * $rate * 100);
}
