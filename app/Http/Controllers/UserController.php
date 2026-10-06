<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\UpdateUserStatusRequest;
use App\Http\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use App\UserStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $users = User::query()
            ->withTrashed()
            ->with('role')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $role = Role::query()->where('code', $request->validated('role_code'))->firstOrFail();

        $user = User::query()->create([
            ...$request->safe()->only([
                'username',
                'first_name',
                'last_name',
                'email',
                'country_code',
                'country_iso',
                'phone_number',
                'status',
                'password',
            ]),
            'role_id' => $role->id,
        ]);

        ActivityLog::record($request->user(), 'user.created', 'Created user '.$user->username);

        return (new UserResource($user->load('role')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->load('role'));
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $role = Role::query()->where('code', $request->validated('role_code'))->firstOrFail();

        $user->update([
            ...$request->safe()->only([
                'first_name',
                'last_name',
                'email',
                'country_code',
                'country_iso',
                'phone_number',
                'status',
            ]),
            'role_id' => $role->id,
        ]);

        ActivityLog::record($request->user(), 'user.updated', 'Updated user '.$user->username);

        return new UserResource($user->load('role'));
    }

    public function destroy(Request $request, User $user): Response
    {
        abort_if($request->user()->is($user), 403, 'You cannot delete your own account.');

        $username = $user->username;
        $user->delete();

        ActivityLog::record($request->user(), 'user.deleted', 'Deleted user '.$username);

        return response()->noContent();
    }

    public function restore(Request $request, User $user): UserResource
    {
        $user->restore();

        ActivityLog::record($request->user(), 'user.restored', 'Restored user '.$user->username);

        return new UserResource($user->load('role'));
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): UserResource
    {
        $status = $request->enum('status', UserStatus::class);

        abort_if(
            $request->user()->is($user) && $status !== UserStatus::Active,
            403,
            'You cannot deactivate your own account.',
        );

        $user->update(['status' => $status]);

        ActivityLog::record($request->user(), 'user.updated', 'Set '.$user->username.' to '.$status->value);

        return new UserResource($user->load('role'));
    }

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => __($status),
            ]);
        }

        ActivityLog::record($request->user(), 'user.password_reset', 'Reset password for '.$user->username);

        return response()->json([
            'message' => 'Reset link sent to '.$user->email,
        ]);
    }

    public function export(): StreamedResponse
    {
        $users = User::query()
            ->with('role')
            ->orderBy('username')
            ->orderBy('id')
            ->get();

        return response()->streamDownload(function () use ($users): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Username', 'First name', 'Last name', 'Email', 'Country code', 'Phone', 'Role', 'Status', 'Created at']);

            foreach ($users as $user) {
                fputcsv($handle, [
                    $user->username,
                    $user->first_name,
                    $user->last_name,
                    $user->email,
                    $user->country_code,
                    $user->phone_number,
                    $user->role?->name,
                    $user->status->value,
                    $user->created_at?->toJSON(),
                ]);
            }

            fclose($handle);
        }, 'users.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
