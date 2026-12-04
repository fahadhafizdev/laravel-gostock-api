<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $minimumRole): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            return ApiResponse::error('Akun tidak aktif.', 403);
        }

        if (! $user->hasAtLeastRole($minimumRole)) {
            return ApiResponse::error('Anda tidak memiliki izin untuk melakukan aksi ini.', 403);
        }

        return $next($request);
    }
}
