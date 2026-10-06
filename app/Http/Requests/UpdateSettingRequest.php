<?php

namespace App\Http\Requests;

use App\SettingSection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingRequest extends FormRequest
{
    /**
     * @var list<string>
     */
    private const COLORS = [
        'primary',
        'primary_contrast',
        'secondary',
        'accent',
        'success',
        'warning',
        'danger',
        'sidebar_bg',
        'content_bg',
    ];

    public function authorize(): bool
    {
        $section = $this->section();

        if ($section === null) {
            return false;
        }

        return $this->user()?->hasPermission($section->permission()) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach ($this->stringFields() as $field) {
            if (! $this->exists($field) || $this->input($field) === null) {
                continue;
            }

            $merge[$field] = trim((string) $this->input($field));
        }

        if ($this->section() === SettingSection::Branding && ($merge['logo'] ?? null) === '') {
            $merge['logo'] = null;
        }

        if ($this->section() === SettingSection::Security && $this->exists('ip_allowlist') && $this->input('ip_allowlist') === null) {
            $merge['ip_allowlist'] = '';
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return match ($this->section()) {
            SettingSection::Appearance => $this->appearanceRules(),
            SettingSection::Localisation => $this->localisationRules(),
            SettingSection::Branding => $this->brandingRules(),
            SettingSection::Security => $this->securityRules(),
            SettingSection::System => $this->systemRules(),
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'preset.required' => 'Choose a palette from the list.',
            'preset.in' => 'Choose a palette from the list.',
            'mode.required' => 'Choose light, dark, or system.',
            'mode.in' => 'Choose light, dark, or system.',
            'radius.required' => 'Choose square, rounded, or pill.',
            'radius.in' => 'Choose square, rounded, or pill.',
            'density.required' => 'Choose comfortable or compact.',
            'density.in' => 'Choose comfortable or compact.',
            'font.required' => 'Choose a font from the list.',
            'font.in' => 'Choose a font from the list.',
            'lock.required' => 'Lock must be true or false.',
            'lock.boolean' => 'Lock must be true or false.',
            'timezone.required' => 'Choose a timezone from the list.',
            'timezone.in' => 'Choose a timezone from the list.',
            'date_format.required' => 'Choose a date format from the list.',
            'date_format.in' => 'Choose a date format from the list.',
            'time_format.required' => 'Choose a 12-hour or 24-hour clock.',
            'time_format.in' => 'Choose a 12-hour or 24-hour clock.',
            'week_start.required' => 'Choose Monday or Sunday.',
            'week_start.in' => 'Choose Monday or Sunday.',
            'locale.required' => 'Choose a language from the list.',
            'locale.in' => 'Choose a language from the list.',
            'number_format.required' => 'Choose a number format from the list.',
            'number_format.in' => 'Choose a number format from the list.',
            'currency.required' => 'Choose a currency from the list.',
            'currency.in' => 'Choose a currency from the list.',
            'name.required' => 'Application name is required.',
            'name.max' => 'Application name must be 255 characters or fewer.',
            'short_name.required' => 'Short name is required.',
            'short_name.max' => 'Short name must be 32 characters or fewer.',
            'login_tagline.required' => 'Login tagline is required.',
            'login_tagline.max' => 'Login tagline must be 255 characters or fewer.',
            'footer.required' => 'Footer text is required.',
            'footer.max' => 'Footer text must be 255 characters or fewer.',
            'support_email.required' => 'Enter a valid support email.',
            'support_email.email' => 'Enter a valid support email.',
            'url.required' => 'Enter a valid application URL.',
            'url.url' => 'Enter a valid application URL.',
            'logo.regex' => 'Logo must be a PNG, SVG, JPEG, or WebP image under 1MB.',
            'logo.max' => 'Logo must be a PNG, SVG, JPEG, or WebP image under 1MB.',
            'pwd_min.required' => 'Minimum length must be between 6 and 64.',
            'pwd_min.integer' => 'Minimum length must be between 6 and 64.',
            'pwd_min.min' => 'Minimum length must be between 6 and 64.',
            'pwd_min.max' => 'Minimum length must be between 6 and 64.',
            'pwd_history.required' => 'Reuse history must be between 0 and 24.',
            'pwd_history.integer' => 'Reuse history must be between 0 and 24.',
            'pwd_history.min' => 'Reuse history must be between 0 and 24.',
            'pwd_history.max' => 'Reuse history must be between 0 and 24.',
            'pwd_expiry_days.required' => 'Expiry days must be 0 or more.',
            'pwd_expiry_days.integer' => 'Expiry days must be 0 or more.',
            'pwd_expiry_days.min' => 'Expiry days must be 0 or more.',
            'lockout_attempts.required' => 'Lockout attempts must be at least 1.',
            'lockout_attempts.integer' => 'Lockout attempts must be at least 1.',
            'lockout_attempts.min' => 'Lockout attempts must be at least 1.',
            'lockout_minutes.required' => 'Lockout duration must be at least 1 minute.',
            'lockout_minutes.integer' => 'Lockout duration must be at least 1 minute.',
            'lockout_minutes.min' => 'Lockout duration must be at least 1 minute.',
            'session_timeout.required' => 'Session timeout must be at least 5 minutes.',
            'session_timeout.integer' => 'Session timeout must be at least 5 minutes.',
            'session_timeout.min' => 'Session timeout must be at least 5 minutes.',
            'two_factor.required' => 'Choose off, optional, or required.',
            'two_factor.in' => 'Choose off, optional, or required.',
            'maintenance.required' => 'Maintenance mode must be true or false.',
            'maintenance.boolean' => 'Maintenance mode must be true or false.',
            'maintenance_message.required' => 'Maintenance message is required.',
            'maintenance_message.max' => 'Maintenance message must be 255 characters or fewer.',
            'environment.required' => 'Choose Production, Staging, or UAT.',
            'environment.in' => 'Choose Production, Staging, or UAT.',
        ];

        foreach (self::COLORS as $color) {
            $messages[$color.'.required'] = 'Enter a 6-digit hex colour, e.g. #2563EB.';
            $messages[$color.'.regex'] = 'Enter a 6-digit hex colour, e.g. #2563EB.';
        }

        foreach (['pwd_upper', 'pwd_lower', 'pwd_digit', 'pwd_symbol', 'concurrent_sessions', 'force_change_first_login'] as $field) {
            $messages[$field.'.required'] = 'Choose yes or no.';
            $messages[$field.'.boolean'] = 'Choose yes or no.';
        }

        return $messages;
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        if ($this->section() !== SettingSection::Security) {
            return [];
        }

        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('ip_allowlist')) {
                    return;
                }

                $list = trim((string) $this->input('ip_allowlist', ''));

                if ($list === '') {
                    return;
                }

                $tokens = preg_split('/[\s,]+/', $list, -1, PREG_SPLIT_NO_EMPTY) ?: [];

                foreach ($tokens as $token) {
                    if (! $this->isIpOrCidr($token)) {
                        $validator->errors()->add(
                            'ip_allowlist',
                            'Enter IP addresses or CIDR ranges, separated by commas or new lines.',
                        );

                        return;
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function appearanceRules(): array
    {
        $rules = [
            'preset' => ['required', 'string', Rule::in([
                'Default Blue',
                'Corporate Navy',
                'Emerald',
                'Slate',
                'Violet',
                'Amber',
                'Custom',
            ])],
            'mode' => ['required', 'string', Rule::in(['light', 'dark', 'system'])],
            'radius' => ['required', 'string', Rule::in(['square', 'rounded', 'pill'])],
            'density' => ['required', 'string', Rule::in(['comfortable', 'compact'])],
            'font' => ['required', 'string', Rule::in(['Inter', 'Roboto', 'Open Sans', 'Nunito', 'system-ui'])],
            'lock' => ['required', 'boolean'],
        ];

        foreach (self::COLORS as $color) {
            $rules[$color] = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        }

        return $rules;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function localisationRules(): array
    {
        return [
            'timezone' => ['required', 'string', Rule::in([
                'Asia/Kuala_Lumpur',
                'Asia/Singapore',
                'Asia/Jakarta',
                'Asia/Bangkok',
                'Asia/Manila',
                'Asia/Tokyo',
                'Asia/Shanghai',
                'Asia/Kolkata',
                'Australia/Sydney',
                'Europe/London',
                'Europe/Berlin',
                'America/New_York',
                'America/Los_Angeles',
                'UTC',
            ])],
            'date_format' => ['required', 'string', Rule::in(['DD/MM/YYYY', 'MM/DD/YYYY', 'YYYY-MM-DD', 'D MMM YYYY'])],
            'time_format' => ['required', 'string', Rule::in(['24', '12'])],
            'week_start' => ['required', 'string', Rule::in(['Monday', 'Sunday'])],
            'locale' => ['required', 'string', Rule::in(['en'])],
            'number_format' => ['required', 'string', Rule::in(['1,234.56', '1.234,56', '1 234.56'])],
            'currency' => ['required', 'string', Rule::in(['MYR', 'SGD', 'IDR', 'THB', 'USD', 'EUR', 'GBP'])],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function brandingRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['required', 'string', 'max:32'],
            'login_tagline' => ['required', 'string', 'max:255'],
            'footer' => ['required', 'string', 'max:255'],
            'support_email' => ['required', 'string', 'email', 'max:255'],
            'url' => ['required', 'string', 'url', 'max:255'],
            'logo' => ['nullable', 'string', 'max:2000000', 'regex:/^data:image\/(png|jpeg|webp|svg\+xml);base64,[A-Za-z0-9+\/=]+$/'],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function securityRules(): array
    {
        return [
            'pwd_min' => ['required', 'integer', 'min:6', 'max:64'],
            'pwd_upper' => ['required', 'boolean'],
            'pwd_lower' => ['required', 'boolean'],
            'pwd_digit' => ['required', 'boolean'],
            'pwd_symbol' => ['required', 'boolean'],
            'pwd_expiry_days' => ['required', 'integer', 'min:0'],
            'pwd_history' => ['required', 'integer', 'min:0', 'max:24'],
            'lockout_attempts' => ['required', 'integer', 'min:1'],
            'lockout_minutes' => ['required', 'integer', 'min:1'],
            'session_timeout' => ['required', 'integer', 'min:5'],
            'concurrent_sessions' => ['required', 'boolean'],
            'force_change_first_login' => ['required', 'boolean'],
            'two_factor' => ['required', 'string', Rule::in(['off', 'optional', 'required'])],
            'ip_allowlist' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function systemRules(): array
    {
        return [
            'maintenance' => ['required', 'boolean'],
            'maintenance_message' => ['required', 'string', 'max:255'],
            'environment' => ['required', 'string', Rule::in(['Production', 'Staging', 'UAT'])],
        ];
    }

    /**
     * @return list<string>
     */
    private function stringFields(): array
    {
        return match ($this->section()) {
            SettingSection::Appearance => ['preset', 'mode', 'radius', 'density', 'font', ...self::COLORS],
            SettingSection::Localisation => ['timezone', 'date_format', 'time_format', 'week_start', 'locale', 'number_format', 'currency'],
            SettingSection::Branding => ['name', 'short_name', 'login_tagline', 'footer', 'support_email', 'url', 'logo'],
            SettingSection::Security => ['two_factor', 'ip_allowlist'],
            SettingSection::System => ['maintenance_message', 'environment'],
            default => [],
        };
    }

    private function section(): ?SettingSection
    {
        $section = $this->route('section');

        return $section instanceof SettingSection ? $section : null;
    }

    private function isIpOrCidr(string $token): bool
    {
        if (filter_var($token, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        if (! str_contains($token, '/')) {
            return false;
        }

        [$address, $prefix] = explode('/', $token, 2);

        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return ctype_digit($prefix) && (int) $prefix <= 32;
        }

        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return ctype_digit($prefix) && (int) $prefix <= 128;
        }

        return false;
    }
}
