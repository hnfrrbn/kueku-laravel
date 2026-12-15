<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'customer_name',
        'city',
        'ordered_item',
        'rating',
        'quote',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    /**
     * Serialize testimonial for storefront & admin JSON responses.
     *
     * @return array{id: int, customer_name: string, city: string, ordered_item: string, rating: int, quote: string}
     */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'customer_name' => $this->customer_name,
            'city' => $this->city,
            'ordered_item' => $this->ordered_item,
            'rating' => max(1, min(5, (int) $this->rating)),
            'quote' => $this->quote,
        ];
    }
}
