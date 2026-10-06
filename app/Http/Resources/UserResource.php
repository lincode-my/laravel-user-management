<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'country_code' => $this->country_code,
            'country_iso' => $this->country_iso,
            'phone_number' => $this->phone_number,
            'role_code' => $this->role?->code,
            'role_name' => $this->role?->name,
            'role_status' => $this->role?->status?->value,
            'status' => $this->status->value,
            'last_login_at' => $this->last_login_at?->toJSON(),
            'theme_preset' => $this->theme_preset,
            'theme_mode' => $this->theme_mode,
            'created_at' => $this->created_at?->toJSON(),
            'updated_at' => $this->updated_at?->toJSON(),
            'deleted_at' => $this->deleted_at?->toJSON(),
        ];
    }
}
