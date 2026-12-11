<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_code',
        'customer_name',
        'customer_phone',
        'delivery_method',
        'delivery_date',
        'delivery_session',
        'address',
        'greeting_card',
        'payment_method',
        'promo_code',
        'subtotal',
        'discount_amount',
        'shipping_cost',
        'total_amount',
        'status',
        'payment_confirmed_at',
        'expires_at',
        'slot_deducted',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivery_date' => 'date:Y-m-d',
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'shipping_cost' => 'integer',
            'total_amount' => 'integer',
            'status' => OrderStatus::class,
            'payment_confirmed_at' => 'datetime',
            'expires_at' => 'datetime',
            'slot_deducted' => 'boolean',
        ];
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Normalize any Indonesian phone number string into canonical 62xxx digits.
     */
    public static function normalizePhoneTo62(string $rawPhone): string
    {
        $digits = preg_replace('/[^\d]/', '', $rawPhone) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '62')) {
            return $digits;
        }
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    /**
     * Normalize Indonesian WhatsApp phone number to 62xxx format.
     */
    public function whatsapp62(): string
    {
        return self::normalizePhoneTo62((string) $this->customer_phone);
    }

    /**
     * Serialize order consistently for storefront & admin JSON responses.
     *
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        $statusEnum = $this->status instanceof OrderStatus
            ? $this->status
            : OrderStatus::from((string) $this->status);

        $items = $this->relationLoaded('items')
            ? $this->items
            : $this->items()->get();

        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'customer_name' => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'customer_wa_62' => $this->whatsapp62(),
            'delivery_method' => $this->delivery_method,
            'delivery_date' => $this->delivery_date?->format('Y-m-d'),
            'delivery_date_label' => $this->delivery_date?->locale('id')->translatedFormat('d M Y'),
            'delivery_session' => $this->delivery_session,
            'address' => $this->address,
            'greeting_card' => $this->greeting_card ?? '',
            'payment_method' => $this->payment_method,
            'promo_code' => $this->promo_code,
            'subtotal' => (int) $this->subtotal,
            'discount_amount' => (int) $this->discount_amount,
            'shipping_cost' => (int) $this->shipping_cost,
            'total_amount' => (int) $this->total_amount,
            'status' => $statusEnum->value,
            'status_label' => $statusEnum->label(),
            'status_badge_classes' => $statusEnum->badgeClasses(),
            'payment_confirmed_at' => $this->payment_confirmed_at?->toIso8601String(),
            'payment_confirmed_by_buyer' => $this->payment_confirmed_at !== null,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'created_wib' => $this->created_at?->timezone('Asia/Jakarta')->format('H:i').' WIB',
            'expires_wib' => $this->expires_at?->timezone('Asia/Jakarta')->format('H:i').' WIB',
            'slot_deducted' => (bool) $this->slot_deducted,
            'items' => $items->map(static fn (OrderItem $item): array => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'variant_name' => $item->variant_name,
                'topping_name' => $item->topping_name,
                'note' => $item->note ?? '',
                'quantity' => (int) $item->quantity,
                'price' => (int) $item->price,
                'subtotal' => (int) $item->subtotal,
            ])->values()->all(),
        ];
    }
}
