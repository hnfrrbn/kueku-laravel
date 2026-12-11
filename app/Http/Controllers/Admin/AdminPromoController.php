<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminPromoController extends Controller
{
    /**
     * Create a new promo code.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'integer', 'min:1'],
            'min_purchase' => ['nullable', 'integer', 'min:0'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
        ]);

        $normalizedCode = mb_strtoupper(trim($validated['code']));
        if (Promo::query()->whereRaw('UPPER(code) = ?', [$normalizedCode])->exists()) {
            return response()->json([
                'error' => "Kode promo \"{$normalizedCode}\" sudah ada.",
            ], 422);
        }

        $promo = Promo::query()->create([
            'code' => $normalizedCode,
            'description' => trim($validated['description']),
            'type' => $validated['type'],
            'value' => (int) $validated['value'],
            'min_purchase' => (int) ($validated['min_purchase'] ?? 0),
            'max_discount' => ($validated['max_discount'] ?? null) ?: null,
            'used_count' => 0,
            'is_active' => true,
        ]);

        return response()->json(['promo' => $promo], 201);
    }

    /**
     * Toggle promo active status.
     */
    public function toggle(Promo $promo): JsonResponse
    {
        $promo->update(['is_active' => ! $promo->is_active]);

        return response()->json(['promo' => $promo->fresh()]);
    }

    /**
     * Delete a promo code.
     */
    public function destroy(Promo $promo): JsonResponse
    {
        $promo->delete();

        return response()->json(['deleted' => true]);
    }
}
