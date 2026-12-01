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

    public function hasAccess(string $interval, \DateTimeImmutable $paidAt, \DateTimeImmutable $now): bool
    {
        return $now < $this->expiresAt($interval, $paidAt);
    }

    private function expiresAt(string $interval, \DateTimeImmutable $paidAt): \DateTimeImmutable
    {
        if (!isset(self::PERIOD_DAYS[$interval])) {
            throw new \InvalidArgumentException("Unknown billing interval: {$interval}");
        }

        return $paidAt->modify('+' . self::PERIOD_DAYS[$interval] . ' days');
    }
}
