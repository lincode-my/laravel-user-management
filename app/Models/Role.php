<?php

namespace App\Models;

use App\RoleStatus;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['code', 'name', 'description', 'status', 'is_system'])]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'Active',
        'is_system' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RoleStatus::class,
            'is_system' => 'boolean',
        ];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @param  list<string>  $codes
     */
    public function syncPermissionCodes(array $codes): void
    {
        $ids = Permission::query()->whereIn('code', $codes)->pluck('id');

        $this->permissions()->sync($ids);
    }

    public static function uniqueCopyCode(string $code): string
    {
        $base = rtrim(Str::limit($code, 40, ''), '_');
        $candidate = $base.'_COPY';
        $suffix = 2;

        while (static::query()->where('code', $candidate)->exists()) {
            $candidate = $base.'_COPY'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
