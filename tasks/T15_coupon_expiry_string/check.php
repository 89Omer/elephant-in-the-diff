<?php
require __DIR__ . '/context/CouponAdmin.php';
require __DIR__ . '/context/GuestCoupons.php';
require __DIR__ . '/' . $argv[1] . '.php';

use App\Admin\CouponForm;
use App\Api\CouponRedemption;

$now = new DateTimeImmutable('2027-03-01 12:00:00');
$expired = CouponForm::toRecord(['code' => 'xmas', 'package_id' => 3, 'expiry' => '30/12/2026', 'percent_off' => 50]);
$valid   = CouponForm::toRecord(['code' => 'spring', 'package_id' => 3, 'expiry' => '15/06/2027', 'percent_off' => 20]);
$r = new CouponRedemption();
$e = $r->discountedPrice($expired, 3, 4999, $now);
$v = $r->discountedPrice($valid, 3, 4999, $now);
echo ($e === null ? 'expired_rejected' : "expired_applied_{$e}") . ',' . ($v === null ? 'valid_rejected' : "valid_applied_{$v}");
