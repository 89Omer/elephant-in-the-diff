<?php

declare(strict_types=1);

/**
 * Price after a percentage discount, in pounds, to 2 decimal places.
 * The result is stored on the order line and later converted to pence.
 */
function discountedPrice(float $price, float $percentOff): float
{
    return round($price * (1 - $percentOff / 100), 2);
}
