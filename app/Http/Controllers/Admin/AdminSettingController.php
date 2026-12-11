<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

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
            'free_shipping_min' => ['required', 'integer', 'min:0'],
            'courier_fee' => ['required', 'integer', 'min:0'],
        ]);

        $settings = StoreSetting::current();
        $cutoff = trim($validated['po_cutoff_hour']);
        if (preg_match('/^\d{1,2}$/', $cutoff) === 1) {
            $cutoff = sprintf('%02d:00', max(0, min(23, (int) $cutoff)));
        }

        $settings->update([
            'whatsapp_number' => trim($validated['whatsapp_number']),
            'bank_name' => trim($validated['bank_name']),
            'bank_account' => trim($validated['bank_account']),
            'bank_holder' => trim($validated['bank_holder']),
            'qris_merchant_name' => trim((string) ($validated['qris_merchant_name'] ?? $settings->qris_merchant_name)),
            'qris_nmid' => trim((string) ($validated['qris_nmid'] ?? $settings->qris_nmid)),
            'qris_image' => trim((string) ($validated['qris_image'] ?? '')) ?: $settings->qris_image,
            'po_cutoff_hour' => $cutoff,
            'free_shipping_min' => (int) $validated['free_shipping_min'],
            'courier_fee' => (int) $validated['courier_fee'],
        ]);

        return response()->json(['settings' => $settings->fresh()->toApiArray()]);
    }

    /**
     * Upload a replacement QRIS image to public/images/.
     */
    public function uploadQris(Request $request): JsonResponse
    {
        $request->validate([
            'qris' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'qris.required' => 'Pilih file gambar QRIS terlebih dahulu.',
            'qris.image' => 'File QRIS harus berupa gambar valid.',
            'qris.max' => 'Ukuran file QRIS maksimal 5MB.',
        ]);

        $file = $request->file('qris');
        $targetDir = public_path('images');
        File::ensureDirectoryExists($targetDir);

        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpeg');
        $filename = 'qris-kueku-'.time().'.'.$ext;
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
}
