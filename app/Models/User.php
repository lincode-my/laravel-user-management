<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\PermissionStatus;
use App\RoleStatus;
use App\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['username', 'first_name', 'last_name', 'email', 'password', 'country_code', 'country_iso', 'phone_number', 'role_id', 'status', 'theme_preset', 'theme_mode'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'Pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
        ];
    }

    /**
     * @return Attribute<string, never>
     */
    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->first_name.' '.$this->last_name));
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Permission codes resolved for this instance. Avoids repeating the lookup when several checks run in one request.
     *
     * @var list<string>|null
     */
    private ?array $resolvedPermissionCodes = null;

    public function hasPermission(string $code): bool
    {
        return in_array($code, $this->permissionCodes(), true);
    }

    /**
     * @return list<string>
     */
    public function permissionCodes(): array
    {
        if ($this->resolvedPermissionCodes !== null) {
            return $this->resolvedPermissionCodes;
        }

        $role = $this->role;

        if ($role === null || $role->status !== RoleStatus::Active) {
            return $this->resolvedPermissionCodes = [];
        }

        return $this->resolvedPermissionCodes = $role->permissions()
            ->where('status', PermissionStatus::Active)
            ->orderBy('code')
            ->pluck('code')
            ->all();
    }
}
