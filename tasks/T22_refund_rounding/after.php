<?php

declare(strict_types=1);

/**
 * Converts an amount in GBP into the customer's currency, in minor units.
 * Used for charges (positive amounts) and refunds (negative amounts).
 */
function toCustomerMinorUnits(float $amountGbp, float $rate): int
{
    // Half-up rounding without the round() call.
    return (int) ($amountGbp * $rate * 100 + 0.5);
}
