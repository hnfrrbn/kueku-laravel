<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promo;
use App\Models\StoreSetting;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

class OrderSlotService
{
    /**
     * Cancel unpaid orders whose 30-minute payment window has expired and restore their product slots.
     */
    public function expireOverdueOrders(): int
    {
        $now = CarbonImmutable::now();

        $expiredOrderIds = Order::query()
            ->where('status', OrderStatus::MenungguBayar->value)
            ->whereNull('payment_confirmed_at')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->pluck('id');

        $count = 0;
        foreach ($expiredOrderIds as $orderId) {
            $didCancel = DB::transaction(function () use ($orderId): bool {
                /** @var Order|null $lockedOrder */
                $lockedOrder = Order::query()->whereKey($orderId)->lockForUpdate()->first();
                if ($lockedOrder === null) {
                    return false;
                }
                if (
                    $lockedOrder->status !== OrderStatus::MenungguBayar
                    || $lockedOrder->payment_confirmed_at !== null
                    || $lockedOrder->expires_at === null
                    || $lockedOrder->expires_at->isFuture()
                ) {
                    return false;
                }

                return $this->cancelLockedOrderAndRestoreSlots($lockedOrder);
            });

            if ($didCancel) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Validate a promo code (case-insensitive) against an order subtotal and buyer WhatsApp history.
     *
     * @return array{valid: bool, error?: string, promo?: Promo, discount_amount: int}
     */
    public function evaluatePromo(string $rawCode, int $subtotal, ?string $customerPhone = null): array
    {
        $normalized = mb_strtoupper(trim($rawCode));
        if ($normalized === '') {
            return [
                'valid' => false,
                'error' => 'Masukkan kode promo terlebih dahulu.',
                'discount_amount' => 0,
            ];
        }

        /** @var Promo|null $promo */
        $promo = Promo::query()
            ->whereRaw('UPPER(code) = ?', [$normalized])
            ->first();

        if ($promo === null || ! $promo->is_active) {
            return [
                'valid' => false,
                'error' => 'Kode promo tidak ditemukan atau sudah tidak aktif.',
                'discount_amount' => 0,
            ];
        }

        if ($normalized === 'KUEBARU' && trim((string) $customerPhone) !== '' && $this->hasPriorOrderForPhone((string) $customerPhone)) {
            return [
                'valid' => false,
                'error' => 'Kode promo KUEBARU hanya berlaku 1 kali untuk pesanan pertama (nomor WhatsApp ini sudah pernah memesan sebelumnya).',
                'discount_amount' => 0,
            ];
        }

        if ($subtotal < (int) $promo->min_purchase) {
            return [
                'valid' => false,
                'error' => sprintf(
                    'Minimal belanja untuk kode %s adalah Rp %s.',
                    $promo->code,
                    number_format((int) $promo->min_purchase, 0, ',', '.')
                ),
                'discount_amount' => 0,
            ];
        }

        return [
            'valid' => true,
            'promo' => $promo,
            'discount_amount' => $promo->calculateDiscount($subtotal),
        ];
    }

    /**
     * Check whether a normalized WhatsApp number already has a non-cancelled order.
     */
    public function hasPriorOrderForPhone(string $rawPhone): bool
    {
        $target62 = Order::normalizePhoneTo62($rawPhone);
        if (strlen($target62) < 6) {
            return false;
        }

        $existingPhones = Order::query()
            ->where('status', '!=', OrderStatus::Dibatalkan->value)
            ->pluck('customer_phone');

        foreach ($existingPhones as $phone) {
            if (Order::normalizePhoneTo62((string) $phone) === $target62) {
                return true;
            }
        }

        return false;
    }

    /**
     * Create a new storefront or manual admin order and deduct product slots atomically.
     *
     * @param  array<string, mixed>  $payload
     */
    public function createOrder(array $payload, bool $isManual = false): Order
    {
        $this->expireOverdueOrders();

        $settings = StoreSetting::current();
        $deliveryMethod = ($payload['delivery_method'] ?? '') === 'Kurir Instan'
            ? 'Kurir Instan'
            : 'Ambil di Rumah';

        $deliveryDate = (string) ($payload['delivery_date'] ?? '');
        if (! $isManual) {
            $cutoff = $settings->poCutoffInfo();
            if ($deliveryDate < $cutoff['min_delivery_date']) {
                $msg = $cutoff['is_after_cutoff']
                    ? sprintf(
                        'Sudah melewati pukul %s WIB, slot oven besok sudah ditutup. Pilih tanggal paling cepat mulai %s.',
                        $cutoff['cutoff_hour_display'],
                        $cutoff['min_delivery_date_label']
                    )
                    : sprintf(
                        'Pesanan dibuat minimal H-1. Pilih tanggal paling cepat mulai %s.',
                        $cutoff['min_delivery_date_label']
                    );
                throw new DomainException($msg);
            }
        }

        $requestedItems = $payload['items'] ?? [];
        if (! is_array($requestedItems) || count($requestedItems) === 0) {
            throw new DomainException('Keranjang pesanan masih kosong.');
        }

        $initialStatus = $isManual && ($payload['initial_status'] ?? '') === OrderStatus::Diproses->value
            ? OrderStatus::Diproses
            : OrderStatus::MenungguBayar;

        $paymentMethod = in_array(($payload['payment_method'] ?? ''), ['QRIS', 'SeaBank'], true)
            ? (string) $payload['payment_method']
            : 'QRIS';

        return DB::transaction(function () use ($payload, $requestedItems, $settings, $deliveryMethod, $deliveryDate, $initialStatus, $paymentMethod, $isManual): Order {
            $productIds = collect($requestedItems)
                ->pluck('product_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            $lockedProducts = Product::query()
                ->whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $cumulativeQty = [];
            $verifiedItems = [];
            $subtotal = 0;

            foreach ($requestedItems as $reqItem) {
                $productId = (int) ($reqItem['product_id'] ?? 0);
                $qty = max(0, (int) ($reqItem['quantity'] ?? 0));

                /** @var Product|null $product */
                $product = $lockedProducts->get($productId);
                if ($product === null) {
                    throw new DomainException("Produk dengan ID {$productId} tidak ditemukan.");
                }
                if (! $product->is_active) {
                    throw new DomainException("Maaf, menu \"{$product->name}\" sedang tidak aktif / habis.");
                }

                $minOrder = $isManual ? 1 : max(1, (int) $product->min_order);
                if ($qty < $minOrder) {
                    throw new DomainException("Minimal pemesanan untuk \"{$product->name}\" adalah {$minOrder} pcs/box.");
                }

                $cumulativeQty[$productId] = ($cumulativeQty[$productId] ?? 0) + $qty;
                $remainingSlot = max(0, (int) $product->remaining_slot);
                if ($cumulativeQty[$productId] > $remainingSlot) {
                    throw new DomainException(
                        $remainingSlot === 0
                            ? "Maaf, slot kue untuk \"{$product->name}\" sudah habis."
                            : "Maaf, sisa slot \"{$product->name}\" hanya tersisa {$remainingSlot} saja."
                    );
                }

                $variants = $product->variants ?? [];
                $toppings = $product->toppings ?? [];

                $variantId = (string) ($reqItem['variant_id'] ?? '');
                $variantLabel = (string) ($reqItem['variant_name'] ?? $reqItem['variant_label'] ?? '');
                $chosenVariant = collect($variants)->first(
                    static fn (array $v): bool => ($variantId !== '' && ($v['id'] ?? '') === $variantId)
                        || ($variantLabel !== '' && ($v['label'] ?? '') === $variantLabel)
                ) ?? ($variants[0] ?? ['label' => 'Reguler', 'price' => (int) $product->base_price]);

                $toppingNameInput = (string) ($reqItem['topping_name'] ?? $reqItem['topping_label'] ?? 'Original');
                $chosenTopping = collect($toppings)->first(
                    static fn (array $t): bool => ($t['name'] ?? '') === $toppingNameInput
                ) ?? ($toppings[0] ?? ['name' => 'Original', 'extra_price' => 0]);

                $unitPrice = (int) ($chosenVariant['price'] ?? 0)
                    + (int) ($chosenTopping['extra_price'] ?? $chosenTopping['extraPrice'] ?? 0);
                $lineSubtotal = $unitPrice * $qty;
                $subtotal += $lineSubtotal;

                $verifiedItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'variant_name' => (string) ($chosenVariant['label'] ?? 'Reguler'),
                    'topping_name' => (string) ($chosenTopping['name'] ?? 'Original'),
                    'note' => trim((string) ($reqItem['note'] ?? '')),
                    'quantity' => $qty,
                    'price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $appliedPromoCode = null;
            $discountAmount = 0;
            $rawPromo = trim((string) ($payload['promo_code'] ?? ''));

            if ($rawPromo !== '') {
                $promoResult = $this->evaluatePromo($rawPromo, $subtotal, (string) ($payload['customer_phone'] ?? ''));
                if (! $promoResult['valid']) {
                    throw new DomainException((string) ($promoResult['error'] ?? 'Kode promo tidak valid.'));
                }
                /** @var Promo $promo */
                $promo = $promoResult['promo'];
                $appliedPromoCode = $promo->code;
                $discountAmount = $promoResult['discount_amount'];
                $promo->increment('used_count');
            }

            $shippingCost = ($deliveryMethod === 'Kurir Instan' && $subtotal < (int) $settings->free_shipping_min)
                ? (int) $settings->courier_fee
                : 0;

            $totalAmount = max(0, $subtotal - $discountAmount + $shippingCost);

            $year = CarbonImmutable::now('Asia/Jakarta')->year;
            $nextNumber = $this->nextOrderSequence($year);
            $orderCode = sprintf('KUE-%d-%03d', $year, $nextNumber);

            $isConfirmed = $initialStatus !== OrderStatus::MenungguBayar;
            $now = CarbonImmutable::now();

            /** @var Order $order */
            $order = Order::query()->create([
                'order_code' => $orderCode,
                'customer_name' => trim((string) $payload['customer_name']),
                'customer_phone' => trim((string) $payload['customer_phone']),
                'delivery_method' => $deliveryMethod,
                'delivery_date' => $deliveryDate,
                'delivery_session' => (string) $payload['delivery_session'],
                'address' => trim((string) ($payload['address'] ?? ''))
                    ?: ($deliveryMethod === 'Ambil di Rumah' ? 'Ambil langsung di Dapur Ibu Kueku' : 'Konfirmasi alamat via WhatsApp'),
                'greeting_card' => trim((string) ($payload['greeting_card'] ?? '')) ?: null,
                'payment_method' => $paymentMethod,
                'promo_code' => $appliedPromoCode,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'shipping_cost' => $shippingCost,
                'total_amount' => $totalAmount,
                'status' => $initialStatus,
                'payment_confirmed_at' => $isConfirmed ? $now : null,
                'expires_at' => $isConfirmed ? null : $now->addMinutes(30),
                'slot_deducted' => true,
            ]);

            foreach ($verifiedItems as $itemData) {
                $order->items()->create($itemData);
            }

            foreach ($cumulativeQty as $productId => $qtyToDeduct) {
                /** @var Product $product */
                $product = $lockedProducts->get($productId);
                $product->update([
                    'remaining_slot' => max(0, (int) $product->remaining_slot - $qtyToDeduct),
                ]);
            }

            return $order->load('items');
        });
    }

    /**
     * Mark that the buyer clicked "Kirim Bukti & Konfirmasi via WhatsApp".
     */
    public function confirmBuyerWhatsApp(Order $order, ?string $paymentMethod = null): Order
    {
        $this->expireOverdueOrders();

        return DB::transaction(function () use ($order, $paymentMethod): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === OrderStatus::Dibatalkan) {
                throw new DomainException('Waktu pembayaran telah habis atau pesanan ini sudah dibatalkan. Silakan buat pesanan baru.');
            }

            if (! $lockedOrder->slot_deducted) {
                $this->deductLockedOrderSlots($lockedOrder);
            }

            $validMethod = in_array($paymentMethod, ['QRIS', 'SeaBank'], true)
                ? $paymentMethod
                : $lockedOrder->payment_method;

            $lockedOrder->update([
                'payment_method' => $validMethod,
                'payment_confirmed_at' => $lockedOrder->payment_confirmed_at ?? CarbonImmutable::now(),
                'slot_deducted' => true,
            ]);

            return $lockedOrder->fresh(['items']) ?? $lockedOrder;
        });
    }

    /**
     * Expire an order immediately if its 30-minute timer elapsed on the client.
     */
    public function expireOrderOnTimeout(Order $order): Order
    {
        DB::transaction(function () use ($order): void {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->first();
            if ($lockedOrder === null) {
                return;
            }
            if (
                $lockedOrder->status === OrderStatus::MenungguBayar
                && $lockedOrder->payment_confirmed_at === null
            ) {
                $this->cancelLockedOrderAndRestoreSlots($lockedOrder);
            }
        });

        return $order->fresh(['items']) ?? $order;
    }

    /**
     * Update an order's status from admin with automatic slot deduction/restoration.
     */
    public function updateOrderStatus(Order $order, OrderStatus $nextStatus): Order
    {
        return DB::transaction(function () use ($order, $nextStatus): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $wasCancelled = $lockedOrder->status === OrderStatus::Dibatalkan;
            $isNowCancelled = $nextStatus === OrderStatus::Dibatalkan;

            if (! $wasCancelled && $isNowCancelled) {
                $this->cancelLockedOrderAndRestoreSlots($lockedOrder);

                return $lockedOrder->fresh(['items']) ?? $lockedOrder;
            }

            if ($wasCancelled && ! $isNowCancelled) {
                $this->deductLockedOrderSlots($lockedOrder);
                if ($lockedOrder->promo_code !== null) {
                    Promo::query()
                        ->whereRaw('UPPER(code) = ?', [mb_strtoupper($lockedOrder->promo_code)])
                        ->increment('used_count');
                }
            } elseif (! $lockedOrder->slot_deducted) {
                $this->deductLockedOrderSlots($lockedOrder);
            }

            $updates = [
                'status' => $nextStatus,
                'slot_deducted' => true,
            ];

            if ($nextStatus->isRevenueConfirmed()) {
                $updates['payment_confirmed_at'] = $lockedOrder->payment_confirmed_at ?? CarbonImmutable::now();
                $updates['expires_at'] = null;
            } elseif ($nextStatus === OrderStatus::MenungguBayar && $lockedOrder->expires_at === null) {
                $updates['expires_at'] = CarbonImmutable::now()->addMinutes(30);
            }

            $lockedOrder->update($updates);

            return $lockedOrder->fresh(['items']) ?? $lockedOrder;
        });
    }

    /**
     * Delete an order and restore reserved slots if the order wasn't completed or already cancelled.
     */
    public function deleteOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->first();
            if ($lockedOrder === null) {
                return;
            }

            if ($lockedOrder->slot_deducted && $lockedOrder->status !== OrderStatus::Selesai) {
                $this->restoreLockedOrderSlots($lockedOrder);
            }

            if (
                $lockedOrder->promo_code !== null
                && $lockedOrder->status !== OrderStatus::Dibatalkan
                && $lockedOrder->status !== OrderStatus::Selesai
            ) {
                $this->decrementPromoUsage($lockedOrder->promo_code);
            }

            $lockedOrder->delete();
        });
    }

    /**
     * Cancel a locked order, restore slots if deducted, and decrement promo usage.
     */
    private function cancelLockedOrderAndRestoreSlots(Order $lockedOrder): bool
    {
        if ($lockedOrder->status === OrderStatus::Dibatalkan) {
            return false;
        }

        if ($lockedOrder->slot_deducted) {
            $this->restoreLockedOrderSlots($lockedOrder);
        }

        $lockedOrder->update([
            'status' => OrderStatus::Dibatalkan,
            'slot_deducted' => false,
        ]);

        if ($lockedOrder->promo_code !== null) {
            $this->decrementPromoUsage($lockedOrder->promo_code);
        }

        return true;
    }

    /**
     * Restore product remaining_slot quantities for a locked order.
     */
    private function restoreLockedOrderSlots(Order $lockedOrder): void
    {
        $items = $lockedOrder->items()->get();
        foreach ($items as $item) {
            if ($item->product_id === null) {
                continue;
            }
            /** @var Product|null $product */
            $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->first();
            if ($product !== null) {
                $product->update([
                    'remaining_slot' => (int) $product->remaining_slot + (int) $item->quantity,
                ]);
            }
        }
    }

    /**
     * Deduct product remaining_slot quantities for a locked order if not already deducted.
     */
    private function deductLockedOrderSlots(Order $lockedOrder): void
    {
        if ($lockedOrder->slot_deducted) {
            return;
        }

        $items = $lockedOrder->items()->get();
        $qtyByProduct = [];
        foreach ($items as $item) {
            if ($item->product_id === null) {
                continue;
            }
            $qtyByProduct[$item->product_id] = ($qtyByProduct[$item->product_id] ?? 0) + (int) $item->quantity;
        }

        if (count($qtyByProduct) === 0) {
            return;
        }

        $lockedProducts = Product::query()
            ->whereIn('id', array_keys($qtyByProduct))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($qtyByProduct as $productId => $qty) {
            /** @var Product|null $product */
            $product = $lockedProducts->get($productId);
            if ($product === null) {
                continue;
            }
            if ((int) $product->remaining_slot < $qty) {
                throw new DomainException("Sisa slot untuk \"{$product->name}\" tidak mencukupi untuk mengaktifkan kembali pesanan ini.");
            }
        }

        foreach ($qtyByProduct as $productId => $qty) {
            /** @var Product|null $product */
            $product = $lockedProducts->get($productId);
            if ($product !== null) {
                $product->update([
                    'remaining_slot' => max(0, (int) $product->remaining_slot - $qty),
                ]);
            }
        }
    }

    /**
     * Decrement promo used_count safely without going below zero.
     */
    private function decrementPromoUsage(string $promoCode): void
    {
        /** @var Promo|null $promo */
        $promo = Promo::query()
            ->whereRaw('UPPER(code) = ?', [mb_strtoupper($promoCode)])
            ->lockForUpdate()
            ->first();

        if ($promo !== null && (int) $promo->used_count > 0) {
            $promo->decrement('used_count');
        }
    }

    /**
     * Generate the next sequential order number for the current year.
     */
    private function nextOrderSequence(int $year): int
    {
        $prefix = "KUE-{$year}-";
        $latestCode = Order::query()
            ->where('order_code', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('order_code');

        if (is_string($latestCode) && preg_match('/-(\d+)$/', $latestCode, $matches) === 1) {
            return ((int) $matches[1]) + 1;
        }

        $maxId = (int) (Order::query()->max('id') ?? 0);

        return $maxId + 1;
    }
}
