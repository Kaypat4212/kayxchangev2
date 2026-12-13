<?php

namespace App\Services;

use App\Models\AdminSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SafeImageUpload
{
    /** Decode and re-encode uploads to remove metadata, polyglot payloads, and active content. */
    public function storeJpeg(UploadedFile $upload, string $directory, int $quality = 86, string $disk = 'local'): string
    {
        if (! extension_loaded('gd') || ! function_exists('imagecreatefromstring')) {
            throw new RuntimeException('Secure image processing is unavailable. Please try again later.');
        }

        $contents = file_get_contents($upload->getRealPath());
        $dimensions = @getimagesize($upload->getRealPath());
        if (! is_array($dimensions) || ($dimensions[0] ?? 0) < 64 || ($dimensions[1] ?? 0) < 64 || ($dimensions[0] ?? 99999) > 3000 || ($dimensions[1] ?? 99999) > 3000) {
            throw new RuntimeException('Image dimensions must be between 64 and 3000 pixels.');
        }
        $image = $contents === false ? false : @imagecreatefromstring($contents);
        if (! $image) {
            throw new RuntimeException('This image could not be safely processed. Please choose another image.');
        }

        $width = imagesx($image);
        $height = imagesy($image);
        if ($width < 64 || $height < 64 || $width > 3000 || $height > 3000) {
            imagedestroy($image);
            throw new RuntimeException('Image dimensions must be between 64 and 3000 pixels.');
        }

        $normalized = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($normalized, 255, 255, 255);
        imagefill($normalized, 0, 0, $white);
        imagecopy($normalized, $image, 0, 0, 0, 0, $width, $height);
        $this->applyBrandWatermark($normalized, $width, $height);
        ob_start();
        imagejpeg($normalized, null, $quality);
        $safeBytes = ob_get_clean();
        imagedestroy($image);
        imagedestroy($normalized);

        if (! is_string($safeBytes) || $safeBytes === '') {
            throw new RuntimeException('The image could not be saved safely.');
        }

        $path = trim($directory, '/') . '/' . Str::uuid() . '.jpg';
        if (! Storage::disk($disk)->put($path, $safeBytes)) {
            throw new RuntimeException('The image could not be saved. Please check available storage and try again.');
        }

        return $path;
    }

    /** Add a subtle row of KayXchange marks along the lower edge of public content images. */
    private function applyBrandWatermark($image, int $width, int $height): void
    {
        $logoPath = public_path('Assests/favicon.png');
        try {
            $configuredLogo = (string) AdminSetting::getSetting('site_favicon_path', '');
            if ($configuredLogo !== '' && ! str_contains($configuredLogo, '..') && ! preg_match('/^https?:\/\//i', $configuredLogo)) {
                $candidate = public_path(ltrim($configuredLogo, '/'));
                if (is_file($candidate)) $logoPath = $candidate;
            }
        } catch (\Throwable $exception) {
            // Keep uploads available during a settings/database outage by using the bundled brand icon.
        }
        if (! is_file($logoPath) || ! function_exists('imagecreatefromstring')) {
            return;
        }

        $logoBytes = @file_get_contents($logoPath);
        $logo = is_string($logoBytes) ? @imagecreatefromstring($logoBytes) : false;
        if (! $logo) {
            return;
        }

        $logoWidth = imagesx($logo);
        $logoHeight = imagesy($logo);
        if ($logoWidth < 1 || $logoHeight < 1) {
            imagedestroy($logo);
            return;
        }

        $markSize = max(18, min(68, (int) round($width * 0.065), (int) round($height * 0.15)));
        $stamp = imagecreatetruecolor($markSize, $markSize);
        imagealphablending($stamp, false);
        imagesavealpha($stamp, true);
        $transparent = imagecolorallocatealpha($stamp, 0, 0, 0, 127);
        imagefill($stamp, 0, 0, $transparent);
        imagealphablending($stamp, true);
        imagecopyresampled($stamp, $logo, 0, 0, 0, 0, $markSize, $markSize, $logoWidth, $logoHeight);

        $count = $width < 420 ? 3 : 5;
        $usableWidth = max(0, $width - $markSize);
        $step = $count > 1 ? $usableWidth / ($count - 1) : 0;
        $y = max(0, $height - $markSize - (int) round($height * 0.025));
        for ($i = 0; $i < $count; $i++) {
            imagecopymerge($image, $stamp, (int) round($i * $step), $y, 0, 0, $markSize, $markSize, 43);
        }

        imagedestroy($stamp);
        imagedestroy($logo);
    }
}
