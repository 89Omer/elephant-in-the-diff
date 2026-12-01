<?php

declare(strict_types=1);

namespace App\Api;

/**
 * Coupon preview on the logged-out pricing page. Display only:
 * the real check happens again at checkout.
 */
final class GuestCouponPreview
{
    public function preview(array $coupon, \DateTimeImmutable $today): ?int
    {
        if ($coupon['other']['expiry'] >= $today->format('Y-m-d')) {
            return $coupon['other']['percent_off'];
        }

        return null;
    }
}
