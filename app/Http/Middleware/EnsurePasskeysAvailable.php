<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasskeysAvailable
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            config('passkeys.enabled')
                && interface_exists(\Spatie\LaravelPasskeys\Models\Concerns\HasPasskeys::class)
                && trait_exists(\Spatie\LaravelPasskeys\Models\Concerns\InteractsWithPasskeys::class),
            404
        );

        return $next($request);
    }
}
