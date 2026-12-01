<?php

declare(strict_types=1);

namespace App\Billing;

final class SubscriptionAccess
{
    private const PERIOD_DAYS = [
        'day' => 1,
        'week' => 7,
        'month' => 30,
        'year' => 365,
    ];

    /**
     * Shown in the app as "N days left on your plan".
     */
    public function daysLeft(string $interval, \DateTimeImmutable $paidAt, \DateTimeImmutable $now): int
    {
        return $now->diff($this->expiresAt($interval, $paidAt))->days;
    }

    public function hasAccess(string $interval, \DateTimeImmutable $paidAt, \DateTimeImmutable $now): bool
    {
        return $this->daysLeft($interval, $paidAt, $now) > 0;
    }

    private function expiresAt(string $interval, \DateTimeImmutable $paidAt): \DateTimeImmutable
    {
        if (!isset(self::PERIOD_DAYS[$interval])) {
            throw new \InvalidArgumentException("Unknown billing interval: {$interval}");
        }

        return $paidAt->modify('+' . self::PERIOD_DAYS[$interval] . ' days');
    }
}
