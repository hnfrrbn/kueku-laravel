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
        'is_store_open',
        'open_hour',
        'close_hour',
        'closed_dates',
        'pickup_address',
        'pickup_maps_url',
        'instagram_handle',
        'contact_email',
        'kitchen_hours_weekday',
        'kitchen_hours_saturday',
        'kitchen_hours_sunday',
        'free_shipping_min',
        'courier_fee',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_store_open' => 'boolean',
            'closed_dates' => 'array',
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
            'is_store_open' => true,
            'open_hour' => '07:00',
            'close_hour' => '20:00',
            'closed_dates' => [],
            'pickup_address' => 'Jl. Kemang Timur No. 48, Kel. Bangka, Kec. Mampang Prapatan, Jakarta Selatan 12730',
            'pickup_maps_url' => null,
            'instagram_handle' => '@kueku.dapuribu',
            'contact_email' => 'halo@kueku.id',
            'kitchen_hours_weekday' => '08.00 – 17.30 WIB',
            'kitchen_hours_saturday' => '08.00 – 17.00 WIB',
            'kitchen_hours_sunday' => '08.00 – 14.00 WIB (Pickup & PO)',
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
     * Normalize Instagram handle or URL into an external profile URL.
     */
    public function instagramUrl(): string
    {
        $raw = trim((string) ($this->instagram_handle ?: '@kueku.dapuribu'));
        if (preg_match('/^https?:\/\//i', $raw) === 1) {
            return $raw;
        }
        $cleanHandle = ltrim($raw, '@/');

        return 'https://instagram.com/'.($cleanHandle !== '' ? $cleanHandle : 'kueku.dapuribu');
    }

    /**
     * Parse an HH:MM string (or hour number) into normalized hour/minute parts.
     *
     * @return array{hour: int, minute: int, time: string, display: string}
     */
    public function parseHourMinute(?string $rawValue, int $defaultHour, int $defaultMinute = 0): array
    {
        $raw = trim((string) $rawValue);
        if ($raw !== '' && preg_match('/^(\d{1,2})(?::(\d{2}))?(?::\d{2})?$/', $raw, $matches) === 1) {
            $hour = max(0, min(23, (int) $matches[1]));
            $minute = isset($matches[2]) ? max(0, min(59, (int) $matches[2])) : 0;
        } else {
            $hour = $defaultHour;
            $minute = $defaultMinute;
        }

        return [
            'hour' => $hour,
            'minute' => $minute,
            'time' => sprintf('%02d:%02d', $hour, $minute),
            'display' => sprintf('%02d.%02d', $hour, $minute),
        ];
    }

    /**
     * Parse PO cutoff hour string (e.g. "20:00") into [hour, minute].
     *
     * @return array{hour: int, minute: int}
     */
    public function cutoffParts(): array
    {
        $parts = $this->parseHourMinute($this->po_cutoff_hour, 20, 0);

        return ['hour' => $parts['hour'], 'minute' => $parts['minute']];
    }

    /**
     * Compute active storefront order operational state in Asia/Jakarta (WIB).
     *
     * @return array{
     *     is_open: bool,
     *     is_store_open: bool,
     *     is_manual_closed: bool,
     *     is_outside_hours: bool,
     *     close_reason: string|null,
     *     open_hour: string,
     *     open_hour_display: string,
     *     close_hour: string,
     *     close_hour_display: string,
     *     operational_hours_label: string,
     *     current_time_wib: string,
     *     banner_title: string|null,
     *     banner_message: string|null,
     *     rejection_message: string|null,
     * }
     */
    public function orderOperationalInfo(?CarbonImmutable $now = null): array
    {
        $nowWib = ($now ?? CarbonImmutable::now('Asia/Jakarta'))->timezone('Asia/Jakarta');
        $openParts = $this->parseHourMinute($this->open_hour, 7, 0);
        $closeParts = $this->parseHourMinute($this->close_hour, 20, 0);

        $nowMinutes = ($nowWib->hour * 60) + $nowWib->minute;
        $openMinutes = ($openParts['hour'] * 60) + $openParts['minute'];
        $closeMinutes = ($closeParts['hour'] * 60) + $closeParts['minute'];

        $isWithinHours = $nowMinutes >= $openMinutes && $nowMinutes < $closeMinutes;
        $isStoreOpenFlag = (bool) ($this->is_store_open ?? true);
        $isManualClosed = ! $isStoreOpenFlag;
        $isOutsideHours = ! $isWithinHours;
        $isOpen = $isStoreOpenFlag && $isWithinHours;

        $closeReason = null;
        $bannerTitle = null;
        $bannerMessage = null;
        $rejectionMessage = null;

        if ($isManualClosed) {
            $closeReason = 'manual';
            $bannerTitle = 'Pemesanan Sedang Tutup Sementara (Close Order)';
            $bannerMessage = 'Maaf, pemesanan sedang tutup sementara oleh Dapur Ibu (Close Order). Silakan hubungi WhatsApp kami atau pantau kembali saat PO dibuka.';
            $rejectionMessage = 'Maaf, pemesanan saat ini sedang tutup (Close Order Manual) oleh Dapur Ibu. Silakan coba kembali setelah PO dibuka.';
        } elseif ($isOutsideHours) {
            $closeReason = 'outside_hours';
            $bannerTitle = 'Pemesanan Sedang Tutup (Close Order)';
            $bannerMessage = sprintf(
                'Maaf, pemesanan sedang tutup (Close Order). Order kembali dibuka pukul %s WIB (jam operasional %s – %s WIB).',
                $openParts['display'],
                $openParts['display'],
                $closeParts['display']
            );
            $rejectionMessage = sprintf(
                'Maaf, pemesanan sedang tutup (Close Order). Order kembali dibuka pukul %s WIB (jam operasional %s – %s WIB).',
                $openParts['display'],
                $openParts['display'],
                $closeParts['display']
            );
        }

        return [
            'is_open' => $isOpen,
            'is_store_open' => $isStoreOpenFlag,
            'is_manual_closed' => $isManualClosed,
            'is_outside_hours' => $isOutsideHours,
            'close_reason' => $closeReason,
            'open_hour' => $openParts['time'],
            'open_hour_display' => $openParts['display'],
            'close_hour' => $closeParts['time'],
            'close_hour_display' => $closeParts['display'],
            'operational_hours_label' => "{$openParts['display']} – {$closeParts['display']} WIB",
            'current_time_wib' => $nowWib->format('H.i').' WIB',
            'banner_title' => $bannerTitle,
            'banner_message' => $bannerMessage,
            'rejection_message' => $rejectionMessage,
        ];
    }

    /**
     * Return sanitized, sorted list of Y-m-d store holiday dates.
     *
     * @return list<string>
     */
    public function closedDatesList(): array
    {
        $raw = $this->closed_dates;
        if (! is_array($raw)) {
            return [];
        }

        $valid = [];
        foreach ($raw as $entry) {
            $dateStr = trim((string) $entry);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr) !== 1) {
                continue;
            }
            $parsed = CarbonImmutable::createFromFormat('Y-m-d', $dateStr, 'Asia/Jakarta');
            if ($parsed !== false && $parsed->format('Y-m-d') === $dateStr) {
                $valid[$dateStr] = true;
            }
        }

        $dates = array_keys($valid);
        sort($dates);

        return $dates;
    }

    /**
     * Check whether a specific Y-m-d date is marked as a store holiday.
     */
    public function isClosedDate(string $dateIso): bool
    {
        return in_array($dateIso, $this->closedDatesList(), true);
    }

    /**
     * Compute active PO cutoff state in Asia/Jakarta (WIB), skipping closed holiday dates.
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

        $closedLookup = array_flip($this->closedDatesList());
        for ($step = 0; $step < 60; $step++) {
            $iso = $minDelivery->format('Y-m-d');
            if (! isset($closedLookup[$iso])) {
                break;
            }
            $minDelivery = $minDelivery->addDay();
        }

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
        $cutoffParts = $this->parseHourMinute($this->po_cutoff_hour, 20, 0);
        $openParts = $this->parseHourMinute($this->open_hour, 7, 0);
        $closeParts = $this->parseHourMinute($this->close_hour, 20, 0);

        return [
            'whatsapp_number' => $this->whatsapp_number,
            'whatsapp_62' => $this->whatsapp62(),
            'bank_name' => $this->bank_name,
            'bank_account' => $this->bank_account,
            'bank_holder' => $this->bank_holder,
            'qris_image' => $this->qris_image ?: '/images/qris-kueku.jpeg',
            'qris_merchant_name' => $this->qris_merchant_name ?: 'Kueku Dapur Ibu',
            'qris_nmid' => $this->qris_nmid ?: 'ID1026618653335',
            'po_cutoff_hour' => $cutoffParts['time'],
            'is_store_open' => (bool) ($this->is_store_open ?? true),
            'open_hour' => $openParts['time'],
            'close_hour' => $closeParts['time'],
            'closed_dates' => $this->closedDatesList(),
            'pickup_address' => $this->pickup_address ?: 'Jl. Kemang Timur No. 48, Kel. Bangka, Kec. Mampang Prapatan, Jakarta Selatan 12730',
            'pickup_maps_url' => $this->pickup_maps_url ?: '',
            'instagram_handle' => $this->instagram_handle ?: '@kueku.dapuribu',
            'instagram_url' => $this->instagramUrl(),
            'contact_email' => $this->contact_email ?: 'halo@kueku.id',
            'kitchen_hours_weekday' => $this->kitchen_hours_weekday ?: '08.00 – 17.30 WIB',
            'kitchen_hours_saturday' => $this->kitchen_hours_saturday ?: '08.00 – 17.00 WIB',
            'kitchen_hours_sunday' => $this->kitchen_hours_sunday ?: '08.00 – 14.00 WIB (Pickup & PO)',
            'free_shipping_min' => (int) $this->free_shipping_min,
            'courier_fee' => (int) $this->courier_fee,
        ];
    }
}
