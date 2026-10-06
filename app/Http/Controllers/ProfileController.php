<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Requests\UpdateThemeRequest;
use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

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

        if (Setting::current()->group('theme')['lock'] === true) {
            $field = $request->exists('theme_mode') && ! $request->exists('theme_preset') ? 'theme_mode' : 'theme_preset';

            throw ValidationException::withMessages([
                $field => 'Theme is locked to the company default.',
            ]);
        }

        $user->update($request->safe()->only(['theme_preset', 'theme_mode']));

        return new UserResource($user->load('role'));
    }
}
