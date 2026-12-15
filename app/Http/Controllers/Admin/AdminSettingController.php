<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Services\OrderSlotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminSettingController extends Controller
{
    /**
     * Update store settings (WhatsApp, bank details, QRIS metadata, PO cutoff, shipping).
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'whatsapp_number' => ['required', 'string', 'max:32'],
            'bank_name' => ['required', 'string', 'max:64'],
            'bank_account' => ['required', 'string', 'max:64'],
            'bank_holder' => ['required', 'string', 'max:128'],
            'qris_merchant_name' => ['nullable', 'string', 'max:120'],
            'qris_nmid' => ['nullable', 'string', 'max:64'],
            'qris_image' => ['nullable', 'string', 'max:255'],
            'po_cutoff_hour' => ['required', 'string', 'max:10'],
            'is_store_open' => ['sometimes', 'boolean'],
            'open_hour' => ['sometimes', 'required', 'string', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'close_hour' => ['sometimes', 'required', 'string', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'closed_dates' => ['sometimes', 'nullable', 'array', 'max:60'],
            'closed_dates.*' => ['required', 'date_format:Y-m-d'],
            'pickup_address' => ['nullable', 'string', 'max:500'],
            'pickup_maps_url' => ['nullable', 'url:http,https', 'max:500'],
            'instagram_handle' => ['sometimes', 'nullable', 'string', 'max:80'],
            'contact_email' => ['sometimes', 'nullable', 'email', 'max:120'],
            'kitchen_hours_weekday' => ['sometimes', 'nullable', 'string', 'max:80'],
            'kitchen_hours_saturday' => ['sometimes', 'nullable', 'string', 'max:80'],
            'kitchen_hours_sunday' => ['sometimes', 'nullable', 'string', 'max:80'],
            'free_shipping_min' => ['required', 'integer', 'min:0'],
            'courier_fee' => ['required', 'integer', 'min:0'],
        ], [
            'open_hour.regex' => 'Format Jam Buka Order harus HH:MM (contoh: 07:00).',
            'close_hour.regex' => 'Format Jam Tutup Order harus HH:MM (contoh: 20:00).',
        ]);

        $settings = StoreSetting::current();
        $cutoff = trim($validated['po_cutoff_hour']);
        if (preg_match('/^\d{1,2}$/', $cutoff) === 1) {
            $cutoff = sprintf('%02d:00', max(0, min(23, (int) $cutoff)));
        }

        $openParts = $settings->parseHourMinute($validated['open_hour'] ?? $settings->open_hour, 7, 0);
        $closeParts = $settings->parseHourMinute($validated['close_hour'] ?? $settings->close_hour, 20, 0);
        $openMinutes = ($openParts['hour'] * 60) + $openParts['minute'];
        $closeMinutes = ($closeParts['hour'] * 60) + $closeParts['minute'];
        if ($closeMinutes <= $openMinutes) {
            return response()->json([
                'error' => 'Jam tutup order harian harus lebih akhir dari jam buka order.',
            ], 422);
        }

        $pickupAddress = trim((string) ($validated['pickup_address'] ?? ''));
        $pickupMapsUrl = trim((string) ($validated['pickup_maps_url'] ?? ''));
        $closedDates = $request->has('closed_dates')
            ? collect((array) ($validated['closed_dates'] ?? []))
                ->map(static fn (mixed $d): string => trim((string) $d))
                ->filter(static fn (string $d): bool => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1)
                ->unique()
                ->sort()
                ->values()
                ->all()
            : $settings->closedDatesList();

        $settings->update([
            'whatsapp_number' => trim($validated['whatsapp_number']),
            'bank_name' => trim($validated['bank_name']),
            'bank_account' => trim($validated['bank_account']),
            'bank_holder' => trim($validated['bank_holder']),
            'qris_merchant_name' => trim((string) ($validated['qris_merchant_name'] ?? $settings->qris_merchant_name)),
            'qris_nmid' => trim((string) ($validated['qris_nmid'] ?? $settings->qris_nmid)),
            'qris_image' => trim((string) ($validated['qris_image'] ?? '')) ?: $settings->qris_image,
            'po_cutoff_hour' => $cutoff,
            'is_store_open' => $request->has('is_store_open')
                ? (bool) $validated['is_store_open']
                : (bool) ($settings->is_store_open ?? true),
            'open_hour' => $openParts['time'],
            'close_hour' => $closeParts['time'],
            'closed_dates' => $closedDates,
            'pickup_address' => $pickupAddress !== '' ? $pickupAddress : ($settings->pickup_address ?: 'Jl. Kemang Timur No. 48, Kel. Bangka, Kec. Mampang Prapatan, Jakarta Selatan 12730'),
            'pickup_maps_url' => $pickupMapsUrl !== '' ? $pickupMapsUrl : null,
            'instagram_handle' => $request->has('instagram_handle')
                ? (trim((string) ($validated['instagram_handle'] ?? '')) ?: '@kueku.dapuribu')
                : ($settings->instagram_handle ?: '@kueku.dapuribu'),
            'contact_email' => $request->has('contact_email')
                ? (trim((string) ($validated['contact_email'] ?? '')) ?: 'halo@kueku.id')
                : ($settings->contact_email ?: 'halo@kueku.id'),
            'kitchen_hours_weekday' => $request->has('kitchen_hours_weekday')
                ? (trim((string) ($validated['kitchen_hours_weekday'] ?? '')) ?: '08.00 – 17.30 WIB')
                : ($settings->kitchen_hours_weekday ?: '08.00 – 17.30 WIB'),
            'kitchen_hours_saturday' => $request->has('kitchen_hours_saturday')
                ? (trim((string) ($validated['kitchen_hours_saturday'] ?? '')) ?: '08.00 – 17.00 WIB')
                : ($settings->kitchen_hours_saturday ?: '08.00 – 17.00 WIB'),
            'kitchen_hours_sunday' => $request->has('kitchen_hours_sunday')
                ? (trim((string) ($validated['kitchen_hours_sunday'] ?? '')) ?: '08.00 – 14.00 WIB (Pickup & PO)')
                : ($settings->kitchen_hours_sunday ?: '08.00 – 14.00 WIB (Pickup & PO)'),
            'free_shipping_min' => (int) $validated['free_shipping_min'],
            'courier_fee' => (int) $validated['courier_fee'],
        ]);

        $fresh = $settings->fresh();

        return response()->json([
            'settings' => $fresh->toApiArray(),
            'order_status' => $fresh->orderOperationalInfo(),
        ]);
    }

    /**
     * Upload a replacement QRIS image to public/images/.
     */
    public function uploadQris(Request $request): JsonResponse
    {
        $request->validate([
            'qris' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'qris.required' => 'Pilih file gambar QRIS terlebih dahulu.',
            'qris.image' => 'File QRIS harus berupa gambar valid.',
            'qris.mimes' => 'Format gambar QRIS harus JPG, JPEG, PNG, atau WEBP.',
            'qris.max' => 'Ukuran file QRIS maksimal 2MB.',
        ]);

        $file = $request->file('qris');
        $originalLower = strtolower($file->getClientOriginalName());
        if (preg_match('/\.(php\d*|phtml|phar|exe|sh|html?|js)\b/i', $originalLower) === 1 || @getimagesize($file->getRealPath()) === false) {
            return response()->json([
                'error' => 'File QRIS tidak valid atau mengandung ekstensi berbahaya.',
            ], 422);
        }

        $targetDir = public_path('images');
        File::ensureDirectoryExists($targetDir);

        $guessedExt = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension()));
        $safeExt = match ($guessedExt) {
            'jpeg', 'jpg' => 'jpeg',
            'png' => 'png',
            'webp' => 'webp',
            default => 'jpeg',
        };
        $filename = 'qris-kueku-'.Str::random(24).'.'.$safeExt;
        $file->move($targetDir, $filename);

        $settings = StoreSetting::current();
        $settings->update(['qris_image' => '/images/'.$filename]);

        return response()->json([
            'qris_image' => '/images/'.$filename,
            'settings' => $settings->fresh()->toApiArray(),
        ]);
    }

    /**
     * Change the authenticated admin user's password.
     */
    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:6'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
        ]);

        $user = $request->user();
        if ($user === null || ! Hash::check($validated['current_password'], $user->password)) {
            return response()->json(['error' => 'Kata sandi saat ini tidak cocok.'], 422);
        }

        $user->update(['password' => Hash::make($validated['new_password'])]);

        return response()->json(['updated' => true]);
    }

    /**
     * Toggle manual Buka Order / Close Order switch immediately from admin dashboard.
     */
    public function toggleStoreStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'is_store_open' => ['sometimes', 'boolean'],
        ]);

        $settings = StoreSetting::current();
        $nextOpenState = $request->has('is_store_open')
            ? (bool) $validated['is_store_open']
            : ! (bool) ($settings->is_store_open ?? true);

        $settings->update([
            'is_store_open' => $nextOpenState,
        ]);

        $fresh = $settings->fresh();

        return response()->json([
            'settings' => $fresh->toApiArray(),
            'order_status' => $fresh->orderOperationalInfo(),
        ]);
    }

    /**
     * Delete only initial demo/seeder orders (KUE-2026-001..003) upon explicit admin confirmation.
     */
    public function clearSampleOrders(Request $request, OrderSlotService $orderSlotService): JsonResponse
    {
        if (! $request->boolean('confirm_clear')) {
            return response()->json([
                'error' => 'Konfirmasi penghapusan diperlukan sebelum membersihkan pesanan contoh.',
            ], 422);
        }

        $demoCodes = ['KUE-2026-001', 'KUE-2026-002', 'KUE-2026-003'];
        $sampleOrders = Order::query()->whereIn('order_code', $demoCodes)->get();

        $deletedCount = 0;
        foreach ($sampleOrders as $sampleOrder) {
            $orderSlotService->deleteOrder($sampleOrder);
            $deletedCount++;
        }

        return response()->json([
            'deleted_count' => $deletedCount,
        ]);
    }
}
