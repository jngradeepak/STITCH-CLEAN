<?php

namespace App\Modules\AuthTenant\Services;

use App\Modules\AuthTenant\Models\PlatformSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

/**
 * Manages DB-backed platform & payment gateway overrides over .env defaults.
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
        'self_hosted_license_key' => 'stitch_clean.self_hosted_license_key',
        'razorpay_key' => 'stitch_clean.gateways.razorpay.key',
        'razorpay_secret' => 'stitch_clean.gateways.razorpay.secret',
        'razorpay_webhook_secret' => 'stitch_clean.gateways.razorpay.webhook_secret',
        'stripe_key' => 'stitch_clean.gateways.stripe.key',
        'stripe_secret' => 'stitch_clean.gateways.stripe.secret',
        'stripe_webhook_secret' => 'stitch_clean.gateways.stripe.webhook_secret',
        'whatsapp_api_url' => 'stitch_clean.whatsapp.api_url',
        'whatsapp_api_token' => 'stitch_clean.whatsapp.api_token',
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

                    config([self::CONFIG_MAP[$key] => $resolvedValue]);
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
                config([$configPath => $rawValue]);
            } elseif (! $isSecret) {
                config([$configPath => null]);
            }
        }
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
}
