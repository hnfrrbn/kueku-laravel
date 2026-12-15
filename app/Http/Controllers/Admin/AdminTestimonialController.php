<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminTestimonialController extends Controller
{
    /**
     * Store a new customer testimonial.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $testimonial = Testimonial::query()->create($validated);

        return response()->json([
            'testimonial' => $testimonial->toApiArray(),
        ], 201);
    }

    /**
     * Update an existing testimonial.
     */
    public function update(Request $request, Testimonial $testimonial): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $testimonial->update($validated);

        return response()->json([
            'testimonial' => ($testimonial->fresh() ?? $testimonial)->toApiArray(),
        ]);
    }

    /**
     * Delete a testimonial.
     */
    public function destroy(Testimonial $testimonial): JsonResponse
    {
        $testimonial->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * Validate and normalize testimonial fields cleanly.
     *
     * @return array{customer_name: string, city: string, ordered_item: string, rating: int, quote: string}
     */
    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'ordered_item' => ['required', 'string', 'max:150'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'quote' => ['required', 'string', 'max:600'],
        ], [
            'customer_name.required' => 'Nama pelanggan wajib diisi.',
            'city.required' => 'Kota / wilayah wajib diisi.',
            'ordered_item.required' => 'Nama menu yang dipesan wajib diisi.',
            'quote.required' => 'Isi testimoni wajib diisi.',
        ]);

        return [
            'customer_name' => trim($validated['customer_name']),
            'city' => trim($validated['city']),
            'ordered_item' => trim($validated['ordered_item']),
            'rating' => max(1, min(5, (int) $validated['rating'])),
            'quote' => trim($validated['quote']),
        ];
    }
}
