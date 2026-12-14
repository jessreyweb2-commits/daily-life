<?php

namespace App\Shared\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HealthController
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'app' => config('app.name'),
            'api' => config('planner.api_version'),
            'time' => now()->toIso8601String(),
        ]);
    }
}
