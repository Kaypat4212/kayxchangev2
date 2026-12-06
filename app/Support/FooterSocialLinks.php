<?php

namespace App\Support;

class FooterSocialLinks
{
    public static function url(string $network, mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        $value = trim($value);
        if (str_starts_with(strtolower($value), 'https://') && filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }

        $base = match ($network) {
            'telegram' => 'https://t.me/',
            'whatsapp' => 'https://wa.me/',
            'instagram' => 'https://www.instagram.com/',
            'facebook' => 'https://www.facebook.com/',
            'x' => 'https://x.com/',
            'tiktok' => 'https://www.tiktok.com/@',
            'snapchat' => 'https://www.snapchat.com/add/',
            default => '',
        };

        $handle = $network === 'whatsapp' ? preg_replace('/[+ ().-]/', '', $value) : preg_replace('/^@/', '', $value);
        $pattern = $network === 'whatsapp' ? '/^[1-9][0-9]{6,14}$/D' : '/^[a-z0-9_][a-z0-9_.-]{0,99}$/iD';

        return $base !== '' && preg_match($pattern, $handle) ? $base . $handle : '';
    }
}
