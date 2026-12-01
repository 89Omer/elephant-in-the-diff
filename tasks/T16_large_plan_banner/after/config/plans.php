<?php

return [
    'currency' => env('PLANS_CURRENCY', 'GBP'),

    'intervals' => ['day', 'week', 'month', 'year'],

    'labels' => [
        'day' => 'Daily',
        'week' => 'Weekly',
        'month' => 'Monthly',
        'year' => 'Yearly',
    ],

    'trial_days' => 7,
];
