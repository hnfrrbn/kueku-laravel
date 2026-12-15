<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StoreSetting;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderSlotService
{
    /**
     * @var array<int, string>
     */
    private const SHORT_MONTHS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /**
     * Format a single Indonesian short date (e.g. "16 Des 2026" or "16 Des").
     */
    public function formatShortIndonesianDate(CarbonImmutable $date, bool $withYear = true): string
    {
        $month = self::SHORT_MONTHS[$date->month] ?? $date->format('M');

        return $withYear
            ? "{$date->day} {$month} {$date->year}"
            : "{$date->day} {$month}";
    }

    /**
     * Compress consecutive dates cleanly (e.g. ["2026-12-16", "2026-12-17"] -> "16–17 Des 2026").
     *
     * @param  list<CarbonImmutable>  $dates
     */
    public function formatCompressedDateRanges(array $dates, bool $withYear = true): string
    {
        if (count($dates) === 0) {
            return '';
        }

        usort($dates, static fn (CarbonImmutable $a, CarbonImmutable $b): int => $a->timestamp <=> $b->timestamp);

        /** @var list<array{0: CarbonImmutable, 1: CarbonImmutable}> $groups */
        $groups = [];
        foreach ($dates as $curr) {
            $lastIdx = count($groups) - 1;
            if ($lastIdx >= 0 && $groups[$lastIdx][1]->addDay()->isSameDay($curr)) {
                $groups[$lastIdx][1] = $curr;
            } else {
                $groups[] = [$curr, $curr];
            }
        }

        $parts = [];
        foreach ($groups as [$start, $end]) {
            if ($start->isSameDay($end)) {
                $parts[] = $this->formatShortIndonesianDate($start, $withYear);
                continue;
            }

            $m1 = self::SHORT_MONTHS[$start->month] ?? $start->format('M');
            $m2 = self::SHORT_MONTHS[$end->month] ?? $end->format('M');

            if ($start->year === $end->year && $start->month === $end->month) {
                $parts[] = $withYear
                    ? "{$start->day}–{$end->day} {$m1} {$start->year}"
                    : "{$start->day}–{$end->day} {$m1}";
            } elseif ($start->year === $end->year) {
                $parts[] = $withYear
                    ? "{$start->day} {$m1}–{$end->day} {$m2} {$start->year}"
                    : "{$start->day} {$m1}–{$end->day} {$m2}";
            } else {
                $parts[] = $withYear
                    ? "{$start->day} {$m1} {$start->year}–{$end->day} {$m2} {$end->year}"
                    : "{$start->day} {$m1}–{$end->day} {$m2}";
            }
        }

        return implode(', ', $parts);
    }

    /**
     * Compute remaining slots plus upcoming full-date ranges and next available PO date per product in one batched query.
     *
     * @param  Collection<int, Product>  $products
     * @return array<int, array{
     *     remaining_slot: int,
     *     is_default_full: bool,
     *     full_dates: list<string>,
     *     full_dates_label: string,
     *     full_dates_short_label: string,
     *     next_available_date: string|null,
     *     next_available_date_label: string|null,
     * }>
     */
    public function upcomingSlotMetadataForProducts(
        Collection $products,
        string $startDateIso,
        int $scanDays = 30,
        int $summaryWindowDays = 14
    ): array {
        if ($products->isEmpty()) {
            return [];
        }

        $startDate = CarbonImmutable::createFromFormat('Y-m-d', $startDateIso, 'Asia/Jakarta');
        if ($startDate === false) {
            $startDate = CarbonImmutable::now('Asia/Jakarta')->addDay()->startOfDay();
            $startDateIso = $startDate->format('Y-m-d');
        }
        $endDateIso = $startDate->addDays(max(1, $scanDays) - 1)->format('Y-m-d');

        $closedLookup = array_flip(StoreSetting::current()->closedDatesList());
        $productIds = $products->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
        $usedByProductAndDate = $this->usedQuantitiesByDateRange($startDateIso, $endDateIso, $productIds);

        $result = [];
        foreach ($products as $product) {
            $dailyQuota = max(0, (int) $product->daily_quota);
            $minOrder = max(1, (int) $product->min_order);
            $productUsedDates = $usedByProductAndDate[$product->id] ?? [];
            $defaultRemaining = max(0, $dailyQuota - ($productUsedDates[$startDateIso] ?? 0));

            if (! $product->is_active || $dailyQuota <= 0) {
                $result[$product->id] = [
                    'remaining_slot' => $defaultRemaining,
                    'is_default_full' => false,
                    'full_dates' => [],
                    'full_dates_label' => '',
                    'full_dates_short_label' => '',
                    'next_available_date' => null,
                    'next_available_date_label' => null,
                ];
                continue;
            }

            $requiredForOrder = min($dailyQuota, $minOrder);
            $isDateFull = static fn (int $rem): bool => $rem < $requiredForOrder;
            $isDefaultFull = $isDateFull($defaultRemaining);

            /** @var list<CarbonImmutable> $fullDateObjects */
            $fullDateObjects = [];
            $fullDatesIso = [];
            $nextAvailableCarbon = null;

            for ($i = 0; $i < $scanDays; $i++) {
                $currDate = $startDate->addDays($i);
                $currIso = $currDate->format('Y-m-d');
                if (isset($closedLookup[$currIso])) {
                    continue;
                }

                $remainingOnCurr = max(0, $dailyQuota - ($productUsedDates[$currIso] ?? 0));
                $currFull = $isDateFull($remainingOnCurr);

                if (! $currFull && $nextAvailableCarbon === null) {
                    $nextAvailableCarbon = $currDate;
                }

                if ($currFull && ($i < $summaryWindowDays || $nextAvailableCarbon === null)) {
                    $fullDateObjects[] = $currDate;
                    $fullDatesIso[] = $currIso;
                }
            }

            $result[$product->id] = [
                'remaining_slot' => $defaultRemaining,
                'is_default_full' => $isDefaultFull,
                'full_dates' => $fullDatesIso,
                'full_dates_label' => $this->formatCompressedDateRanges($fullDateObjects, true),
                'full_dates_short_label' => $this->formatCompressedDateRanges($fullDateObjects, false),
                'next_available_date' => $nextAvailableCarbon?->format('Y-m-d'),
                'next_available_date_label' => $nextAvailableCarbon !== null
                    ? $this->formatShortIndonesianDate($nextAvailableCarbon, true)
                    : null,
            ];
        }

        return $result;
    }

    /**
     * Sum active ordered quantities grouped by product_id and Y-m-d delivery_date across a date range.
     *
     * @param  list<int>  $productIds
     * @return array<int, array<string, int>>
     */
    private function usedQuantitiesByDateRange(string $startDateIso, string $endDateIso, array $productIds): array
    {
        if (count($productIds) === 0) {
            return [];
        }

        $now = CarbonImmutable::now('Asia/Jakarta');

        $rows = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereIn('order_items.product_id', $productIds)
            ->whereDate('orders.delivery_date', '>=', $startDateIso)
            ->whereDate('orders.delivery_date', '<=', $endDateIso)
            ->where('orders.status', '!=', OrderStatus::Dibatalkan->value)
            ->where(static function ($q) use ($now): void {
                $q->where('orders.status', '!=', OrderStatus::MenungguBayar->value)
                    ->orWhereNotNull('orders.payment_confirmed_at')
                    ->orWhereNull('orders.expires_at')
                    ->orWhere('orders.expires_at', '>', $now);
            })
            ->select([
                'order_items.product_id',
                'order_items.quantity',
                'orders.delivery_date',
            ])
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $pid = (int) $row->product_id;
            $dateIso = substr((string) $row->delivery_date, 0, 10);
            if ($dateIso === '') {
                continue;
            }
            $map[$pid][$dateIso] = ($map[$pid][$dateIso] ?? 0) + (int) $row->quantity;
        }

        return $map;
    }
    /**
     * Sum active (non-cancelled, non-expired) ordered quantities per product for a specific pickup date.
     *
     * @param  list<int>|null  $productIds
     * @return array<int, int>
     */
    public function usedQuantitiesByDate(string $deliveryDate, ?array $productIds = null, ?int $excludeOrderId = null): array
    {
        $now = CarbonImmutable::now('Asia/Jakarta');

        $query = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereNotNull('order_items.product_id')
            ->whereDate('orders.delivery_date', $deliveryDate)
            ->where('orders.status', '!=', OrderStatus::Dibatalkan->value)
            ->where(static function ($q) use ($now): void {
                $q->where('orders.status', '!=', OrderStatus::MenungguBayar->value)
                    ->orWhereNotNull('orders.payment_confirmed_at')
                    ->orWhereNull('orders.expires_at')
                    ->orWhere('orders.expires_at', '>', $now);
            });

        if ($productIds !== null) {
            if (count($productIds) === 0) {
                return [];
            }
            $query->whereIn('order_items.product_id', $productIds);
        }

        if ($excludeOrderId !== null) {
            $query->where('orders.id', '!=', $excludeOrderId);
        }

        $rows = $query
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id as product_id, SUM(order_items.quantity) as total_qty')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->product_id] = (int) $row->total_qty;
        }

        return $map;
    }

    /**
     * Compute dynamic remaining slots for all given products on a specific pickup date.
     *
     * @param  Collection<int, Product>  $products
     * @return array<int, int>
     */
    public function remainingSlotsForDate(Collection $products, string $deliveryDate): array
    {
        $productIds = $products->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
        $usedMap = $this->usedQuantitiesByDate($deliveryDate, $productIds);

        $slots = [];
        foreach ($products as $product) {
            $dailyQuota = max(0, (int) $product->daily_quota);
            $used = $usedMap[$product->id] ?? 0;
            $slots[$product->id] = max(0, $dailyQuota - $used);
        }

        return $slots;
    }

    /**
     * Compute dynamic remaining slot for a single product on a specific pickup date.
     */
    public function remainingSlotForProductOnDate(Product $product, string $deliveryDate, ?int $excludeOrderId = null): int
    {
        $usedMap = $this->usedQuantitiesByDate($deliveryDate, [$product->id], $excludeOrderId);
        $dailyQuota = max(0, (int) $product->daily_quota);

        return max(0, $dailyQuota - ($usedMap[$product->id] ?? 0));
    }

    /**
     * Keep products.remaining_slot synced with the earliest active PO date for convenience views.
     *
     * @param  list<int>|null  $productIds
     */
    public function syncCachedRemainingSlotsForActivePoDate(?array $productIds = null): void
    {
        $activePoDate = StoreSetting::current()->poCutoffInfo()['min_delivery_date'];
        $query = Product::query();
        if ($productIds !== null && count($productIds) > 0) {
            $query->whereIn('id', $productIds);
        }

        $products = $query->get();
        if ($products->isEmpty()) {
            return;
        }

        $remainingMap = $this->remainingSlotsForDate($products, $activePoDate);
        foreach ($products as $product) {
            $computed = $remainingMap[$product->id] ?? max(0, (int) $product->daily_quota);
            if ((int) $product->remaining_slot !== $computed) {
                $product->update(['remaining_slot' => $computed]);
            }
        }
    }

    /**
     * Cancel unpaid orders whose 30-minute payment window has expired and restore their product slots.
     */
    public function expireOverdueOrders(): int
    {
        $now = CarbonImmutable::now('Asia/Jakarta');

        $expiredOrderIds = Order::query()
            ->where('status', OrderStatus::MenungguBayar->value)
            ->whereNull('payment_confirmed_at')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->pluck('id');

        $count = 0;
        $affectedProductIds = [];
        foreach ($expiredOrderIds as $orderId) {
            $didCancel = DB::transaction(function () use ($orderId, &$affectedProductIds): bool {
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

                foreach ($lockedOrder->items()->whereNotNull('product_id')->pluck('product_id') as $pid) {
                    $affectedProductIds[] = (int) $pid;
                }

                return $this->cancelLockedOrderAndRestoreSlots($lockedOrder);
            });

            if ($didCancel) {
                $count++;
            }
        }

        if ($count > 0) {
            $this->syncCachedRemainingSlotsForActivePoDate(array_values(array_unique($affectedProductIds)));
        }

        return $count;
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
        $deliveryMethod = 'Ambil di Rumah';

        $deliveryDate = (string) ($payload['delivery_date'] ?? '');
        if (! $isManual) {
            $orderStatus = $settings->orderOperationalInfo();
            if (! $orderStatus['is_open']) {
                throw new DomainException((string) $orderStatus['rejection_message']);
            }

            if ($settings->isClosedDate($deliveryDate)) {
                $holidayLabel = CarbonImmutable::parse($deliveryDate, 'Asia/Jakarta')
                    ->locale('id')
                    ->translatedFormat('d M Y');
                throw new DomainException("Maaf, Dapur Ibu sedang libur / tutup khusus pada tanggal {$holidayLabel}. Silakan pilih tanggal pengambilan lain.");
            }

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

        $initialStatus = match ($isManual ? ($payload['initial_status'] ?? '') : '') {
            OrderStatus::Lunas->value => OrderStatus::Lunas,
            OrderStatus::Diproses->value => OrderStatus::Diproses,
            default => OrderStatus::MenungguBayar,
        };

        $paymentMethod = in_array(($payload['payment_method'] ?? ''), ['QRIS', 'SeaBank'], true)
            ? (string) $payload['payment_method']
            : 'QRIS';

        return DB::transaction(function () use ($payload, $requestedItems, $deliveryMethod, $deliveryDate, $initialStatus, $paymentMethod, $isManual): Order {
            $productIds = collect($requestedItems)
                ->pluck('product_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            $lockedProducts = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $usedMap = $this->usedQuantitiesByDate($deliveryDate, $productIds);
            $deliveryDateLabel = CarbonImmutable::parse($deliveryDate, 'Asia/Jakarta')
                ->locale('id')
                ->translatedFormat('d M Y');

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
                if (! $product->is_active || (int) $product->daily_quota <= 0) {
                    throw new DomainException("Maaf, menu \"{$product->name}\" sedang tidak aktif / kuota harian kosong.");
                }

                $minOrder = $isManual ? 1 : max(1, (int) $product->min_order);
                if ($qty < $minOrder) {
                    throw new DomainException("Minimal pemesanan untuk \"{$product->name}\" adalah {$minOrder} pcs/box.");
                }

                $cumulativeQty[$productId] = ($cumulativeQty[$productId] ?? 0) + $qty;
                $remainingSlot = max(0, (int) $product->daily_quota - ($usedMap[$productId] ?? 0));
                if ($cumulativeQty[$productId] > $remainingSlot) {
                    throw new DomainException(
                        $remainingSlot === 0
                            ? "Maaf, slot \"{$product->name}\" untuk tanggal {$deliveryDateLabel} sudah penuh (0 slot tersisa)."
                            : "Maaf, sisa slot \"{$product->name}\" untuk tanggal {$deliveryDateLabel} hanya tersisa {$remainingSlot} saja."
                    );
                }

                $variants = $product->variants ?? [];
                $toppings = $product->toppings ?? [];

                $variantId = trim((string) ($reqItem['variant_id'] ?? ''));
                $variantLabel = trim((string) ($reqItem['variant_name'] ?? $reqItem['variant_label'] ?? ''));
                if ($variantId !== '' || $variantLabel !== '') {
                    $chosenVariant = collect($variants)->first(
                        static fn (array $v): bool => ($variantId !== '' && ($v['id'] ?? '') === $variantId)
                            || ($variantLabel !== '' && ($v['label'] ?? '') === $variantLabel)
                    );
                    if ($chosenVariant === null) {
                        throw new DomainException("Varian yang dipilih untuk \"{$product->name}\" tidak ditemukan.");
                    }
                } else {
                    $chosenVariant = $variants[0] ?? ['label' => 'Reguler', 'price' => (int) $product->base_price];
                }

                $toppingNameInput = trim((string) ($reqItem['topping_name'] ?? $reqItem['topping_label'] ?? ''));
                if ($toppingNameInput !== '') {
                    $chosenTopping = collect($toppings)->first(
                        static fn (array $t): bool => ($t['name'] ?? '') === $toppingNameInput
                    );
                    if ($chosenTopping === null) {
                        throw new DomainException("Topping yang dipilih untuk \"{$product->name}\" tidak valid.");
                    }
                } else {
                    $chosenTopping = $toppings[0] ?? ['name' => 'Original', 'extra_price' => 0];
                }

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
            $shippingCost = 0;

            $totalAmount = max(0, $subtotal);

            $year = CarbonImmutable::now('Asia/Jakarta')->year;
            $nextNumber = $this->nextOrderSequence($year);
            $orderCode = sprintf('KUE-%d-%03d', $year, $nextNumber);
            while (Order::query()->where('order_code', $orderCode)->exists()) {
                $nextNumber++;
                $orderCode = sprintf('KUE-%d-%03d', $year, $nextNumber);
            }

            $isConfirmed = $initialStatus !== OrderStatus::MenungguBayar;
            $now = CarbonImmutable::now();

            $normalizedCustomerName = ucwords(strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $payload['customer_name']))));

            /** @var Order $order */
            $order = Order::query()->create([
                'order_code' => $orderCode,
                'customer_name' => $normalizedCustomerName,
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

            $activePoDate = StoreSetting::current()->poCutoffInfo()['min_delivery_date'];
            if ($deliveryDate === $activePoDate) {
                foreach ($cumulativeQty as $productId => $qtyToDeduct) {
                    /** @var Product $product */
                    $product = $lockedProducts->get($productId);
                    $remainingAfter = max(0, (int) $product->daily_quota - (($usedMap[$productId] ?? 0) + $qtyToDeduct));
                    $product->update([
                        'remaining_slot' => $remainingAfter,
                    ]);
                }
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

        $updatedOrder = DB::transaction(function () use ($order, $paymentMethod): Order {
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

        $productIds = $updatedOrder->items->pluck('product_id')->filter()->map(static fn (mixed $id): int => (int) $id)->values()->all();
        $this->syncCachedRemainingSlotsForActivePoDate($productIds);

        return $updatedOrder;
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

        $fresh = $order->fresh(['items']) ?? $order;
        $productIds = $fresh->items->pluck('product_id')->filter()->map(static fn (mixed $id): int => (int) $id)->values()->all();
        $this->syncCachedRemainingSlotsForActivePoDate($productIds);

        return $fresh;
    }

    /**
     * Update an order's status from admin with automatic per-date slot validation & syncing.
     */
    public function updateOrderStatus(Order $order, OrderStatus $nextStatus): Order
    {
        $updatedOrder = DB::transaction(function () use ($order, $nextStatus): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $wasCancelled = $lockedOrder->status === OrderStatus::Dibatalkan;
            $isNowCancelled = $nextStatus === OrderStatus::Dibatalkan;

            if ($wasCancelled && $isNowCancelled) {
                return $lockedOrder->fresh(['items']) ?? $lockedOrder;
            }

            if (! $wasCancelled && $isNowCancelled) {
                $this->cancelLockedOrderAndRestoreSlots($lockedOrder);

                return $lockedOrder->fresh(['items']) ?? $lockedOrder;
            }

            if ($wasCancelled && ! $isNowCancelled) {
                $this->deductLockedOrderSlots($lockedOrder);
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

        $productIds = $updatedOrder->items->pluck('product_id')->filter()->map(static fn (mixed $id): int => (int) $id)->values()->all();
        $this->syncCachedRemainingSlotsForActivePoDate($productIds);

        return $updatedOrder;
    }

    /**
     * Delete an order and sync active PO date cached slots.
     */
    public function deleteOrder(Order $order): void
    {
        $affectedProductIds = [];
        DB::transaction(function () use ($order, &$affectedProductIds): void {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->first();
            if ($lockedOrder === null) {
                return;
            }

            $affectedProductIds = $lockedOrder->items()
                ->whereNotNull('product_id')
                ->pluck('product_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
                ->all();

            if ($lockedOrder->slot_deducted && $lockedOrder->status !== OrderStatus::Selesai && $lockedOrder->status !== OrderStatus::Dibatalkan) {
                $this->restoreLockedOrderSlots($lockedOrder);
            }

            $lockedOrder->delete();
        });

        $this->syncCachedRemainingSlotsForActivePoDate($affectedProductIds);
    }

    /**
     * Cancel a locked order and mark slot_deducted false idempotently (dynamic slots free up once status = dibatalkan).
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

        return true;
    }

    /**
     * Lock related products when restoring an order's slots on cancellation.
     */
    private function restoreLockedOrderSlots(Order $lockedOrder): void
    {
        $targetDate = $lockedOrder->delivery_date?->format('Y-m-d');
        $activePoDate = StoreSetting::current()->poCutoffInfo()['min_delivery_date'];
        if ($targetDate !== $activePoDate) {
            return;
        }

        $items = $lockedOrder->items()->get();
        foreach ($items as $item) {
            if ($item->product_id === null) {
                continue;
            }
            /** @var Product|null $product */
            $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->first();
            if ($product !== null) {
                $product->update([
                    'remaining_slot' => min(max(0, (int) $product->daily_quota), (int) $product->remaining_slot + (int) $item->quantity),
                ]);
            }
        }
    }

    /**
     * Verify dynamic slot availability for the order's delivery_date when activating/reactivating a locked order.
     */
    private function deductLockedOrderSlots(Order $lockedOrder): void
    {
        if ($lockedOrder->slot_deducted && $lockedOrder->status !== OrderStatus::Dibatalkan) {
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
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $targetDate = $lockedOrder->delivery_date?->format('Y-m-d')
            ?? CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d');
        $usedMap = $this->usedQuantitiesByDate($targetDate, array_keys($qtyByProduct), $lockedOrder->id);

        foreach ($qtyByProduct as $productId => $qty) {
            /** @var Product|null $product */
            $product = $lockedProducts->get($productId);
            if ($product === null) {
                continue;
            }
            $availableForDate = max(0, (int) $product->daily_quota - ($usedMap[$productId] ?? 0));
            if ($availableForDate < $qty) {
                throw new DomainException("Sisa slot untuk \"{$product->name}\" pada tanggal {$targetDate} tidak mencukupi untuk mengaktifkan kembali pesanan ini.");
            }
        }

        $activePoDate = StoreSetting::current()->poCutoffInfo()['min_delivery_date'];
        if ($targetDate === $activePoDate) {
            foreach ($qtyByProduct as $productId => $qty) {
                /** @var Product|null $product */
                $product = $lockedProducts->get($productId);
                if ($product !== null) {
                    $availableAfter = max(0, (int) $product->daily_quota - (($usedMap[$productId] ?? 0) + $qty));
                    $product->update([
                        'remaining_slot' => $availableAfter,
                    ]);
                }
            }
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
            ->lockForUpdate()
            ->value('order_code');

        if (is_string($latestCode) && preg_match('/-(\d+)$/', $latestCode, $matches) === 1) {
            return ((int) $matches[1]) + 1;
        }

        $maxId = (int) (Order::query()->max('id') ?? 0);

        return $maxId + 1;
    }
}
