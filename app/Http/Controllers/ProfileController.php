<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Requests\UpdateThemeRequest;
use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;

class ProfileController extends Controller
{
    public function update(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user();

        $user->update($request->safe()->only(['first_name', 'last_name', 'email']));

        ActivityLog::record($user, 'profile.updated', 'Updated own profile');

        return new UserResource($user->load('role'));
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->update([
            'password' => $request->validated('password'),
        ]);

        ActivityLog::record($user, 'profile.password_changed', 'Changed own password');

        return response()->json([
            'message' => 'Password changed',
        ]);
    }

    public function updateTheme(UpdateThemeRequest $request): UserResource
    {
        $user = $request->user();

        $user->update([
            'theme_preset' => $request->validated('theme_preset'),
        ]);

        return new UserResource($user->load('role'));
    }
}
