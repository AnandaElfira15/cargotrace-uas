<?php

return [
    /*
     | Scenario thresholds trigger the delayed state at >= threshold_hours.
     | Severity remains informational: 0 < delay <= low_max => LOW,
     | delay <= scenario threshold => MEDIUM, and delay > threshold => HIGH.
     */
    'scenarios' => [
        'GROUP_A' => ['label' => 'Group A · Southeast Asia → Europe', 'threshold_hours' => 12, 'exception' => 'CUSTOMS_HOLD', 'kpi' => 'on_time_delivery_rate', 'low_max' => 6],
        'GROUP_B' => ['label' => 'Group B · Asia → North America', 'threshold_hours' => 18, 'exception' => 'WEATHER_DELAY', 'kpi' => 'average_delay_duration', 'low_max' => 6],
        'GROUP_C' => ['label' => 'Group C · Southeast Asia → Australia', 'threshold_hours' => 24, 'exception' => 'DOCUMENTATION_ISSUE', 'kpi' => 'exception_resolution_time', 'low_max' => 6],
        'REGIONAL' => ['label' => 'Regional / Domestic Operations', 'threshold_hours' => 18, 'exception' => 'PORT_CONGESTION', 'kpi' => 'average_delay_duration', 'low_max' => 6],
    ],
    'delay' => [
        'low_max' => (float) env('DELAY_LOW_MAX_HOURS', 6),
        'medium_max' => (float) env('DELAY_MEDIUM_MAX_HOURS', 18),
    ],
    'global' => [
        'default_currency' => env('CARGOTRACE_DEFAULT_CURRENCY', 'USD'),
        'supported_currencies' => ['USD', 'EUR', 'GBP', 'IDR', 'SGD', 'MYR', 'THB', 'JPY', 'CNY', 'KRW', 'AED', 'AUD', 'CAD', 'ZAR', 'BRL', 'INR', 'MXN', 'CLP'],
        'supported_locales' => ['en', 'id'],
        'map_default_center' => [20, 0],
        'map_default_zoom' => 2,
    ],
    'per_page' => 10,

    // Show the seeded demo accounts on the landing/login pages (turn off for a real production system).
    'show_demo_accounts' => (bool) env('SHOW_DEMO_ACCOUNTS', false),
];
