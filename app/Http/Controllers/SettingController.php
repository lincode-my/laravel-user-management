<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingRequest;
use App\Http\Resources\SettingResource;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\SettingSection;

class SettingController extends Controller
{
    public function show(): SettingResource
    {
        return new SettingResource(Setting::current());
    }

    public function update(UpdateSettingRequest $request, SettingSection $section): SettingResource
    {
        $setting = Setting::current();
        $validated = $request->validated();

        if ($section === SettingSection::System) {
            $setting->mergeGroup('system', [
                'maintenance' => $validated['maintenance'],
                'maintenance_message' => $validated['maintenance_message'],
            ]);
            $setting->mergeGroup('app', [
                'environment' => $validated['environment'],
            ]);
        } else {
            $setting->mergeGroup($section->group(), $validated);
        }

        $setting->save();

        ActivityLog::record(
            $request->user(),
            'setting.changed',
            $section->activityDescription($setting),
        );

        return new SettingResource($setting);
    }
}
