<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1
|--------------------------------------------------------------------------
|
| Every first-party API endpoint is versioned under /api/v1. Shared routes
| live in app/Shared/Routes and feature module routes are discovered from
| app/Modules/<Module>/Routes/api.php.
|
*/

Route::prefix('v1')->group(function () {
    require app_path('Shared/Routes/api.php');

    foreach (glob(app_path('Modules/*/Routes/api.php')) ?: [] as $moduleRoutes) {
        require $moduleRoutes;
    }
});
