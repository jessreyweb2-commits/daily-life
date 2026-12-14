<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API-only backend
|--------------------------------------------------------------------------
|
| The Vue application is deployed separately from the Laravel API. There is
| no SPA shell in this application; unknown routes return JSON 404 responses.
|
*/

Route::get('/', function () {
    return response()->json([
        'name' => config('app.name'),
        'api' => '/api/v1',
    ]);
});

Route::fallback(function (Request $request) {
    return response()->json(['message' => 'Not Found.'], 404);
});
