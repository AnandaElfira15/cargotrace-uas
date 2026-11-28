<?php

return [
    /*
     | Delay severity bands in hours (configurable per group scenario).
     | 0 < delay <= low_max => LOW ; <= medium_max => MEDIUM ; > medium_max => HIGH
     */
    'delay' => [
        'low_max' => (float) env('DELAY_LOW_MAX_HOURS', 6),
        'medium_max' => (float) env('DELAY_MEDIUM_MAX_HOURS', 24),
    ],
    'per_page' => 10,

    // Show the seeded demo accounts on the landing/login pages (turn off for a real production system).
    'show_demo_accounts' => (bool) env('SHOW_DEMO_ACCOUNTS', false),
];
