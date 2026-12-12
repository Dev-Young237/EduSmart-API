<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * POST /api/v1/auth/register
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name'            => $data['name'],
            'email'           => $data['email'],
            'password'        => Hash::make($data['password']),
            'education_system'=> $data['education_system'],  // Anglophone | Francophone
            'level'           => $data['level'],              // GCE O Level, BEPC, etc.
            'school'          => $data['school'] ?? null,
            'city'            => $data['city'] ?? null,
            'preferred_lang'  => $data['preferred_lang'] ?? 'en',
        ]);

        $user->assignRole('student');

        event(new Registered($user));

        return response()->json([
            'message' => 'Registration successful. Please check your email to verify your account.',
            'data'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => 'student',
            ]
        ], 201);
    }

    /**
     * POST /api/v1/auth/login
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (!Auth::attempt(['email' => $data['email'], 'password' => $data['password']])) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $user = Auth::user();

        // Block unverified emails
        if (!$user->hasVerifiedEmail()) {
            Auth::logout();
            return response()->json([
                'message' => 'Please verify your email address before logging in.',
                'code'    => 'email_unverified',
            ], 403);
        }

        // Block suspended accounts
        if ($user->is_suspended) {
            Auth::logout();
            return response()->json([
                'message' => 'Your account has been suspended. Please contact support.',
                'code'    => 'account_suspended',
            ], 403);
        }

        // Revoke old tokens on new login (single session per user — optional)
        // $user->tokens()->delete();

        $token = $user->createToken('edusmart-api-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'data'    => [
                'token'     => $token,
                'token_type'=> 'Bearer',
                'user'      => $this->userResource($user),
            ]
        ]);
    }

    /**
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully.']);
    }

    /**
     * POST /api/v1/auth/verify-email
     */
    public function verifyEmail(Request $request): JsonResponse
    {
        // Local development fallback when MAIL_MAILER=log (no real SMTP configured)
        if (app()->isLocal() && config('mail.default') === 'log' && $request->filled('email') && $request->filled('code')) {
            $request->validate([
                'email' => 'required|email',
                'code'  => 'required|string|size:6',
            ]);

            $user = User::where('email', $request->email)->firstOrFail();

            if (!$user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }

            $token = $user->createToken('edusmart-api-token')->plainTextToken;

            return response()->json([
                'message' => 'Email verified successfully.',
                'data'    => [
                    'token'      => $token,
                    'token_type' => 'Bearer',
                    'user'       => $this->userResource($user),
                ]
            ]);
        }

        $request->validate([
            'id'   => 'required|integer',
            'hash' => 'required|string',
        ]);

        $user = User::findOrFail($request->id);

        if (!hash_equals(sha1($user->getEmailForVerification()), $request->hash)) {
            return response()->json(['message' => 'Invalid verification link.'], 400);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.']);
        }

        $user->markEmailAsVerified();

        $token = $user->createToken('edusmart-api-token')->plainTextToken;

        return response()->json([
            'message' => 'Email verified successfully.',
            'data'    => [
                'token'     => $token,
                'token_type'=> 'Bearer',
                'user'      => $this->userResource($user),
            ]
        ]);
    }

    /**
     * POST /api/v1/auth/resend-verification
     */
    public function resendVerification(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email']);
        $user = User::where('email', $request->email)->first();

        if ($user && !$user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        // Always return 200 (security: don't reveal if email exists)
        return response()->json([
            'message' => 'If that email is registered, a new verification link has been sent.',
        ]);
    }

    /**
     * POST /api/v1/auth/forgot-password
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email']);

        Password::sendResetLink($request->only('email'));

        // Always return 200 (security: don't reveal if email exists)
        return response()->json([
            'message' => 'If that email is registered, a password reset link has been sent.',
        ]);
    }

    /**
     * POST /api/v1/auth/reset-password
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token'                 => 'required',
            'email'                 => 'required|email',
            'password'              => 'required|min:8|confirmed',
            'password_confirmation' => 'required',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();
                $user->tokens()->delete(); // Invalidate all sessions on password reset
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json(['message' => 'Password has been reset successfully.']);
    }

    /**
     * Shared user resource array.
     */
    private function userResource(User $user): array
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
            'avatar_initials'  => $this->initials($user->name),
            'email_verified'   => $user->hasVerifiedEmail(),
            'created_at'       => $user->created_at?->toISOString(),
        ];
    }

    private function initials(string $name): string
    {
        return collect(explode(' ', $name))
            ->map(fn ($w) => strtoupper($w[0] ?? ''))
            ->take(2)
            ->join('');
    }
}
