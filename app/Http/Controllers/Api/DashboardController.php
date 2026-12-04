<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use App\Models\Product;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $activities = AuditLog::query()->with('actor')->latest()->paginate($data['per_page'] ?? 5, ['*'], 'activity_page');

        return ApiResponse::success([
            'summary' => [
                'total_active_products' => Product::where('status', 'active')->count(),
                'out_of_stock_products' => Product::where('status', 'active')->where('stock_current', 0)->count(),
                'low_stock_products' => Product::where('status', 'active')->where('stock_current', '>', 0)->whereColumn('stock_current', '<=', 'minimum_stock')->count(),
            ],
            'recent_activities' => [
                'items' => $activities->getCollection()->map(fn (AuditLog $log) => (new AuditLogResource($log))->resolve())->values()->all(),
                'pagination' => [
                    'current_page' => $activities->currentPage(),
                    'per_page' => $activities->perPage(),
                    'total' => $activities->total(),
                    'last_page' => $activities->lastPage(),
                    'has_more_pages' => $activities->hasMorePages(),
                ],
            ],
        ]);
    }
}
