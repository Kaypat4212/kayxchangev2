<?php

namespace App\Http\Controllers;

use App\Models\GiftCardRate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GiftCardArtworkController extends Controller
{
    public function show(GiftCardRate $rate): BinaryFileResponse
    {
        $relative = str_replace('\\', '/', trim((string) $rate->image_path));
        $relative = preg_replace('#^(?:public/)?storage/#i', '', $relative);
        abort_unless(is_string($relative)
            && preg_match('#^assets/gift-cards/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)$#i', $relative), 404);

        $disk = Storage::disk('public');
        $root = realpath($disk->path('assets/gift-cards'));
        $file = realpath($disk->path($relative));
        abort_unless($root && $file && is_file($file)
            && str_starts_with($file, $root . DIRECTORY_SEPARATOR), 404);

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response()->file($file, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
