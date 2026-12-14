<?php

namespace App\Providers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Register service providers shipped by feature modules.
     *
     * Modules may place providers in app/Modules/<Module>/Providers. Module
     * routes are discovered automatically by routes/api.php.
     */
    public function register(): void
    {
        foreach (File::glob(app_path('Modules/*/Providers/*ServiceProvider.php')) as $provider) {
            $class = $this->classFromPath($provider);

            if ($class && class_exists($class)) {
                $this->app->register($class);
            }
        }
    }

    private function classFromPath(string $path): ?string
    {
        if (! preg_match('~app[\\\\/]Modules[\\\\/]([^\\\\/]+)[\\\\/]Providers[\\\\/]([^\\\\/]+)\.php$~', $path, $matches)) {
            return null;
        }

        return "App\\Modules\\{$matches[1]}\\Providers\\{$matches[2]}";
    }
}
