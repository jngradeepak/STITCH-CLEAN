<?php

namespace App\Modules\OrdersPOS\Services;

use App\Modules\AuthTenant\Models\Branch;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\Catalog\Models\Service;
use App\Modules\Customers\Models\Customer;
use App\Modules\Measurements\Models\CustomerMeasurement;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\OrdersPOS\Models\OrderItem;
use App\Modules\OrdersPOS\Models\OrderItemPhoto;
use App\Modules\OrdersPOS\Models\OrderStatusLog;
use App\Modules\PaymentsBilling\Models\Payment;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Modules\WorkshopKarigar\Models\KarigarAssignment;
use App\Support\Media\CompressedImageService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Books tailoring, alteration, dry-cleaning, and mixed Counter POS orders atomically.
 */
class OrderBookingService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly CompressedImageService $imageService,
        private readonly SubscriptionService $subscriptionService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<int, UploadedFile>>  $itemPhotosByIndex
     */
    public function book(array $data, ?int $userId = null, array $itemPhotosByIndex = []): Order
    {
        $companyId = (int) $this->tenantContext->companyId();
        $company = Company::query()->findOrFail($companyId);

        $this->subscriptionService->assertCanCreateOrder($company);

        return DB::transaction(function () use ($company, $companyId, $data, $userId, $itemPhotosByIndex): Order {
            $customer = $this->resolveCustomer($data);
            $branchId = $data['branch_id']
                ?? $this->tenantContext->branchId()
                ?? Branch::query()->where('is_default', true)->value('id');

            $isUrgent = (bool) ($data['is_urgent'] ?? false);
            $itemsInput = $data['items'];
            $itemCount = count($itemsInput);
            $orderNumber = $this->nextOrderNumber($company);

            $subtotal = 0.0;
            $preparedItems = [];

            foreach (array_values($itemsInput) as $index => $itemInput) {
                $service = ! empty($itemInput['service_id'])
                    ? Service::query()->with('category')->find($itemInput['service_id'])
                    : null;

                $quantity = max(1, (int) ($itemInput['quantity'] ?? 1));
                $unitPrice = isset($itemInput['unit_price']) && $itemInput['unit_price'] !== ''
                    ? (float) $itemInput['unit_price']
                    : (float) ($isUrgent ? ($service?->urgent_price ?? 0) : ($service?->base_price ?? 0));
                $addonPrice = (float) ($itemInput['addon_price'] ?? 0);
                $lineTotal = round(($unitPrice + $addonPrice) * $quantity, 2);

                $subtotal += $lineTotal;

                $snapshot = null;
                if (! empty($itemInput['customer_measurement_id'])) {
                    $measurement = CustomerMeasurement::query()
                        ->with('template')
                        ->where('customer_id', $customer->id)
                        ->find($itemInput['customer_measurement_id']);
                    $snapshot = $measurement?->toOrderSnapshot();
                }

                $preparedItems[] = [
                    'index' => $index,
                    'service_id' => $service?->id,
                    'item_tag_code' => sprintf('%s-%d/%d', $orderNumber, $index + 1, $itemCount),
                    'garment_name' => trim((string) ($itemInput['garment_name'] ?? $service?->name ?? 'Garment')),
                    'service_type' => $itemInput['service_type'] ?? $service?->category?->service_type ?? 'tailoring',
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'addon_price' => $addonPrice,
                    'total_price' => $lineTotal,
                    'measurement_snapshot_json' => $snapshot,
                    'color_brand' => $itemInput['color_brand'] ?? null,
                    'stain_notes' => $itemInput['stain_notes'] ?? null,
                    'instructions' => $itemInput['instructions'] ?? null,
                    'photo_type' => $itemInput['photo_type'] ?? 'stain_before',
                ];
            }

            $subtotal = round($subtotal, 2);
            $discount = min($subtotal, max(0.0, (float) ($data['discount'] ?? 0)));
            $taxable = max(0.0, $subtotal - $discount);
            $taxRate = $company->taxEnabled() ? (float) ($data['tax_rate'] ?? $company->defaultTaxRate()) : 0.0;
            $taxAmount = round($taxable * ($taxRate / 100), 2);
            $totalAmount = round($taxable + $taxAmount, 2);
            $paidAmount = min($totalAmount, max(0.0, (float) ($data['advance_amount'] ?? 0)));
            $balanceAmount = round(max(0.0, $totalAmount - $paidAmount), 2);

            $order = Order::query()->create([
                'branch_id' => $branchId,
                'customer_id' => $customer->id,
                'order_number' => $orderNumber,
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'trial_date' => $data['trial_date'] ?? null,
                'delivery_date' => $data['delivery_date'] ?? now()->addDays(3)->toDateString(),
                'is_urgent' => $isUrgent,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'balance_amount' => $balanceAmount,
                'rack_location' => $data['rack_location'] ?? null,
                'status' => OrderStatus::BOOKED->value,
                'created_by' => $userId,
            ]);

            foreach ($preparedItems as $prepared) {
                $itemIndex = $prepared['index'];
                $photoType = $prepared['photo_type'];
                unset($prepared['index'], $prepared['photo_type']);

                $orderItem = OrderItem::query()->create([
                    ...$prepared,
                    'order_id' => $order->id,
                    'status' => OrderStatus::BOOKED->value,
                ]);

                $uploadedFiles = $itemPhotosByIndex[$itemIndex] ?? [];
                if ($uploadedFiles !== []) {
                    $paths = $this->imageService->storeMany($companyId, 'orders', $uploadedFiles);
                    foreach ($paths as $path) {
                        OrderItemPhoto::query()->create([
                            'order_item_id' => $orderItem->id,
                            'photo_type' => $photoType,
                            'file_path' => $path,
                            'uploaded_by' => $userId,
                        ]);
                    }
                }
            }

            OrderStatusLog::query()->create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => OrderStatus::BOOKED->value,
                'changed_by' => $userId,
                'notes' => 'Order booked at counter.',
            ]);

            if ($paidAmount > 0) {
                Payment::query()->create([
                    'order_id' => $order->id,
                    'amount' => $paidAmount,
                    'payment_mode' => $data['payment_mode'] ?? 'cash',
                    'transaction_ref' => $data['transaction_ref'] ?? null,
                    'payment_type' => $balanceAmount <= 0 ? 'balance' : 'advance',
                    'received_by' => $userId,
                    'paid_at' => now(),
                ]);
            }

            $customer->increment('total_orders');

            return $order->load(['customer', 'branch', 'items.photos', 'payments']);
        });
    }

    /**
     * Update an existing order's customer, dates, items, and recalculated financials.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<int, UploadedFile>>  $itemPhotosByIndex
     */
    public function update(Order $order, array $data, ?int $userId = null, array $itemPhotosByIndex = []): Order
    {
        $companyId = (int) $this->tenantContext->companyId();
        $company = Company::query()->findOrFail($companyId);

        return DB::transaction(function () use ($company, $companyId, $order, $data, $userId, $itemPhotosByIndex): Order {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);
            $previousCustomerId = (int) $lockedOrder->customer_id;
            $customer = Customer::query()->findOrFail((int) $data['customer_id']);

            $branchId = $data['branch_id']
                ?? $lockedOrder->branch_id
                ?? $this->tenantContext->branchId()
                ?? Branch::query()->where('is_default', true)->value('id');

            $isUrgent = (bool) ($data['is_urgent'] ?? false);
            $itemsInput = array_values($data['items']);
            $itemCount = count($itemsInput);
            $existingItemsById = $lockedOrder->items->keyBy('id');
            $keptItemIds = [];

            $subtotal = 0.0;
            $preparedRows = [];

            foreach ($itemsInput as $index => $itemInput) {
                $existingId = ! empty($itemInput['id']) ? (int) $itemInput['id'] : null;
                $existingItem = $existingId ? $existingItemsById->get($existingId) : null;

                $service = ! empty($itemInput['service_id'])
                    ? Service::query()->with('category')->find($itemInput['service_id'])
                    : null;

                $quantity = max(1, (int) ($itemInput['quantity'] ?? 1));
                $unitPrice = isset($itemInput['unit_price']) && $itemInput['unit_price'] !== ''
                    ? (float) $itemInput['unit_price']
                    : (float) ($isUrgent ? ($service?->urgent_price ?? 0) : ($service?->base_price ?? 0));
                $addonPrice = (float) ($itemInput['addon_price'] ?? 0);
                $lineTotal = round(($unitPrice + $addonPrice) * $quantity, 2);
                $subtotal += $lineTotal;

                $snapshot = null;
                $selectedMeasurementId = ! empty($itemInput['customer_measurement_id'])
                    ? (int) $itemInput['customer_measurement_id']
                    : null;

                if ($selectedMeasurementId !== null) {
                    $existingMeasurementId = $existingItem?->measurement_snapshot_json['measurement_id'] ?? null;
                    if (
                        $existingItem !== null
                        && $previousCustomerId === (int) $customer->id
                        && (int) $existingMeasurementId === $selectedMeasurementId
                    ) {
                        $snapshot = $existingItem->measurement_snapshot_json;
                    } else {
                        $measurement = CustomerMeasurement::query()
                            ->with('template')
                            ->where('customer_id', $customer->id)
                            ->find($selectedMeasurementId);
                        $snapshot = $measurement?->toOrderSnapshot();
                    }
                }

                if ($existingItem !== null) {
                    $keptItemIds[] = $existingItem->id;
                }

                $preparedRows[] = [
                    'index' => $index,
                    'existing_item' => $existingItem,
                    'photo_type' => $itemInput['photo_type'] ?? 'stain_before',
                    'payload' => [
                        'service_id' => $service?->id,
                        'item_tag_code' => sprintf('%s-%d/%d', $lockedOrder->order_number, $index + 1, $itemCount),
                        'garment_name' => trim((string) ($itemInput['garment_name'] ?? $service?->name ?? 'Garment')),
                        'service_type' => $itemInput['service_type'] ?? $service?->category?->service_type ?? 'tailoring',
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'addon_price' => $addonPrice,
                        'total_price' => $lineTotal,
                        'measurement_snapshot_json' => $snapshot,
                        'color_brand' => $itemInput['color_brand'] ?? null,
                        'stain_notes' => $itemInput['stain_notes'] ?? null,
                        'instructions' => $itemInput['instructions'] ?? null,
                    ],
                ];
            }

            $removedItemIds = $existingItemsById->keys()->diff($keptItemIds)->all();
            $removedPhotoPaths = [];
            if ($removedItemIds !== []) {
                $hasAssignedWork = KarigarAssignment::query()
                    ->whereIn('order_item_id', $removedItemIds)
                    ->exists();

                if ($hasAssignedWork) {
                    throw ValidationException::withMessages([
                        'items' => ['Cannot remove an item that already has karigar work assigned.'],
                    ]);
                }

                $removedPhotoPaths = OrderItemPhoto::query()
                    ->whereIn('order_item_id', $removedItemIds)
                    ->pluck('file_path')
                    ->all();

                $lockedOrder->items()->whereIn('id', $removedItemIds)->delete();
            }

            foreach ($preparedRows as $prepared) {
                /** @var OrderItem|null $existingItem */
                $existingItem = $prepared['existing_item'];

                if ($existingItem !== null) {
                    $existingItem->update($prepared['payload']);
                    $orderItem = $existingItem;
                } else {
                    $orderItem = OrderItem::query()->create([
                        ...$prepared['payload'],
                        'order_id' => $lockedOrder->id,
                        'status' => $lockedOrder->status,
                    ]);
                }

                $uploadedFiles = $itemPhotosByIndex[$prepared['index']] ?? [];
                if ($uploadedFiles !== []) {
                    $paths = $this->imageService->storeMany($companyId, 'orders', $uploadedFiles);
                    foreach ($paths as $path) {
                        OrderItemPhoto::query()->create([
                            'order_item_id' => $orderItem->id,
                            'photo_type' => $prepared['photo_type'],
                            'file_path' => $path,
                            'uploaded_by' => $userId,
                        ]);
                    }
                }
            }

            $subtotal = round($subtotal, 2);
            $discount = min($subtotal, max(0.0, (float) ($data['discount'] ?? 0)));
            $taxable = max(0.0, $subtotal - $discount);
            $taxRate = $company->taxEnabled() ? (float) ($data['tax_rate'] ?? $company->defaultTaxRate()) : 0.0;
            $taxAmount = round($taxable * ($taxRate / 100), 2);
            $totalAmount = round($taxable + $taxAmount, 2);
            $paidAmount = (float) $lockedOrder->paid_amount;

            if ($totalAmount + 0.01 < $paidAmount) {
                throw ValidationException::withMessages([
                    'items' => [
                        sprintf(
                            'Updated order total (%.2f) cannot be less than already paid amount (%.2f).',
                            $totalAmount,
                            $paidAmount
                        ),
                    ],
                ]);
            }

            $balanceAmount = round(max(0.0, $totalAmount - $paidAmount), 2);

            $lockedOrder->update([
                'branch_id' => $branchId,
                'customer_id' => $customer->id,
                'order_date' => $data['order_date'] ?? $lockedOrder->order_date,
                'trial_date' => $data['trial_date'] ?? null,
                'delivery_date' => $data['delivery_date'] ?? null,
                'is_urgent' => $isUrgent,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'balance_amount' => $balanceAmount,
                'rack_location' => $data['rack_location'] ?? null,
            ]);

            if ($previousCustomerId !== (int) $customer->id) {
                $previousCustomer = Customer::query()->find($previousCustomerId);
                if ($previousCustomer && (int) $previousCustomer->total_orders > 0) {
                    $previousCustomer->decrement('total_orders');
                }
                $customer->increment('total_orders');
            }

            if ($removedPhotoPaths !== []) {
                $this->imageService->deleteMany($removedPhotoPaths);
            }

            return $lockedOrder->fresh(['customer', 'branch', 'items.photos', 'payments']);
        });
    }

    public function delete(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);
            $itemIds = $lockedOrder->items->pluck('id')->all();

            if ($itemIds !== [] && KarigarAssignment::query()->whereIn('order_item_id', $itemIds)->exists()) {
                throw ValidationException::withMessages([
                    'order' => ['Cannot delete an order that already has karigar work assigned. Mark it Cancelled instead.'],
                ]);
            }

            if ((float) $lockedOrder->paid_amount > 0) {
                throw ValidationException::withMessages([
                    'order' => ['Cannot delete an order with recorded payments. Mark it Cancelled instead.'],
                ]);
            }

            $photoPaths = $itemIds !== []
                ? OrderItemPhoto::query()->whereIn('order_item_id', $itemIds)->pluck('file_path')->all()
                : [];

            $customer = Customer::query()->find($lockedOrder->customer_id);
            if ($customer && (int) $customer->total_orders > 0) {
                $customer->decrement('total_orders');
            }

            $lockedOrder->delete();

            if ($photoPaths !== []) {
                $this->imageService->deleteMany($photoPaths);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveCustomer(array $data): Customer
    {
        if (! empty($data['customer_id'])) {
            return Customer::query()->findOrFail($data['customer_id']);
        }

        $phone = trim((string) ($data['customer_phone'] ?? ''));
        $name = trim((string) ($data['customer_name'] ?? ''));

        if ($phone === '' || $name === '') {
            throw ValidationException::withMessages([
                'customer_id' => ['Select an existing customer or enter name and mobile number.'],
            ]);
        }

        return Customer::query()->firstOrCreate(
            ['phone' => $phone],
            ['name' => $name]
        );
    }

    private function nextOrderNumber(Company $company): string
    {
        $prefix = strtoupper($company->invoice_prefix ?: 'ORD');
        $latestNumber = Order::query()
            ->where('order_number', 'like', $prefix.'-%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('order_number');

        $nextSeq = 1001;

        if (is_string($latestNumber) && preg_match('/-(\d+)$/', $latestNumber, $matches)) {
            $nextSeq = max(1001, ((int) $matches[1]) + 1);
        }

        return sprintf('%s-%d', $prefix, $nextSeq);
    }
}
