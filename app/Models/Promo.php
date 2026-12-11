<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'description',
        'type',
        'value',
        'min_purchase',
        'max_discount',
        'used_count',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'min_purchase' => 'integer',
            'max_discount' => 'integer',
            'used_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Calculate discount amount for a given subtotal.
     */
    public function calculateDiscount(int $subtotal): int
    {
        if ($subtotal < (int) $this->min_purchase) {
            return 0;
        }

        if ($this->type === 'percent') {
            $discount = (int) round(($subtotal * (int) $this->value) / 100);
            if ($this->max_discount !== null && $discount > (int) $this->max_discount) {
                return (int) $this->max_discount;
            }

            return $discount;
        }

        return min($subtotal, (int) $this->value);
    }
}
