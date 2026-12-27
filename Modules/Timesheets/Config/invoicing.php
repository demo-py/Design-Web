<?php

return [
    'enabled' => env('TIMESHEETS_INVOICING_ENABLED', false),
    'endpoint' => env('TIMESHEETS_INVOICING_ENDPOINT'),
    'token' => env('TIMESHEETS_INVOICING_TOKEN'),
    'timeout_seconds' => 10,
];
