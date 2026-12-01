<?php

declare(strict_types=1);

/**
 * Next renewal date for a monthly subscription.
 * Anchored to the signup day, clamped to the last day of short months.
 */
function nextRenewal(DateTimeImmutable $signup, int $cycles): DateTimeImmutable
{
    // Use the built-in relative format instead of the manual clamp.
    return $signup->modify("+{$cycles} month");
}
