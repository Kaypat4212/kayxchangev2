<?php

namespace App\Support;

class WindowsInstaller
{
    public const RELEASE_URL = 'https://github.com/Kaypat4212/kayxchangev2/releases/download/windows-v1.0.0/KayXchange-Setup-1.0.0-x64.exe';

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
        return route('app.windows.download');
    }
}
