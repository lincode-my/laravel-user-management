<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\User;
use App\UserStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function store(LoginRequest $request): UserResource
    {
        $login = $request->string('login')->trim()->lower()->toString();

        $user = User::query()
            ->where('username', $login)
            ->orWhere('email', $login)
            ->first();

        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'login' => 'No account matches that username or email.',
            ]);
        }

        if ($user->status !== UserStatus::Active) {
            throw ValidationException::withMessages([
                'login' => 'Your account is '.strtolower($user->status->value).'.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLog::record($user, 'auth.login', 'Signed in');

        return $this->sessionResource($user);
    }

    public function show(Request $request): UserResource
    {
        return $this->sessionResource($request->user());
    }

    public function destroy(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'csrf_token' => csrf_token(),
        ]);
    }

    private function sessionResource(User $user): UserResource
    {
        $user->load('role');

        return UserResource::make($user)->additional([
            'permissions' => $user->permissionCodes(),
            'csrf_token' => csrf_token(),
        ]);
    }
}
