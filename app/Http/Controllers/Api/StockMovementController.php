<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\AuditLogger;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StockMovementController extends Controller
{
    public function index(Request $request, Product $product)
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::in(['stock_in', 'stock_out', 'correction'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $product->stockMovements()->with('actor')->latest();

        if ($type = $filters['type'] ?? null) {
            $query->where('type', $type);
        }

        return ApiResponse::paginated(
            $query->paginate($filters['per_page'] ?? 15)->withQueryString(),
            fn (StockMovement $movement) => (new StockMovementResource($movement))->resolve(),
        );
    }

    public function store(Request $request, Product $product)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['stock_in', 'stock_out', 'correction'])],
            'quantity' => ['required_if:type,stock_in,stock_out', 'nullable', 'integer', 'min:1'],
            'stock_after' => ['required_if:type,correction', 'nullable', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'max:500'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        if ($product->status !== 'active') {
            return ApiResponse::error('Stok produk arsip tidak dapat diubah.', 422);
        }

        $result = DB::transaction(function () use ($request, $data, $product) {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ($lockedProduct->version !== $data['version']) {
                return null;
            }

            $before = $lockedProduct->stock_current;
            $after = match ($data['type']) {
                'stock_in' => $before + $data['quantity'],
                'stock_out' => $before - $data['quantity'],
                'correction' => $data['stock_after'],
            };

            if ($after < 0) {
                return false;
            }

            $lockedProduct->update([
                'stock_current' => $after,
                'version' => $lockedProduct->version + 1,
            ]);

            $movement = StockMovement::create([
                'product_id' => $lockedProduct->id,
                'actor_id' => $request->user()->id,
                'type' => $data['type'],
                'quantity_delta' => $after - $before,
                'stock_before' => $before,
                'stock_after' => $after,
                'reason' => $data['reason'],
                'reference_number' => $data['reference_number'] ?? null,
            ]);

            AuditLogger::log($request, 'stock.updated', 'product', $lockedProduct->id, [
                'stock_current' => $before,
                'version' => $data['version'],
            ], [
                'stock_current' => $after,
                'version' => $lockedProduct->version,
                'movement_id' => $movement->id,
                'type' => $data['type'],
                'reason' => $data['reason'],
            ]);

            return [$lockedProduct->fresh(), $movement->load('actor', 'product')];
        });

        if ($result === null) {
            return ApiResponse::error('Data stok telah berubah. Muat ulang produk lalu coba kembali.', 409);
        }

        if ($result === false) {
            return ApiResponse::error('Stok tidak mencukupi untuk stok keluar.', 422);
        }

        [$updatedProduct, $movement] = $result;

        return ApiResponse::success([
            'product' => new ProductResource($updatedProduct),
            'movement' => new StockMovementResource($movement),
        ], 'Stok berhasil diperbarui.');
    }
}
