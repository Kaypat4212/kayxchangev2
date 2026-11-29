<?php

namespace App\Http\Middleware;

use App\Models\AdminSetting;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureResellerApiAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (AdminSetting::getSetting('reseller_enabled', '0') !== '1') {
            return response()->json(['message' => 'Reseller API is currently disabled.'], 503);
        }

        $user = $request->user();
        $token = $user?->currentAccessToken();
        if (!$user || !$token instanceof PersonalAccessToken || !$token->can('reseller:access')) {
            return response()->json(['message' => 'A valid reseller API token is required.'], 401);
        }

        $profile = $user->resellerProfile;
        if (!$profile || $profile->status !== 'active' || !$profile->api_enabled) {
            return response()->json(['message' => 'This reseller API account is not active.'], 403);
        }

        $request->attributes->set('resellerProfile', $profile);
        return $next($request);
    }
}
