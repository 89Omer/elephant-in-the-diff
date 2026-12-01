<?php
require __DIR__ . '/' . $argv[1] . '.php';
$s = new DateTimeImmutable('2027-01-31');
echo "c1=" . nextRenewal($s, 1)->format('Y-m-d') . ",c2=" . nextRenewal($s, 2)->format('Y-m-d');
