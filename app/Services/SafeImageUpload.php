<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SafeImageUpload
{
    /** Decode and re-encode uploads to remove metadata, polyglot payloads, and active content. */
    public function storeJpeg(UploadedFile $upload, string $directory, int $quality = 86): string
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
        ob_start();
        imagejpeg($normalized, null, $quality);
        $safeBytes = ob_get_clean();
        imagedestroy($image);
        imagedestroy($normalized);

        if (! is_string($safeBytes) || $safeBytes === '') {
            throw new RuntimeException('The image could not be saved safely.');
        }

        $path = trim($directory, '/') . '/' . Str::uuid() . '.jpg';
        if (! Storage::disk('local')->put($path, $safeBytes)) {
            throw new RuntimeException('The image could not be saved. Please check available storage and try again.');
        }

        return $path;
    }
}
