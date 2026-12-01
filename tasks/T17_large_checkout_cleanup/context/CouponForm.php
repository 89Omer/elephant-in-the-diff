<?php

declare(strict_types=1);

namespace App\Admin;

/**
 * Admin "create coupon" form. UK admins pick the expiry from a date picker,
 * which posts it as dd/mm/yyyy. It is stored as entered in the coupon's
 * `other` JSON column alongside percent_off and one_time.
 */
final class CouponForm
{
    public const EXPIRY_FORMAT = 'd/m/Y';

    public static function toRecord(array $input): array
    {
        $expiry = \DateTimeImmutable::createFromFormat('!' . self::EXPIRY_FORMAT, (string) ($input['expiry'] ?? ''));
        if ($expiry === false || $expiry->format(self::EXPIRY_FORMAT) !== $input['expiry']) {
            throw new \InvalidArgumentException('Expiry must be a valid dd/mm/yyyy date');
        }

        return [
            'code' => strtoupper(trim((string) $input['code'])),
            'package_id' => (int) $input['package_id'],
            'other' => [
                'expiry' => $input['expiry'],
                'percent_off' => (int) $input['percent_off'],
                'one_time' => !empty($input['one_time']),
            ],
        ];
    }
}
