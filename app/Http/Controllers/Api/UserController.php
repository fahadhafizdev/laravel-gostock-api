<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const MANAGED_ROLES = [User::ROLE_ADMIN, User::ROLE_HEAD_ADMIN];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(self::MANAGED_ROLES)],
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = User::query()->whereIn('role', self::MANAGED_ROLES)->latest();

        if ($search = $filters['search'] ?? null) {
            $query->where(fn ($builder) => $builder->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }

        foreach (['role', 'is_active'] as $filter) {
            if (array_key_exists($filter, $filters)) {
                $query->where($filter, $filters[$filter]);
            }
        }

        return ApiResponse::paginated(
            $query->paginate($filters['per_page'] ?? 15)->withQueryString(),
            fn (User $user) => (new UserResource($user))->resolve(),
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'role' => ['required', Rule::in(self::MANAGED_ROLES)],
            'is_active' => ['nullable', 'boolean'],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            ...$data,
            'is_active' => $data['is_active'] ?? true,
            'must_change_password' => $data['must_change_password'] ?? true,
        ]);

        AuditLogger::log($request, 'user.created', 'user', $user->id, null, $user->only(['name', 'email', 'role', 'is_active']));

        return ApiResponse::success(new UserResource($user), 'Akun berhasil dibuat.', 201);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => ['sometimes', 'required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['sometimes', 'required', 'string', 'min:8', 'max:100'],
            'role' => ['sometimes', 'required', Rule::in(self::MANAGED_ROLES)],
            'is_active' => ['sometimes', 'boolean'],
            'must_change_password' => ['sometimes', 'boolean'],
        ]);

        $willRemoveLastHeadAdmin = $user->role === User::ROLE_HEAD_ADMIN
            && $user->is_active
            && (($data['role'] ?? $user->role) !== User::ROLE_HEAD_ADMIN || ($data['is_active'] ?? $user->is_active) === false)
            && ! User::query()->where('role', User::ROLE_HEAD_ADMIN)->where('is_active', true)->whereKeyNot($user->id)->exists();

        if ($willRemoveLastHeadAdmin) {
            return ApiResponse::error('Minimal harus ada satu HeadAdmin aktif.', 422);
        }

        $before = $user->only(['name', 'email', 'role', 'is_active', 'must_change_password']);
        $user->fill($data)->save();
        AuditLogger::log($request, 'user.updated', 'user', $user->id, $before, $user->fresh()->only(array_keys($before)));

        return ApiResponse::success(new UserResource($user->fresh()), 'Akun berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($request->user()->is($user)) {
            return ApiResponse::error('Akun yang sedang digunakan tidak dapat dihapus.', 422);
        }

        $willRemoveLastHeadAdmin = $user->role === User::ROLE_HEAD_ADMIN
            && $user->is_active
            && ! User::query()
                ->where('role', User::ROLE_HEAD_ADMIN)
                ->where('is_active', true)
                ->whereKeyNot($user->id)
                ->exists();

        if ($willRemoveLastHeadAdmin) {
            return ApiResponse::error('Minimal harus ada satu HeadAdmin aktif.', 422);
        }

        // User records are retained so historical stock movements remain valid.
        $before = $user->only(['name', 'email', 'role', 'is_active']);
        $user->update(['is_active' => false]);

        AuditLogger::log(
            $request,
            'user.deleted',
            'user',
            $user->id,
            $before,
            ['is_active' => false],
        );

        return ApiResponse::success(null, 'Akun berhasil dinonaktifkan.');
    }
}
