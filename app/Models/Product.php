<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'category',
        'description',
        'portion_info',
        'allergen_info',
        'image',
        'variants',
        'toppings',
        'base_price',
        'original_price',
        'min_order',
        'daily_quota',
        'remaining_slot',
        'is_bundle',
        'badge',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'toppings' => 'array',
            'base_price' => 'integer',
            'original_price' => 'integer',
            'min_order' => 'integer',
            'daily_quota' => 'integer',
            'remaining_slot' => 'integer',
            'is_bundle' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Lowest variant price for storefront display.
     */
    public function lowestPrice(): int
    {
        $variants = $this->variants ?? [];
        if (count($variants) === 0) {
            return (int) $this->base_price;
        }

        $prices = array_map(
            static fn (array $variant): int => (int) ($variant['price'] ?? 0),
            $variants
        );

        return min($prices);
    }

    /**
     * Serialize product consistently for storefront & admin JSON APIs.
     *
     * @param  array<string, mixed>  $slotMeta
     * @return array<string, mixed>
     */
    public function toApiArray(?int $remainingSlotOverride = null, array $slotMeta = []): array
    {
        $variants = array_values(array_map(
            static function (array $variant): array {
                $row = [
                    'id' => (string) ($variant['id'] ?? 'reguler'),
                    'label' => (string) ($variant['label'] ?? 'Reguler'),
                    'price' => (int) ($variant['price'] ?? 0),
                    'portion' => (string) ($variant['portion'] ?? ''),
                ];
                if (! empty($variant['components']) && is_array($variant['components'])) {
                    $row['components'] = $variant['components'];
                }

                return $row;
            },
            $this->variants ?? []
        ));

        $toppings = array_values(array_map(
            static fn (array $topping): array => [
                'name' => (string) ($topping['name'] ?? 'Original'),
                'extra_price' => (int) ($topping['extra_price'] ?? $topping['extraPrice'] ?? 0),
            ],
            $this->toppings ?? []
        ));

        $dailyQuota = max(0, (int) $this->daily_quota);
        $remainingSlot = $remainingSlotOverride !== null
            ? max(0, $remainingSlotOverride)
            : max(0, (int) $this->remaining_slot);

        $cleanBadge = trim((string) ($this->badge ?? ''));
        if (strcasecmp($cleanBadge, 'Fresh Today') === 0) {
            $cleanBadge = '';
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'category' => $this->category,
            'description' => $this->description,
            'portion_info' => $this->portion_info ?? '± 10–12 potong',
            'allergen_info' => $this->allergen_info ?? '',
            'image' => $this->image ?: '/images/fudgy-brownies-sekat.jpg',
            'variants' => $variants,
            'toppings' => $toppings,
            'base_price' => $this->lowestPrice(),
            'original_price' => $this->original_price,
            'min_order' => max(1, (int) $this->min_order),
            'daily_quota' => $dailyQuota,
            'remaining_slot' => $remainingSlot,
            'is_bundle' => (bool) $this->is_bundle,
            'badge' => $cleanBadge,
            'is_active' => (bool) $this->is_active,
            'full_dates' => $slotMeta['full_dates'] ?? [],
            'full_dates_label' => $slotMeta['full_dates_label'] ?? '',
            'full_dates_short_label' => $slotMeta['full_dates_short_label'] ?? '',
            'next_available_date' => $slotMeta['next_available_date'] ?? null,
            'next_available_date_label' => $slotMeta['next_available_date_label'] ?? null,
        ];
    }
}
