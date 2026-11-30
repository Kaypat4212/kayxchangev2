<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteContent extends Model
{
    protected $fillable = ['key', 'group', 'label', 'value'];
    private static ?array $cache = null;

    /** Return all site content as a flat key => value array (cached per request) */
    public static function allKeyed(): array
    {
        if (static::$cache === null) {
            static::$cache = static::pluck('value', 'key')->toArray();
        }
        return static::$cache;
    }

    /** Get a single value with an optional default */
    public static function get(string $key, string $default = ''): string
    {
        return static::allKeyed()[$key] ?? $default;
    }

    public static function clearCache(): void
    {
        static::$cache = null;
    }
}
