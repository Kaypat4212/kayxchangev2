<?php

namespace App\Http\Controllers;

use App\Models\AdminSetting;
use App\Models\ResellerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ResellerPortalController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(AdminSetting::getSetting('reseller_enabled', '0') === '1', 404);
        $profile = $request->user()->resellerProfile;
        $orders = $profile?->orders()->latest()->paginate(15);
        $tokens = $request->user()->tokens()->where('name', 'reseller-api')->latest()->get();

        return view('reseller.index', compact('profile', 'orders', 'tokens'));
    }

    public function apply(Request $request)
    {
        abort_unless(AdminSetting::getSetting('reseller_enabled', '0') === '1', 404);
        $data = $request->validate([
            'business_name' => ['required', 'string', 'min:2', 'max:120'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:500', 'regex:/^https:\/\//i'],
        ]);
        $profile = ResellerProfile::firstOrNew(['user_id' => $request->user()->id]);
        if ($profile->exists && $profile->status === 'active') {
            return back()->with('error', 'Your reseller account is already active. Contact support to update its business details.');
        }
        $profile->fill($data);
        $profile->status = 'pending';
        $profile->api_enabled = false;
        $profile->save();

        return back()->with('success', 'Reseller application submitted. Admin review is required before API or panel order access is enabled.');
    }

    public function issueToken(Request $request)
    {
        $profile = $request->user()->resellerProfile;
        abort_unless(AdminSetting::getSetting('reseller_enabled', '0') === '1' && $profile?->status === 'active' && $profile->api_enabled, 403);
        $plainTextToken = $request->user()->createToken('reseller-api', ['reseller:access'])->plainTextToken;
        return back()->with('new_reseller_token', $plainTextToken)->with('success', 'API token created. Copy it now; it will not be shown again.');
    }

    public function revokeToken(Request $request, int $token)
    {
        $request->user()->tokens()->where('id', $token)->where('name', 'reseller-api')->delete();
        return back()->with('success', 'Reseller API token revoked.');
    }
}
