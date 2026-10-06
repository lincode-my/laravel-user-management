<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\ActivityLog;
use App\Models\Role;
use App\RoleStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RoleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $roles = Role::query()
            ->withCount('users')
            ->orderBy('code')
            ->orderBy('id');

        if ($this->canViewPermissions($request)) {
            $roles->with('permissions:id,code');
        }

        return RoleResource::collection($roles->get());
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = Role::query()->create([
            'code' => $request->validated('code'),
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'status' => $request->validated('status'),
            'is_system' => false,
        ]);

        if ($request->user()->hasPermission('role.assign_permission') && $request->exists('permissions')) {
            $role->syncPermissionCodes($request->validated('permissions') ?? []);
        }

        ActivityLog::record(
            $request->user(),
            'role.created',
            'Created role '.$role->code.' ('.$role->permissions()->count().' permissions)',
        );

        return $this->present($role)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Role $role): RoleResource
    {
        return $this->present($role);
    }

    public function update(UpdateRoleRequest $request, Role $role): RoleResource
    {
        $status = RoleStatus::from($request->validated('status'));

        if ($request->user()->role_id === $role->id && $status === RoleStatus::Inactive) {
            throw ValidationException::withMessages([
                'status' => 'You cannot deactivate the role you are signed in with.',
            ]);
        }

        $role->update([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'status' => $status,
        ]);

        if ($request->user()->hasPermission('role.assign_permission') && $request->exists('permissions')) {
            $role->syncPermissionCodes($request->validated('permissions') ?? []);
        }

        ActivityLog::record(
            $request->user(),
            'role.updated',
            'Updated role '.$role->code.' ('.$role->permissions()->count().' permissions)',
        );

        return $this->present($role);
    }

    public function destroy(Request $request, Role $role): Response
    {
        abort_if($role->is_system, 422, 'System roles cannot be deleted.');

        $activeUsers = $role->users()->count();
        $deletedUsers = $role->users()->onlyTrashed()->count();

        if ($activeUsers > 0) {
            throw ValidationException::withMessages([
                'role' => $activeUsers.' '.($activeUsers === 1 ? 'user holds' : 'users hold').' this role.',
            ]);
        }

        if ($deletedUsers > 0) {
            throw ValidationException::withMessages([
                'role' => 'Deleted accounts still hold this role. Restore or reassign them before deleting it.',
            ]);
        }

        $code = $role->code;
        $role->permissions()->detach();
        $role->delete();

        ActivityLog::record($request->user(), 'role.deleted', 'Deleted role '.$code);

        return response()->noContent();
    }

    public function duplicate(Request $request, Role $role): JsonResponse
    {
        $name = $role->name.' (copy)';

        if (Str::length($name) > 255) {
            $name = Str::limit($role->name, 247, '').' (copy)';
        }

        $copy = Role::query()->create([
            'code' => Role::uniqueCopyCode($role->code),
            'name' => $name,
            'description' => $role->description,
            'status' => $role->status,
            'is_system' => false,
        ]);

        $copy->permissions()->sync($role->permissions()->pluck('permissions.id'));

        ActivityLog::record($request->user(), 'role.created', 'Duplicated role '.$role->code.' as '.$copy->code);

        return $this->present($copy)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    private function present(Role $role): RoleResource
    {
        return new RoleResource($role->load('permissions:id,code')->loadCount('users'));
    }

    private function canViewPermissions(Request $request): bool
    {
        $user = $request->user();

        return $user->hasPermission('role.read')
            || $user->hasPermission('role.create')
            || $user->hasPermission('role.update')
            || $user->hasPermission('role.assign_permission');
    }
}
