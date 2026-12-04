<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'stock_status' => ['nullable', Rule::in(['available', 'low_stock', 'out_of_stock'])],
            'include_archived' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Product::query()->orderByDesc('updated_at');

        if (! ($filters['include_archived'] ?? false)) {
            $query->where('status', 'active');
        }

        if ($search = $filters['search'] ?? null) {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($category = $filters['category'] ?? null) {
            $query->where('category', $category);
        }

        match ($filters['stock_status'] ?? null) {
            'out_of_stock' => $query->where('stock_current', 0),
            'low_stock' => $query->where('stock_current', '>', 0)->whereColumn('stock_current', '<=', 'minimum_stock'),
            'available' => $query->whereColumn('stock_current', '>', 'minimum_stock'),
            default => null,
        };

        return ApiResponse::paginated(
            $query->paginate($filters['per_page'] ?? 15)->withQueryString(),
            fn (Product $product) => (new ProductResource($product))->resolve(),
        );
    }

    public function show(Product $product)
    {
        return ApiResponse::success(new ProductResource($product));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:100', 'unique:products,sku'],
            'barcode' => ['nullable', 'string', 'max:100', 'unique:products,barcode'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:30'],
            'stock_initial' => ['nullable', 'integer', 'min:0'],
            'minimum_stock' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $initialStock = $data['stock_initial'] ?? 0;
        unset($data['stock_initial']);

        $product = Product::create([
            ...$data,
            'stock_current' => $initialStock,
            'minimum_stock' => $data['minimum_stock'] ?? 0,
        ]);

        AuditLogger::log($request, 'product.created', 'product', $product->id, null, $product->only([
            'sku', 'name', 'category', 'stock_current', 'minimum_stock', 'status',
        ]));

        return ApiResponse::success(new ProductResource($product->fresh()), 'Produk berhasil dibuat.', 201);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'sku' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product->id)],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:100', Rule::unique('products', 'barcode')->ignore($product->id)],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'category' => ['sometimes', 'required', 'string', 'max:100'],
            'unit' => ['sometimes', 'required', 'string', 'max:30'],
            'minimum_stock' => ['sometimes', 'required', 'integer', 'min:0'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $before = $product->only(['sku', 'barcode', 'name', 'category', 'unit', 'minimum_stock', 'description']);
        $product->fill($data)->save();

        AuditLogger::log($request, 'product.updated', 'product', $product->id, $before, $product->fresh()->only(array_keys($before)));

        return ApiResponse::success(new ProductResource($product->fresh()), 'Produk berhasil diperbarui.');
    }

    public function destroy(Request $request, Product $product)
    {
        if ($product->status === 'archived') {
            return ApiResponse::error('Produk sudah diarsipkan.', 422);
        }

        $before = $product->only(['status']);
        $product->update(['status' => 'archived']);
        AuditLogger::log($request, 'product.archived', 'product', $product->id, $before, ['status' => 'archived']);

        return ApiResponse::success(new ProductResource($product->fresh()), 'Produk berhasil diarsipkan.');
    }
}
