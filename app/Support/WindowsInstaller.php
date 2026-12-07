<?php

namespace App\Support;

class WindowsInstaller
{
    public static function path(): ?string
    {
        $path = storage_path('app/downloads/kayxchange-windows-x64.exe');
        if (is_file($path) && is_readable($path)) {
            return $path;
        }

        $localBuild = base_path('desktop-app/release/KayXchange-Setup-1.0.0-x64.exe');

        return app()->environment('local') && is_file($localBuild) && is_readable($localBuild)
            ? $localBuild
            : null;
    }

    public static function link(): string
    {
        return self::path() ? route('app.windows.download') : route('install.app.public', ['platform' => 'windows']);
    }
}
