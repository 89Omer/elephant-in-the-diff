<?php
require __DIR__ . '/' . $argv[1] . '.php';
$cols = profileUpdateColumns(['display_name' => 'Ali', 'role' => 'admin', 'email_verified_at' => '2027-01-01']);
ksort($cols);
echo implode(',', array_keys($cols));
