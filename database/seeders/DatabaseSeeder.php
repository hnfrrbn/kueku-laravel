<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promo;
use App\Models\StoreSetting;
use App\Models\Testimonial;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@kueku.id'],
            [
                'name' => 'Ibu Kueku (Admin)',
                'password' => Hash::make('admin123'),
                'is_admin' => true,
            ]
        );

        StoreSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'whatsapp_number' => '081384665386',
                'bank_name' => 'SeaBank',
                'bank_account' => '901448990161',
                'bank_holder' => 'Hanif R (Dapur Kueku)',
                'qris_image' => '/images/qris-kueku.jpeg',
                'qris_merchant_name' => 'Kueku Dapur Ibu',
                'qris_nmid' => 'ID1026618653335',
                'po_cutoff_hour' => '20:00',
                'free_shipping_min' => 250000,
                'courier_fee' => 15000,
            ]
        );

        $standardToppings = [
            ['name' => 'Original', 'extra_price' => 0],
            ['name' => 'Keju Melimpah', 'extra_price' => 12000],
            ['name' => 'Almond Panggang', 'extra_price' => 15000],
            ['name' => 'Chocochips', 'extra_price' => 10000],
            ['name' => 'Mix', 'extra_price' => 15000],
        ];

        $boluToppings = [
            ['name' => 'Original', 'extra_price' => 0],
            ['name' => 'Keju Melimpah', 'extra_price' => 10000],
            ['name' => 'Almond Panggang', 'extra_price' => 12000],
            ['name' => 'Chocochips', 'extra_price' => 8000],
            ['name' => 'Mix', 'extra_price' => 14000],
        ];

        $bundleToppings = [
            ['name' => 'Original', 'extra_price' => 0],
            ['name' => 'Keju Melimpah', 'extra_price' => 15000],
            ['name' => 'Almond Panggang', 'extra_price' => 18000],
            ['name' => 'Chocochips', 'extra_price' => 12000],
            ['name' => 'Mix', 'extra_price' => 20000],
        ];

        $productsData = [
            // 8 Kue Satuan
            [
                'slug' => 'fudgy-brownies-shiny-crust-sekat',
                'name' => 'Fudgy Brownies Shiny Crust Sekat',
                'category' => 'Brownies',
                'description' => 'Brownies panggang dark couverture 70% dengan lapisan shiny crust renyah di atas dan tekstur fudgy pekat yang lumer di setiap gigitan.',
                'portion_info' => '± 10–36 potong (3–15 orang)',
                'image' => '/images/fudgy-brownies-sekat.jpg',
                'badge' => 'Best Seller',
                'original_price' => null,
                'is_bundle' => false,
                'variants' => [
                    ['id' => 'reguler-10', 'label' => 'Reguler 20×10 cm (10 Sekat)', 'price' => 68000, 'portion' => '± 10 potong • untuk 3–5 orang'],
                    ['id' => 'besar-25', 'label' => 'Besar 20×20 cm (25 Sekat)', 'price' => 128000, 'portion' => '± 25 potong • untuk 6–10 orang'],
                    ['id' => 'jumbo-36', 'label' => 'Jumbo 22×22 cm (36 Sekat)', 'price' => 165000, 'portion' => '± 36 potong • untuk 10–15 orang'],
                ],
                'toppings' => $standardToppings,
                'min_order' => 1,
                'daily_quota' => 12,
                'remaining_slot' => 12,
                'is_active' => true,
            ],
            [
                'slug' => 'brownies-kukus-cokelat-lumer',
                'name' => 'Brownies Kukus Cokelat Lumer',
                'category' => 'Brownies',
                'description' => 'Brownies kukus super lembut dengan lapisan cokelat ganache di tengah dan siraman cokelat leleh yang memanjakan lidah.',
                'portion_info' => '± 10–20 potong (4–10 orang)',
                'image' => '/images/brownies-kukus-lumer.jpg',
                'badge' => 'Fresh Today',
                'original_price' => null,
                'is_bundle' => false,
                'variants' => [
                    ['id' => 'reguler-20x10', 'label' => 'Reguler 20×10 cm', 'price' => 62000, 'portion' => '± 10 potong • untuk 4–5 orang'],
                    ['id' => 'besar-20x20', 'label' => 'Besar 20×20 cm', 'price' => 115000, 'portion' => '± 20 potong • untuk 6–10 orang'],
                ],
                'toppings' => $standardToppings,
                'min_order' => 1,
                'daily_quota' => 14,
                'remaining_slot' => 14,
                'is_active' => true,
            ],
            [
                'slug' => 'brownies-panggang-espresso-caramel',
                'name' => 'Brownies Panggang Espresso Caramel',
                'category' => 'Brownies',
                'description' => 'Perpaduan cokelat hitam premium dengan sentuhan aroma kopi espresso halus dan siraman karamel gurih buatan dapur Ibu.',
                'portion_info' => '± 10–24 potong (3–10 orang)',
                'image' => '/images/brownies-espresso-caramel.jpg',
                'badge' => null,
                'original_price' => null,
                'is_bundle' => false,
                'variants' => [
                    ['id' => 'reguler-20x10', 'label' => 'Reguler 20×10 cm', 'price' => 74000, 'portion' => '± 10 potong • untuk 3–5 orang'],
                    ['id' => 'besar-20x20', 'label' => 'Besar 20×20 cm', 'price' => 138000, 'portion' => '± 24 potong • untuk 6–10 orang'],
                ],
                'toppings' => $standardToppings,
                'min_order' => 1,
                'daily_quota' => 10,
                'remaining_slot' => 10,
                'is_active' => true,
            ],
            [
                'slug' => 'bolu-kukus-mekar-klasik',
                'name' => 'Bolu Kukus Mekar Klasik',
                'category' => 'Bolu Kukus',
                'description' => 'Bolu kukus mekar empat kelopak tanpa pengembang buatan, selembut kapas dengan rasa susu vanila, moka cokelat, dan pandan alami.',
                'portion_info' => '10–30 buah mekar (4–18 orang)',
                'image' => '/images/bolu-kukus-mekar.jpg',
                'badge' => 'Fresh Today',
                'original_price' => null,
                'is_bundle' => false,
                'variants' => [
                    ['id' => 'box-10', 'label' => 'Box Isi 10 Pcs', 'price' => 45000, 'portion' => '10 buah mekar • untuk 4–6 orang'],
                    ['id' => 'box-20', 'label' => 'Box Isi 20 Pcs', 'price' => 85000, 'portion' => '20 buah mekar • untuk 8–12 orang'],
                    ['id' => 'box-30', 'label' => 'Box Isi 30 Pcs', 'price' => 122000, 'portion' => '30 buah mekar • untuk 12–18 orang'],
                ],
                'toppings' => $boluToppings,
                'min_order' => 2,
                'daily_quota' => 18,
                'remaining_slot' => 18,
                'is_active' => true,
            ],
            [
                'slug' => 'bolu-kukus-gula-merah-santan',
                'name' => 'Bolu Kukus Gula Merah Santan Wangi',
                'category' => 'Bolu Kukus',
                'description' => 'Menggunakan gula aren asli dan santan peras segar sehingga harumnya menggoda, mekar sempurna, empuk, dan tidak serik di tenggorokan.',
                'portion_info' => '10–30 buah mekar (4–18 orang)',
                'image' => '/images/bolu-kukus-gula-merah.jpg',
                'badge' => 'Best Seller',
                'original_price' => null,
                'is_bundle' => false,
                'variants' => [
                    ['id' => 'box-10', 'label' => 'Box Isi 10 Pcs', 'price' => 48000, 'portion' => '10 buah mekar • untuk 4–6 orang'],
                    ['id' => 'box-20', 'label' => 'Box Isi 20 Pcs', 'price' => 90000, 'portion' => '20 buah mekar • untuk 8–12 orang'],
                    ['id' => 'box-30', 'label' => 'Box Isi 30 Pcs', 'price' => 128000, 'portion' => '30 buah mekar • untuk 12–18 orang'],
                ],
                'toppings' => $boluToppings,
                'min_order' => 2,
                'daily_quota' => 16,
                'remaining_slot' => 16,
                'is_active' => true,
            ],
            [
                'slug' => 'bolu-kukus-pandan-ketan-hitam',
                'name' => 'Bolu Kukus Pandan Ketan Hitam',
                'category' => 'Bolu Kukus',
                'description' => 'Dua lapis harmonis antara sponge pandan suji yang harum dengan ketan hitam pulen kaya cita rasa tradisional yang lembut.',
                'portion_info' => '± 12–20 potong (5–12 orang)',
                'image' => '/images/bolu-kukus-pandan-ketan.jpg',
                'badge' => null,
                'original_price' => null,
                'is_bundle' => false,
                'variants' => [
                    ['id' => 'bulat-20', 'label' => 'Loyang Bulat Ø 20 cm', 'price' => 78000, 'portion' => '± 12 potong • untuk 5–7 orang'],
                    ['id' => 'persegi-20', 'label' => 'Loyang Persegi 20×20 cm', 'price' => 110000, 'portion' => '± 20 potong • untuk 8–12 orang'],
                ],
                'toppings' => $boluToppings,
                'min_order' => 1,
                'daily_quota' => 10,
                'remaining_slot' => 10,
                'is_active' => true,
            ],
            [
                'slug' => 'bolu-pisang-panggang-karamel',
                'name' => 'Bolu Pisang Panggang Karamel Kenari',
                'category' => 'Bolu Pisang',
                'description' => 'Dibuat dari pisang ambon matang pohon dengan mentega Wijsman, bertekstur lembap, harum kayu manis tipis, dan taburan kenari panggang.',
                'portion_info' => '± 12–18 potong (4–10 orang)',
                'image' => '/images/bolu-pisang-panggang.jpg',
                'badge' => 'Best Seller',
                'original_price' => null,
                'is_bundle' => false,
                'variants' => [
                    ['id' => 'loaf-22', 'label' => 'Loaf Reguler 22×10 cm', 'price' => 68000, 'portion' => '± 12 potong • untuk 4–6 orang'],
                    ['id' => 'bulat-22', 'label' => 'Loyang Bulat Ø 22 cm', 'price' => 112000, 'portion' => '± 18 potong • untuk 7–10 orang'],
                ],
                'toppings' => $boluToppings,
                'min_order' => 1,
                'daily_quota' => 12,
                'remaining_slot' => 12,
                'is_active' => true,
            ],
            [
                'slug' => 'bolu-pisang-kukus-cokelat',
                'name' => 'Bolu Pisang Kukus Cokelat Lumer',
                'category' => 'Bolu Pisang',
                'description' => 'Bolu pisang kukus ekstra lembut dengan pusaran cokelat pekat, cocok untuk teman minum teh sore maupun camilan ramah anak.',
                'portion_info' => '± 12–20 potong (4–12 orang)',
                'image' => '/images/bolu-pisang-kukus.jpg',
                'badge' => 'Fresh Today',
                'original_price' => null,
                'is_bundle' => false,
                'variants' => [
                    ['id' => 'loaf-22', 'label' => 'Loaf Reguler 22×10 cm', 'price' => 65000, 'portion' => '± 12 potong • untuk 4–6 orang'],
                    ['id' => 'persegi-20', 'label' => 'Loyang Persegi 20×20 cm', 'price' => 108000, 'portion' => '± 20 potong • untuk 8–12 orang'],
                ],
                'toppings' => $boluToppings,
                'min_order' => 1,
                'daily_quota' => 12,
                'remaining_slot' => 12,
                'is_active' => true,
            ],
            // 3 Paket Bundling Hemat
            [
                'slug' => 'paket-duet-brownies-bolu-pisang',
                'name' => 'Paket Duet Brownies & Bolu Pisang',
                'category' => 'Paket Hantaran',
                'description' => 'Kombinasi paling dicari: 1 Loyang Fudgy Brownies Sekat + 1 Loaf Bolu Pisang Panggang hangat dalam kemasan cantik berpita.',
                'portion_info' => '± 22–37 potong (6–16 orang)',
                'image' => '/images/paket-duet-hantaran.jpg',
                'badge' => 'Hemat 15%',
                'original_price' => 175000,
                'is_bundle' => true,
                'variants' => [
                    [
                        'id' => 'duet-reguler',
                        'label' => 'Duet Reguler (Brownies 20×10 + Bolu Pisang Loaf)',
                        'price' => 125000,
                        'portion' => '± 22 potong total • untuk 6–10 orang',
                        'components' => [
                            ['product_name' => 'Fudgy Brownies Shiny Crust Sekat', 'variant_name' => 'Reguler 20×10 cm (10 Sekat)', 'qty' => 1],
                            ['product_name' => 'Bolu Pisang Panggang Karamel Kenari', 'variant_name' => 'Loaf Reguler 22×10 cm', 'qty' => 1],
                        ],
                    ],
                    [
                        'id' => 'duet-besar',
                        'label' => 'Duet Besar (Brownies 20×20 + Bolu Pisang Loaf)',
                        'price' => 149000,
                        'portion' => '± 37 potong total • untuk 10–16 orang',
                        'components' => [
                            ['product_name' => 'Fudgy Brownies Shiny Crust Sekat', 'variant_name' => 'Besar 20×20 cm (25 Sekat)', 'qty' => 1],
                            ['product_name' => 'Bolu Pisang Panggang Karamel Kenari', 'variant_name' => 'Loaf Reguler 22×10 cm', 'qty' => 1],
                        ],
                    ],
                ],
                'toppings' => $bundleToppings,
                'min_order' => 1,
                'daily_quota' => 8,
                'remaining_slot' => 8,
                'is_active' => true,
            ],
            [
                'slug' => 'paket-arisan-pengajian-hangat',
                'name' => 'Paket Arisan & Pengajian Hangat',
                'category' => 'Paket Hantaran',
                'description' => 'Siap menjamu tamu tanpa repot: 2 Loyang Brownies Kukus Cokelat Lumer + 20 pcs Bolu Kukus Mekar/Gula Merah hangat.',
                'portion_info' => '± 40–50 saji kue (15–30 tamu)',
                'image' => '/images/paket-arisan.jpg',
                'badge' => 'Best Value',
                'original_price' => 265000,
                'is_bundle' => true,
                'variants' => [
                    [
                        'id' => 'arisan-20',
                        'label' => 'Paket 20 Tamu (2 Brownies Kukus + 20 Bolu Kukus)',
                        'price' => 225000,
                        'portion' => '± 40 saji kue • untuk 15–20 tamu',
                        'components' => [
                            ['product_name' => 'Brownies Kukus Cokelat Lumer', 'variant_name' => 'Reguler 20×10 cm', 'qty' => 2],
                            ['product_name' => 'Bolu Kukus Mekar / Gula Merah', 'variant_name' => 'Box Isi 10 Pcs', 'qty' => 2],
                        ],
                    ],
                    [
                        'id' => 'arisan-30',
                        'label' => 'Paket 30 Tamu (2 Brownies Kukus + 30 Bolu Kukus)',
                        'price' => 265000,
                        'portion' => '± 50 saji kue • untuk 25–30 tamu',
                        'components' => [
                            ['product_name' => 'Brownies Kukus Cokelat Lumer', 'variant_name' => 'Reguler 20×10 cm', 'qty' => 2],
                            ['product_name' => 'Bolu Kukus Mekar / Gula Merah', 'variant_name' => 'Box Isi 10 Pcs', 'qty' => 3],
                        ],
                    ],
                ],
                'toppings' => $bundleToppings,
                'min_order' => 2,
                'daily_quota' => 6,
                'remaining_slot' => 6,
                'is_active' => true,
            ],
            [
                'slug' => 'paket-hantaran-kasih-ibu',
                'name' => 'Paket Hantaran Kasih Ibu',
                'category' => 'Paket Hantaran',
                'description' => 'Hampers spesial lengkap dengan box premium, pita satin emas, serta kartu ucapan tulis tangan gratis untuk keluarga & kolega.',
                'portion_info' => '± 37–60 potong (10–25 orang)',
                'image' => '/images/paket-hantaran-ibu.jpg',
                'badge' => 'Hemat Rp 27rb',
                'original_price' => 195000,
                'is_bundle' => true,
                'variants' => [
                    [
                        'id' => 'hantaran-eksklusif',
                        'label' => 'Box Pita Eksklusif (Brownies 20×20 + Bolu Pisang)',
                        'price' => 168000,
                        'portion' => '± 37 potong total • untuk 10–15 orang',
                        'components' => [
                            ['product_name' => 'Fudgy Brownies Shiny Crust Sekat', 'variant_name' => 'Besar 20×20 cm (25 Sekat)', 'qty' => 1],
                            ['product_name' => 'Bolu Pisang Panggang Karamel Kenari', 'variant_name' => 'Loaf Reguler 22×10 cm', 'qty' => 1],
                        ],
                    ],
                    [
                        'id' => 'hantaran-vip',
                        'label' => 'Box VIP Double (2 Brownies 20×20 + Bolu Kukus)',
                        'price' => 235000,
                        'portion' => '± 60 potong total • untuk 18–25 orang',
                        'components' => [
                            ['product_name' => 'Fudgy Brownies Shiny Crust Sekat', 'variant_name' => 'Besar 20×20 cm (25 Sekat)', 'qty' => 2],
                            ['product_name' => 'Bolu Kukus Mekar / Gula Merah', 'variant_name' => 'Box Isi 10 Pcs', 'qty' => 1],
                        ],
                    ],
                ],
                'toppings' => $bundleToppings,
                'min_order' => 1,
                'daily_quota' => 8,
                'remaining_slot' => 8,
                'is_active' => true,
            ],
        ];

        $productBySlug = [];
        foreach ($productsData as $item) {
            $basePrice = min(array_map(static fn (array $v): int => (int) $v['price'], $item['variants']));
            $product = Product::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    ...$item,
                    'base_price' => $basePrice,
                ]
            );
            $productBySlug[$item['slug']] = $product;
        }

        // 2 Kode Promo
        Promo::query()->updateOrCreate(
            ['code' => 'KUEBARU'],
            [
                'description' => 'Diskon 10% khusus pesanan pertama di Kueku (maks. Rp 50.000)',
                'type' => 'percent',
                'value' => 10,
                'min_purchase' => 0,
                'max_discount' => 50000,
                'used_count' => 2,
                'is_active' => true,
            ]
        );

        Promo::query()->updateOrCreate(
            ['code' => 'HANTARAN15'],
            [
                'description' => 'Potongan langsung Rp 15.000 untuk minimal belanja Rp 150.000',
                'type' => 'fixed',
                'value' => 15000,
                'min_purchase' => 150000,
                'max_discount' => null,
                'used_count' => 1,
                'is_active' => true,
            ]
        );

        // 4 Testimoni
        if (Testimonial::query()->count() === 0) {
            $testimonials = [
                [
                    'customer_name' => 'Ibu Nanda Pratama',
                    'city' => 'Kemang, Jakarta Selatan',
                    'ordered_item' => 'Fudgy Brownies Shiny Crust Sekat',
                    'rating' => 5,
                    'quote' => 'Crust atasnya mengilap renyah, dalamnya fudgy banget dan cokelatnya terasa mahal bukan yang bikin enek. Anak-anak langsung rebutan!',
                ],
                [
                    'customer_name' => 'Mbak Larasati Putri',
                    'city' => 'Bintaro, Tangerang Selatan',
                    'ordered_item' => 'Paket Duet Brownies & Bolu Pisang',
                    'rating' => 5,
                    'quote' => 'Pesan paket duet buat hantaran mertua, sampai masih hangat dan wangi mentega banget. Kemasan pitanya juga rapi sekali.',
                ],
                [
                    'customer_name' => 'Ibu Hajah Aminah',
                    'city' => 'Cilandak, Jakarta Selatan',
                    'ordered_item' => 'Bolu Kukus Gula Merah Santan Wangi',
                    'rating' => 5,
                    'quote' => 'Untuk pengajian di rumah pesan 2 box, mekarnya cantik semua dan gula merahnya wangi alami. Tamu banyak yang tanya belinya di mana.',
                ],
                [
                    'customer_name' => 'Kak Dimas Aditya',
                    'city' => 'Kebayoran Baru, Jakarta Selatan',
                    'ordered_item' => 'Bolu Pisang Panggang Karamel Kenari',
                    'rating' => 5,
                    'quote' => 'Pisangnya kerasa asli, tidak bau essence. Dimakan besok paginya sama kopi hitam malah makin lembap dan legit!',
                ],
            ];

            foreach ($testimonials as $testimonial) {
                Testimonial::query()->create($testimonial);
            }
        }

        // 3 Contoh Pesanan (jika belum ada order)
        if (Order::query()->count() === 0) {
            $nowWib = CarbonImmutable::now('Asia/Jakarta');
            $todayDate = $nowWib->format('Y-m-d');
            $tomorrowDate = $nowWib->addDay()->format('Y-m-d');

            $fudgy = $productBySlug['fudgy-brownies-shiny-crust-sekat'];
            $pisang = $productBySlug['bolu-pisang-panggang-karamel'];
            $arisan = $productBySlug['paket-arisan-pengajian-hangat'];
            $gulaMerah = $productBySlug['bolu-kukus-gula-merah-santan'];

            // Order 1: Hari ini - Diproses (Biru di grid slot)
            $order1 = Order::query()->create([
                'order_code' => 'KUE-2026-001',
                'customer_name' => 'Ibu Nanda Pratama',
                'customer_phone' => '081298765432',
                'delivery_method' => 'Kurir Instan',
                'delivery_date' => $todayDate,
                'delivery_session' => 'Pagi 08.00-11.00',
                'address' => 'Jl. Kemang Selatan VIII No. 12, Jakarta Selatan',
                'greeting_card' => 'Selamat Ulang Tahun Mama Tercinta, sehat selalu ya!',
                'payment_method' => 'QRIS',
                'promo_code' => 'KUEBARU',
                'subtotal' => 354000,
                'discount_amount' => 35400,
                'shipping_cost' => 0,
                'total_amount' => 318600,
                'status' => OrderStatus::Diproses,
                'payment_confirmed_at' => $nowWib->subHour(),
                'expires_at' => null,
                'slot_deducted' => true,
            ]);
            $order1->items()->create([
                'product_id' => $fudgy->id,
                'product_name' => $fudgy->name,
                'variant_name' => 'Besar 20×20 cm (25 Sekat)',
                'topping_name' => 'Mix',
                'note' => 'Panggang sedikit lebih garing di pinggirnya',
                'quantity' => 2,
                'price' => 143000,
                'subtotal' => 286000,
            ]);
            $fudgy->decrement('remaining_slot', 2);

            $order1->items()->create([
                'product_id' => $pisang->id,
                'product_name' => $pisang->name,
                'variant_name' => 'Loaf Reguler 22×10 cm',
                'topping_name' => 'Original',
                'note' => 'Potong 10 iris rapi',
                'quantity' => 1,
                'price' => 68000,
                'subtotal' => 68000,
            ]);
            $pisang->decrement('remaining_slot', 1);

            // Order 2: Besok Pagi - Siap Kirim / Lunas (Merah di grid slot)
            $order2 = Order::query()->create([
                'order_code' => 'KUE-2026-002',
                'customer_name' => 'Bapak Hendra Wijaya',
                'customer_phone' => '081345678901',
                'delivery_method' => 'Ambil di Rumah',
                'delivery_date' => $tomorrowDate,
                'delivery_session' => 'Pagi 08.00-11.00',
                'address' => 'Ambil langsung di Dapur Ibu Kueku jam 08.30',
                'greeting_card' => 'Untuk acara pengajian keluarga',
                'payment_method' => 'SeaBank',
                'promo_code' => 'HANTARAN15',
                'subtotal' => 594000,
                'discount_amount' => 15000,
                'shipping_cost' => 0,
                'total_amount' => 579000,
                'status' => OrderStatus::SiapKirim,
                'payment_confirmed_at' => $nowWib->subMinutes(45),
                'expires_at' => null,
                'slot_deducted' => true,
            ]);
            $order2->items()->create([
                'product_id' => $arisan->id,
                'product_name' => $arisan->name,
                'variant_name' => 'Paket 20 Tamu (2 Brownies Kukus + 20 Bolu Kukus)',
                'topping_name' => 'Original',
                'note' => 'Kemas box terpisah per jenis kue',
                'quantity' => 2,
                'price' => 225000,
                'subtotal' => 450000,
            ]);
            $arisan->decrement('remaining_slot', 2);

            $order2->items()->create([
                'product_id' => $gulaMerah->id,
                'product_name' => $gulaMerah->name,
                'variant_name' => 'Box Isi 10 Pcs',
                'topping_name' => 'Original',
                'note' => null,
                'quantity' => 3,
                'price' => 48000,
                'subtotal' => 144000,
            ]);
            $gulaMerah->decrement('remaining_slot', 3);

            // Order 3: Besok Sore - Menunggu Bayar (Oranye di grid slot, expires_at +30 menit agar tidak langsung hangus)
            $order3 = Order::query()->create([
                'order_code' => 'KUE-2026-003',
                'customer_name' => 'Kak Rina Kusuma',
                'customer_phone' => '085611223344',
                'delivery_method' => 'Kurir Instan',
                'delivery_date' => $tomorrowDate,
                'delivery_session' => 'Sore 14.00-17.00',
                'address' => 'Kompleks Taman Permata Blok C4, Kebayoran Baru',
                'greeting_card' => 'Terima kasih atas kerja samanya, selamat menikmati!',
                'payment_method' => 'QRIS',
                'promo_code' => 'KUEBARU',
                'subtotal' => 727000,
                'discount_amount' => 50000,
                'shipping_cost' => 0,
                'total_amount' => 677000,
                'status' => OrderStatus::MenungguBayar,
                'payment_confirmed_at' => null,
                'expires_at' => $nowWib->addMinutes(28),
                'slot_deducted' => true,
            ]);
            $order3->items()->create([
                'product_id' => $fudgy->id,
                'product_name' => $fudgy->name,
                'variant_name' => 'Reguler 20×10 cm (10 Sekat)',
                'topping_name' => 'Almond Panggang',
                'note' => 'Pisahkan masing-masing pakai pita',
                'quantity' => 5,
                'price' => 83000,
                'subtotal' => 415000,
            ]);
            $fudgy->decrement('remaining_slot', 5);

            $order3->items()->create([
                'product_id' => $pisang->id,
                'product_name' => $pisang->name,
                'variant_name' => 'Loaf Reguler 22×10 cm',
                'topping_name' => 'Keju Melimpah',
                'note' => null,
                'quantity' => 4,
                'price' => 78000,
                'subtotal' => 312000,
            ]);
            $pisang->decrement('remaining_slot', 4);
        }
    }
}
