<?php

namespace App\Models\Concerns;

if (trait_exists(\Spatie\LaravelPasskeys\Models\Concerns\InteractsWithPasskeys::class)) {
    trait PasskeyMethods
    {
        use \Spatie\LaravelPasskeys\Models\Concerns\InteractsWithPasskeys;
    }
} else {
    // The passkey routes are disabled when the package is unavailable. This
    // fallback prevents a missing optional package from causing a site-wide 500.
    trait PasskeyMethods
    {
    }
}
