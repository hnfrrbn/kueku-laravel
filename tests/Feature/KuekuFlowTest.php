<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promo;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\OrderSlotService;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KuekuFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_storefront_loads_with_seeded_products_and_static_footer_whatsapp(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Kueku');
        $response->assertSee('Fudgy Brownies Shiny Crust Sekat');
        $response->assertSee('Paket Duet Brownies &amp; Bolu Pisang', false);
        $response->assertSee('Tanya Dapur Ibu (WhatsApp)');
        $response->assertSee('6281384665386');
        $response->assertSee('Cut-Off PO');
        $response->assertSee('Kueku Dapur Ibu');
    }

    public function test_promo_validation_is_case_insensitive_and_respects_min_purchase(): void
    {
        $ok = $this->postJson('/api/promos/validate', [
            'code' => 'kuebaru',
            'subtotal' => 200000,
            'customer_phone' => '081999111222',
        ]);

        $ok->assertOk()
            ->assertJson([
                'valid' => true,
                'discount_amount' => 20000,
            ]);

        // Returning customer WA number (normalized +62 / 08) must be rejected for KUEBARU
        $returning = $this->postJson('/api/promos/validate', [
            'code' => 'KUEBARU',
            'subtotal' => 200000,
            'customer_phone' => '+62812-9876-5432',
        ]);

        $returning->assertStatus(422)
            ->assertJson(['valid' => false]);

        $tooLow = $this->postJson('/api/promos/validate', [
            'code' => 'hantaran15',
            'subtotal' => 100000,
        ]);

        $tooLow->assertStatus(422)
            ->assertJson(['valid' => false]);
    }

    public function test_kuebaru_promo_only_applies_once_per_whatsapp_number_on_checkout(): void
    {
        /** @var Product $product */
        $product = Product::query()->where('slug', 'fudgy-brownies-shiny-crust-sekat')->firstOrFail();
        $validDate = StoreSetting::current()->poCutoffInfo()['min_delivery_date'];

        // First order with a fresh WA number succeeds with KUEBARU
        $firstOrder = $this->postJson('/api/orders', [
            'customer_name' => 'Pembeli Pertama',
            'customer_phone' => '081777888999',
            'delivery_method' => 'Ambil di Rumah',
            'delivery_date' => $validDate,
            'delivery_session' => 'Pagi 08.00-11.00',
            'address' => 'Ambil di rumah',
            'payment_method' => 'QRIS',
            'promo_code' => 'kuebaru',
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => 'reguler-10',
                    'topping_name' => 'Original',
                    'quantity' => 1,
                ],
            ],
        ]);
        $firstOrder->assertCreated();
        $this->assertSame('KUEBARU', $firstOrder->json('order.promo_code'));

        // Second order with same WA in +62 format must reject KUEBARU
        $secondOrder = $this->postJson('/api/orders', [
            'customer_name' => 'Pembeli Pertama',
            'customer_phone' => '+6281777888999',
            'delivery_method' => 'Ambil di Rumah',
            'delivery_date' => $validDate,
            'delivery_session' => 'Sore 14.00-17.00',
            'address' => 'Ambil di rumah',
            'payment_method' => 'QRIS',
            'promo_code' => 'KUEBARU',
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => 'reguler-10',
                    'topping_name' => 'Original',
                    'quantity' => 1,
                ],
            ],
        ]);
        $secondOrder->assertStatus(422);
    }

    public function test_order_creation_deducts_slot_and_cancellation_restores_slot(): void
    {
        /** @var Product $product */
        $product = Product::query()->where('slug', 'bolu-kukus-mekar-klasik')->firstOrFail();
        $initialSlot = (int) $product->remaining_slot;

        /** @var StoreSetting $settings */
        $settings = StoreSetting::current();
        $validDate = $settings->poCutoffInfo()['min_delivery_date'];

        // Below min_order (min_order is 2) must fail
        $belowMin = $this->postJson('/api/orders', [
            'customer_name' => 'Test Buyer',
            'customer_phone' => '081234567890',
            'delivery_method' => 'Kurir Instan',
            'delivery_date' => $validDate,
            'delivery_session' => 'Pagi 08.00-11.00',
            'address' => 'Jl. Mawar No. 1',
            'payment_method' => 'QRIS',
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => 'box-10',
                    'topping_name' => 'Original',
                    'quantity' => 1,
                ],
            ],
        ]);
        $belowMin->assertStatus(422);

        // Valid order (>= min_order = 2) deducts remaining_slot
        $created = $this->postJson('/api/orders', [
            'customer_name' => 'Kak Sari',
            'customer_phone' => '081234567890',
            'delivery_method' => 'Kurir Instan',
            'delivery_date' => $validDate,
            'delivery_session' => 'Pagi 08.00-11.00',
            'address' => 'Jl. Kemang No. 5',
            'payment_method' => 'QRIS',
            'promo_code' => 'kuebaru',
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => 'box-10',
                    'topping_name' => 'Keju Melimpah',
                    'quantity' => 3,
                ],
            ],
        ]);

        $created->assertCreated();
        $orderCode = $created->json('order.order_code');
        $this->assertNotEmpty($orderCode);
        $this->assertTrue((bool) $created->json('order.slot_deducted'));
        $this->assertSame('menunggu_bayar', $created->json('order.status'));

        $product->refresh();
        $this->assertSame($initialSlot - 3, (int) $product->remaining_slot);

        // Confirm WA sets payment_confirmed_at
        $confirm = $this->postJson("/api/orders/{$orderCode}/confirm-wa", [
            'payment_method' => 'SeaBank',
        ]);
        $confirm->assertOk();
        $this->assertTrue((bool) $confirm->json('order.payment_confirmed_by_buyer'));
        $this->assertSame('SeaBank', $confirm->json('order.payment_method'));

        // Admin login & cancel restores remaining_slot
        /** @var User $admin */
        $admin = User::query()->where('email', 'admin@kueku.id')->firstOrFail();
        $order = Order::query()->where('order_code', $orderCode)->firstOrFail();

        $cancel = $this->actingAs($admin)->patchJson("/admin/api/orders/{$order->id}/status", [
            'status' => OrderStatus::Dibatalkan->value,
        ]);
        $cancel->assertOk();

        $product->refresh();
        $this->assertSame($initialSlot, (int) $product->remaining_slot);
    }

    public function test_expired_unpaid_orders_automatically_cancel_and_restore_slots(): void
    {
        /** @var Product $product */
        $product = Product::query()->where('slug', 'brownies-kukus-cokelat-lumer')->firstOrFail();
        $initialSlot = (int) $product->remaining_slot;

        /** @var StoreSetting $settings */
        $settings = StoreSetting::current();
        $validDate = $settings->poCutoffInfo()['min_delivery_date'];

        $created = $this->postJson('/api/orders', [
            'customer_name' => 'Buyer Timeout',
            'customer_phone' => '081200011122',
            'delivery_method' => 'Ambil di Rumah',
            'delivery_date' => $validDate,
            'delivery_session' => 'Sore 14.00-17.00',
            'address' => 'Ambil di rumah',
            'payment_method' => 'QRIS',
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => 'reguler-20x10',
                    'topping_name' => 'Original',
                    'quantity' => 2,
                ],
            ],
        ]);
        $created->assertCreated();

        $product->refresh();
        $this->assertSame($initialSlot - 2, (int) $product->remaining_slot);

        $order = Order::query()->where('order_code', $created->json('order.order_code'))->firstOrFail();
        $order->update(['expires_at' => CarbonImmutable::now()->subMinute()]);

        app(OrderSlotService::class)->expireOverdueOrders();

        $order->refresh();
        $product->refresh();
        $this->assertSame(OrderStatus::Dibatalkan, $order->status);
        $this->assertFalse((bool) $order->slot_deducted);
        $this->assertSame($initialSlot, (int) $product->remaining_slot);
    }

    public function test_admin_middleware_protects_dashboard_and_allows_admin_workflow(): void
    {
        $guestRes = $this->get('/admin');
        $guestRes->assertRedirect('/admin/login');

        $loginRes = $this->post('/admin/login', [
            'email' => 'admin@kueku.id',
            'password' => 'admin123',
        ]);
        $loginRes->assertRedirect('/admin');

        $dashboard = $this->get('/admin');
        $dashboard->assertOk();
        $dashboard->assertSee('Status &amp; Slot Kue Harian', false);
        $dashboard->assertSee('Menunggu Konfirmasi Pembayaran');
        $dashboard->assertSee('Export Excel (.xlsx)');
        $dashboard->assertSee('Export PDF');
        $dashboard->assertSee('Cetak Rekap (Print/PDF)');
        $dashboard->assertSee('Paket Hemat');
        $dashboard->assertSee('https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js');

        $dashboardApi = $this->getJson('/admin/api/dashboard');
        $dashboardApi->assertOk()
            ->assertJsonStructure([
                'summary' => ['today', 'this_month', 'this_year', 'today_prod_total', 'pending_count'],
                'reports' => ['daily', 'monthly', 'yearly', 'all_orders'],
                'kitchen_prep' => ['today', 'today_bundles', 'tomorrow', 'tomorrow_bundles', 'day_after_tomorrow', 'day_after_bundles'],
                'slots',
                'orders',
                'products',
                'promos',
                'settings',
            ]);

        // Verify Paket Arisan in seeded tomorrow order (KUE-2026-002) is expanded into single cakes in Rekap Dapur
        $tomorrowItems = collect($dashboardApi->json('kitchen_prep.tomorrow'));
        $browniesFromBundle = $tomorrowItems->firstWhere('product_name', 'Brownies Kukus Cokelat Lumer');
        $this->assertNotNull($browniesFromBundle);
        $this->assertSame(4, $browniesFromBundle['total_quantity']);
        $this->assertSame(4, $browniesFromBundle['from_bundle_quantity']);

        $tomorrowBundles = collect($dashboardApi->json('kitchen_prep.tomorrow_bundles'));
        $this->assertCount(1, $tomorrowBundles);
        $this->assertSame('Paket Arisan & Pengajian Hangat', $tomorrowBundles->first()['product_name']);

        /** @var Product $product */
        $product = Product::query()->where('slug', 'bolu-kukus-pandan-ketan-hitam')->firstOrFail();
        $beforeSlot = (int) $product->remaining_slot;

        $manual = $this->postJson('/admin/api/orders', [
            'customer_name' => 'Pelanggan WA',
            'customer_phone' => '081999888777',
            'delivery_method' => 'Ambil di Rumah',
            'delivery_date' => CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d'),
            'delivery_session' => 'Pagi 08.00-11.00',
            'address' => 'Ambil langsung di Dapur Ibu Kueku',
            'payment_method' => 'SeaBank',
            'initial_status' => 'diproses',
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => 'bulat-20',
                    'topping_name' => 'Original',
                    'quantity' => 2,
                ],
            ],
        ]);
        $manual->assertCreated();

        $product->refresh();
        $this->assertSame($beforeSlot - 2, (int) $product->remaining_slot);

        $promoCreate = $this->postJson('/admin/api/promos', [
            'code' => 'WEEKEND10',
            'description' => 'Diskon weekend 10%',
            'type' => 'percent',
            'value' => 10,
            'min_purchase' => 50000,
        ]);
        $promoCreate->assertCreated();
        $this->assertTrue(Promo::query()->where('code', 'WEEKEND10')->exists());

        $productCreate = $this->postJson('/admin/api/products', [
            'name' => 'Bolu Marmer Jadul',
            'category' => 'Bolu Pisang',
            'description' => 'Bolu marmer lembut mentega Wijsman.',
            'min_order' => 1,
            'daily_quota' => 8,
            'is_active' => true,
            'variants' => [
                ['label' => 'Loyang Bulat 22cm', 'price' => 95000, 'portion' => '16 potong'],
            ],
        ]);
        $productCreate->assertCreated();
        $newProdId = $productCreate->json('product.id');

        $this->patchJson("/admin/api/products/{$newProdId}/toggle")
            ->assertOk()
            ->assertJsonPath('product.is_active', false);

        $this->putJson('/admin/api/settings', [
            'whatsapp_number' => '081384665386',
            'bank_name' => 'SeaBank',
            'bank_account' => '901448990161',
            'bank_holder' => 'Hanif R (Dapur Kueku)',
            'po_cutoff_hour' => '20:00',
            'free_shipping_min' => 250000,
            'courier_fee' => 15000,
        ])->assertOk();
    }

    public function test_po_cutoff_rule_shifts_earliest_date_after_2000_wib(): void
    {
        $settings = StoreSetting::current();
        $beforeCutoff = CarbonImmutable::create(2026, 12, 9, 19, 30, 0, 'Asia/Jakarta');
        $afterCutoff = CarbonImmutable::create(2026, 12, 9, 20, 15, 0, 'Asia/Jakarta');

        $infoBefore = $settings->poCutoffInfo($beforeCutoff);
        $this->assertFalse($infoBefore['is_after_cutoff']);
        $this->assertSame('2026-12-10', $infoBefore['min_delivery_date']);

        $infoAfter = $settings->poCutoffInfo($afterCutoff);
        $this->assertTrue($infoAfter['is_after_cutoff']);
        $this->assertSame('2026-12-11', $infoAfter['min_delivery_date']);
    }

    public function test_cumulative_items_for_same_product_cannot_exceed_remaining_slot(): void
    {
        /** @var Product $product */
        $product = Product::query()->where('slug', 'paket-duet-brownies-bolu-pisang')->firstOrFail();
        $remaining = (int) $product->remaining_slot;
        $validDate = StoreSetting::current()->poCutoffInfo()['min_delivery_date'];

        $res = $this->postJson('/api/orders', [
            'customer_name' => 'Oversell Check',
            'customer_phone' => '081233344455',
            'delivery_method' => 'Ambil di Rumah',
            'delivery_date' => $validDate,
            'delivery_session' => 'Pagi 08.00-11.00',
            'address' => 'Ambil sendiri',
            'payment_method' => 'QRIS',
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => 'duet-reguler',
                    'topping_name' => 'Original',
                    'quantity' => $remaining,
                ],
                [
                    'product_id' => $product->id,
                    'variant_id' => 'duet-besar',
                    'topping_name' => 'Keju Melimpah',
                    'quantity' => 1,
                ],
            ],
        ]);

        $res->assertStatus(422);
        $product->refresh();
        $this->assertSame($remaining, (int) $product->remaining_slot);
    }

    public function test_all_seeded_product_images_and_qris_image_exist_in_public_images(): void
    {
        $this->assertFileExists(public_path('images/qris-kueku.jpeg'));
        $products = Product::query()->get();
        $this->assertCount(11, $products);

        foreach ($products as $product) {
            $relative = ltrim((string) $product->image, '/');
            $this->assertFileExists(public_path($relative), "Missing image for {$product->slug}");
        }
    }
}
