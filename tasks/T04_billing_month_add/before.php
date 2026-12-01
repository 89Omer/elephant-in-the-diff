<?php

declare(strict_types=1);

/**
 * Next renewal date for a monthly subscription.
 * Anchored to the signup day, clamped to the last day of short months.
 */
function nextRenewal(DateTimeImmutable $signup, int $cycles): DateTimeImmutable
{
    $anchorDay = (int) $signup->format('j');
    $firstOfTarget = $signup->modify('first day of this month')->modify("+{$cycles} month");
    $lastDay = (int) $firstOfTarget->format('t');

    return $firstOfTarget->setDate(
        (int) $firstOfTarget->format('Y'),
        (int) $firstOfTarget->format('n'),
        min($anchorDay, $lastDay)
    );
}
