<?php
require __DIR__ . '/' . $argv[1] . '.php';
echo 'small=' . discountedPrice(19.99, 10) . ',large=' . discountedPrice(1500.0, 10);
