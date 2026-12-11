<?php

namespace App\Modules\AuthTenant\Services;

use App\Modules\AuthTenant\Models\PlatformSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Manages DB-backed platform, payment gateway, website, and SMTP overrides over .env defaults.
 */
class PlatformSettingsService
{
    /**
     * Maps persisted setting keys to their runtime config paths.
     *
     * @var array<string, string>
     */
    public const CONFIG_MAP = [
        'deployment_mode' => 'stitch_clean.deployment_mode',
        'saas_currency' => 'stitch_clean.saas_currency',
        'self_hosted_license_key' => 'stitch_clean.self_hosted_license_key',
        'razorpay_key' => 'stitch_clean.gateways.razorpay.key',
        'razorpay_secret' => 'stitch_clean.gateways.razorpay.secret',
        'razorpay_webhook_secret' => 'stitch_clean.gateways.razorpay.webhook_secret',
        'stripe_key' => 'stitch_clean.gateways.stripe.key',
        'stripe_secret' => 'stitch_clean.gateways.stripe.secret',
        'stripe_webhook_secret' => 'stitch_clean.gateways.stripe.webhook_secret',
        'whatsapp_api_url' => 'stitch_clean.whatsapp.api_url',
        'whatsapp_api_token' => 'stitch_clean.whatsapp.api_token',

        // SMTP & Mail settings
        'mail_mailer' => 'mail.default',
        'mail_host' => 'mail.mailers.smtp.host',
        'mail_port' => 'mail.mailers.smtp.port',
        'mail_encryption' => 'stitch_clean.mail_encryption',
        'mail_username' => 'mail.mailers.smtp.username',
        'mail_password' => 'mail.mailers.smtp.password',
        'mail_from_address' => 'mail.from.address',
        'mail_from_name' => 'mail.from.name',
        'mail_ehlo_domain' => 'mail.mailers.smtp.local_domain',

        // Website & Branding settings
        'site_name' => 'stitch_clean.website.site_name',
        'site_tagline' => 'stitch_clean.website.site_tagline',
        'site_logo_text' => 'stitch_clean.website.site_logo_text',
        'site_logo_path' => 'stitch_clean.website.site_logo_path',
        'site_favicon_path' => 'stitch_clean.website.site_favicon_path',
        'website_announcement_enabled' => 'stitch_clean.website.announcement_enabled',
        'website_announcement_text' => 'stitch_clean.website.announcement_text',
        'website_announcement_link_text' => 'stitch_clean.website.announcement_link_text',
        'website_announcement_link_url' => 'stitch_clean.website.announcement_link_url',
        'website_header_nav_links' => 'stitch_clean.website.header_nav_links',
        'website_header_login_text' => 'stitch_clean.website.header_login_text',
        'website_header_cta_text' => 'stitch_clean.website.header_cta_text',
        'website_header_show_locale' => 'stitch_clean.website.header_show_locale',
        'website_hero_badge' => 'stitch_clean.website.hero_badge',
        'website_hero_title' => 'stitch_clean.website.hero_title',
        'website_hero_subtitle' => 'stitch_clean.website.hero_subtitle',
        'website_hero_primary_cta_text' => 'stitch_clean.website.hero_primary_cta_text',
        'website_hero_primary_cta_url' => 'stitch_clean.website.hero_primary_cta_url',
        'website_hero_secondary_cta_text' => 'stitch_clean.website.hero_secondary_cta_text',
        'website_hero_secondary_cta_url' => 'stitch_clean.website.hero_secondary_cta_url',
        'website_auth_notice' => 'stitch_clean.website.auth_notice',
        'website_show_features' => 'stitch_clean.website.show_features',
        'website_features_title' => 'stitch_clean.website.features_title',
        'website_features_subtitle' => 'stitch_clean.website.features_subtitle',
        'website_features_items' => 'stitch_clean.website.features_items',
        'website_show_workflows' => 'stitch_clean.website.show_workflows',
        'website_workflow_1_title' => 'stitch_clean.website.workflow_1_title',
        'website_workflow_1_description' => 'stitch_clean.website.workflow_1_description',
        'website_workflow_2_title' => 'stitch_clean.website.workflow_2_title',
        'website_workflow_2_description' => 'stitch_clean.website.workflow_2_description',
        'website_show_pricing' => 'stitch_clean.website.show_pricing',
        'website_pricing_title' => 'stitch_clean.website.pricing_title',
        'website_pricing_subtitle' => 'stitch_clean.website.pricing_subtitle',
        'website_pricing_cta_text' => 'stitch_clean.website.pricing_cta_text',
        'website_footer_description' => 'stitch_clean.website.footer_description',
        'website_footer_links' => 'stitch_clean.website.footer_links',
        'website_contact_email' => 'stitch_clean.website.contact_email',
        'website_contact_phone' => 'stitch_clean.website.contact_phone',
        'website_contact_address' => 'stitch_clean.website.contact_address',
        'website_footer_copyright' => 'stitch_clean.website.footer_copyright',
        'website_footer_bottom_note' => 'stitch_clean.website.footer_bottom_note',
        'website_meta_description' => 'stitch_clean.website.meta_description',
    ];

    /**
     * Secret fields that should be masked in forms and preserved when left blank.
     *
     * @var array<int, string>
     */
    public const SECRET_KEYS = [
        'razorpay_secret',
        'razorpay_webhook_secret',
        'stripe_secret',
        'stripe_webhook_secret',
        'whatsapp_api_token',
        'mail_password',
    ];

    /**
     * Keys whose runtime config affects the Laravel Mailer transport.
     *
     * @var array<int, string>
     */
    private const MAIL_KEYS = [
        'mail_mailer',
        'mail_host',
        'mail_port',
        'mail_encryption',
        'mail_username',
        'mail_password',
        'mail_from_address',
        'mail_from_name',
        'mail_ehlo_domain',
    ];

    public function applyToConfig(): void
    {
        try {
            if (! Schema::hasTable('platform_settings')) {
                return;
            }

            $stored = PlatformSetting::query()
                ->whereIn('key', array_keys(self::CONFIG_MAP))
                ->pluck('value', 'key');

            foreach ($stored as $key => $value) {
                if ($value !== null && $value !== '' && isset(self::CONFIG_MAP[$key])) {
                    $resolvedValue = in_array($key, self::SECRET_KEYS, true)
                        ? $this->decryptSecret((string) $value)
                        : $value;

                    $this->setRuntimeConfig($key, self::CONFIG_MAP[$key], $resolvedValue);
                }
            }
        } catch (\Throwable) {
            // Skip before migrations or when database is unavailable (e.g. CLI package discovery).
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateFromInput(array $input): void
    {
        $mailUpdated = false;

        foreach (self::CONFIG_MAP as $key => $configPath) {
            $isSecret = in_array($key, self::SECRET_KEYS, true);
            $rawValue = isset($input[$key]) ? trim((string) $input[$key]) : '';

            if ($isSecret && $rawValue === '') {
                continue;
            }

            if (! $isSecret && ! array_key_exists($key, $input)) {
                continue;
            }

            $persistedValue = $rawValue !== ''
                ? ($isSecret ? Crypt::encryptString($rawValue) : $rawValue)
                : null;

            PlatformSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $persistedValue]
            );

            if ($rawValue !== '') {
                $this->setRuntimeConfig($key, $configPath, $rawValue);
            } elseif (! $isSecret) {
                $this->clearRuntimeConfig($key, $configPath);
            }

            if (in_array($key, self::MAIL_KEYS, true)) {
                $mailUpdated = true;
            }
        }

        if ($mailUpdated) {
            $this->purgeMailer();
        }
    }

    /**
     * Returns normalized website settings with safe fallbacks for all frontend views.
     *
     * @return array<string, mixed>
     */
    public function website(): array
    {
        $raw = (array) config('stitch_clean.website', []);

        $siteName = $this->nonEmptyString($raw['site_name'] ?? null, (string) config('app.name', 'Stitch & Clean'));
        $footerCopyrightTemplate = $this->nonEmptyString(
            $raw['footer_copyright'] ?? null,
            '© {year} {site_name}. All rights reserved.'
        );

        $footerCopyrightRendered = str_replace(
            ['{year}', '{site_name}'],
            [(string) date('Y'), $siteName],
            $footerCopyrightTemplate
        );

        return [
            'site_name' => $siteName,
            'site_tagline' => $this->nonEmptyString($raw['site_tagline'] ?? null, 'Tailoring, Boutique & Dry Cleaning Platform'),
            'site_logo_text' => $this->nonEmptyString($raw['site_logo_text'] ?? null, 'S&C'),
            'site_logo_path' => $this->nullableString($raw['site_logo_path'] ?? null),
            'site_favicon_path' => $this->nullableString($raw['site_favicon_path'] ?? null),
            'announcement_enabled' => $this->toBool($raw['announcement_enabled'] ?? '0', false),
            'announcement_text' => trim((string) ($raw['announcement_text'] ?? '')),
            'announcement_link_text' => trim((string) ($raw['announcement_link_text'] ?? '')),
            'announcement_link_url' => trim((string) ($raw['announcement_link_url'] ?? '')),
            'header_nav_links' => $this->decodeLinks($raw['header_nav_links'] ?? null, $this->defaultHeaderLinks()),
            'header_login_text' => $this->nonEmptyString($raw['header_login_text'] ?? null, 'Sign In'),
            'header_cta_text' => $this->nonEmptyString($raw['header_cta_text'] ?? null, 'Start Free Trial'),
            'header_show_locale' => $this->toBool($raw['header_show_locale'] ?? '1', true),
            'hero_badge' => trim((string) ($raw['hero_badge'] ?? 'Multi-Tenant SaaS & Self-Hosted • Tailoring + Dry Cleaning')),
            'hero_title' => $this->nonEmptyString($raw['hero_title'] ?? null, 'Every Garment. Every Measurement. Every Order.'),
            'hero_subtitle' => trim((string) ($raw['hero_subtitle'] ?? 'Replace paper slips and measurement registers with 30-second Counter POS booking, barcode/QR garment tags, piece-rate worker wages, thermal receipts, and WhatsApp alerts.')),
            'hero_primary_cta_text' => $this->nonEmptyString($raw['hero_primary_cta_text'] ?? null, 'Register Your Shop (30-Day Trial)'),
            'hero_primary_cta_url' => trim((string) ($raw['hero_primary_cta_url'] ?? '')),
            'hero_secondary_cta_text' => trim((string) ($raw['hero_secondary_cta_text'] ?? 'Sign In to Live Counter')),
            'hero_secondary_cta_url' => trim((string) ($raw['hero_secondary_cta_url'] ?? '')),
            'auth_notice' => trim((string) ($raw['auth_notice'] ?? '')),
            'show_features' => $this->toBool($raw['show_features'] ?? '1', true),
            'features_title' => $this->nonEmptyString($raw['features_title'] ?? null, 'Built for Tailors, Boutiques & Dry Cleaners'),
            'features_subtitle' => trim((string) ($raw['features_subtitle'] ?? 'All counter, workshop, billing, and customer communication tools in one unified platform.')),
            'features_items' => $this->decodeFeatureItems($raw['features_items'] ?? null, $this->defaultFeatureItems()),
            'show_workflows' => $this->toBool($raw['show_workflows'] ?? '1', true),
            'workflow_1_title' => $this->nonEmptyString($raw['workflow_1_title'] ?? null, 'Tailoring & Boutique Workflow'),
            'workflow_1_description' => trim((string) ($raw['workflow_1_description'] ?? 'Booked → In Cutting → Stitching → Trial Ready → Finishing / Press → Ready (Rack #) → Delivered.')),
            'workflow_2_title' => $this->nonEmptyString($raw['workflow_2_title'] ?? null, 'Dry Cleaning & Laundry Workflow'),
            'workflow_2_description' => trim((string) ($raw['workflow_2_description'] ?? 'Pre-wash stain photo check → Tag & Sort → Washing / Dry Clean → Steam Ironing → Packed / Ready → Delivered.')),
            'show_pricing' => $this->toBool($raw['show_pricing'] ?? '1', true),
            'pricing_title' => $this->nonEmptyString($raw['pricing_title'] ?? null, 'Simple SaaS Pricing'),
            'pricing_subtitle' => trim((string) ($raw['pricing_subtitle'] ?? 'Start with a 30-day free trial. Upgrade anytime.')),
            'pricing_cta_text' => $this->nonEmptyString($raw['pricing_cta_text'] ?? null, 'Start 30-Day Trial'),
            'footer_description' => trim((string) ($raw['footer_description'] ?? '')),
            'footer_links' => $this->decodeLinks($raw['footer_links'] ?? null, $this->defaultFooterLinks()),
            'contact_email' => trim((string) ($raw['contact_email'] ?? '')),
            'contact_phone' => trim((string) ($raw['contact_phone'] ?? '')),
            'contact_address' => trim((string) ($raw['contact_address'] ?? '')),
            'footer_copyright' => $footerCopyrightTemplate,
            'footer_copyright_rendered' => $footerCopyrightRendered,
            'footer_bottom_note' => trim((string) ($raw['footer_bottom_note'] ?? '')),
            'meta_description' => trim((string) ($raw['meta_description'] ?? '')),
        ];
    }

    /**
     * @return array<int, array{label: string, url: string}>
     */
    public function defaultHeaderLinks(): array
    {
        return [
            ['label' => 'Features', 'url' => '#features'],
            ['label' => 'Workflows', 'url' => '#workflows'],
            ['label' => 'Pricing', 'url' => '#pricing'],
        ];
    }

    /**
     * @return array<int, array{label: string, url: string}>
     */
    public function defaultFooterLinks(): array
    {
        return [
            ['label' => 'Features', 'url' => '#features'],
            ['label' => 'Workflows', 'url' => '#workflows'],
            ['label' => 'Pricing', 'url' => '#pricing'],
            ['label' => 'Sign In', 'url' => '/login'],
            ['label' => 'Register Shop', 'url' => '/register'],
        ];
    }

    /**
     * @return array<int, array{badge: string, title: string, description: string}>
     */
    public function defaultFeatureItems(): array
    {
        return [
            [
                'badge' => 'Counter POS',
                'title' => '30-Second Mixed Booking',
                'description' => 'Book tailoring, alteration, and dry-cleaning items in a single bill with instant advance, discount, and GST/Non-GST totals.',
            ],
            [
                'badge' => 'Measurement Book',
                'title' => 'Templates & Order Snapshots',
                'description' => 'Store multiple family profiles per mobile number with design reference photos and immutable order-time snapshots.',
            ],
            [
                'badge' => 'Garment Tags',
                'title' => 'Code-128 Barcode & QR Labels',
                'description' => 'Generate piece-level garment tags (`ORD-1001-1/3`) and scan with a USB scanner or camera to update workshop stages.',
            ],
            [
                'badge' => 'Workshop & Tailors',
                'title' => 'Piece-Rate Wage Ledger',
                'description' => 'Assign cutting/stitching/washing tasks to karigars, track completion, record advance payouts, and settle net balances.',
            ],
            [
                'badge' => 'Thermal & PDF',
                'title' => '58mm / 80mm & A4 Invoices',
                'description' => 'Print clean thermal bills on USB/Bluetooth printers or download GST-compliant A4/A5 PDF invoices in one click.',
            ],
            [
                'badge' => 'WhatsApp & Reports',
                'title' => 'English / Hinglish Alerts',
                'description' => 'Zero-cost click-to-WhatsApp receipts and Pro automated API alerts, plus daily Cash/UPI and Excel reports.',
            ],
        ];
    }

    public function storeBrandingAsset(UploadedFile $file, string $prefix): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
        $safeExt = in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'svg', 'ico'], true) ? $extension : 'png';
        $relativePath = sprintf('platform/branding/%s-%s.%s', $prefix, Str::uuid()->toString(), $safeExt);

        Storage::disk('public')->putFileAs(
            'platform/branding',
            $file,
            basename($relativePath)
        );

        return $relativePath;
    }

    public function deleteBrandingAsset(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk('public')->delete($path);
        }
    }

    public function purgeMailer(): void
    {
        try {
            if (app()->resolved('mail.manager')) {
                Mail::purge('smtp');
            }
        } catch (\Throwable) {
            // Safe no-op if mail manager is not bound or mocked.
        }
    }

    /**
     * @return array<string, bool>
     */
    public function configuredStatus(): array
    {
        $status = [];
        foreach (self::CONFIG_MAP as $key => $configPath) {
            $status[$key] = ! empty(config($configPath));
        }

        return $status;
    }

    private function setRuntimeConfig(string $key, string $configPath, mixed $value): void
    {
        if ($key === 'mail_port') {
            config([$configPath => (int) $value]);

            return;
        }

        if ($key === 'mail_encryption') {
            config([$configPath => (string) $value]);
            $this->applyMailEncryption((string) $value);

            return;
        }

        if ($key === 'site_name') {
            config([$configPath => (string) $value, 'app.name' => (string) $value]);

            return;
        }

        config([$configPath => $value]);
    }

    private function clearRuntimeConfig(string $key, string $configPath): void
    {
        if ($key === 'site_name') {
            config([$configPath => 'Stitch & Clean', 'app.name' => 'Stitch & Clean']);

            return;
        }

        if ($key === 'mail_encryption') {
            config([$configPath => null]);
            $this->applyMailEncryption('');

            return;
        }

        if ($key === 'mail_port') {
            config([$configPath => 2525]);

            return;
        }

        config([$configPath => null]);
    }

    private function applyMailEncryption(string $encryption): void
    {
        $normalized = strtolower(trim($encryption));

        if ($normalized === 'smtps' || $normalized === 'ssl') {
            config([
                'mail.mailers.smtp.scheme' => 'smtps',
                'mail.mailers.smtp.auto_tls' => true,
                'mail.mailers.smtp.require_tls' => false,
            ]);

            return;
        }

        if ($normalized === 'tls') {
            config([
                'mail.mailers.smtp.scheme' => 'smtp',
                'mail.mailers.smtp.auto_tls' => true,
                'mail.mailers.smtp.require_tls' => true,
            ]);

            return;
        }

        if ($normalized === 'none') {
            config([
                'mail.mailers.smtp.scheme' => 'smtp',
                'mail.mailers.smtp.auto_tls' => false,
                'mail.mailers.smtp.require_tls' => false,
            ]);

            return;
        }

        config([
            'mail.mailers.smtp.scheme' => null,
            'mail.mailers.smtp.auto_tls' => true,
            'mail.mailers.smtp.require_tls' => false,
        ]);
    }

    private function decryptSecret(string $value): string
    {
        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            // Preserve compatibility with pre-existing unencrypted rows until re-saved.
            return $value;
        }
    }

    private function nonEmptyString(mixed $value, string $fallback): string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : $fallback;
    }

    private function nullableString(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }

    private function toBool(mixed $value, bool $default): bool
    {
        if ($value === null || $value === '') {
            return $default;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $parsed ?? $default;
    }

    /**
     * @param  array<int, array{label: string, url: string}>  $defaults
     * @return array<int, array{label: string, url: string}>
     */
    private function decodeLinks(mixed $raw, array $defaults): array
    {
        if ($raw === null || $raw === '') {
            return $defaults;
        }

        $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        $links = [];
        foreach ($decoded as $item) {
            if (! is_array($item)) {
                continue;
            }
            $label = trim((string) ($item['label'] ?? ''));
            $url = trim((string) ($item['url'] ?? ''));
            if ($label !== '' && $url !== '') {
                $links[] = ['label' => $label, 'url' => $url];
            }
        }

        return $links;
    }

    /**
     * @param  array<int, array{badge: string, title: string, description: string}>  $defaults
     * @return array<int, array{badge: string, title: string, description: string}>
     */
    private function decodeFeatureItems(mixed $raw, array $defaults): array
    {
        if ($raw === null || $raw === '') {
            return $defaults;
        }

        $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        $items = [];
        foreach ($decoded as $item) {
            if (! is_array($item)) {
                continue;
            }
            $badge = trim((string) ($item['badge'] ?? ''));
            $title = trim((string) ($item['title'] ?? ''));
            $description = trim((string) ($item['description'] ?? ''));
            if ($title !== '') {
                $items[] = [
                    'badge' => $badge,
                    'title' => $title,
                    'description' => $description,
                ];
            }
        }

        return $items;
    }

    public function saasCurrency(): string
    {
        $configured = strtoupper(trim((string) config('stitch_clean.saas_currency', 'USD')));
        $supported = array_keys((array) config('stitch_clean.currencies', ['USD' => 'USD']));

        return in_array($configured, $supported, true) ? $configured : 'USD';
    }

    public function currencySymbol(?string $currency = null): string
    {
        $code = strtoupper(trim((string) ($currency ?: $this->saasCurrency())));
        $symbols = (array) config('stitch_clean.currency_symbols', []);

        return (string) ($symbols[$code] ?? ($code.' '));
    }

    public function isZeroDecimalCurrency(?string $currency = null): bool
    {
        $code = strtoupper(trim((string) ($currency ?: $this->saasCurrency())));
        $zeroDecimals = (array) config('stitch_clean.zero_decimal_currencies', []);

        return in_array($code, $zeroDecimals, true);
    }

    public function formatSaasPrice(float $amount, ?string $currency = null): string
    {
        $code = strtoupper(trim((string) ($currency ?: $this->saasCurrency())));
        $symbol = $this->currencySymbol($code);
        $hasFraction = ! $this->isZeroDecimalCurrency($code) && abs($amount - round($amount)) >= 0.005;
        $decimals = $hasFraction ? 2 : 0;

        return $symbol.number_format($amount, $decimals);
    }
}
