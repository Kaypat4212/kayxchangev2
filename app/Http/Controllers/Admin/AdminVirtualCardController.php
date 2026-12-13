<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\AdminSetting;
use App\Models\Notification;
use App\Models\VirtualCard;
use App\Models\VirtualCardActivity;
use App\Models\VirtualCardOrder;
use App\Services\BalanceSettlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminVirtualCardController extends Controller
{
    public function index(Request $request)
    {
        $orders = VirtualCardOrder::with(['user', 'card', 'reviewer'])
            ->when(in_array($request->query('status'), ['pending', 'completed', 'rejected'], true), fn($q) => $q->where('status', $request->query('status')))
            ->when(in_array($request->query('type'), ['issue', 'fund'], true), fn($q) => $q->where('type', $request->query('type')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->query('search')) . '%';
                $q->where(fn($s) => $s->where('reference', 'like', $term)->orWhereHas('user', fn($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term)));
            })->latest()->paginate(20)->withQueryString();
        $cards = VirtualCard::with('user')->latest()->paginate(20, ['*'], 'cards_page');
        $activities = VirtualCardActivity::with(['user'])->latest()->limit(40)->get();
        $settings = [
            'enabled' => AdminSetting::getSetting('virtual_cards_enabled', '0'),
            'custom_names' => AdminSetting::getSetting('virtual_card_custom_names_enabled', '0'),
            'issue_fee' => AdminSetting::getSetting('virtual_card_issue_fee_ngn', '0'),
            'rate' => AdminSetting::getSetting('virtual_card_usd_ngn_rate', '1600'),
            'funding_fee' => AdminSetting::getSetting('virtual_card_funding_fee_fixed_ngn', '0'),
            'funding_percent' => AdminSetting::getSetting('virtual_card_funding_fee_percent', '0'),
            'min' => AdminSetting::getSetting('virtual_card_funding_min_usd', '3'),
            'max' => AdminSetting::getSetting('virtual_card_funding_max_usd', '2500'),
        ];
        return view('admin.virtual-cards.index', compact('orders', 'cards', 'activities', 'settings'));
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'custom_names' => ['required', 'in:0,1'], 'enabled' => ['required', 'in:0,1'], 'issue_fee' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'rate' => ['required', 'numeric', 'gt:0', 'max:1000000'], 'funding_fee' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'funding_percent' => ['required', 'numeric', 'min:0', 'max:50'], 'min' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'max' => ['required', 'numeric', 'gt:0', 'max:100000'],
        ]);
        if ((float) $data['max'] < (float) $data['min']) throw ValidationException::withMessages(['max' => 'Maximum funding must be greater than or equal to minimum funding.']);
        $before = [];
        foreach (['custom_names' => 'virtual_card_custom_names_enabled', 'enabled' => 'virtual_cards_enabled', 'issue_fee' => 'virtual_card_issue_fee_ngn', 'rate' => 'virtual_card_usd_ngn_rate', 'funding_fee' => 'virtual_card_funding_fee_fixed_ngn', 'funding_percent' => 'virtual_card_funding_fee_percent', 'min' => 'virtual_card_funding_min_usd', 'max' => 'virtual_card_funding_max_usd'] as $input => $key) {
            $before[$key] = AdminSetting::getSetting($key);
            AdminSetting::set($key, $data[$input]);
        }
        AdminAuditLog::create(['admin_id' => $request->user()->id, 'action' => 'virtual_card.settings_updated', 'subject_type' => AdminSetting::class, 'subject_id' => null, 'before' => $before, 'after' => $data, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 1000)]);
        return back()->with('success', 'Virtual card settings saved.');
    }

    public function complete(Request $request, VirtualCardOrder $order)
    {
        $rules = ['admin_note' => ['nullable', 'string', 'max:1000']];
        if ($order->type === 'issue') {
            $rules += ['card_name' => ['required', 'string', 'min:2', 'max:80'], 'cardholder_name' => ['required', 'string', 'min:2', 'max:120'], 'brand' => ['required', 'in:Visa,Mastercard'], 'pan' => ['required', 'regex:/^[0-9 ]{12,23}$/'], 'expiry' => ['required', 'regex:/^(0[1-9]|1[0-2])\/[0-9]{2,4}$/']];
        } else {
            $rules['credited_usd'] = ['required', 'numeric', 'min:0.01', 'max:100000'];
        }
        $data = $request->validate($rules);
        DB::transaction(function () use ($request, $order, $data) {
            $locked = VirtualCardOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') throw ValidationException::withMessages(['order' => 'Only pending virtual card requests can be completed.']);
            $card = $locked->virtual_card_id ? VirtualCard::whereKey($locked->virtual_card_id)->lockForUpdate()->first() : null;
            if ($locked->type === 'issue') {
                $pan = preg_replace('/\D+/', '', (string) $data['pan']);
                if (strlen($pan) < 12 || strlen($pan) > 19 || !$this->passesLuhn($pan)) throw ValidationException::withMessages(['pan' => 'Enter a valid card number with 12 to 19 digits.']);
                $card = VirtualCard::create([
                    'user_id' => $locked->user_id, 'reference' => 'VCC-' . now()->format('ymd') . '-' . Str::upper(Str::random(7)),
                    'card_name' => $data['card_name'], 'cardholder_name' => $data['cardholder_name'], 'brand' => $data['brand'],
                    'currency' => 'USD', 'card_details' => ['pan' => $pan, 'expiry' => $data['expiry']],
                    'balance_usd' => 0, 'status' => 'active', 'provider' => 'manual',
                ]);
                VirtualCardActivity::create(['user_id' => $locked->user_id, 'virtual_card_id' => $card->id, 'order_id' => $locked->id, 'admin_id' => $request->user()->id, 'type' => 'card.issued', 'reference' => $locked->reference, 'description' => 'Virtual card manually issued by admin.']);
                $locked->virtual_card_id = $card->id;
            } else {
                if (!$card || $card->status !== 'active') throw ValidationException::withMessages(['card' => 'The linked active card could not be found.']);
                $credited = round((float) $data['credited_usd'], 2);
                if ($credited > (float) $locked->requested_usd) throw ValidationException::withMessages(['credited_usd' => 'Credited USD cannot be higher than the requested amount.']);
                $before = (float) $card->balance_usd;
                $card->balance_usd = round($before + $credited, 2);
                $card->save();
                $locked->credited_usd = $credited;
                VirtualCardActivity::create(['user_id' => $locked->user_id, 'virtual_card_id' => $card->id, 'order_id' => $locked->id, 'admin_id' => $request->user()->id, 'type' => 'card.funded', 'amount_usd' => $credited, 'amount_ngn' => $locked->total_ngn, 'balance_before_usd' => $before, 'balance_after_usd' => $card->balance_usd, 'reference' => $locked->reference, 'description' => 'Card funding confirmed by admin.']);
                $unfunded = max(0, round((float) $locked->requested_usd - $credited, 2));
                if ($unfunded > 0) {
                    $refundNgn = round($unfunded * (float) $locked->fx_rate_ngn, 2);
                    app(BalanceSettlementService::class)->adjustNgnBalance((int) $locked->user_id, $refundNgn, 'virtual_card.partial_funding_refund', $locked->reference);
                    VirtualCardActivity::create(['user_id' => $locked->user_id, 'virtual_card_id' => $card->id, 'order_id' => $locked->id, 'admin_id' => $request->user()->id, 'type' => 'funding.partial_refund', 'amount_usd' => $unfunded, 'amount_ngn' => $refundNgn, 'reference' => $locked->reference, 'description' => 'Unfunded principal returned to Naira wallet at the locked rate; fees are not refunded.']);
                }
            }
            $locked->status = 'completed'; $locked->admin_note = $data['admin_note'] ?? null; $locked->reviewed_by = $request->user()->id; $locked->processed_at = now(); $locked->save();
            AdminAuditLog::create(['admin_id' => $request->user()->id, 'action' => 'virtual_card_order.completed', 'subject_type' => VirtualCardOrder::class, 'subject_id' => $locked->id, 'before' => ['status' => 'pending'], 'after' => ['status' => 'completed', 'reference' => $locked->reference, 'card_id' => $card->id], 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 1000)]);
            $notification = $locked->type === 'issue'
                ? 'Your virtual card is ready. Open Virtual Cards and verify with your transaction PIN to reveal its number and expiry.'
                : '$' . number_format((float) $locked->credited_usd, 2) . ' has been added to your virtual card.' . ((float) $locked->credited_usd < (float) $locked->requested_usd ? ' The unfunded principal was returned to your Naira wallet; service fees are not refundable.' : '');
            Notification::createForUser($locked->user_id, 'success', $locked->type === 'issue' ? 'Virtual card ready' : 'Virtual card funded', $notification, ['type' => 'virtual_card', 'card_id' => $card->id]);
        });
        return back()->with('success', 'Request completed and the card activity was recorded.');
    }

    public function reject(Request $request, VirtualCardOrder $order)
    {
        $data = $request->validate(['admin_note' => ['required', 'string', 'min:5', 'max:1000']]);
        DB::transaction(function () use ($request, $order, $data) {
            $locked = VirtualCardOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') throw ValidationException::withMessages(['order' => 'Only pending requests can be rejected.']);
            app(BalanceSettlementService::class)->adjustNgnBalance((int) $locked->user_id, (float) $locked->total_ngn, 'virtual_card.refund', $locked->reference);
            $locked->status = 'rejected'; $locked->admin_note = $data['admin_note']; $locked->reviewed_by = $request->user()->id; $locked->processed_at = now(); $locked->save();
            VirtualCardActivity::create(['user_id' => $locked->user_id, 'virtual_card_id' => $locked->virtual_card_id, 'order_id' => $locked->id, 'admin_id' => $request->user()->id, 'type' => 'request.refunded', 'amount_ngn' => $locked->total_ngn, 'reference' => $locked->reference, 'description' => 'Request rejected; full Naira charge refunded. Reason: ' . $data['admin_note']]);
            AdminAuditLog::create(['admin_id' => $request->user()->id, 'action' => 'virtual_card_order.refunded', 'subject_type' => VirtualCardOrder::class, 'subject_id' => $locked->id, 'before' => ['status' => 'pending'], 'after' => ['status' => 'rejected', 'refund_ngn' => $locked->total_ngn, 'reason' => $data['admin_note']], 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 1000)]);
            Notification::createForUser($locked->user_id, 'warning', 'Virtual card request refunded', $locked->reference . ' was declined. ₦' . number_format((float) $locked->total_ngn, 2) . ' was returned to your Naira wallet. ' . $data['admin_note'], ['type' => 'virtual_card_refund', 'order_id' => $locked->id]);
        });
        return back()->with('success', 'Request rejected and the full fee/payment was refunded.');
    }

    public function adjustBalance(Request $request, VirtualCard $card)
    {
        $data = $request->validate(['adjustment_usd' => ['required', 'numeric', 'not_in:0', 'between:-1000000,1000000'], 'reason' => ['required', 'string', 'min:8', 'max:500']]);
        DB::transaction(function () use ($request, $card, $data) {
            $locked = VirtualCard::whereKey($card->id)->lockForUpdate()->firstOrFail();
            $before = (float) $locked->balance_usd; $after = round($before + (float) $data['adjustment_usd'], 2);
            if ($after < 0) throw ValidationException::withMessages(['adjustment_usd' => 'Adjustment cannot make the card balance negative.']);
            $locked->balance_usd = $after; $locked->save();
            VirtualCardActivity::create(['user_id' => $locked->user_id, 'virtual_card_id' => $locked->id, 'admin_id' => $request->user()->id, 'type' => 'balance.adjusted', 'amount_usd' => abs((float) $data['adjustment_usd']), 'balance_before_usd' => $before, 'balance_after_usd' => $after, 'description' => 'Admin balance correction (' . ($data['adjustment_usd'] > 0 ? '+' : '') . number_format((float) $data['adjustment_usd'], 2) . ' USD): ' . $data['reason']]);
            AdminAuditLog::create(['admin_id' => $request->user()->id, 'action' => 'virtual_card.balance_adjusted', 'subject_type' => VirtualCard::class, 'subject_id' => $locked->id, 'before' => ['balance_usd' => $before], 'after' => ['balance_usd' => $after, 'reason' => $data['reason']], 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 1000)]);
            \App\Models\Notification::createForUser($locked->user_id, 'info', 'Virtual card balance updated', 'An admin adjusted your card balance. Review the card activity page for the adjustment details.', ['type' => 'virtual_card_balance', 'card_id' => $locked->id]);
        });
        return back()->with('success', 'Card balance updated. The correction was added to activity history.');
    }

    private function passesLuhn(string $number): bool
    {
        $sum = 0; $double = false;
        for ($i = strlen($number) - 1; $i >= 0; $i--) {
            $digit = (int) $number[$i];
            if ($double) { $digit *= 2; if ($digit > 9) $digit -= 9; }
            $sum += $digit; $double = !$double;
        }
        return $sum > 0 && $sum % 10 === 0;
    }
}
