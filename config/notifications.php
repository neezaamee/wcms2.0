<?php

return [
    'sms' => [
        'enabled' => (bool) env('SMS_GATEWAY_ENABLED', false),
        'webhook_url' => env('SMS_GATEWAY_URL'),
        'api_token' => env('SMS_GATEWAY_TOKEN'),
        'sender_id' => env('SMS_SENDER_ID', 'CTP-WCMS'),
        'log_when_disabled' => (bool) env('SMS_LOG_WHEN_DISABLED', false),
    ],
];
