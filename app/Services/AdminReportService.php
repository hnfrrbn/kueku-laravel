<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Promo;
use App\Models\StoreSetting;
use App\Models\Testimonial;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

class AdminReportService
{
    /**
     * @var list<string>
     */
    private const MONTH_NAMES = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * @var list<string>
     */
    private const CATEGORY_ORDER = [
        'Brownies',
        'Bolu Kukus',
        'Bolu Pisang',
    ];

    public function __construct(
        private readonly OrderSlotService $orderSlotService,
    ) {}

    /**
     * Build the full admin dashboard payload for a given month and slot date.
     *
     * @return array<string, mixed>
     */
    public function buildDashboardPayload(?string $monthInput = null, ?string $slotDateInput = null): array
    {
        $this->orderSlotService->expireOverdueOrders();

        $nowWib = CarbonImmutable::now('Asia/Jakarta');
        $todayDate = $nowWib->format('Y-m-d');
        $tomorrowDate = $nowWib->addDay()->format('Y-m-d');
        $dayAfterDate = $nowWib->addDays(2)->format('Y-m-d');

        $selectedMonth = (is_string($monthInput) && preg_match('/^\d{4}-\d{2}$/', trim($monthInput)) === 1)
            ? trim($monthInput)
            : $nowWib->format('Y-m');
        $selectedYear = (int) substr($selectedMonth, 0, 4);
        $selectedMonthNum = max(1, min(12, (int) substr($selectedMonth, 5, 2)));
        $selectedMonthLabel = self::MONTH_NAMES[$selectedMonthNum].' '.$selectedYear;

        $slotDate = (is_string($slotDateInput) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($slotDateInput)) === 1)
            ? trim($slotDateInput)
            : $todayDate;

        $orders = Order::query()
            ->with('items')
            ->orderByDesc('id')
            ->get();

        $products = Product::query()
            ->orderBy('is_bundle')
            ->orderBy('id')
            ->get();

        $promos = Promo::query()
            ->orderByDesc('id')
            ->get();

        $testimonials = Testimonial::query()
            ->orderByDesc('id')
            ->get();

        $adminUsers = User::query()->where('is_admin', true)->get();
        $defaultSeedSecret = 'admin'.'123';
        $hasDefaultPassword = $adminUsers->contains(
            static fn (User $u): bool => Hash::check($defaultSeedSecret, (string) $u->password)
        );
        $sampleOrdersCount = $orders->whereIn('order_code', ['KUE-2026-001', 'KUE-2026-002', 'KUE-2026-003'])->count();
        $appEnv = (string) config('app.env', 'local');
        $appDebug = (bool) config('app.debug', true);
        $appUrl = (string) config('app.url', 'http://localhost:8000');
        $isLocalUrl = str_contains($appUrl, 'localhost') || str_contains($appUrl, '127.0.0.1');

        $settings = StoreSetting::current();

        $todaySummary = ['revenue' => 0, 'qris_revenue' => 0, 'transfer_revenue' => 0, 'order_count' => 0, 'items_sold' => 0];
        $monthSummary = ['revenue' => 0, 'qris_revenue' => 0, 'transfer_revenue' => 0, 'order_count' => 0, 'items_sold' => 0];
        $yearSummary = ['revenue' => 0, 'qris_revenue' => 0, 'transfer_revenue' => 0, 'order_count' => 0, 'items_sold' => 0];

        $dailyBuckets = [];
        $monthlyBuckets = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthKey = sprintf('%04d-%02d', $selectedYear, $m);
            $monthlyBuckets[$m] = [
                'month' => $monthKey,
                'month_label' => self::MONTH_NAMES[$m].' '.$selectedYear,
                'order_count' => 0,
                'items_sold' => 0,
                'qris_revenue' => 0,
                'transfer_revenue' => 0,
                'revenue' => 0,
            ];
        }

        $yearlyBuckets = [
            (string) $selectedYear => [
                'year' => (string) $selectedYear,
                'order_count' => 0,
                'items_sold' => 0,
                'qris_revenue' => 0,
                'transfer_revenue' => 0,
                'revenue' => 0,
            ],
        ];

        $allOrderReportRows = [];
        $pendingCount = 0;
        $pendingPotentialRevenue = 0;

        foreach ($orders as $order) {
            /** @var OrderStatus $statusEnum */
            $statusEnum = $order->status instanceof OrderStatus
                ? $order->status
                : OrderStatus::from((string) $order->status);

            $createdWib = ($order->created_at ?? $nowWib)->timezone('Asia/Jakarta');
            $createdDateKey = $createdWib->format('Y-m-d');
            $createdMonthKey = $createdWib->format('Y-m');
            $createdYearStr = $createdWib->format('Y');
            $createdDateLabel = ((int) $createdWib->format('j')).' '.self::MONTH_NAMES[(int) $createdWib->format('n')].' '.$createdWib->format('Y');

            $pickupCarbon = ($order->delivery_date ?? $createdWib)->timezone('Asia/Jakarta');
            $pickupDateKey = $pickupCarbon->format('Y-m-d');
            $pickupDateLabel = ((int) $pickupCarbon->format('j')).' '.self::MONTH_NAMES[(int) $pickupCarbon->format('n')].' '.$pickupCarbon->format('Y');
            $pickupMonthNum = (int) $pickupCarbon->format('n');
            $pickupYearStr = $pickupCarbon->format('Y');

            $totalQty = (int) $order->items->sum('quantity');
            $itemsSummary = $order->items
                ->map(static fn (OrderItem $item): string => "{$item->quantity}× {$item->product_name} ({$item->variant_name} - {$item->topping_name})")
                ->implode(', ');

            $isQris = strtoupper((string) $order->payment_method) === 'QRIS';
            $amount = (int) $order->total_amount;
            $qrisAmount = ($statusEnum->isRevenueConfirmed() && $isQris) ? $amount : 0;
            $transferAmount = ($statusEnum->isRevenueConfirmed() && ! $isQris) ? $amount : 0;

            $allOrderReportRows[] = [
                'order_code' => $order->order_code,
                'order_date' => $createdDateKey,
                'order_date_label' => $createdDateLabel,
                'delivery_date' => $pickupDateKey,
                'delivery_date_label' => $pickupDateLabel,
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'items_summary' => $itemsSummary,
                'items_count' => $totalQty,
                'payment_method' => $order->payment_method,
                'payment_method_label' => $isQris ? 'QRIS' : 'Transfer Bank',
                'is_qris' => $isQris,
                'qris_amount' => $qrisAmount,
                'transfer_amount' => $transferAmount,
                'status' => $statusEnum->label(),
                'is_confirmed' => $statusEnum->isRevenueConfirmed(),
                'total_amount' => $amount,
            ];

            if ($statusEnum === OrderStatus::MenungguBayar) {
                $pendingCount++;
                $pendingPotentialRevenue += $amount;
            }

            if (! $statusEnum->isRevenueConfirmed()) {
                continue;
            }

            if ($createdDateKey === $todayDate) {
                $todaySummary['revenue'] += $amount;
                $todaySummary['qris_revenue'] += $qrisAmount;
                $todaySummary['transfer_revenue'] += $transferAmount;
                $todaySummary['order_count']++;
                $todaySummary['items_sold'] += $totalQty;
            }
            if ($createdMonthKey === $selectedMonth) {
                $monthSummary['revenue'] += $amount;
                $monthSummary['qris_revenue'] += $qrisAmount;
                $monthSummary['transfer_revenue'] += $transferAmount;
                $monthSummary['order_count']++;
                $monthSummary['items_sold'] += $totalQty;
            }
            if ($createdYearStr === (string) $selectedYear) {
                $yearSummary['revenue'] += $amount;
                $yearSummary['qris_revenue'] += $qrisAmount;
                $yearSummary['transfer_revenue'] += $transferAmount;
                $yearSummary['order_count']++;
                $yearSummary['items_sold'] += $totalQty;
            }

            if ($pickupYearStr === (string) $selectedYear) {
                $monthlyBuckets[$pickupMonthNum]['order_count']++;
                $monthlyBuckets[$pickupMonthNum]['items_sold'] += $totalQty;
                $monthlyBuckets[$pickupMonthNum]['qris_revenue'] += $qrisAmount;
                $monthlyBuckets[$pickupMonthNum]['transfer_revenue'] += $transferAmount;
                $monthlyBuckets[$pickupMonthNum]['revenue'] += $amount;
            }

            if (! isset($dailyBuckets[$pickupDateKey])) {
                $dailyBuckets[$pickupDateKey] = [
                    'date' => $pickupDateKey,
                    'date_label' => $pickupDateLabel,
                    'order_count' => 0,
                    'items_sold' => 0,
                    'qris_revenue' => 0,
                    'transfer_revenue' => 0,
                    'revenue' => 0,
                ];
            }
            $dailyBuckets[$pickupDateKey]['order_count']++;
            $dailyBuckets[$pickupDateKey]['items_sold'] += $totalQty;
            $dailyBuckets[$pickupDateKey]['qris_revenue'] += $qrisAmount;
            $dailyBuckets[$pickupDateKey]['transfer_revenue'] += $transferAmount;
            $dailyBuckets[$pickupDateKey]['revenue'] += $amount;

            if (! isset($yearlyBuckets[$pickupYearStr])) {
                $yearlyBuckets[$pickupYearStr] = [
                    'year' => $pickupYearStr,
                    'order_count' => 0,
                    'items_sold' => 0,
                    'qris_revenue' => 0,
                    'transfer_revenue' => 0,
                    'revenue' => 0,
                ];
            }
            $yearlyBuckets[$pickupYearStr]['order_count']++;
            $yearlyBuckets[$pickupYearStr]['items_sold'] += $totalQty;
            $yearlyBuckets[$pickupYearStr]['qris_revenue'] += $qrisAmount;
            $yearlyBuckets[$pickupYearStr]['transfer_revenue'] += $transferAmount;
            $yearlyBuckets[$pickupYearStr]['revenue'] += $amount;
        }

        krsort($dailyBuckets);
        krsort($yearlyBuckets);

        $productsById = $products->keyBy('id');

        $kitchenToday = $this->buildKitchenPrepForDate($orders, $productsById, $todayDate);
        $kitchenTomorrow = $this->buildKitchenPrepForDate($orders, $productsById, $tomorrowDate);
        $kitchenDayAfter = $this->buildKitchenPrepForDate($orders, $productsById, $dayAfterDate);

        $todayProdTotal = array_sum(array_map(
            static fn (array $item): int => (int) $item['total_quantity'],
            $kitchenToday['items']
        ));

        $slotDateRemainingMap = $this->orderSlotService->remainingSlotsForDate($products, $slotDate);

        return [
            'summary' => [
                'today' => $todaySummary,
                'this_month' => $monthSummary,
                'this_year' => $yearSummary,
                'selected_month' => $selectedMonth,
                'selected_month_label' => $selectedMonthLabel,
                'current_year' => $selectedYear,
                'today_date' => $todayDate,
                'today_date_label' => ((int) $nowWib->format('j')).' '.self::MONTH_NAMES[(int) $nowWib->format('n')].' '.$nowWib->format('Y'),
                'tomorrow_date' => $tomorrowDate,
                'tomorrow_date_label' => ((int) $nowWib->addDay()->format('j')).' '.self::MONTH_NAMES[(int) $nowWib->addDay()->format('n')].' '.$nowWib->addDay()->format('Y'),
                'day_after_date' => $dayAfterDate,
                'day_after_date_label' => ((int) $nowWib->addDays(2)->format('j')).' '.self::MONTH_NAMES[(int) $nowWib->addDays(2)->format('n')].' '.$nowWib->addDays(2)->format('Y'),
                'today_prod_total' => $todayProdTotal,
                'pending_count' => $pendingCount,
                'pending_potential_revenue' => $pendingPotentialRevenue,
            ],
            'reports' => [
                'selected_month' => $selectedMonth,
                'selected_month_label' => $selectedMonthLabel,
                'current_year' => $selectedYear,
                'daily' => array_values($dailyBuckets),
                'monthly' => array_values($monthlyBuckets),
                'yearly' => array_values($yearlyBuckets),
                'all_orders' => $allOrderReportRows,
            ],
            'kitchen_prep' => [
                'today' => $kitchenToday['items'],
                'today_bundles' => $kitchenToday['bundles'],
                'tomorrow' => $kitchenTomorrow['items'],
                'tomorrow_bundles' => $kitchenTomorrow['bundles'],
                'day_after_tomorrow' => $kitchenDayAfter['items'],
                'day_after_bundles' => $kitchenDayAfter['bundles'],
            ],
            'slot_date' => $slotDate,
            'slots' => $this->buildSlotGrid($products, $orders, $slotDate),
            'orders' => $orders->map(static fn (Order $o): array => $o->toApiArray())->values()->all(),
            'products' => $products->map(
                static fn (Product $p): array => $p->toApiArray($slotDateRemainingMap[$p->id] ?? null)
            )->values()->all(),
            'promos' => $promos->map(static fn (Promo $p): array => [
                'id' => $p->id,
                'code' => $p->code,
                'description' => $p->description,
                'type' => $p->type,
                'value' => (int) $p->value,
                'min_purchase' => (int) $p->min_purchase,
                'max_discount' => $p->max_discount !== null ? (int) $p->max_discount : null,
                'used_count' => (int) $p->used_count,
                'is_active' => (bool) $p->is_active,
            ])->values()->all(),
            'settings' => $settings->toApiArray(),
            'order_status' => $settings->orderOperationalInfo($nowWib),
            'testimonials' => $testimonials->map(static fn (Testimonial $t): array => $t->toApiArray())->values()->all(),
            'release_checklist' => [
                'has_default_password' => $hasDefaultPassword,
                'sample_orders_count' => $sampleOrdersCount,
                'total_orders_count' => $orders->count(),
                'app_env' => $appEnv,
                'app_debug' => $appDebug,
                'app_url' => $appUrl,
                'is_local_url' => $isLocalUrl,
                'is_production_ready' => ! $hasDefaultPassword && $sampleOrdersCount === 0 && $appEnv === 'production' && ! $appDebug && ! $isLocalUrl,
            ],
        ];
    }

    /**
     * Aggregate active production items for a specific delivery date, expanding Paket Hemat bundles into single cakes.
     *
     * @param  Collection<int, Order>  $orders
     * @param  Collection<int, Product>  $productsById
     * @return array{items: list<array<string, mixed>>, bundles: list<array<string, mixed>>}
     */
    private function buildKitchenPrepForDate(Collection $orders, Collection $productsById, string $targetDate): array
    {
        $grouped = [];
        $bundlePackCounts = [];

        foreach ($orders as $order) {
            if ($order->status === OrderStatus::Dibatalkan) {
                continue;
            }
            if ($order->delivery_date?->format('Y-m-d') !== $targetDate) {
                continue;
            }

            $isMorning = str_starts_with((string) $order->delivery_session, 'Pagi');

            foreach ($order->items as $item) {
                $qty = (int) $item->quantity;
                /** @var Product|null $product */
                $product = $item->product_id !== null ? $productsById->get($item->product_id) : null;
                $components = $this->resolveBundleComponents($item, $product);

                if (count($components) > 0) {
                    $bundleKey = "{$item->product_name}||{$item->variant_name}||{$item->topping_name}";
                    if (! isset($bundlePackCounts[$bundleKey])) {
                        $bundlePackCounts[$bundleKey] = [
                            'product_name' => $item->product_name,
                            'variant_name' => $item->variant_name,
                            'topping_name' => $item->topping_name,
                            'total_quantity' => 0,
                            'morning_quantity' => 0,
                            'afternoon_quantity' => 0,
                        ];
                    }
                    $bundlePackCounts[$bundleKey]['total_quantity'] += $qty;
                    if ($isMorning) {
                        $bundlePackCounts[$bundleKey]['morning_quantity'] += $qty;
                    } else {
                        $bundlePackCounts[$bundleKey]['afternoon_quantity'] += $qty;
                    }

                    foreach ($components as $component) {
                        $compQty = $qty * max(1, (int) ($component['qty'] ?? 1));
                        $this->addKitchenPrepRow(
                            $grouped,
                            (string) $component['product_name'],
                            (string) $component['variant_name'],
                            (string) $item->topping_name,
                            $compQty,
                            $isMorning,
                            true
                        );
                    }

                    continue;
                }

                $this->addKitchenPrepRow(
                    $grouped,
                    (string) $item->product_name,
                    (string) $item->variant_name,
                    (string) $item->topping_name,
                    $qty,
                    $isMorning,
                    false
                );
            }
        }

        $itemsList = array_values($grouped);
        usort($itemsList, static function (array $a, array $b): int {
            $qtyDiff = $b['total_quantity'] <=> $a['total_quantity'];

            return $qtyDiff !== 0 ? $qtyDiff : strcmp($a['product_name'], $b['product_name']);
        });

        $bundlesList = array_values($bundlePackCounts);
        usort($bundlesList, static fn (array $a, array $b): int => $b['total_quantity'] <=> $a['total_quantity']);

        return [
            'items' => $itemsList,
            'bundles' => $bundlesList,
        ];
    }

    /**
     * Add or accumulate a single-cake production row into the kitchen prep map.
     *
     * @param  array<string, array<string, mixed>>  $grouped
     */
    private function addKitchenPrepRow(
        array &$grouped,
        string $productName,
        string $variantName,
        string $toppingName,
        int $quantity,
        bool $isMorning,
        bool $fromBundle
    ): void {
        $key = "{$productName}||{$variantName}||{$toppingName}";
        if (! isset($grouped[$key])) {
            $grouped[$key] = [
                'product_name' => $productName,
                'variant_name' => $variantName,
                'topping_name' => $toppingName,
                'total_quantity' => 0,
                'morning_quantity' => 0,
                'afternoon_quantity' => 0,
                'from_bundle_quantity' => 0,
            ];
        }

        $grouped[$key]['total_quantity'] += $quantity;
        if ($fromBundle) {
            $grouped[$key]['from_bundle_quantity'] += $quantity;
        }
        if ($isMorning) {
            $grouped[$key]['morning_quantity'] += $quantity;
        } else {
            $grouped[$key]['afternoon_quantity'] += $quantity;
        }
    }

    /**
     * Resolve constituent single-cake components when an ordered item is a Paket Hemat bundle.
     *
     * @return list<array{product_name: string, variant_name: string, qty: int}>
     */
    private function resolveBundleComponents(OrderItem $item, ?Product $product): array
    {
        if ($product !== null && is_array($product->variants)) {
            foreach ($product->variants as $variant) {
                if (($variant['label'] ?? '') === $item->variant_name && ! empty($variant['components']) && is_array($variant['components'])) {
                    return $variant['components'];
                }
            }
        }

        $variantLower = mb_strtolower((string) $item->variant_name);
        $nameLower = mb_strtolower((string) $item->product_name);

        if (str_contains($nameLower, 'duet') || str_contains($variantLower, 'duet')) {
            $isLarge = str_contains($variantLower, 'besar') || str_contains($variantLower, '20×20') || str_contains($variantLower, '20x20');

            return [
                [
                    'product_name' => 'Fudgy Brownies Shiny Crust Sekat',
                    'variant_name' => $isLarge ? 'Besar 20×20 cm (25 Sekat)' : 'Reguler 20×10 cm (10 Sekat)',
                    'qty' => 1,
                ],
                [
                    'product_name' => 'Bolu Pisang Panggang Karamel Kenari',
                    'variant_name' => 'Loaf Reguler 22×10 cm',
                    'qty' => 1,
                ],
            ];
        }

        if (str_contains($nameLower, 'arisan') || str_contains($variantLower, 'tamu')) {
            $boluBoxCount = str_contains($variantLower, '30') ? 3 : 2;

            return [
                ['product_name' => 'Brownies Kukus Cokelat Lumer', 'variant_name' => 'Reguler 20×10 cm', 'qty' => 2],
                ['product_name' => 'Bolu Kukus Mekar / Gula Merah', 'variant_name' => 'Box Isi 10 Pcs', 'qty' => $boluBoxCount],
            ];
        }

        if (str_contains($nameLower, 'hantaran kasih ibu') || str_contains($variantLower, 'vip') || str_contains($variantLower, 'eksklusif')) {
            if (str_contains($variantLower, 'vip')) {
                return [
                    ['product_name' => 'Fudgy Brownies Shiny Crust Sekat', 'variant_name' => 'Besar 20×20 cm (25 Sekat)', 'qty' => 2],
                    ['product_name' => 'Bolu Kukus Mekar / Gula Merah', 'variant_name' => 'Box Isi 10 Pcs', 'qty' => 1],
                ];
            }

            return [
                ['product_name' => 'Fudgy Brownies Shiny Crust Sekat', 'variant_name' => 'Besar 20×20 cm (25 Sekat)', 'qty' => 1],
                ['product_name' => 'Bolu Pisang Panggang Karamel Kenari', 'variant_name' => 'Loaf Reguler 22×10 cm', 'qty' => 1],
            ];
        }

        return [];
    }

    /**
     * Build category-ordered slot boxes per product for the selected slot date.
     *
     * @param  Collection<int, Product>  $products
     * @param  Collection<int, Order>  $orders
     * @return list<array<string, mixed>>
     */
    private function buildSlotGrid(Collection $products, Collection $orders, string $targetDate): array
    {
        $buckets = [];
        foreach ($orders as $order) {
            if ($order->status === OrderStatus::Dibatalkan) {
                continue;
            }
            if (
                $order->status === OrderStatus::MenungguBayar
                && $order->payment_confirmed_at === null
                && $order->expires_at !== null
                && ! $order->expires_at->isFuture()
            ) {
                continue;
            }
            /** @var OrderStatus $statusEnum */
            $statusEnum = $order->status instanceof OrderStatus
                ? $order->status
                : OrderStatus::from((string) $order->status);

            $color = $statusEnum->slotColor();
            $orderDate = $order->delivery_date?->format('Y-m-d') ?? '';
            if ($orderDate !== $targetDate) {
                continue;
            }

            foreach ($order->items as $item) {
                if ($item->product_id === null) {
                    continue;
                }
                if (! isset($buckets[$item->product_id])) {
                    $buckets[$item->product_id] = [
                        'red_date' => [],
                        'blue_date' => [],
                        'orange_date' => [],
                    ];
                }

                $entry = [
                    'color' => $color,
                    'order_id' => $order->id,
                    'order_code' => $order->order_code,
                    'customer_name' => $order->customer_name,
                    'customer_phone' => $order->customer_phone,
                    'customer_wa_62' => $order->whatsapp62(),
                    'status' => $statusEnum->value,
                    'status_label' => $statusEnum->label(),
                    'variant_name' => $item->variant_name,
                    'topping_name' => $item->topping_name,
                    'delivery_date' => $orderDate,
                    'delivery_date_label' => $order->delivery_date?->locale('id')->translatedFormat('d M Y') ?? $orderDate,
                    'delivery_session' => $order->delivery_session,
                    'delivery_method' => $order->delivery_method,
                    'is_other_date' => false,
                ];

                $qty = max(1, (int) $item->quantity);
                for ($i = 0; $i < $qty; $i++) {
                    $buckets[$item->product_id]["{$color}_date"][] = $entry;
                }
            }
        }

        $sortedProducts = $products->sortBy(static function (Product $product): array {
            $idx = array_search($product->category, self::CATEGORY_ORDER, true);

            return [$idx === false ? 99 : $idx, $product->is_bundle ? 1 : 0, $product->id];
        });

        $result = [];
        foreach ($sortedProducts as $product) {
            $bucket = $buckets[$product->id] ?? [
                'red_date' => [],
                'blue_date' => [],
                'orange_date' => [],
            ];

            $dailyQuota = max(0, (int) $product->daily_quota);
            $bookedSlots = array_merge(
                $bucket['red_date'],
                $bucket['blue_date'],
                $bucket['orange_date']
            );
            $dateUsedCount = count($bookedSlots);
            $remainingOnDate = max(0, $dailyQuota - $dateUsedCount);
            $totalBoxes = max($dailyQuota, $dateUsedCount);

            $result[] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'category' => $product->category,
                'base_price' => $product->lowestPrice(),
                'is_active' => (bool) $product->is_active,
                'daily_quota' => $dailyQuota,
                'remaining_slot' => $remainingOnDate,
                'total_boxes' => $totalBoxes,
                'green_count' => $remainingOnDate,
                'booked_slots' => $bookedSlots,
            ];
        }

        return $result;
    }
}
