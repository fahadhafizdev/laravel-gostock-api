<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'actor_id' => ['nullable', 'integer', 'exists:users,id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'action' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = AuditLog::query()->with('actor')->latest();

        if ($actorId = $filters['actor_id'] ?? null) {
            $query->where('actor_id', $actorId);
        }

        if ($productId = $filters['product_id'] ?? null) {
            $query->where('entity_type', 'product')->where('entity_id', $productId);
        }

        if ($action = $filters['action'] ?? null) {
            $query->where('action', $action);
        }

        if ($dateFrom = $filters['date_from'] ?? null) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = $filters['date_to'] ?? null) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        return ApiResponse::paginated(
            $query->paginate($filters['per_page'] ?? 15)->withQueryString(),
            fn (AuditLog $auditLog) => (new AuditLogResource($auditLog))->resolve(),
        );
    }
}
