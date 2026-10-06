<?php

namespace App\Http\Resources;

use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Permission
 */
class PermissionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Permission $permission */
        $permission = $this->resource;

        return [
            'id' => $permission->id,
            'code' => $permission->code,
            'name' => $permission->name,
            'description' => $permission->description,
            'resource' => $permission->resource,
            'action' => $permission->action,
            'status' => $permission->status->value,
            'is_system' => $permission->is_system,
            'roles_count' => $this->whenCounted('roles'),
            'created_at' => $permission->created_at?->toJSON(),
            'updated_at' => $permission->updated_at?->toJSON(),
        ];
    }
}
