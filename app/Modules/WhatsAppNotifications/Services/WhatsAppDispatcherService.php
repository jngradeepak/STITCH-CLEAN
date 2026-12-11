<?php

namespace App\Modules\WhatsAppNotifications\Services;

use App\Modules\AuthTenant\Models\Company;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\WhatsAppNotifications\Enums\NotificationEvent;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Dispatches automated WhatsApp API alerts when enabled on the tenant's plan,
 * or returns a zero-cost click-to-send link otherwise.
 */
class WhatsAppDispatcherService
{
    public function __construct(
        private readonly WhatsAppMessageBuilder $builder,
    ) {}

    /**
     * @return array{mode: string, sent: bool, url: ?string, message: string}
     */
    public function notifyOrderEvent(Order $order, NotificationEvent $event, string $locale = 'en'): array
    {
        $company = Company::query()->with('activeSubscription.plan')->findOrFail($order->company_id);
        $message = $this->builder->buildMessage($order, $company, $event, $locale);
        $clickUrl = $this->builder->buildClickToSendUrl($order, $company, $event, $locale);

        $isSelfHosted = config('stitch_clean.deployment_mode') === 'self_hosted';
        $planAllowsApi = $isSelfHosted || (bool) ($company->activeSubscription?->plan?->whatsapp_api_enabled ?? false);
        $apiUrl = config('stitch_clean.whatsapp.api_url');
        $apiToken = config('stitch_clean.whatsapp.api_token');

        if (! $planAllowsApi || empty($apiUrl) || empty($apiToken)) {
            return [
                'mode' => 'click_to_send',
                'sent' => false,
                'url' => $clickUrl,
                'message' => $message,
            ];
        }

        $digits = $company->normalizeWhatsAppPhone($order->customer?->phone);
        if ($digits === null) {
            return [
                'mode' => 'click_to_send',
                'sent' => false,
                'url' => $clickUrl,
                'message' => $message,
            ];
        }

        try {
            $response = Http::withToken((string) $apiToken)
                ->timeout(8)
                ->post((string) $apiUrl, [
                    'messaging_product' => 'whatsapp',
                    'to' => $digits,
                    'type' => 'text',
                    'text' => ['body' => $message],
                ]);

            return [
                'mode' => 'api',
                'sent' => $response->successful(),
                'url' => $clickUrl,
                'message' => $message,
            ];
        } catch (\Throwable $e) {
            Log::warning('WhatsApp API dispatch failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'mode' => 'api',
                'sent' => false,
                'url' => $clickUrl,
                'message' => $message,
            ];
        }
    }
}
