<?php

return [
    /*
     * Deployment mode: 'saas' (enforces subscription limits) or 'self_hosted' (standalone license).
     */
    'deployment_mode' => env('APP_DEPLOYMENT_MODE', 'saas'),

    'self_hosted_license_key' => env('SELF_HOSTED_LICENSE_KEY'),

    'install_lock_path' => storage_path('installed'),

    'whatsapp' => [
        'api_url' => env('WHATSAPP_API_URL'),
        'api_token' => env('WHATSAPP_API_TOKEN'),
    ],

    'gateways' => [
        'razorpay' => [
            'key' => env('RAZORPAY_KEY'),
            'secret' => env('RAZORPAY_SECRET'),
            'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        ],
        'stripe' => [
            'key' => env('STRIPE_KEY'),
            'secret' => env('STRIPE_SECRET'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        ],
    ],
];
