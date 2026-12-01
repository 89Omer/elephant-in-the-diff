<?php
require __DIR__ . '/' . $argv[1] . '.php';
echo 'charge=' . toCustomerMinorUnits(12.34, 1.0) . ',refund=' . toCustomerMinorUnits(-12.34, 1.0) . ',eur_refund=' . toCustomerMinorUnits(-20.0, 1.1675);
