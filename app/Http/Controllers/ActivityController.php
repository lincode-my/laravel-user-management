<?php

namespace App\Http\Controllers;

use App\Http\Resources\ActivityLogResource;
use App\Models\ActivityLog;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ActivityController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $logs = ActivityLog::query()
            ->with('user:id,username')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return ActivityLogResource::collection($logs);
    }
}
