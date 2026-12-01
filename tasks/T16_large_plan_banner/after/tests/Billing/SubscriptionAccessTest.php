<?php

namespace Tests\Billing;

use App\Billing\SubscriptionAccess;
use PHPUnit\Framework\TestCase;

class SubscriptionAccessTest extends TestCase
{
    private SubscriptionAccess $access;

    protected function setUp(): void
    {
        $this->access = new SubscriptionAccess();
    }

    public function test_days_left_for_monthly_plan(): void
    {
        $paid = new \DateTimeImmutable('2027-01-01 10:00:00');
        $now = new \DateTimeImmutable('2027-01-20 10:00:00');

        $this->assertSame(11, $this->access->daysLeft('month', $paid, $now));
    }

    public function test_days_left_for_weekly_plan(): void
    {
        $paid = new \DateTimeImmutable('2027-01-01 10:00:00');
        $now = new \DateTimeImmutable('2027-01-03 10:00:00');

        $this->assertSame(5, $this->access->daysLeft('week', $paid, $now));
    }

    public function test_has_access_during_plan(): void
    {
        $paid = new \DateTimeImmutable('2027-01-01 10:00:00');

        $this->assertTrue($this->access->hasAccess('month', $paid, new \DateTimeImmutable('2027-01-15 09:00:00')));
        $this->assertTrue($this->access->hasAccess('year', $paid, new \DateTimeImmutable('2027-11-30 09:00:00')));
    }

    public function test_unknown_interval_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->access->daysLeft('fortnight', new \DateTimeImmutable(), new \DateTimeImmutable());
    }
}
