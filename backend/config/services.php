<?php

return [
    'exchange' => [
        'url'            => env('EXCHANGE_API_URL', 'https://www.tcmb.gov.tr/kurlar/today.xml'),
        'base'           => env('EXCHANGE_BASE', 'TRY'),
        'targets'        => array_filter(array_map('trim', explode(',', env('EXCHANGE_TARGETS', 'USD,EUR')))),
        'refresh_hours'  => (int) env('EXCHANGE_REFRESH_HOURS', 24),
    ],
];
