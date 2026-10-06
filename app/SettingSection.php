<?php

namespace App;

use App\Models\Setting;

enum SettingSection: string
{
    case Appearance = 'appearance';
    case Localisation = 'localisation';
    case Branding = 'branding';
    case Security = 'security';
    case System = 'system';

    public function permission(): string
    {
        return match ($this) {
            self::Appearance => 'setting.update_appearance',
            self::Localisation => 'setting.update_localisation',
            self::Branding => 'setting.update_branding',
            self::Security, self::System => 'setting.update_security',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::Appearance => 'theme',
            self::Localisation, self::Branding => 'app',
            self::Security => 'security',
            self::System => 'system',
        };
    }

    public function activityDescription(Setting $setting): string
    {
        return match ($this) {
            self::Appearance => 'Changed the appearance theme to '.($setting->group('theme')['preset'] ?? 'Custom'),
            self::Localisation => 'Updated the localisation settings',
            self::Branding => 'Updated the branding settings',
            self::Security => 'Updated the security settings',
            self::System => 'Updated the system settings',
        };
    }
}
