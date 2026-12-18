<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Services\OrderSlotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AdminProductController extends Controller
{
    public function __construct(
        private readonly OrderSlotService $orderSlotService,
    ) {}
    /**
     * Upload a product photo to public/images/products/.
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'image.required' => 'Pilih file gambar terlebih dahulu.',
            'image.image' => 'File harus berupa gambar valid.',
            'image.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        $file = $request->file('image');
        $originalLower = strtolower($file->getClientOriginalName());
        if (preg_match('/\.(php\d*|phtml|phar|exe|sh|html?|js)\b/i', $originalLower) === 1 || @getimagesize($file->getRealPath()) === false) {
            return response()->json([
                'error' => 'File tidak valid atau mengandung ekstensi berbahaya.',
            ], 422);
        }

        $targetDir = public_path('images/products');
        File::ensureDirectoryExists($targetDir);

        $guessedExt = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension()));
        $safeExt = match ($guessedExt) {
            'jpeg', 'jpg' => 'jpg',
            'png' => 'png',
            'webp' => 'webp',
            default => 'jpg',
        };
        $filename = Str::random(32).'.'.$safeExt;
        $file->move($targetDir, $filename);

        return response()->json([
            'url' => '/images/products/'.$filename,
        ]);
    }

    /**
     * Create a new cake product.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:64'],
            'description' => ['required', 'string'],
            'portion_info' => ['nullable', 'string', 'max:150'],
            'allergen_info' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'string', 'max:255'],
            'badge' => ['nullable', 'string', 'max:60'],
            'original_price' => ['nullable', 'integer', 'min:0'],
            'is_bundle' => ['boolean'],
            'min_order' => ['required', 'integer', 'min:1'],
            'daily_quota' => ['required', 'integer', 'min:0'],
            'remaining_slot' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'string', 'max:64'],
            'variants.*.label' => ['required', 'string', 'max:120'],
            'variants.*.price' => ['required', 'integer', 'min:1000'],
            'variants.*.portion' => ['nullable', 'string', 'max:120'],
            'variants.*.components' => ['nullable', 'array'],
            'toppings' => ['nullable', 'array'],
            'toppings.*.name' => ['required', 'string', 'max:80'],
            'toppings.*.extra_price' => ['required', 'integer', 'min:0'],
        ]);

        $variants = collect($validated['variants'])
            ->map(static function (array $v, int $idx): array {
                $id = (string) (($v['id'] ?? '') ?: Str::slug($v['label']).'-'.($idx + 1));
                $row = [
                    'id' => $id,
                    'label' => trim($v['label']),
                    'price' => (int) $v['price'],
                    'portion' => trim((string) ($v['portion'] ?? '')),
                ];

                $components = $v['components'] ?? null;
                if (is_array($components) && count($components) > 0) {
                    $row['components'] = $components;
                }

                return $row;
            })
            ->values()
            ->all();

        $toppings = ! empty($validated['toppings'])
            ? collect($validated['toppings'])
                ->map(static fn (array $t): array => [
                    'name' => trim($t['name']),
                    'extra_price' => (int) $t['extra_price'],
                ])
                ->values()
                ->all()
            : [
                ['name' => 'Original', 'extra_price' => 0],
                ['name' => 'Keju Melimpah', 'extra_price' => 12000],
                ['name' => 'Almond Panggang', 'extra_price' => 15000],
                ['name' => 'Chocochips', 'extra_price' => 10000],
                ['name' => 'Mix', 'extra_price' => 15000],
            ];

        $dailyQuota = max(0, (int) $validated['daily_quota']);
        $remainingSlot = $dailyQuota;

        $basePrice = min(array_map(static fn (array $v): int => (int) $v['price'], $variants));
        $slugBase = Str::slug($validated['name']) ?: 'kue-kueku';
        $slug = $slugBase.'-'.substr((string) time(), -5);

        $rawBadge = trim((string) ($validated['badge'] ?? ''));
        $normalizedBadge = ($rawBadge !== '' && strcasecmp($rawBadge, 'Fresh Today') !== 0) ? $rawBadge : null;

        $product = Product::query()->create([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'category' => trim($validated['category']),
            'description' => trim($validated['description']),
            'portion_info' => trim((string) ($validated['portion_info'] ?? '± 10–12 potong (4–6 orang)')),
            'allergen_info' => trim((string) ($validated['allergen_info'] ?? '')) ?: null,
            'image' => trim((string) ($validated['image'] ?? '')) ?: '/images/fudgy-brownies-sekat.jpg',
            'badge' => $normalizedBadge,
            'original_price' => $validated['original_price'] ?? null,
            'is_bundle' => false,
            'variants' => $variants,
            'toppings' => $toppings,
            'base_price' => $basePrice,
            'min_order' => max(1, (int) $validated['min_order']),
            'daily_quota' => $dailyQuota,
            'remaining_slot' => $remainingSlot,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return response()->json(['product' => $product->toApiArray()], 201);
    }

    /**
     * Update an existing cake product.
     */
    public function update(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:64'],
            'description' => ['required', 'string'],
            'portion_info' => ['nullable', 'string', 'max:150'],
            'allergen_info' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'string', 'max:255'],
            'badge' => ['nullable', 'string', 'max:60'],
            'original_price' => ['nullable', 'integer', 'min:0'],
            'is_bundle' => ['boolean'],
            'min_order' => ['required', 'integer', 'min:1'],
            'daily_quota' => ['required', 'integer', 'min:0'],
            'remaining_slot' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'string', 'max:64'],
            'variants.*.label' => ['required', 'string', 'max:120'],
            'variants.*.price' => ['required', 'integer', 'min:1000'],
            'variants.*.portion' => ['nullable', 'string', 'max:120'],
            'variants.*.components' => ['nullable', 'array'],
            'toppings' => ['nullable', 'array'],
            'toppings.*.name' => ['required', 'string', 'max:80'],
            'toppings.*.extra_price' => ['required', 'integer', 'min:0'],
        ]);

        $existingVariantsById = collect($product->variants ?? [])->keyBy('id');

        $variants = collect($validated['variants'])
            ->map(static function (array $v, int $idx) use ($existingVariantsById): array {
                $id = (string) (($v['id'] ?? '') ?: Str::slug($v['label']).'-'.($idx + 1));
                $row = [
                    'id' => $id,
                    'label' => trim($v['label']),
                    'price' => (int) $v['price'],
                    'portion' => trim((string) ($v['portion'] ?? '')),
                ];

                $components = $v['components'] ?? ($existingVariantsById->get($id)['components'] ?? null);
                if (is_array($components) && count($components) > 0) {
                    $row['components'] = $components;
                }

                return $row;
            })
            ->values()
            ->all();

        $toppings = ! empty($validated['toppings'])
            ? collect($validated['toppings'])
                ->map(static fn (array $t): array => [
                    'name' => trim($t['name']),
                    'extra_price' => (int) $t['extra_price'],
                ])
                ->values()
                ->all()
            : ($product->toppings ?? []);

        $dailyQuota = max(0, (int) $validated['daily_quota']);
        $basePrice = min(array_map(static fn (array $v): int => (int) $v['price'], $variants));

        $rawBadge = trim((string) ($validated['badge'] ?? ''));
        $normalizedBadge = ($rawBadge !== '' && strcasecmp($rawBadge, 'Fresh Today') !== 0) ? $rawBadge : null;

        $product->update([
            'name' => trim($validated['name']),
            'category' => trim($validated['category']),
            'description' => trim($validated['description']),
            'portion_info' => trim((string) ($validated['portion_info'] ?? $product->portion_info)),
            'allergen_info' => array_key_exists('allergen_info', $validated)
                ? (trim((string) ($validated['allergen_info'] ?? '')) ?: null)
                : $product->allergen_info,
            'image' => trim((string) ($validated['image'] ?? '')) ?: $product->image,
            'badge' => $normalizedBadge,
            'original_price' => $validated['original_price'] ?? null,
            'is_bundle' => false,
            'variants' => $variants,
            'toppings' => $toppings,
            'base_price' => $basePrice,
            'min_order' => max(1, (int) $validated['min_order']),
            'daily_quota' => $dailyQuota,
            'is_active' => (bool) ($validated['is_active'] ?? $product->is_active),
        ]);

        $freshProduct = $product->fresh() ?? $product;
        $activePoDate = StoreSetting::current()->poCutoffInfo()['min_delivery_date'];
        $remainingSlot = $this->orderSlotService->remainingSlotForProductOnDate($freshProduct, $activePoDate);
        $freshProduct->update(['remaining_slot' => $remainingSlot]);

        return response()->json(['product' => ($freshProduct->fresh() ?? $freshProduct)->toApiArray($remainingSlot)]);
    }

    /**
     * Toggle active status of a cake product.
     */
    public function toggle(Product $product): JsonResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return response()->json(['product' => $product->fresh()->toApiArray()]);
    }

    /**
     * Delete a cake product.
     */
    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json(['deleted' => true]);
    }
}
