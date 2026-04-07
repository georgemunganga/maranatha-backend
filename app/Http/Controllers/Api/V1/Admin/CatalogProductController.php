<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\CatalogProduct;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use App\Models\CatalogProductVariant;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Services\Admin\AdminCatalogService;

class CatalogProductController extends Controller
{
    public function options(AdminCatalogService $catalogService): JsonResponse
    {
        return response()->json([
            'data' => $catalogService->manualSaleProducts(),
        ]);
    }

    public function index(Request $request, AdminCatalogService $catalogService): JsonResponse
    {
        return response()->json($catalogService->products($request->query()));
    }

    public function store(Request $request, AdminCatalogService $catalogService): JsonResponse
    {
        $product = $catalogService->saveProduct($this->validatedProduct($request));

        return response()->json([
            'message' => 'Product created successfully.',
            'product' => $catalogService->product($product),
        ], 201);
    }

    public function show(CatalogProduct $product, AdminCatalogService $catalogService): JsonResponse
    {
        return response()->json(['product' => $catalogService->product($product)]);
    }

    public function update(Request $request, CatalogProduct $product, AdminCatalogService $catalogService): JsonResponse
    {
        $updated = $catalogService->saveProduct($this->validatedProduct($request, $product), $product);

        return response()->json([
            'message' => 'Product updated successfully.',
            'product' => $catalogService->product($updated),
        ]);
    }

    public function archive(CatalogProduct $product, AdminCatalogService $catalogService): JsonResponse
    {
        $updated = $catalogService->archiveProduct($product);

        return response()->json([
            'message' => 'Product archived successfully.',
            'product' => $catalogService->product($updated),
        ]);
    }

    public function restore(CatalogProduct $product, AdminCatalogService $catalogService): JsonResponse
    {
        $updated = $catalogService->restoreProduct($product);

        return response()->json([
            'message' => 'Product restored successfully.',
            'product' => $catalogService->product($updated),
        ]);
    }

    public function storeVariant(Request $request, CatalogProduct $product, AdminCatalogService $catalogService): JsonResponse
    {
        $catalogService->saveProductVariant($product, $this->validatedVariant($request, $product));

        return response()->json([
            'message' => 'Variant created successfully.',
            'product' => $catalogService->product($product->fresh()),
        ], 201);
    }

    public function updateVariant(
        Request $request,
        CatalogProduct $product,
        CatalogProductVariant $variant,
        AdminCatalogService $catalogService
    ): JsonResponse {
        abort_unless($variant->product_id === $product->id, 404);

        $catalogService->saveProductVariant($product, $this->validatedVariant($request, $product, $variant), $variant);

        return response()->json([
            'message' => 'Variant updated successfully.',
            'product' => $catalogService->product($product->fresh()),
        ]);
    }

    public function archiveVariant(
        CatalogProduct $product,
        CatalogProductVariant $variant,
        AdminCatalogService $catalogService
    ): JsonResponse {
        abort_unless($variant->product_id === $product->id, 404);
        $catalogService->archiveProductVariant($variant);

        return response()->json([
            'message' => 'Variant archived successfully.',
            'product' => $catalogService->product($product->fresh()),
        ]);
    }

    public function restoreVariant(
        CatalogProduct $product,
        CatalogProductVariant $variant,
        AdminCatalogService $catalogService
    ): JsonResponse {
        abort_unless($variant->product_id === $product->id, 404);
        $catalogService->restoreProductVariant($variant);

        return response()->json([
            'message' => 'Variant restored successfully.',
            'product' => $catalogService->product($product->fresh()),
        ]);
    }

    private function validatedProduct(Request $request, ?CatalogProduct $product = null): array
    {
        return $request->validate([
            'type' => ['required', 'string', 'max:64'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('catalog_products', 'slug')->ignore($product?->id)],
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['draft', 'active', 'archived'])],
            'allowedBuyerTypes' => ['nullable', 'array'],
            'allowedBuyerTypes.*' => ['string', Rule::in(['individual', 'corporate', 'wholesale'])],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    private function validatedVariant(Request $request, CatalogProduct $product, ?CatalogProductVariant $variant = null): array
    {
        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:64',
                Rule::unique('catalog_product_variants', 'code')
                    ->where(fn ($query) => $query->where('product_id', $product->id))
                    ->ignore($variant?->id),
            ],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('catalog_product_variants', 'slug')
                    ->where(fn ($query) => $query->where('product_id', $product->id))
                    ->ignore($variant?->id),
            ],
            'label' => ['required', 'string', 'max:255'],
            'variantType' => ['required', 'string', 'max:64'],
            'status' => ['required', Rule::in(['draft', 'active', 'archived'])],
            'priceCurrency' => ['required', 'string', 'max:8'],
            'basePriceAmount' => ['required', 'numeric', 'min:0'],
            'fulfillmentMode' => ['nullable', 'string', 'max:64'],
            'fulfillmentDescription' => ['nullable', 'string'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);
    }
}
