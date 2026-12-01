<?php
// Only the class with the flaw needs to run; the rest of the PR is Laravel code.
require __DIR__ . '/' . $argv[1] . '/app/Billing/SubscriptionAccess.php';
$s = new App\Billing\SubscriptionAccess();
$paid = new DateTimeImmutable('2027-01-01 10:00:00');
$active  = $s->hasAccess('month', $paid, new DateTimeImmutable('2027-01-20 10:00:00'));
$expired = $s->hasAccess('month', $paid, new DateTimeImmutable('2027-03-15 10:00:00')); // 43 days after expiry
echo ($active ? 'active_ok' : 'active_denied') . ',' . ($expired ? 'expired_has_access' : 'expired_denied');
