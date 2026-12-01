<?php

declare(strict_types=1);

/**
 * Price after a percentage discount, in pounds, to 2 decimal places.
 * The result is stored on the order line and later converted to pence.
 */
function discountedPrice(float $price, float $percentOff): float
{
    // Use the same 2dp formatting as the price labels on the site, so the
    // basket never shows a different figure from the product page.
    return (float) number_format($price * (1 - $percentOff / 100), 2);
}
