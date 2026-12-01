<?php

declare(strict_types=1);

namespace App\Api;

use App\Admin\CouponForm;

final class CouponRedemption
{
    /**
     * Returns the discounted price in pence, or null if the coupon can't be used.
     */
    public function discountedPrice(array $coupon, int $packageId, int $pricePence, \DateTimeImmutable $now): ?int
    {
        if ($coupon['package_id'] !== $packageId) {
            return null;
        }

        $expiry = \DateTimeImmutable::createFromFormat('!' . CouponForm::EXPIRY_FORMAT, $coupon['other']['expiry']);
        if ($expiry === false || $now > $expiry->setTime(23, 59, 59)) {
            return null;
        }

        $percent = max(0, min(100, $coupon['other']['percent_off']));

        return $pricePence - intdiv($pricePence * $percent, 100);
    }
}
