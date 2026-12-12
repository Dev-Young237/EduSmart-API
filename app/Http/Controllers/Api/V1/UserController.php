<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    /**
     * GET /api/v1/user — authenticated user's own profile
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('roles');
        return response()->json(['data' => $this->resource($user)]);
    }

    /**
     * PUT /api/v1/user — update own profile
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated());
        return response()->json([
            'message' => 'Profile updated.',
            'data'    => $this->resource($user->fresh()),
        ]);
    }

    /**
     * DELETE /api/v1/user — soft-delete own account
     */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()->delete();
        $user->delete();
        return response()->json(['message' => 'Account deleted.']);
    }

    // ── Super Admin only ───────────────────────────────────────────────────────

    /**
     * GET /api/v1/admin/users
     */
    public function adminIndex(Request $request): JsonResponse
    {
        $users = User::withTrashed()
            ->with('roles')
            ->when($request->search, function ($q, $s) {
                $op = $q->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                $q->where(function ($sub) use ($op, $s) {
                    $sub->where('name', $op, "%{$s}%")
                        ->orWhere('email', $op, "%{$s}%");
                });
            })
            ->when($request->role, fn ($q, $r) =>
                $q->role($r)
            )
            ->when($request->level, fn ($q, $l) =>
                $q->where('level', $l)
            )
            ->orderByDesc('created_at')
            ->paginate(25);

        return response()->json($users);
    }

    /**
     * GET /api/v1/admin/users/{id}
     */
    public function adminShow(int $id): JsonResponse
    {
        $user = User::withTrashed()->with('roles')->findOrFail($id);
        return response()->json(['data' => $this->resource($user)]);
    }

    /**
     * PATCH /api/v1/admin/users/{id}/suspend
     */
    public function suspend(Request $request, int $id): JsonResponse
    {
        $request->validate(['reason' => 'nullable|string|max:255']);
        $user = User::findOrFail($id);

        if ($user->hasRole('super_admin')) {
            return response()->json(['message' => 'Cannot suspend a Super Admin.'], 403);
        }

        $user->update([
            'is_suspended'      => true,
            'suspended_at'      => now(),
            'suspension_reason' => $request->reason,
        ]);
        $user->tokens()->delete(); // Force logout

        return response()->json(['message' => 'User suspended.', 'data' => $this->resource($user)]);
    }

    /**
     * PATCH /api/v1/admin/users/{id}/activate
     */
    public function activate(int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $user->update([
            'is_suspended'      => false,
            'suspended_at'      => null,
            'suspension_reason' => null,
        ]);
        return response()->json(['message' => 'User activated.', 'data' => $this->resource($user)]);
    }

    /**
     * DELETE /api/v1/admin/users/{id} — hard delete
     */
    public function adminDestroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        if ($user->hasRole('super_admin')) {
            return response()->json(['message' => 'Cannot delete a Super Admin.'], 403);
        }
        $user->tokens()->delete();
        $user->forceDelete();
        return response()->json(['message' => 'User permanently deleted.']);
    }

    /**
     * GET /api/v1/admin/admins
     */
    public function listAdmins(): JsonResponse
    {
        $admins = User::role('academic_admin')->with('roles')->orderByDesc('created_at')->get();
        return response()->json(['data' => $admins->map(fn ($u) => $this->resource($u))]);
    }

    /**
     * POST /api/v1/admin/admins — promote user to academic_admin
     */
    public function createAdmin(Request $request): JsonResponse
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create([
            'name'              => $request->name,
            'email'             => $request->email,
            'password'          => bcrypt($request->password),
            'education_system'  => 'Anglophone',
            'level'             => 'GCE A Level',
            'preferred_lang'    => 'en',
            'email_verified_at' => now(), // Admins are pre-verified
        ]);
        $user->assignRole('academic_admin');

        return response()->json([
            'message' => 'Academic Admin account created.',
            'data'    => $this->resource($user),
        ], 201);
    }

    /**
     * DELETE /api/v1/admin/admins/{id} — revoke admin role
     */
    public function revokeAdmin(int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        if (!$user->hasRole('academic_admin')) {
            return response()->json(['message' => 'User is not an Academic Admin.'], 400);
        }
        $user->removeRole('academic_admin');
        $user->assignRole('student');
        return response()->json(['message' => 'Academic Admin role revoked. User is now a student.']);
    }

    /**
     * Shared user resource array.
     */
    private function resource(User $user): array
    {
        return [
            'id'               => $user->id,
            'name'             => $user->name,
            'email'            => $user->email,
            'role'             => $user->getRoleNames()->first(),
            'education_system' => $user->education_system,
            'level'            => $user->level,
            'school'           => $user->school,
            'city'             => $user->city,
            'preferred_lang'   => $user->preferred_lang,
            'is_suspended'     => $user->is_suspended,
            'suspended_at'     => $user->suspended_at?->toISOString(),
            'suspension_reason'=> $user->suspension_reason,
            'email_verified'   => !is_null($user->email_verified_at),
            'deleted_at'       => $user->deleted_at?->toISOString(),
            'created_at'       => $user->created_at?->toISOString(),
        ];
    }
}
