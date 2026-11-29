<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ResellerOrder;
use App\Models\ResellerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminResellerController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $profiles = ResellerProfile::with('user')->withCount('orders')->when($status, fn ($query) => $query->where('status', $status))->latest()->paginate(20)->withQueryString();
        $orders = ResellerOrder::with('resellerProfile.user')->latest()->paginate(25, ['*'], 'orders_page')->withQueryString();
        return view('admin.resellers.index', compact('profiles', 'orders', 'status'));
    }

    public function updateProfile(Request $request, ResellerProfile $resellerProfile)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,active,suspended,rejected'],
            'markup_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'monthly_request_limit' => ['required', 'integer', 'min:1', 'max:1000000'],
            'api_enabled' => ['nullable', 'boolean'],
        ]);
        $isActive = $data['status'] === 'active';
        $resellerProfile->fill([
            ...$data,
            'api_enabled' => $isActive && $request->boolean('api_enabled'),
            'approved_by' => $isActive ? $request->user()->id : $resellerProfile->approved_by,
            'approved_at' => $isActive ? ($resellerProfile->approved_at ?? now()) : $resellerProfile->approved_at,
        ])->save();

        if (!$resellerProfile->api_enabled) {
            $resellerProfile->user->tokens()->where('name', 'reseller-api')->delete();
        }

        return back()->with('success', 'Reseller account controls saved.');
    }

    public function updateOrder(Request $request, ResellerOrder $resellerOrder)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending_review,quoted,processing,completed,rejected'],
            'quoted_ngn' => ['nullable', 'numeric', 'min:0', 'max:1000000000000'],
            'admin_note' => ['nullable', 'string', 'max:3000'],
        ]);
        DB::transaction(function () use ($request, $resellerOrder, $data) {
            $resellerOrder->fill([
                ...$data,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();
        });

        return back()->with('success', 'Reseller order request updated. Remember, this status update does not itself settle funds or execute a trade.');
    }
}
