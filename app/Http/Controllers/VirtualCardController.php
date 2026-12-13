<?php

namespace App\Http\Controllers;

use App\Models\AdminSetting;
use App\Models\Notification;
use App\Models\VirtualCard;
use App\Models\VirtualCardActivity;
use App\Models\VirtualCardOrder;
use App\Services\BalanceSettlementService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VirtualCardController extends Controller
{
    private function enabled(): bool
    {
        return filter_var(AdminSetting::getSetting('virtual_cards_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
    }

    public function index()
    {
        abort_unless($this->enabled(), 404);
        $user = request()->user();
        $cards = VirtualCard::where('user_id', $user->id)->latest()->get();
        $cards->each(function ($card) { $card->setAttribute('last_four', substr((string) ($card->card_details['pan'] ?? ''), -4)); });
        $orders = VirtualCardOrder::where('user_id', $user->id)->with('card')->latest()->paginate(10);
        $activities = VirtualCardActivity::where('user_id', $user->id)->latest()->limit(20)->get();
        $fee = (float) AdminSetting::getSetting('virtual_card_issue_fee_ngn', '0');
        $rate = (float) AdminSetting::getSetting('virtual_card_usd_ngn_rate', '1600');
        $fundFee = (float) AdminSetting::getSetting('virtual_card_funding_fee_fixed_ngn', '0');
        $fundPercent = (float) AdminSetting::getSetting('virtual_card_funding_fee_percent', '0');
        $min = (float) AdminSetting::getSetting('virtual_card_funding_min_usd', '3');
        $max = (float) AdminSetting::getSetting('virtual_card_funding_max_usd', '2500');
        $customNamesAllowed = \App\Services\VirtualCardNamePolicy::enabled();
        return view('virtual-cards.index', compact('customNamesAllowed', 'cards', 'orders', 'activities', 'fee', 'rate', 'fundFee', 'fundPercent', 'min', 'max'));
    }

    public function create(Request $request)
    {
        abort_unless($this->enabled(), 404);
        $data = $request->validate([
            'card_name' => ['required', 'string', 'min:2', 'max:80'],
            'pin' => ['required', 'digits:4'],
            'billing_address.line1' => ['required', 'string', 'min:3', 'max:160'],
            'billing_address.line2' => ['nullable', 'string', 'max:160'],
            'billing_address.city' => ['required', 'string', 'min:2', 'max:80'],
            'billing_address.state' => ['required', 'string', 'min:2', 'max:80'],
            'billing_address.postal_code' => ['required', 'string', 'min:2', 'max:20'],
            'billing_address.country' => ['required', 'string', 'size:2', 'alpha'],
        ]);
        $requestedName = \App\Services\VirtualCardNamePolicy::validateRequestedName($request->input('cardholder_name'));
        $address = array_map('trim', $data['billing_address']);
        $address['country'] = strtoupper($address['country']);
        $order = $this->makeOrder($request, 'issue', 0, trim($data['card_name']), $data['pin'], null, $requestedName, $address);
        return back()->with('success', 'Card request ' . $order->reference . ' submitted. The issue fee was charged; an admin will prepare your card.');
    }

    public function fund(Request $request)
    {
        abort_unless($this->enabled(), 404);
        $data = $request->validate([
            'virtual_card_id' => ['required', 'integer', 'exists:virtual_cards,id'],
            'amount_usd' => ['required', 'numeric', 'min:0.01', 'max:100000'], 'pin' => ['required', 'digits:4'],
        ]);
        $card = VirtualCard::where('id', $data['virtual_card_id'])->where('user_id', $request->user()->id)->where('status', 'active')->firstOrFail();
        $usd = round((float) $data['amount_usd'], 2);
        $min = (float) AdminSetting::getSetting('virtual_card_funding_min_usd', '3');
        $max = (float) AdminSetting::getSetting('virtual_card_funding_max_usd', '2500');
        if ($usd < $min || $usd > $max) throw ValidationException::withMessages(['amount_usd' => 'Funding amount must be between $' . number_format($min, 2) . ' and $' . number_format($max, 2) . '.']);
        $order = $this->makeOrder($request, 'fund', $usd, null, $data['pin'], $card);
        return back()->with('success', 'Funding request ' . $order->reference . ' submitted. ₦' . number_format((float) $order->total_ngn, 2) . ' was charged while the admin processes it.');
    }

    private function makeOrder(Request $request, string $type, float $usd, ?string $cardName, string $pin, ?VirtualCard $card = null, ?string $requestedName = null, ?array $billingAddress = null): VirtualCardOrder
    {
        $ref = 'VC-' . now()->format('ymd') . '-' . Str::upper(Str::random(8));
        $result = DB::transaction(function () use ($request, $type, $usd, $cardName, $pin, $card, $ref, $requestedName, $billingAddress) {
            $user = $request->user()->newQuery()->lockForUpdate()->findOrFail($request->user()->id);
            if ($user->pin_locked_until && Carbon::now()->lt($user->pin_locked_until)) {
                $minutes = max(1, (int) ceil(Carbon::now()->diffInSeconds($user->pin_locked_until) / 60));
                return ['error' => "Transaction PIN locked. Try again in {$minutes} minute(s)."];
            }
            if (!$user->transaction_pin || !Hash::check($pin, $user->transaction_pin)) {
                $user->pin_attempts = (int) $user->pin_attempts + 1;
                if ($user->pin_attempts >= 5) $user->pin_locked_until = Carbon::now()->addMinutes(15);
                $user->save();
                return ['error' => 'Incorrect transaction PIN.'];
            }
            $user->pin_attempts = 0;
            $user->pin_locked_until = null;
            $user->save();
            $pending = VirtualCardOrder::where('user_id', $user->id)->where('type', $type)->where('status', 'pending')
                ->when($card, fn($query) => $query->where('virtual_card_id', $card->id))->exists();
            if ($pending) return ['error' => 'You already have a pending ' . ($type === 'issue' ? 'card issue' : 'funding') . ' request. Wait for it to be processed first.'];
            $rate = max(0, (float) AdminSetting::getSetting('virtual_card_usd_ngn_rate', '1600'));
            $issueFee = $type === 'issue' ? max(0, (float) AdminSetting::getSetting('virtual_card_issue_fee_ngn', '0')) : 0;
            $base = round($usd * $rate, 2);
            $fundingFee = $type === 'fund' ? round(max(0, (float) AdminSetting::getSetting('virtual_card_funding_fee_fixed_ngn', '0')) + ($base * max(0, (float) AdminSetting::getSetting('virtual_card_funding_fee_percent', '0')) / 100), 2) : 0;
            $total = round($issueFee + $base + $fundingFee, 2);
            if ($type === 'fund' && $rate <= 0) throw ValidationException::withMessages(['order' => 'Admin has not configured a valid card exchange rate.']);
            if ((float) $user->balance < $total) throw ValidationException::withMessages(['order' => 'Insufficient Naira wallet balance. Required: ₦' . number_format($total, 2) . '.']);
            $order = VirtualCardOrder::create([
                'user_id' => $user->id, 'virtual_card_id' => $card?->id, 'reference' => $ref, 'type' => $type,
                'status' => 'pending', 'requested_card_name' => $cardName, 'requested_cardholder_name' => $requestedName,
                'requested_billing_address' => $billingAddress, 'requested_usd' => $usd,
                'fx_rate_ngn' => $rate, 'service_fee_ngn' => $issueFee, 'funding_fee_ngn' => $fundingFee,
                'total_ngn' => $total,
            ]);
            app(BalanceSettlementService::class)->adjustNgnBalance((int) $user->id, -$total, 'virtual_card.' . $type, $ref);
            VirtualCardActivity::create(['user_id' => $user->id, 'virtual_card_id' => $card?->id, 'order_id' => $order->id, 'type' => $type . '.requested', 'amount_usd' => $usd, 'amount_ngn' => $total, 'reference' => $ref, 'description' => $type === 'issue' ? 'Virtual card issue request and fee' : 'Virtual card funding request and fees']);
            foreach (\App\Models\User::where('is_admin', true)->pluck('id') as $adminId) {
                Notification::create(['admin_id' => $adminId, 'type' => 'warning', 'title' => 'Virtual card request needs review', 'message' => $ref . ' · ' . ucfirst($type) . ' · ₦' . number_format($total, 2), 'data' => ['type' => 'virtual_card_order', 'order_id' => $order->id], 'is_read' => false]);
            }
            return ['order' => $order];
        });
        if (isset($result['error'])) throw ValidationException::withMessages(['pin' => $result['error']]);
        return $result['order'];
    }

    public function reveal(Request $request, VirtualCard $card): JsonResponse
    {
        abort_unless($this->enabled() && (int) $card->user_id === (int) $request->user()->id, 404);
        $request->validate(['pin' => ['required', 'digits:4']]);
        $user = $request->user();
        if ($user->pin_locked_until && now()->lt($user->pin_locked_until)) return response()->json(['message' => 'Transaction PIN is locked. Try again later.'], 423)->header('Cache-Control', 'no-store, private');
        if (!$user->transaction_pin || !Hash::check($request->input('pin'), $user->transaction_pin)) {
            $attempts = (int) $user->pin_attempts + 1;
            $user->forceFill(['pin_attempts' => $attempts, 'pin_locked_until' => $attempts >= 5 ? now()->addMinutes(15) : $user->pin_locked_until])->save();
            return response()->json(['message' => 'Incorrect transaction PIN.'], 422)->header('Cache-Control', 'no-store, private');
        }
        $user->forceFill(['pin_attempts' => 0, 'pin_locked_until' => null])->save();
        $details = $card->card_details ?: [];
        VirtualCardActivity::create(['user_id' => $user->id, 'virtual_card_id' => $card->id, 'type' => 'details.revealed', 'description' => 'Card number and expiry revealed by owner after PIN verification.']);
        return response()->json(['details' => $details])->header('Cache-Control', 'no-store, private, max-age=0')->header('Pragma', 'no-cache');
    }
}
