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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Tests\TestCase;

class KuekuFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::create(2026, 12, 11, 10, 0, 0, 'Asia/Jakarta'));
        Cache::flush();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_storefront_loads_with_single_cakes_pre_order_and_without_bundles_promos_or_courier(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertSee('Kueku');
        $response->assertSee('SISTEM PRE-ORDER (PO)');
        $response->assertSee('Fudgy Brownies Shiny Crust Sekat');
        $response->assertSee('Tanya Dapur Ibu (WhatsApp)');
        $response->assertSee('6281384665386');
        $response->assertSee('Cut-Off PO');
        $response->assertSee('Ambil di Rumah (Self-Pickup');
        $response->assertSee('Kueku Dapur Ibu');
        $response->assertSee('max-h-[90dvh]', false);
        $response->assertSee('h-[100dvh]', false);
        $response->assertSee('min-h-[44px]', false);
        $response->assertSee('kueku-no-scrollbar', false);
        $response->assertSee('download="QRIS-Kueku-Dapur-Ibu.jpeg"', false);
        $response->assertSee('Simpan Gambar QRIS');
        $response->assertSee('max-h-48', false);
        $response->assertSee('Kuota slot diperbarui secara real-time.');
        $response->assertSee('Berapa minimal waktu Pre-Order (PO) sebelum pengambilan?');
        $response->assertSee('Buka di Google Maps');
        $response->assertSee('text-base', false);
        $response->assertDontSee('MySQL');
        $response->assertDontSee('sebelum kirim?');
        $response->assertDontSee('ongkos kirim');
        $response->assertDontSee('Paket Duet Brownies');
        $response->assertDontSee('Paket Hantaran');
        $response->assertDontSee('Paket Hemat');
        $response->assertDontSee('KUEBARU');
        $response->assertDontSee('Kurir Instan');

        $loginPage = $this->get('/admin/login');
        $loginPage->assertOk();
        $loginPage->assertDontSee('admin123');
    }

    public function test_checkout_enforces_self_pickup_zero_shipping_zero_promo_and_optional_pickup_note(): void
    {
        $promoRes = $this->postJson('/api/promos/validate', [
            'code' => 'kuebaru',
            'subtotal' => 200000,
        ]);
        $this->assertTrue(in_array($promoRes->status(), [404, 405], true));

        /** @var Product $product */
        $product = Product::query()->where('slug', 'fudgy-brownies-shiny-crust-sekat')->firstOrFail();
        $validDate = StoreSetting::current()->poCutoffInfo()['min_delivery_date'];

        $orderRes = $this->postJson('/api/orders', [
            'customer_name' => 'pembeli pickup baru',
            'customer_phone' => '081777888999',
            'delivery_method' => 'Kurir Instan',
            'delivery_date' => $validDate,
            'delivery_session' => 'Pagi 08.00-11.00',
            'address' => '',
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

        $orderRes->assertCreated();
        $this->assertSame('Pembeli Pickup Baru', $orderRes->json('order.customer_name'));
        $this->assertSame('Ambil di Rumah', $orderRes->json('order.delivery_method'));
        $this->assertSame(0, $orderRes->json('order.shipping_cost'));
        $this->assertSame(0, $orderRes->json('order.discount_amount'));
        $this->assertNull($orderRes->json('order.promo_code'));
        $this->assertSame(68000, $orderRes->json('order.total_amount'));
        $this->assertSame('Ambil langsung di Dapur Ibu Kueku', $orderRes->json('order.address'));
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
            'delivery_method' => 'Ambil di Rumah',
            'delivery_date' => $validDate,
            'delivery_session' => 'Pagi 08.00-11.00',
            'address' => 'Ambil jam 09.00',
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
            'delivery_method' => 'Ambil di Rumah',
            'delivery_date' => $validDate,
            'delivery_session' => 'Pagi 08.00-11.00',
            'address' => 'Ambil jam 09.30',
            'payment_method' => 'QRIS',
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
        $dashboard->assertSee('Daftar Pesanan &amp; Jadwal Pengambilan', false);
        $dashboard->assertSee('Tanggal &amp; Sesi Ambil', false);
        $dashboard->assertSee('Siap Diambil');
        $dashboard->assertSee('Export Excel (.xlsx)');
        $dashboard->assertSee('Export PDF');
        $dashboard->assertSee('Cetak Rekap (Print/PDF)');
        $dashboard->assertSee('Pengaturan Toko');
        $dashboard->assertSee('Alamat / Lokasi Ambil (Self-Pickup)');
        $dashboard->assertSee("order.status === 'dibatalkan'", false);
        $dashboard->assertDontSee('Siap Kirim');
        $dashboard->assertDontSee('Jadwal Pengiriman');
        $dashboard->assertDontSee('Paket Hemat');
        $dashboard->assertDontSee('Kelola Kode Promo');
        $dashboard->assertDontSee('Kurir Instan');

        $dashboardApi = $this->getJson('/admin/api/dashboard');
        $dashboardApi->assertOk()
            ->assertJsonStructure([
                'summary' => [
                    'today' => ['revenue', 'qris_revenue', 'transfer_revenue', 'order_count', 'items_sold'],
                    'this_month' => ['revenue', 'qris_revenue', 'transfer_revenue', 'order_count', 'items_sold'],
                    'this_year' => ['revenue', 'qris_revenue', 'transfer_revenue', 'order_count', 'items_sold'],
                    'today_prod_total',
                    'pending_count',
                ],
                'reports' => ['daily', 'monthly', 'yearly', 'all_orders'],
                'kitchen_prep' => ['today', 'today_bundles', 'tomorrow', 'tomorrow_bundles', 'day_after_tomorrow', 'day_after_bundles'],
                'slots',
                'orders',
                'products',
                'promos',
                'settings' => ['whatsapp_number', 'bank_name', 'pickup_address'],
            ]);

        $this->assertSame(354000, $dashboardApi->json('summary.today.qris_revenue'));
        $this->assertSame(268000, $dashboardApi->json('summary.today.transfer_revenue'));

        // Verify seeded tomorrow order (KUE-2026-002) single-cake items appear in Rekap Dapur
        $tomorrowItems = collect($dashboardApi->json('kitchen_prep.tomorrow'));
        $browniesItem = $tomorrowItems->firstWhere('product_name', 'Brownies Kukus Cokelat Lumer');
        $this->assertNotNull($browniesItem);
        $this->assertSame(2, $browniesItem['total_quantity']);

        $tomorrowBundles = collect($dashboardApi->json('kitchen_prep.tomorrow_bundles'));
        $this->assertCount(0, $tomorrowBundles);

        /** @var Product $product */
        $product = Product::query()->where('slug', 'bolu-kukus-pandan-ketan-hitam')->firstOrFail();
        $beforeSlot = (int) $product->remaining_slot;

        $manual = $this->postJson('/admin/api/orders', [
            'customer_name' => 'pelanggan wa baru',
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
        $this->assertSame('Pelanggan Wa Baru', $manual->json('order.customer_name'));

        $product->refresh();
        $this->assertSame($beforeSlot - 2, (int) $product->remaining_slot);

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
            'pickup_address' => 'Jl. Kemang Utara No. 99, Jakarta Selatan',
            'pickup_maps_url' => 'javascript:alert(1)',
            'free_shipping_min' => 250000,
            'courier_fee' => 15000,
        ])->assertStatus(422);

        $this->putJson('/admin/api/settings', [
            'whatsapp_number' => '081384665386',
            'bank_name' => 'SeaBank',
            'bank_account' => '901448990161',
            'bank_holder' => 'Hanif R (Dapur Kueku)',
            'po_cutoff_hour' => '20:00',
            'pickup_address' => 'Jl. Kemang Utara No. 99, Jakarta Selatan',
            'pickup_maps_url' => 'https://maps.app.goo.gl/kuekuKemang',
            'free_shipping_min' => 250000,
            'courier_fee' => 15000,
        ])->assertOk()
            ->assertJsonPath('settings.pickup_address', 'Jl. Kemang Utara No. 99, Jakarta Selatan')
            ->assertJsonPath('settings.pickup_maps_url', 'https://maps.app.goo.gl/kuekuKemang');

        $this->get('/')
            ->assertOk()
            ->assertSee('Jl. Kemang Utara No. 99, Jakarta Selatan');

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('settings.pickup_maps_url', 'https://maps.app.goo.gl/kuekuKemang');
    }

    public function test_admin_excel_export_builds_styled_4_sheet_reconciliation_workbook_with_formulas_and_chart(): void
    {
        /** @var User $admin */
        $admin = User::query()->where('email', 'admin@kueku.id')->firstOrFail();

        $response = $this->actingAs($admin)->get('/admin/api/reports/export-excel');
        $response->assertOk();
        $contentType = (string) $response->headers->get('content-type');
        $this->assertStringContainsString('spreadsheetml.sheet', $contentType);

        $binary = $response->streamedContent();
        $this->assertNotEmpty($binary);

        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'kueku_test_export_'.uniqid('', true).'.xlsx';
        file_put_contents($tmpPath, $binary);

        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setIncludeCharts(true);
            $spreadsheet = $reader->load($tmpPath);

            $this->assertSame(
                ['Rekap Harian', 'Rekap Bulanan', 'Rekap Tahunan', 'Detail Pesanan'],
                $spreadsheet->getSheetNames()
            );

            $detailSheet = $spreadsheet->getSheetByName('Detail Pesanan');
            $dailySheet = $spreadsheet->getSheetByName('Rekap Harian');
            $monthlySheet = $spreadsheet->getSheetByName('Rekap Bulanan');
            $yearlySheet = $spreadsheet->getSheetByName('Rekap Tahunan');

            $this->assertNotNull($detailSheet);
            $this->assertNotNull($dailySheet);
            $this->assertNotNull($monthlySheet);
            $this->assertNotNull($yearlySheet);

            // Check dark brown banner (#4A2C2A) & cream KPI cards (#FDF8F2) across sheets
            foreach ([$dailySheet, $monthlySheet, $yearlySheet, $detailSheet] as $ws) {
                $this->assertSame('4A2C2A', $ws->getStyle('A1')->getFill()->getStartColor()->getRGB());
                $this->assertSame('FDF8F2', $ws->getStyle('A4')->getFill()->getStartColor()->getRGB());
                $this->assertSame(Border::BORDER_THICK, $ws->getStyle('A4')->getBorders()->getLeft()->getBorderStyle());
                $this->assertSame('0.0%', $ws->getStyle('E6')->getNumberFormat()->getFormatCode());
            }

            // Detail Pesanan columns, =IF() formulas, badges, AutoFilter, FreezePanes, Total Row
            $expectedHeaders = [
                'No', 'Kode Pesanan', 'Tanggal Ambil', 'Nama Pemesan',
                'Rincian Menu & Varian Kue', 'Jumlah Kue', 'Metode Bayar',
                'Pemasukan QRIS', 'Pemasukan Transfer Bank', 'Total Bayar', 'Status',
            ];
            $actualHeaders = array_values($detailSheet->rangeToArray('A8:K8')[0]);
            $this->assertSame($expectedHeaders, $actualHeaders);

            $this->assertSame('A8:K11', $detailSheet->getAutoFilter()->getRange());
            $this->assertSame('A9', $detailSheet->getFreezePane());

            $this->assertStringStartsWith('=IF(', (string) $detailSheet->getCell('H9')->getValue());
            $this->assertStringStartsWith('=IF(', (string) $detailSheet->getCell('I9')->getValue());

            // Check QRIS & Transfer badge colors across rows 9..11 (orderDesc: KUE-2026-003 Menunggu Bayar QRIS, KUE-2026-002 SeaBank, KUE-2026-001 QRIS)
            $this->assertSame('FEF7E0', $detailSheet->getStyle('G9')->getFill()->getStartColor()->getRGB());
            $this->assertSame('E8F0FE', $detailSheet->getStyle('G10')->getFill()->getStartColor()->getRGB());
            $this->assertSame('FAF4EC', $detailSheet->getStyle('A10')->getFill()->getStartColor()->getRGB());

            // Verify Detail Pesanan bottom total row (#F2E3D5 + double border) & formula sums
            $this->assertSame('TOTAL KESELURUHAN', $detailSheet->getCell('A12')->getValue());
            $this->assertSame('F2E3D5', $detailSheet->getStyle('A12')->getFill()->getStartColor()->getRGB());
            $this->assertSame(Border::BORDER_DOUBLE, $detailSheet->getStyle('H12')->getBorders()->getBottom()->getBorderStyle());
            $this->assertSame('"Rp" #,##0', $detailSheet->getStyle('H12')->getNumberFormat()->getFormatCode());
            $this->assertSame('#,##0', $detailSheet->getStyle('F12')->getNumberFormat()->getFormatCode());

            $this->assertEquals(354000, $detailSheet->getCell('H12')->getCalculatedValue());
            $this->assertEquals(268000, $detailSheet->getCell('I12')->getCalculatedValue());
            $this->assertEquals(622000, $detailSheet->getCell('A5')->getCalculatedValue());

            // Rekap Harian SUMIFS sync + 3-point guide box
            $this->assertStringStartsWith('=SUMIFS(', (string) $dailySheet->getCell('D9')->getValue());
            $this->assertStringStartsWith('=SUMIFS(', (string) $dailySheet->getCell('E9')->getValue());
            $this->assertSame('=SUM(D9:E9)', (string) $dailySheet->getCell('F9')->getValue());
            $this->assertEquals(354000, $dailySheet->getCell('D11')->getCalculatedValue());
            $this->assertEquals(268000, $dailySheet->getCell('E11')->getCalculatedValue());
            $this->assertEquals(622000, $dailySheet->getCell('F11')->getCalculatedValue());
            $this->assertStringContainsString('PANDUAN SINGKAT REKONSILIASI MUTASI REKENING', (string) $dailySheet->getCell('A13')->getValue());

            // Rekap Bulanan SUMIFS + Stacked BarChart
            $this->assertStringStartsWith('=SUMIFS(', (string) $monthlySheet->getCell('D9')->getValue());
            $this->assertEquals(354000, $monthlySheet->getCell('D21')->getCalculatedValue());
            $this->assertEquals(268000, $monthlySheet->getCell('E21')->getCalculatedValue());
            $this->assertEquals(622000, $monthlySheet->getCell('F21')->getCalculatedValue());

            $charts = $monthlySheet->getChartCollection();
            $this->assertCount(1, $charts);
            $seriesList = $charts[0]->getPlotArea()?->getPlotGroup();
            $this->assertNotEmpty($seriesList);
            $this->assertSame(DataSeries::GROUPING_STACKED, $seriesList[0]->getPlotGrouping());

            // Rekap Tahunan SUMIFS
            $this->assertStringStartsWith('=SUMIFS(', (string) $yearlySheet->getCell('D9')->getValue());
            $this->assertEquals(354000, $yearlySheet->getCell('D10')->getCalculatedValue());
            $this->assertEquals(268000, $yearlySheet->getCell('E10')->getCalculatedValue());
            $this->assertEquals(622000, $yearlySheet->getCell('F10')->getCalculatedValue());
        } finally {
            @unlink($tmpPath);
        }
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
        $product = Product::query()->where('slug', 'fudgy-brownies-shiny-crust-sekat')->firstOrFail();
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
                    'variant_id' => 'reguler-10',
                    'topping_name' => 'Original',
                    'quantity' => $remaining,
                ],
                [
                    'product_id' => $product->id,
                    'variant_id' => 'besar-25',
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
        $this->assertCount(8, $products);
        $this->assertSame(0, Product::query()->where('is_bundle', true)->count());
        $this->assertSame(0, Promo::query()->count());

        foreach ($products as $product) {
            $relative = ltrim((string) $product->image, '/');
            $this->assertFileExists(public_path($relative), "Missing image for {$product->slug}");
        }
    }

    public function test_checkout_rejects_client_price_manipulation_and_invalid_variants(): void
    {
        /** @var Product $product */
        $product = Product::query()->where('slug', 'fudgy-brownies-shiny-crust-sekat')->firstOrFail();
        $validDate = StoreSetting::current()->poCutoffInfo()['min_delivery_date'];

        $tamperedTotal = $this->postJson('/api/orders', [
            'customer_name' => 'Attacker Total',
            'customer_phone' => '081111222333',
            'delivery_date' => $validDate,
            'delivery_session' => 'Pagi 08.00-11.00',
            'total_amount' => 1,
            'items' => [
                ['product_id' => $product->id, 'variant_id' => 'reguler-10', 'topping_name' => 'Original', 'quantity' => 1],
            ],
        ]);
        $tamperedTotal->assertStatus(422);

        $tamperedItemPrice = $this->postJson('/api/orders', [
            'customer_name' => 'Attacker Item',
            'customer_phone' => '081111222334',
            'delivery_date' => $validDate,
            'delivery_session' => 'Pagi 08.00-11.00',
            'items' => [
                ['product_id' => $product->id, 'variant_id' => 'reguler-10', 'topping_name' => 'Original', 'price' => 1, 'quantity' => 1],
            ],
        ]);
        $tamperedItemPrice->assertStatus(422);

        $invalidVariant = $this->postJson('/api/orders', [
            'customer_name' => 'Bad Variant',
            'customer_phone' => '081111222335',
            'delivery_date' => $validDate,
            'delivery_session' => 'Pagi 08.00-11.00',
            'items' => [
                ['product_id' => $product->id, 'variant_id' => 'variant-palsu', 'topping_name' => 'Original', 'quantity' => 1],
            ],
        ]);
        $invalidVariant->assertStatus(422);

        // Server calculates variant + topping strictly from database (68000 + 12000 = 80000)
        $cleanOrder = $this->postJson('/api/orders', [
            'customer_name' => 'Pembeli Sah',
            'customer_phone' => '081111222336',
            'delivery_date' => $validDate,
            'delivery_session' => 'Pagi 08.00-11.00',
            'items' => [
                ['product_id' => $product->id, 'variant_id' => 'reguler-10', 'topping_name' => 'Keju Melimpah', 'quantity' => 1],
            ],
        ]);
        $cleanOrder->assertCreated();
        $this->assertSame(80000, $cleanOrder->json('order.total_amount'));
    }

    public function test_admin_cannot_delete_active_order_but_can_delete_cancelled_order_idempotently(): void
    {
        /** @var User $admin */
        $admin = User::query()->where('email', 'admin@kueku.id')->firstOrFail();

        /** @var Order $activeOrder */
        $activeOrder = Order::query()->where('order_code', 'KUE-2026-001')->firstOrFail();
        $this->actingAs($admin)
            ->deleteJson("/admin/api/orders/{$activeOrder->id}")
            ->assertStatus(422);
        $this->assertDatabaseHas('orders', ['id' => $activeOrder->id]);

        /** @var Order $pendingOrder */
        $pendingOrder = Order::query()->where('order_code', 'KUE-2026-003')->firstOrFail();
        $this->actingAs($admin)
            ->deleteJson("/admin/api/orders/{$pendingOrder->id}")
            ->assertStatus(422);

        // Cancel KUE-2026-003 twice (verifying idempotent slot restore), then delete permanently
        /** @var Product $fudgy */
        $fudgy = Product::query()->where('slug', 'fudgy-brownies-shiny-crust-sekat')->firstOrFail();
        $slotBeforeCancel = (int) $fudgy->remaining_slot;

        $this->actingAs($admin)->patchJson("/admin/api/orders/{$pendingOrder->id}/status", ['status' => 'dibatalkan'])->assertOk();
        $fudgy->refresh();
        $slotAfterFirstCancel = (int) $fudgy->remaining_slot;
        $this->assertSame($slotBeforeCancel + 5, $slotAfterFirstCancel);

        $this->actingAs($admin)->patchJson("/admin/api/orders/{$pendingOrder->id}/status", ['status' => 'dibatalkan'])->assertOk();
        $fudgy->refresh();
        $this->assertSame($slotAfterFirstCancel, (int) $fudgy->remaining_slot);

        $this->actingAs($admin)->deleteJson("/admin/api/orders/{$pendingOrder->id}")->assertOk();
        $this->assertDatabaseMissing('orders', ['id' => $pendingOrder->id]);
        $fudgy->refresh();
        $this->assertSame($slotAfterFirstCancel, (int) $fudgy->remaining_slot);
    }

    public function test_security_non_admin_blocked_and_rate_limits_enforced(): void
    {
        $regularUser = User::query()->create([
            'name' => 'Customer Biasa',
            'email' => 'buyer@example.com',
            'password' => Hash::make('secret123'),
            'is_admin' => false,
        ]);

        $this->actingAs($regularUser)->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs($regularUser)->getJson('/admin/api/dashboard')->assertStatus(401);

        $this->post('/admin/login', [
            'email' => 'buyer@example.com',
            'password' => 'secret123',
        ])->assertRedirect();
        $this->assertGuest();

        Cache::flush();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'email' => 'admin@kueku.id',
                'password' => 'salah-password',
            ])->assertRedirect();
        }
        $throttledLogin = $this->post('/admin/login', [
            'email' => 'admin@kueku.id',
            'password' => 'salah-password',
        ]);
        $throttledLogin->assertStatus(429);
        $throttledLogin->assertSee('Terlalu Banyak Permintaan');

        /** @var Product $product */
        $product = Product::query()->where('slug', 'bolu-kukus-pandan-ketan-hitam')->firstOrFail();
        $validDate = StoreSetting::current()->poCutoffInfo()['min_delivery_date'];
        Cache::flush();

        for ($i = 0; $i < 10; $i++) {
            // Invalid empty payload still consumes checkout throttle quota safely without creating DB clutter
            $this->postJson('/api/orders', ['customer_name' => 'Test'])->assertStatus(422);
        }
        $this->postJson('/api/orders', [
            'customer_name' => 'Rate Limit Buyer',
            'customer_phone' => '081200001111',
            'delivery_date' => $validDate,
            'delivery_session' => 'Pagi 08.00-11.00',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(429);
    }

    public function test_upload_endpoints_reject_non_images_or_dangerous_filenames(): void
    {
        /** @var User $admin */
        $admin = User::query()->where('email', 'admin@kueku.id')->firstOrFail();

        $fakePhp = UploadedFile::fake()->create('exploit.php.jpg', 50, 'application/x-php');
        $this->actingAs($admin)
            ->postJson('/admin/api/products/upload-image', ['image' => $fakePhp])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson('/admin/api/settings/qris', ['qris' => $fakePhp])
            ->assertStatus(422);

        $validPng = UploadedFile::fake()->image('kue-test.png', 120, 120);
        $uploadedRes = $this->actingAs($admin)
            ->postJson('/admin/api/products/upload-image', ['image' => $validPng]);
        $uploadedRes->assertOk();
        $uploadedUrl = (string) $uploadedRes->json('url');
        $this->assertStringStartsWith('/images/products/', $uploadedUrl);
        $this->assertStringEndsWith('.png', $uploadedUrl);

        $savedFile = public_path(ltrim($uploadedUrl, '/'));
        $this->assertFileExists($savedFile);
        File::delete($savedFile);
    }

    public function test_empty_orders_and_custom_error_pages_render_without_500(): void
    {
        Order::query()->delete();

        $this->get('/')->assertOk();

        /** @var User $admin */
        $admin = User::query()->where('email', 'admin@kueku.id')->firstOrFail();
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->getJson('/admin/api/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/api/reports/export-excel')->assertOk();

        $notFound = $this->get('/halaman-tidak-ditemukan-xyz');
        $notFound->assertStatus(404);
        $notFound->assertSee('Halaman Tidak Ditemukan');
    }

    public function test_wib_timezone_operational_hours_and_manual_close_order_controls(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $envExample = file_get_contents(base_path('.env.example'));
        $this->assertNotFalse($envExample);
        $this->assertStringContainsString('APP_TIMEZONE=Asia/Jakarta', $envExample);

        /** @var Product $product */
        $product = Product::query()->where('slug', 'fudgy-brownies-shiny-crust-sekat')->firstOrFail();
        $initialSlot = (int) $product->remaining_slot;
        $ordersBefore = Order::query()->count();

        $buildOrderPayload = function () use ($product): array {
            $validDate = StoreSetting::current()->poCutoffInfo()['min_delivery_date'];

            return [
                'customer_name' => 'Pembeli Jam Operasional',
                'customer_phone' => '081288899900',
                'delivery_date' => $validDate,
                'delivery_session' => 'Pagi 08.00-11.00',
                'payment_method' => 'QRIS',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'variant_id' => 'reguler-10',
                        'topping_name' => 'Original',
                        'quantity' => 1,
                    ],
                ],
            ];
        };

        // 1. Before open_hour (06:59 WIB) -> blocked & Close Order banner shown
        $this->travelTo(CarbonImmutable::create(2026, 12, 11, 6, 59, 0, 'Asia/Jakarta'));
        $earlyPage = $this->get('/');
        $earlyPage->assertOk()
            ->assertSee('Maaf, pemesanan sedang tutup (Close Order). Order kembali dibuka pukul 07.00 WIB')
            ->assertSee('Pemesanan Sedang Tutup');

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('order_status.is_open', false)
            ->assertJsonPath('order_status.is_outside_hours', true);

        $earlyOrder = $this->postJson('/api/orders', $buildOrderPayload());
        $earlyOrder->assertStatus(422)
            ->assertJsonPath('order_status.is_open', false);
        $this->assertStringContainsString('07.00 WIB', (string) $earlyOrder->json('error'));
        $this->assertSame($ordersBefore, Order::query()->count());
        $this->assertSame($initialSlot, (int) $product->fresh()->remaining_slot);

        // 2. At / after close_hour (20:00 WIB & 22:45 WIB) -> blocked
        foreach ([20, 22] as $closedHour) {
            $this->travelTo(CarbonImmutable::create(2026, 12, 11, $closedHour, 0, 0, 'Asia/Jakarta'));
            $lateOrder = $this->postJson('/api/orders', $buildOrderPayload());
            $lateOrder->assertStatus(422)
                ->assertJsonPath('order_status.close_reason', 'outside_hours');
            $this->assertStringContainsString('Close Order', (string) $lateOrder->json('error'));
        }
        $this->assertSame($ordersBefore, Order::query()->count());

        // 3. Inside operational hours (07:00 WIB) -> open & order accepted
        $this->travelTo(CarbonImmutable::create(2026, 12, 11, 7, 0, 0, 'Asia/Jakarta'));
        $openPage = $this->get('/');
        $openPage->assertOk()
            ->assertDontSee('Maaf, pemesanan sedang tutup (Close Order)');

        $this->postJson('/api/orders', $buildOrderPayload())->assertCreated();
        $ordersBefore++;

        // 4. Manual Close Order switch by Admin during daytime (10:00 WIB)
        $this->travelTo(CarbonImmutable::create(2026, 12, 11, 10, 0, 0, 'Asia/Jakarta'));
        /** @var User $admin */
        $admin = User::query()->where('email', 'admin@kueku.id')->firstOrFail();

        $this->actingAs($admin)
            ->patchJson('/admin/api/settings/store-status', ['is_store_open' => false])
            ->assertOk()
            ->assertJsonPath('settings.is_store_open', false)
            ->assertJsonPath('order_status.is_open', false)
            ->assertJsonPath('order_status.is_manual_closed', true);

        $this->get('/')
            ->assertOk()
            ->assertSee('Pemesanan Sedang Tutup Sementara (Close Order)')
            ->assertSee('Pemesanan Sedang Tutup');

        $manualClosedOrder = $this->postJson('/api/orders', $buildOrderPayload());
        $manualClosedOrder->assertStatus(422)
            ->assertJsonPath('order_status.is_manual_closed', true);
        $this->assertStringContainsString('Close Order Manual', (string) $manualClosedOrder->json('error'));
        $this->assertSame($ordersBefore, Order::query()->count());

        // Admin manual order remains allowed even while storefront PO is closed manually
        $manualPayload = $buildOrderPayload();
        $manualPayload['initial_status'] = 'diproses';
        $this->actingAs($admin)->postJson('/admin/api/orders', $manualPayload)->assertCreated();
        $ordersBefore++;

        // 5. Admin updates custom operational hours & re-opens store
        $this->actingAs($admin)->putJson('/admin/api/settings', [
            'whatsapp_number' => '081384665386',
            'bank_name' => 'SeaBank',
            'bank_account' => '901448990161',
            'bank_holder' => 'Hanif R (Dapur Kueku)',
            'po_cutoff_hour' => '20:00',
            'is_store_open' => true,
            'open_hour' => '18:00',
            'close_hour' => '08:00',
            'pickup_address' => 'Jl. Kemang Timur No. 48, Jakarta Selatan',
            'free_shipping_min' => 250000,
            'courier_fee' => 15000,
        ])->assertStatus(422);

        $this->actingAs($admin)->putJson('/admin/api/settings', [
            'whatsapp_number' => '081384665386',
            'bank_name' => 'SeaBank',
            'bank_account' => '901448990161',
            'bank_holder' => 'Hanif R (Dapur Kueku)',
            'po_cutoff_hour' => '20:00',
            'is_store_open' => true,
            'open_hour' => '09:00',
            'close_hour' => '17:00',
            'pickup_address' => 'Jl. Kemang Timur No. 48, Jakarta Selatan',
            'free_shipping_min' => 250000,
            'courier_fee' => 15000,
        ])->assertOk()
            ->assertJsonPath('settings.is_store_open', true)
            ->assertJsonPath('settings.open_hour', '09:00')
            ->assertJsonPath('settings.close_hour', '17:00')
            ->assertJsonPath('order_status.is_open', true);

        // At 08:30 WIB, custom open_hour 09:00 rejects storefront order
        $this->travelTo(CarbonImmutable::create(2026, 12, 11, 8, 30, 0, 'Asia/Jakarta'));
        $customClosedOrder = $this->postJson('/api/orders', $buildOrderPayload());
        $customClosedOrder->assertStatus(422);
        $this->assertStringContainsString('09.00 WIB', (string) $customClosedOrder->json('error'));

        // At 12:00 WIB, custom open_hour 09:00-17:00 accepts storefront order
        $this->travelTo(CarbonImmutable::create(2026, 12, 11, 12, 0, 0, 'Asia/Jakarta'));
        $this->postJson('/api/orders', $buildOrderPayload())->assertCreated();
    }
}
