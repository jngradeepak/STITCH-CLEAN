<?php

namespace App\Modules\WhatsAppNotifications\Services;

use App\Modules\AuthTenant\Models\Company;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\WhatsAppNotifications\Enums\NotificationEvent;

/**
 * Builds English and Hinglish WhatsApp receipts/alerts and wa.me click-to-send URLs.
 */
class WhatsAppMessageBuilder
{
    public function buildMessage(Order $order, Company $company, NotificationEvent $event, string $locale = 'en'): string
    {
        $order->loadMissing(['customer', 'items']);

        $customerName = $order->customer?->name ?? 'Customer';
        $currency = $company->currency;
        $total = number_format((float) $order->total_amount, 2);
        $balance = number_format((float) $order->balance_amount, 2);
        $delivery = $order->delivery_date?->format('d M Y') ?? '-';
        $itemsSummary = $order->items
            ->map(fn ($item): string => "{$item->garment_name} (x{$item->quantity})")
            ->implode(', ');

        if ($locale === 'hi') {
            $headline = match ($event) {
                NotificationEvent::ORDER_BOOKED => "Namaste {$customerName} ji! {$company->name} par aapka order *{$order->order_number}* book ho gaya hai.",
                NotificationEvent::TRIAL_READY => "Namaste {$customerName} ji! Aapka order *{$order->order_number}* fitting/trial ke liye ready hai.",
                NotificationEvent::ORDER_READY => "Namaste {$customerName} ji! Aapka order *{$order->order_number}* delivery ke liye ready hai"
                    .($order->rack_location ? " (Rack: {$order->rack_location})" : '').'.',
                NotificationEvent::PAYMENT_REMINDER => "Namaste {$customerName} ji! Order *{$order->order_number}* ka balance reminder.",
            };

            return trim(
                "{$headline}\n"
                .($itemsSummary !== '' ? "Items: {$itemsSummary}\n" : '')
                ."Total: {$currency} {$total} | Balance Due: {$currency} {$balance}\n"
                ."Delivery Date: {$delivery}\n"
                ."Track Order: {$order->trackingUrl()}\n"
                ."Dhanyavaad - {$company->name}"
            );
        }

        $headline = match ($event) {
            NotificationEvent::ORDER_BOOKED => "Hello {$customerName}, thank you for choosing {$company->name}! Your order *{$order->order_number}* is booked.",
            NotificationEvent::TRIAL_READY => "Hello {$customerName}, your order *{$order->order_number}* at {$company->name} is ready for trial/fitting.",
            NotificationEvent::ORDER_READY => "Hello {$customerName}, your order *{$order->order_number}* at {$company->name} is READY for pickup"
                .($order->rack_location ? " (Rack: {$order->rack_location})" : '').'.',
            NotificationEvent::PAYMENT_REMINDER => "Hello {$customerName}, gentle payment reminder for order *{$order->order_number}* at {$company->name}.",
        };

        return trim(
            "{$headline}\n"
            .($itemsSummary !== '' ? "Items: {$itemsSummary}\n" : '')
            ."Total: {$currency} {$total} | Balance Due: {$currency} {$balance}\n"
            ."Delivery Date: {$delivery}\n"
            ."Track Order: {$order->trackingUrl()}"
        );
    }

    public function buildClickToSendUrl(Order $order, Company $company, NotificationEvent $event, string $locale = 'en'): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $order->customer?->phone);

        if ($digits === '' || $digits === null) {
            return null;
        }

        // Prefix India code 91 for standard 10-digit local numbers.
        if (strlen($digits) === 10) {
            $digits = '91'.$digits;
        }

        $message = $this->buildMessage($order, $company, $event, $locale);

        return "https://wa.me/{$digits}?text=".rawurlencode($message);
    }
}
