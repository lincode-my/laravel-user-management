<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePermissionRequest;
use App\Http\Requests\UpdatePermissionRequest;
use App\Http\Resources\PermissionResource;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class PermissionController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $permissions = Permission::query()
            ->withCount('roles')
            ->orderBy('code')
            ->orderBy('id')
            ->get();

        return PermissionResource::collection($permissions);
    }

    public function store(StorePermissionRequest $request): JsonResponse
    {
        [$resource, $action] = explode('.', $request->validated('code'), 2);

        $permission = Permission::query()->create([
            'code' => $request->validated('code'),
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'resource' => $resource,
            'action' => $action,
            'status' => $request->validated('status'),
            'is_system' => false,
        ]);

        $admin = Role::query()->where('code', 'ADMIN')->first();
        $admin?->permissions()->syncWithoutDetaching([$permission->id]);

        ActivityLog::record($request->user(), 'permission.created', 'Created permission '.$permission->code);

        return (new PermissionResource($permission->loadCount('roles')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Permission $permission): PermissionResource
    {
        return new PermissionResource($permission->loadCount('roles'));
    }

    public function update(UpdatePermissionRequest $request, Permission $permission): PermissionResource
    {
        $permission->update($request->safe()->only(['name', 'description', 'status']));

        ActivityLog::record(
            $request->user(),
            'permission.updated',
            'Updated permission '.$permission->code,
        );

        return new PermissionResource($permission->loadCount('roles'));
    }

    public function destroy(Request $request, Permission $permission): Response
    {
        abort_if($permission->is_system, 422, 'System permissions cannot be deleted.');

        $codes = $permission->roles()->orderBy('code')->pluck('code');

        if ($codes->isNotEmpty()) {
            throw ValidationException::withMessages([
                'permission' => $codes->join(', ').' hold this permission. Detach them first, or deactivate the code instead.',
            ]);
        }

        $code = $permission->code;
        $permission->delete();

        ActivityLog::record($request->user(), 'permission.deleted', 'Deleted permission '.$code);

        return response()->noContent();
    }

    public function detach(Request $request, Permission $permission): PermissionResource
    {
        $permission->roles()->detach();

        ActivityLog::record($request->user(), 'permission.updated', 'Detached '.$permission->code.' from every role');

        return new PermissionResource($permission->loadCount('roles'));
    }
}
