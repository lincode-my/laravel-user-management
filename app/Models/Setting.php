<?php

namespace App\Models;

use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Password;

#[Fillable(['theme', 'app', 'security', 'notification', 'data', 'system'])]
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'theme' => 'array',
            'app' => 'array',
            'security' => 'array',
            'notification' => 'array',
            'data' => 'array',
            'system' => 'array',
        ];
    }

    /**
     * The single company configuration. A missing row is created from the defaults.
     */
    public static function current(): self
    {
        $setting = static::query()->orderBy('id')->first();

        if ($setting instanceof self) {
            return $setting;
        }

        $setting = static::query()->create(static::defaults());
        $setting->wasRecentlyCreated = false;

        return $setting;
    }

    /**
     * Company defaults matching the settings screen.
     *
     * @return array{
     *     theme: array<string, mixed>,
     *     app: array<string, mixed>,
     *     security: array<string, mixed>,
     *     notification: array<string, mixed>,
     *     data: array<string, mixed>,
     *     system: array<string, mixed>
     * }
     */
    public static function defaults(): array
    {
        return [
            'theme' => [
                'preset' => 'Default Blue',
                'mode' => 'light',
                'radius' => 'rounded',
                'density' => 'comfortable',
                'font' => 'Inter',
                'lock' => false,
                'primary' => '#2563EB',
                'primary_contrast' => '#FFFFFF',
                'secondary' => '#64748B',
                'accent' => '#0EA5E9',
                'success' => '#16A34A',
                'warning' => '#D97706',
                'danger' => '#DC2626',
                'sidebar_bg' => '#0F172A',
                'content_bg' => '#F8FAFC',
            ],
            'app' => [
                'name' => 'Acme Admin',
                'short_name' => 'AA',
                'logo' => null,
                'favicon' => null,
                'login_tagline' => 'Sign in to manage your organisation',
                'footer' => '© 2026 Acme Sdn Bhd',
                'support_email' => 'support@acme.example',
                'timezone' => 'Asia/Kuala_Lumpur',
                'date_format' => 'DD/MM/YYYY',
                'time_format' => '24',
                'week_start' => 'Monday',
                'locale' => 'en',
                'number_format' => '1,234.56',
                'currency' => 'MYR',
                'environment' => 'Production',
                'version' => '1.0.0',
                'url' => 'https://admin.acme.example',
            ],
            'security' => [
                'pwd_min' => 8,
                'pwd_upper' => true,
                'pwd_lower' => true,
                'pwd_digit' => true,
                'pwd_symbol' => true,
                'pwd_expiry_days' => 0,
                'pwd_history' => 3,
                'lockout_attempts' => 5,
                'lockout_minutes' => 30,
                'session_timeout' => 60,
                'concurrent_sessions' => true,
                'force_change_first_login' => true,
                'two_factor' => 'optional',
                'ip_allowlist' => '',
            ],
            'notification' => [
                'smtp_host' => 'smtp.acme.example',
                'smtp_port' => 587,
                'smtp_encryption' => 'TLS',
                'sender_name' => 'Acme Admin',
                'sender_email' => 'no-reply@acme.example',
                'on_user_created' => true,
                'on_password_reset' => true,
                'on_role_changed' => true,
                'on_lockout' => true,
                'retention_days' => 90,
            ],
            'data' => [
                'page_size' => 25,
                'max_export_rows' => 5000,
                'audit_retention_days' => 365,
                'purge_deleted_days' => 0,
                'export_range_cap_days' => 365,
            ],
            'system' => [
                'maintenance' => false,
                'maintenance_message' => 'We are back shortly.',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function group(string $name): array
    {
        $stored = $this->{$name};

        return array_merge(self::defaults()[$name], is_array($stored) ? $stored : []);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function mergeGroup(string $name, array $values): void
    {
        $this->{$name} = array_merge($this->group($name), $values);
    }

    /**
     * @return array<string, mixed>
     */
    public function securityPolicy(): array
    {
        return $this->group('security');
    }

    public static function passwordRule(): Password
    {
        $security = static::current()->securityPolicy();
        $rule = Password::min((int) $security['pwd_min'])->max(128);

        if ($security['pwd_upper'] && $security['pwd_lower']) {
            $rule = $rule->mixedCase();
        } elseif ($security['pwd_upper']) {
            $rule = $rule->rules(['regex:/[A-Z]/']);
        } elseif ($security['pwd_lower']) {
            $rule = $rule->rules(['regex:/[a-z]/']);
        }

        if ($security['pwd_digit']) {
            $rule = $rule->numbers();
        }

        if ($security['pwd_symbol']) {
            $rule = $rule->symbols();
        }

        return $rule;
    }
}
