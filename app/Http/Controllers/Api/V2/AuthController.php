<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Issue a Sanctum personal access token for mobile field officers or authorized staff.
     * POST /api/v2/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => 'required|string|max:255',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $loginInput = trim($validated['login']);
        $digitsOnly = preg_replace('/\D/', '', $loginInput);

        $user = User::query()
            ->where('email', $loginInput)
            ->when(strlen($digitsOnly) === 13, fn ($q) => $q->orWhere('cnic', $digitsOnly))
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        if ($user->is_active === false) {
            return response()->json([
                'message' => 'Your account has been deactivated. Please contact the Super Administrator.',
            ], 403);
        }

        $deviceName = $validated['device_name'] ?? ($request->userAgent() ?: 'wcms-mobile-v2');
        $token = $user->createToken(substr($deviceName, 0, 100))->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->formatUserPayload($user),
        ]);
    }

    /**
     * Return authenticated user's profile, roles, permissions, and active posting.
     * GET /api/v2/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->formatUserPayload($request->user()),
        ]);
    }

    /**
     * Revoke current Sanctum access token.
     * POST /api/v2/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    protected function formatUserPayload(User $user): array
    {
        $user->loadMissing(['staff.activePosting']);
        $posting = $user->staff?->activePosting;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'cnic' => $user->cnic,
            'is_department_user' => (bool) $user->is_department_user,
            'roles' => $user->getRoleNames()->values(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            'posting' => $posting ? [
                'city_id' => $posting->city_id,
                'circle_id' => $posting->circle_id,
                'sector_id' => $posting->sector_id,
                'medical_center_id' => $posting->medical_center_id,
                'dumping_point_id' => $posting->dumping_point_id,
            ] : null,
        ];
    }
}
