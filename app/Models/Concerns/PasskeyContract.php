<?php

namespace App\Models\Concerns;

if (interface_exists(\Spatie\LaravelPasskeys\Models\Concerns\HasPasskeys::class)) {
    interface PasskeyContract extends \Spatie\LaravelPasskeys\Models\Concerns\HasPasskeys
    {
    }
} else {
    // Keep the application bootable when production dependencies are incomplete.
    interface PasskeyContract
    {
    }
}
