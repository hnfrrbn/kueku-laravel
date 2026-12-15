<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderSlotService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminOrderController extends Controller
{
    public function __construct(
        private readonly OrderSlotService $orderSlotService,
    ) {}

    /**
     * Create a manual order from the admin dashboard or green slot shortcut.
     */
    public function storeManual(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:32'],
            'delivery_method' => ['nullable', 'string', 'max:40'],
            'delivery_date' => ['required', 'date_format:Y-m-d'],
            'delivery_session' => ['required', 'in:Pagi 08.00-11.00,Sore 14.00-17.00'],
            'address' => ['nullable', 'string', 'max:500'],
            'greeting_card' => ['nullable', 'string', 'max:500'],
            'promo_code' => ['nullable', 'string', 'max:50'],
            'payment_method' => ['nullable', 'in:QRIS,SeaBank'],
            'initial_status' => ['nullable', 'in:menunggu_bayar,lunas,diproses'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.variant_id' => ['nullable', 'string', 'max:80'],
            'items.*.variant_name' => ['nullable', 'string', 'max:150'],
            'items.*.topping_name' => ['nullable', 'string', 'max:100'],
            'items.*.note' => ['nullable', 'string', 'max:300'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $validated['customer_name'] = ucwords(strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $validated['customer_name']))));
        $validated['delivery_method'] = 'Ambil di Rumah';
        $validated['promo_code'] = null;

        try {
            $order = $this->orderSlotService->createOrder($validated, true);
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json(['order' => $order->toApiArray()], 201);
    }

    /**
     * Update an order's status (Lunas / ACC -> lunas, Proses / Panggang -> diproses, Siap Diambil, Selesai, Batal).
     */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ]);

        try {
            $updated = $this->orderSlotService->updateOrderStatus(
                $order,
                OrderStatus::from((string) $validated['status'])
            );
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json(['order' => $updated->toApiArray()]);
    }

    /**
     * Permanently delete an order ONLY when its status is cancelled (dibatalkan).
     */
    public function destroy(Order $order): JsonResponse
    {
        if ($order->status !== OrderStatus::Dibatalkan) {
            return response()->json([
                'error' => 'Pesanan aktif atau sudah diproses tidak boleh dihapus. Batalkan pesanan terlebih dahulu.',
            ], 422);
        }

        $this->orderSlotService->deleteOrder($order);

        return response()->json(['deleted' => true]);
    }
}
