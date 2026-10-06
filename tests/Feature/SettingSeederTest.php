<?php

namespace Tests\Feature;

use App\Models\Setting;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SettingSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seed_creates_one_company_settings_row(): void
    {
        $this->seed(SettingSeeder::class);

        $setting = Setting::query()->firstOrFail();

        $this->assertSame(1, Setting::query()->count());
        $this->assertSame('Acme Admin', $setting->app['name']);
        $this->assertSame(8, $setting->security['pwd_min']);
        $this->assertSame('Default Blue', $setting->theme['preset']);
        $this->assertFalse($setting->system['maintenance']);
    }

    public function test_seed_does_not_replace_an_existing_row(): void
    {
        $setting = Setting::factory()->create();
        $setting->mergeGroup('app', ['name' => 'Kept']);
        $setting->save();

        $this->seed(SettingSeeder::class);

        $this->assertSame(1, Setting::query()->count());
        $this->assertSame('Kept', $setting->fresh()->app['name']);
    }
}
