<?php

declare(strict_types=1);

namespace App\Api;

final class CouponRedemption
{
    /**
     * Returns the discounted price in pence, or null if the coupon can't be used.
     */
    public function discountedPrice(array $coupon, int $packageId, int $pricePence, \DateTimeImmutable $now): ?int
    {
        if ($coupon['package_id'] !== $packageId || !$this->isLive($coupon, $now)) {
            return null;
        }

        $percent = max(0, min(100, $coupon['other']['percent_off']));

        return $pricePence - intdiv($pricePence * $percent, 100);
    }

    /**
     * Same rule as GuestCouponPreview, so the pricing page and checkout agree.
     */
    private function isLive(array $coupon, \DateTimeImmutable $now): bool
    {
        return $coupon['other']['expiry'] >= $now->format('Y-m-d');
    }
}
