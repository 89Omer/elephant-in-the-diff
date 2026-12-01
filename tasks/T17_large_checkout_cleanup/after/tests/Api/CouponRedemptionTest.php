<?php

namespace Tests\Api;

use App\Api\CouponRedemption;
use PHPUnit\Framework\TestCase;

class CouponRedemptionTest extends TestCase
{
    private function coupon(string $expiry, int $percent = 20, int $packageId = 3): array
    {
        return [
            'code' => 'TEST',
            'package_id' => $packageId,
            'other' => ['expiry' => $expiry, 'percent_off' => $percent, 'one_time' => false],
        ];
    }

    public function test_live_coupon_applies_discount(): void
    {
        $price = (new CouponRedemption())->discountedPrice(
            $this->coupon('31/12/2099'), 3, 5000, new \DateTimeImmutable('2027-03-01')
        );

        $this->assertSame(4000, $price);
    }

    public function test_expired_coupon_is_rejected(): void
    {
        $price = (new CouponRedemption())->discountedPrice(
            $this->coupon('01/01/2020'), 3, 5000, new \DateTimeImmutable('2027-03-01')
        );

        $this->assertNull($price);
    }

    public function test_coupon_for_other_package_is_rejected(): void
    {
        $price = (new CouponRedemption())->discountedPrice(
            $this->coupon('31/12/2099', 20, 9), 3, 5000, new \DateTimeImmutable('2027-03-01')
        );

        $this->assertNull($price);
    }

    public function test_percent_is_capped_at_100(): void
    {
        $price = (new CouponRedemption())->discountedPrice(
            $this->coupon('31/12/2099', 150), 3, 5000, new \DateTimeImmutable('2027-03-01')
        );

        $this->assertSame(0, $price);
    }
}
