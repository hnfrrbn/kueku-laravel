<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'whatsapp_number',
        'bank_name',
        'bank_account',
        'bank_holder',
        'qris_image',
        'qris_merchant_name',
        'qris_nmid',
        'po_cutoff_hour',
        'pickup_address',
        'pickup_maps_url',
        'free_shipping_min',
        'courier_fee',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'free_shipping_min' => 'integer',
            'courier_fee' => 'integer',
        ];
    }

    /**
     * Get singleton store settings row, creating default if missing.
     */
    public static function current(): self
    {
        $setting = self::query()->first();
        if ($setting !== null) {
            return $setting;
        }

        return self::query()->create([
            'whatsapp_number' => '081384665386',
            'bank_name' => 'SeaBank',
            'bank_account' => '901448990161',
            'bank_holder' => 'Hanif R (Dapur Kueku)',
            'qris_image' => '/images/qris-kueku.jpeg',
            'qris_merchant_name' => 'Kueku Dapur Ibu',
            'qris_nmid' => 'ID1026618653335',
            'po_cutoff_hour' => '20:00',
            'pickup_address' => 'Jl. Kemang Timur No. 48, Kel. Bangka, Kec. Mampang Prapatan, Jakarta Selatan 12730',
            'pickup_maps_url' => null,
            'free_shipping_min' => 250000,
            'courier_fee' => 15000,
        ]);
    }

    /**
     * Return WhatsApp number formatted in international 62xxx format.
     */
    public function whatsapp62(): string
    {
        $digits = preg_replace('/[^\d]/', '', (string) $this->whatsapp_number) ?? '';
        if ($digits === '') {
            return '6281384665386';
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
     * Parse PO cutoff hour string (e.g. "20:00") into [hour, minute].
     *
     * @return array{hour: int, minute: int}
     */
    public function cutoffParts(): array
    {
        $raw = trim((string) $this->po_cutoff_hour);
        if (preg_match('/^(\d{1,2}):(\d{2})$/', $raw, $matches) === 1) {
            $hour = max(0, min(23, (int) $matches[1]));
            $minute = max(0, min(59, (int) $matches[2]));

            return ['hour' => $hour, 'minute' => $minute];
        }

        $hour = max(0, min(23, (int) $raw));

        return ['hour' => $hour ?: 20, 'minute' => 0];
    }

    /**
     * Compute active PO cutoff state in Asia/Jakarta (WIB).
     *
     * @return array{is_after_cutoff: bool, cutoff_hour_display: string, cutoff_hour: int, cutoff_minute: int, min_delivery_date: string, min_delivery_date_label: string}
     */
    public function poCutoffInfo(?CarbonImmutable $now = null): array
    {
        $nowWib = ($now ?? CarbonImmutable::now('Asia/Jakarta'))->timezone('Asia/Jakarta');
        $parts = $this->cutoffParts();
        $cutoffToday = $nowWib->setTime($parts['hour'], $parts['minute'], 0);
        $isAfterCutoff = $nowWib->greaterThanOrEqualTo($cutoffToday);
        $minDelivery = $nowWib->addDays($isAfterCutoff ? 2 : 1)->startOfDay();

        return [
            'is_after_cutoff' => $isAfterCutoff,
            'cutoff_hour_display' => sprintf('%02d:%02d', $parts['hour'], $parts['minute']),
            'cutoff_hour' => $parts['hour'],
            'cutoff_minute' => $parts['minute'],
            'min_delivery_date' => $minDelivery->format('Y-m-d'),
            'min_delivery_date_label' => $minDelivery->locale('id')->translatedFormat('d M Y'),
        ];
    }

    /**
     * Serialize settings for frontend usage.
     *
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'whatsapp_number' => $this->whatsapp_number,
            'whatsapp_62' => $this->whatsapp62(),
            'bank_name' => $this->bank_name,
            'bank_account' => $this->bank_account,
            'bank_holder' => $this->bank_holder,
            'qris_image' => $this->qris_image ?: '/images/qris-kueku.jpeg',
            'qris_merchant_name' => $this->qris_merchant_name ?: 'Kueku Dapur Ibu',
            'qris_nmid' => $this->qris_nmid ?: 'ID1026618653335',
            'po_cutoff_hour' => $this->po_cutoff_hour ?: '20:00',
            'pickup_address' => $this->pickup_address ?: 'Jl. Kemang Timur No. 48, Kel. Bangka, Kec. Mampang Prapatan, Jakarta Selatan 12730',
            'pickup_maps_url' => $this->pickup_maps_url ?: '',
            'free_shipping_min' => (int) $this->free_shipping_min,
            'courier_fee' => (int) $this->courier_fee,
        ];
    }
}
