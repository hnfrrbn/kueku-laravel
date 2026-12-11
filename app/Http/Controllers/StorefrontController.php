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
        $orderStatus = $settings->orderOperationalInfo();

        $products = Product::query()
            ->where('is_active', true)
            ->where('is_bundle', false)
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
                'question' => 'Berapa minimal waktu Pre-Order (PO) sebelum pengambilan?',
                'answer' => 'Minimal pemesanan adalah H-1 sebelum tanggal pengambilan karena seluruh adonan dipanggang dan dikukus segar sesuai antrean slot harian. Untuk pesanan di atas 10 box atau acara arisan besar, disarankan memesan H-2 agar slot dapur terjamin.',
            ],
            [
                'question' => 'Bagaimana sistem pemesanan & pengambilannya?',
                'answer' => 'Seluruh kue dibuat segar dengan sistem Pre-Order (PO H-1) menggunakan metode Ambil di Rumah (Self-Pickup — Gratis) di '.($settings->pickup_address ?: 'Jl. Kemang Timur No. 48, Jakarta Selatan').'. Semua kue dikemas rapi menggunakan box kraft tebal.',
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
            'orderStatus' => $orderStatus,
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
            ->where('is_bundle', false)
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
                'order_status' => $settings->orderOperationalInfo(),
            ])
            ->header('Cache-Control', 'no-store');
    }

    /**
     * Create a buyer order and deduct product slots atomically.
     */
    public function storeOrder(Request $request): JsonResponse
    {
        if (
            $request->hasAny(['price', 'subtotal', 'discount_amount', 'shipping_cost', 'total_amount'])
            || collect((array) $request->input('items', []))->contains(
                static fn (mixed $item): bool => is_array($item)
                    && (array_key_exists('price', $item) || array_key_exists('unit_price', $item) || array_key_exists('subtotal', $item))
            )
        ) {
            return response()->json([
                'error' => 'Manipulasi harga, diskon, atau ongkos kirim tidak diperbolehkan.',
            ], 422);
        }

        $orderStatus = StoreSetting::current()->orderOperationalInfo();
        if (! $orderStatus['is_open']) {
            return response()->json([
                'error' => $orderStatus['rejection_message'],
                'order_status' => $orderStatus,
            ], 422);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:32'],
            'delivery_method' => ['nullable', 'string', 'max:40'],
            'delivery_date' => ['required', 'date_format:Y-m-d'],
            'delivery_session' => ['required', 'in:Pagi 08.00-11.00,Sore 14.00-17.00'],
            'address' => ['nullable', 'string', 'max:500'],
            'greeting_card' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['nullable', 'in:QRIS,SeaBank'],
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
            'delivery_date.required' => 'Tanggal pengambilan wajib dipilih.',
            'items.required' => 'Keranjang pesanan masih kosong.',
        ]);

        // Enforce self-pickup with Rp 0 shipping, Rp 0 promo discount, and normalized buyer name capitalization
        $validated['customer_name'] = ucwords(strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $validated['customer_name']))));
        $validated['delivery_method'] = 'Ambil di Rumah';
        $validated['promo_code'] = null;

        try {
            $order = $this->orderSlotService->createOrder($validated, false);
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        $products = Product::query()
            ->where('is_active', true)
            ->where('is_bundle', false)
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
            ->where('is_bundle', false)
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
            ->where('is_bundle', false)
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
