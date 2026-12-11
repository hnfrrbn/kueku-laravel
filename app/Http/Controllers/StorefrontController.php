<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\Testimonial;
use App\Services\OrderSlotService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function __construct(
        private readonly OrderSlotService $orderSlotService,
    ) {}

    /**
     * Render the warm artisanal Kueku storefront page.
     */
    public function index(): View
    {
        $this->orderSlotService->expireOverdueOrders();

        $settings = StoreSetting::current();
        $poCutoff = $settings->poCutoffInfo();

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('is_bundle')
            ->orderBy('id')
            ->get()
            ->map(static fn (Product $product): array => $product->toApiArray())
            ->values()
            ->all();

        $testimonials = Testimonial::query()
            ->orderByDesc('id')
            ->get();

        $faqs = [
            [
                'question' => 'Berapa lama ketahanan kue di suhu ruang dan kulkas?',
                'answer' => 'Fudgy Brownies bertahan 5 hari di suhu ruang sejuk dan hingga 10 hari di kulkas dalam wadah kedap udara. Bolu Pisang Panggang bertahan 3–4 hari di suhu ruang atau 7 hari di kulkas. Untuk Bolu Kukus & Brownies Kukus yang sangat lembap, tahan 2 hari di suhu ruang dan 5 hari di kulkas.',
            ],
            [
                'question' => 'Berapa minimal waktu Pre-Order (PO) sebelum kirim?',
                'answer' => 'Minimal pemesanan adalah H-1 sebelum tanggal pengiriman/ambil karena seluruh adonan dipanggang dan dikukus segar sesuai antrean slot harian. Untuk pesanan di atas 10 box atau acara arisan besar, disarankan memesan H-2 agar slot dapur terjamin.',
            ],
            [
                'question' => 'Area mana saja yang dilayani dan bagaimana kemasannya?',
                'answer' => 'Kami melayani pengantaran Kurir Instan (GoSend/GrabExpress Instant) untuk wilayah Jakarta, Depok, Tangerang Selatan, dan sekitarnya dengan biaya datar Rp 15.000, atau Anda bisa Ambil di Rumah langsung tanpa ongkir. Semua kue dikemas dengan box kraft tebal bersegel pita aman.',
            ],
            [
                'question' => 'Apakah seluruh bahan Kueku halal dan tanpa pengawet?',
                'answer' => 'Ya, 100% bahan halal pilihan—menggunakan cokelat couverture, mentega Wijsman/Anchor, gula aren asli, pisang ambon matang pohon, serta bebas bahan pengawet, pemanis buatan, maupun pengembang kimia berlebih.',
            ],
            [
                'question' => 'Metode pembayaran apa saja yang diterima di Kueku?',
                'answer' => 'Saat ini Kueku menerima pembayaran melalui QRIS & Transfer SeaBank (a.n. '.$settings->bank_holder.') agar proses konfirmasi di dapur lebih cepat dan mudah. Setelah transfer atau scan QRIS, klik tombol konfirmasi dan lampirkan foto bukti transfer di chat WhatsApp Ibu.',
            ],
        ];

        return view('storefront', [
            'products' => $products,
            'testimonials' => $testimonials,
            'settings' => $settings->toApiArray(),
            'poCutoff' => $poCutoff,
            'faqs' => $faqs,
        ]);
    }

    /**
     * Return active products with real-time remaining slots.
     */
    public function products(): JsonResponse
    {
        $this->orderSlotService->expireOverdueOrders();

        $settings = StoreSetting::current();
        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('is_bundle')
            ->orderBy('id')
            ->get()
            ->map(static fn (Product $product): array => $product->toApiArray())
            ->values()
            ->all();

        return response()
            ->json([
                'products' => $products,
                'settings' => $settings->toApiArray(),
                'po_cutoff' => $settings->poCutoffInfo(),
            ])
            ->header('Cache-Control', 'no-store');
    }

    /**
     * Validate a promo code case-insensitively.
     */
    public function validatePromo(Request $request): JsonResponse
    {
        $code = (string) $request->input('code', '');
        $subtotal = max(0, (int) $request->input('subtotal', 0));
        $customerPhone = (string) $request->input('customer_phone', '');

        $result = $this->orderSlotService->evaluatePromo($code, $subtotal, $customerPhone);
        if (! $result['valid']) {
            return response()->json([
                'valid' => false,
                'error' => $result['error'] ?? 'Kode promo tidak valid.',
            ], 422);
        }

        $promo = $result['promo'];

        return response()->json([
            'valid' => true,
            'promo' => [
                'id' => $promo->id,
                'code' => $promo->code,
                'description' => $promo->description,
                'type' => $promo->type,
                'value' => (int) $promo->value,
                'min_purchase' => (int) $promo->min_purchase,
                'max_discount' => $promo->max_discount !== null ? (int) $promo->max_discount : null,
            ],
            'discount_amount' => $result['discount_amount'],
        ]);
    }

    /**
     * Create a buyer order and deduct product slots atomically.
     */
    public function storeOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:32'],
            'delivery_method' => ['required', 'in:Kurir Instan,Ambil di Rumah'],
            'delivery_date' => ['required', 'date_format:Y-m-d'],
            'delivery_session' => ['required', 'in:Pagi 08.00-11.00,Sore 14.00-17.00'],
            'address' => ['required', 'string', 'max:500'],
            'greeting_card' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['nullable', 'in:QRIS,SeaBank'],
            'promo_code' => ['nullable', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.variant_id' => ['nullable', 'string', 'max:80'],
            'items.*.variant_name' => ['nullable', 'string', 'max:150'],
            'items.*.topping_name' => ['nullable', 'string', 'max:100'],
            'items.*.note' => ['nullable', 'string', 'max:300'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ], [
            'customer_name.required' => 'Nama lengkap wajib diisi.',
            'customer_phone.required' => 'Nomor WhatsApp wajib diisi.',
            'delivery_date.required' => 'Tanggal pengiriman atau ambil wajib dipilih.',
            'address.required' => 'Alamat pengantaran atau keterangan ambil wajib diisi.',
            'items.required' => 'Keranjang pesanan masih kosong.',
        ]);

        try {
            $order = $this->orderSlotService->createOrder($validated, false);
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('is_bundle')
            ->orderBy('id')
            ->get()
            ->map(static fn (Product $product): array => $product->toApiArray())
            ->values()
            ->all();

        return response()->json([
            'order' => $order->toApiArray(),
            'products' => $products,
        ], 201);
    }

    /**
     * Track an order by its order code.
     */
    public function trackOrder(string $orderCode): JsonResponse
    {
        $this->orderSlotService->expireOverdueOrders();

        $normalized = mb_strtoupper(trim($orderCode));
        /** @var Order|null $order */
        $order = Order::query()
            ->with('items')
            ->whereRaw('UPPER(order_code) = ?', [$normalized])
            ->first();

        if ($order === null) {
            return response()->json([
                'error' => "Pesanan dengan kode \"{$normalized}\" tidak ditemukan. Periksa kembali kode pesanan Anda.",
            ], 404);
        }

        return response()
            ->json(['order' => $order->toApiArray()])
            ->header('Cache-Control', 'no-store');
    }

    /**
     * Mark buyer WhatsApp payment confirmation timestamp.
     */
    public function confirmWa(Request $request, string $orderCode): JsonResponse
    {
        $normalized = mb_strtoupper(trim($orderCode));
        /** @var Order|null $order */
        $order = Order::query()
            ->whereRaw('UPPER(order_code) = ?', [$normalized])
            ->first();

        if ($order === null) {
            return response()->json(['error' => 'Kode pesanan tidak ditemukan.'], 404);
        }

        try {
            $updated = $this->orderSlotService->confirmBuyerWhatsApp(
                $order,
                $request->input('payment_method')
            );
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('is_bundle')
            ->orderBy('id')
            ->get()
            ->map(static fn (Product $product): array => $product->toApiArray())
            ->values()
            ->all();

        return response()->json([
            'order' => $updated->toApiArray(),
            'products' => $products,
        ]);
    }

    /**
     * Cancel an order immediately when its 30-minute timer expires and restore slots.
     */
    public function expireOrder(string $orderCode): JsonResponse
    {
        $normalized = mb_strtoupper(trim($orderCode));
        /** @var Order|null $order */
        $order = Order::query()
            ->whereRaw('UPPER(order_code) = ?', [$normalized])
            ->first();

        if ($order === null) {
            return response()->json(['error' => 'Kode pesanan tidak ditemukan.'], 404);
        }

        $updated = $this->orderSlotService->expireOrderOnTimeout($order);

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('is_bundle')
            ->orderBy('id')
            ->get()
            ->map(static fn (Product $product): array => $product->toApiArray())
            ->values()
            ->all();

        return response()->json([
            'order' => $updated->toApiArray(),
            'products' => $products,
        ]);
    }
}
