<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Portfolio;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->string('name'),
                'email' => strtolower($request->string('email')),
                'password' => $request->string('password'),
                'role' => 'student',
                'is_active' => true,
            ]);

            StudentProfile::create([
                'user_id' => $user->id,
                'university' => $request->input('university'),
                'degree_program' => $request->input('degree_program'),
                'target_role' => $request->input('target_role'),
                'profile_completeness' => 25,
            ]);

            Portfolio::create([
                'user_id' => $user->id,
                'slug' => Str::slug($user->name).'-'.$user->id,
                'title' => "{$user->name} — Digital Portfolio",
                'tagline' => $request->input('target_role', 'Aspiring Software & AI Engineer'),
                'is_public' => true,
            ]);

            return $user;
        });

        $token = $user->createToken('spa-token', ['student'])->plainTextToken;

        return response()->json([
            'user' => new UserResource($user->load('studentProfile')),
            'token' => $token,
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', strtolower($request->string('email')))->first();

        if (! $user || ! Hash::check($request->string('password'), $user->password)) {
            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Your account has been deactivated. Please contact support.'], 403);
        }

        if ($user->role === 'admin' && $user->admin) {
            $user->admin->update(['last_login_at' => now()]);
        }

        $abilities = $user->role === 'admin' ? ['admin'] : ['student'];
        $token = $user->createToken('spa-token', $abilities)->plainTextToken;

        return response()->json([
            'user' => new UserResource($user->load('studentProfile')),
            'token' => $token,
        ]);
    }

    public function adminLogin(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', strtolower($request->string('email')))
            ->where('role', 'admin')
            ->first();

        if (! $user || ! Hash::check($request->string('password'), $user->password)) {
            return response()->json(['message' => 'Invalid administrator credentials.'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Administrator account is deactivated.'], 403);
        }

        $user->admin?->update(['last_login_at' => now()]);
        $token = $user->createToken('admin-token', ['admin'])->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower($validated['email']);
        $user = User::where('email', $email)->first();

        if ($user) {
            $rawToken = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                ['token' => Hash::make($rawToken), 'created_at' => now()]
            );

            // In production, dispatch a Mail notification here. Never return raw tokens in API responses.
            Log::info('Password reset requested', ['user_id' => $user->id]);
        }

        return response()->json([
            'message' => 'If an account matches that email, password reset instructions have been issued.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $email = strtolower($validated['email']);
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $record || ! Hash::check($validated['token'], $record->token)) {
            return response()->json(['message' => 'Invalid or expired password reset token.'], 422);
        }

        if (now()->subMinutes(60)->isAfter($record->created_at)) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return response()->json(['message' => 'Password reset token has expired.'], 422);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            return response()->json(['message' => 'Account not found.'], 404);
        }

        $user->update(['password' => $validated['password']]);
        $user->tokens()->delete();
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return response()->json(['message' => 'Password has been reset successfully.']);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()->load('studentProfile')),
        ]);
    }
}
