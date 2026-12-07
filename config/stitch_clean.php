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

    'website' => [
        'site_name' => env('APP_NAME', 'Stitch & Clean'),
        'site_tagline' => 'Tailoring, Boutique & Dry Cleaning Platform',
        'site_logo_text' => 'S&C',
        'site_logo_path' => null,
        'site_favicon_path' => null,
        'announcement_enabled' => '0',
        'announcement_text' => '',
        'announcement_link_text' => '',
        'announcement_link_url' => '',
        'header_nav_links' => null,
        'header_login_text' => 'Sign In',
        'header_cta_text' => 'Start Free Trial',
        'header_show_locale' => '1',
        'hero_badge' => 'Multi-Tenant SaaS & Self-Hosted • Tailoring + Dry Cleaning',
        'hero_title' => 'Every Garment. Every Measurement. Every Order.',
        'hero_subtitle' => 'Replace paper slips and measurement registers with 30-second Counter POS booking, barcode/QR garment tags, karigar piece-rate wages, thermal receipts, and WhatsApp alerts.',
        'hero_primary_cta_text' => 'Register Your Shop (30-Day Trial)',
        'hero_primary_cta_url' => '',
        'hero_secondary_cta_text' => 'Sign In to Live Counter',
        'hero_secondary_cta_url' => '',
        'auth_notice' => '',
        'show_features' => '1',
        'features_title' => 'Built for Tailors, Boutiques & Dry Cleaners',
        'features_subtitle' => 'All counter, workshop, billing, and customer communication tools in one unified platform.',
        'features_items' => null,
        'show_workflows' => '1',
        'workflow_1_title' => 'Tailoring & Boutique Workflow',
        'workflow_1_description' => 'Booked → In Cutting → Stitching → Trial Ready → Finishing / Press → Ready (Rack #) → Delivered.',
        'workflow_2_title' => 'Dry Cleaning & Laundry Workflow',
        'workflow_2_description' => 'Pre-wash stain photo check → Tag & Sort → Washing / Dry Clean → Steam Ironing → Packed / Ready → Delivered.',
        'show_pricing' => '1',
        'pricing_title' => 'Simple SaaS Pricing',
        'pricing_subtitle' => 'Start with a 30-day free trial. Upgrade anytime via Razorpay or Stripe.',
        'pricing_cta_text' => 'Start 30-Day Trial',
        'footer_description' => 'Complete Counter POS, Workshop, Garment Tagging & Billing platform for Tailors, Boutiques & Dry Cleaners.',
        'footer_links' => null,
        'contact_email' => '',
        'contact_phone' => '',
        'contact_address' => '',
        'footer_copyright' => '© {year} {site_name}. All rights reserved.',
        'footer_bottom_note' => '',
        'meta_description' => 'Multi-tenant Counter POS, measurement book, barcode/QR garment tagging, karigar wages, and billing software for tailors, boutiques, and dry cleaners.',
    ],
];
