<?php

namespace App\Http\Resources;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Setting
 */
class SettingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $payload = [
            'theme' => $this->group('theme'),
            'app' => $this->group('app'),
        ];

        $user = $request->user();

        if ($user === null) {
            return $payload;
        }

        $payload['security'] = $this->group('security');
        $payload['data'] = $this->group('data');
        $payload['system'] = $this->group('system');
        $payload['notification'] = $this->when(
            $user->hasPermission('setting.read'),
            $this->group('notification'),
        );

        return $payload;
    }

    /**
     * The page-size group is also named data, which Laravel treats as an existing wrapper.
     */
    public function toResponse($request): JsonResponse
    {
        return response()->json([
            'data' => $this->resolve($request),
        ]);
    }
}
