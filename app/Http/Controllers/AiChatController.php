<?php

namespace App\Http\Controllers;

use App\Models\AdminSetting;
use App\Models\AiChatMessage;
use App\Models\AiSupportTicket;
use App\Models\CryptoRate;
use App\Models\EmailSetting;
use App\Models\GiftCardRate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AiChatController extends Controller
{
    private const PROVIDERS = [
        'openai' => [
            'url'           => 'https://api.openai.com/v1/chat/completions',
            'key_setting'   => 'openai_api_key',
            'model_setting' => 'openai_model',
            'default_model' => 'gpt-4o-mini',
        ],
        'groq' => [
            'url'           => 'https://api.groq.com/openai/v1/chat/completions',
            'key_setting'   => 'groq_api_key',
            'model_setting' => 'groq_model',
            'default_model' => 'openai/gpt-oss-120b',
        ],
    ];

    private const SUPPORTED_COINS = ['BTC', 'ETH', 'USDT', 'USDC', 'SOL', 'BNB'];

    private const ESCALATION_PHRASES = [
        'talk to human', 'speak to human', 'real person', 'talk to admin',
        'contact support', 'human agent', 'live agent', 'talk to someone',
        'escalate', 'not helpful', "can't help", 'cannot help',
    ];

    public function chat(Request $request)
    {
        if (AdminSetting::getSetting('ai_chatbot_enabled', '1') == '0') {
            return response()->json(['reply' => 'The AI assistant is currently offline. Please contact support via Telegram.']);
        }

        $request->validate(['message' => 'required|string|max:1000']);

        $user      = auth()->user();
        $sessionId = $request->session()->get('ai_chat_session') ?? Str::random(32);
        $request->session()->put('ai_chat_session', $sessionId);
        $message   = trim($request->message);

        // 1. Check for pending admin reply (graceful fallback if table not yet migrated)
        try {
            $giftCardChatActive = $request->session()->has('kaybot_giftcard')
                || ((bool) preg_match('/\b(gift[\s-]?cards?|itunes cards?)\b/i', $message)
                    && (bool) preg_match('/\b(buy|purchase|sell|selling|trade|trading|start|want|need)\b/i', $message));
            if (!$giftCardChatActive) {
                $pendingReply = $this->checkPendingAdminReply($sessionId, $user);
                if ($pendingReply) {
                    $this->saveMessage($user?->id, $sessionId, 'user', $message);
                    return response()->json(['reply' => $pendingReply, 'admin_reply' => true]);
                }
            }
        } catch (\Exception $e) {
            Log::warning('KayBot: admin reply check skipped — ' . $e->getMessage());
        }

        // Gift-card purchases and sales use a deterministic chat flow, not the
        // AI prompt. Secret card codes and PINs are redacted from stored history.
        if ($this->isGiftCardStatusQuery($message)) {
            $this->saveMessage($user?->id, $sessionId, 'user', $message);
            if (!$user) {
                $reply = 'Please sign in to check your private gift-card purchase status.';
            } else {
                $reply = app(\App\Services\GiftCardStatusService::class)->forUser($user, $message);
            }
            $this->saveMessage($user?->id, $sessionId, 'assistant', $reply);
            return response()->json(['reply' => $reply, 'giftcard_status' => true, 'url' => $user ? url('/gift-cards') : url('/login')]);
        }

        $giftCardState = $request->session()->get('kaybot_giftcard');
        $giftCardIntent = (bool) preg_match('/\b(gift[\s-]?cards?|itunes cards?)\b/i', $message)
            && (bool) preg_match('/\b(buy|purchase|sell|selling|trade|trading|start|want|need)\b/i', $message);
        if ($giftCardState || $giftCardIntent) {
            $sensitive = $giftCardState && in_array($giftCardState['step'] ?? '', ['sale_code', 'purchase_pin'], true);
            $this->saveMessage($user?->id, $sessionId, 'user', $sensitive ? '[secure gift-card input redacted]' : $message);
            try {
                $giftCardFlow = app(\App\Services\KayBotGiftCardFlow::class);
                $giftResult = $giftCardState
                    ? $giftCardFlow->handle($request, $user, $message, $giftCardState)
                    : $giftCardFlow->begin($request, $user, $message);
            } catch (\Throwable $e) {
                Log::error('KayBot gift-card flow failed', ['user_id' => $user?->id, 'error' => $e->getMessage()]);
                $giftResult = ['reply' => 'The gift-card assistant could not complete that step. Please try again or contact support.'];
            }
            $this->saveMessage($user?->id, $sessionId, 'assistant', $giftResult['reply']);
            if ($sensitive) $giftResult['sensitive_input'] = true;
            return response()->json($giftResult);
        }

        if (preg_match('/\b(tools?|calculators?|profit\s*(?:and|&)\s*loss|average\s*(?:buy|entry))\b/i', $message)) {
            $this->saveMessage($user?->id, $sessionId, 'user', $message);
            $toolsEnabled = (string) (\App\Models\AdminSetting::getSetting('tools_page_enabled') ?? '1') === '1';
            $reply = $toolsEnabled
                ? "Open your KayXchange Tools workspace for the live-rate estimator, profit/loss checker, average-entry calculator, and wallet shortcuts: [Open Tools](" . url('/tools') . ')'
                : 'The Tools workspace is temporarily unavailable. Please check back later.';
            $this->saveMessage($user?->id, $sessionId, 'assistant', $reply);
            return response()->json($toolsEnabled ? ['reply' => $reply, 'url' => url('/tools')] : ['reply' => $reply]);
        }

        if ($this->isTransactionHistoryQuery($message)) {
            $this->saveMessage($user?->id, $sessionId, 'user', $message);
            if (!$user) {
                $reply = 'Please sign in to view your private transaction history.';
                $this->saveMessage(null, $sessionId, 'assistant', $reply);
                return response()->json(['reply' => $reply]);
            }
            $history = app(\App\Services\ChatTransactionHistoryService::class)->recent($user, 8);
            $lines = ['📋 Your recent transactions and account activity'];
            if ($history->isEmpty()) {
                $lines[] = 'No transactions yet. Deposits, withdrawals, trades, swaps, bills, and gift-card activity will appear here.';
            } else {
                foreach ($history as $item) {
                    $date = $item['date']?->timezone('Africa/Lagos')->format('d M Y · H:i') ?? 'Date unavailable';
                    $lines[] = app(\App\Services\ChatTransactionHistoryService::class)->statusIcon($item['status']) . ' ' . $item['label'] . ' — ' . $item['amount']
                        . "\n   " . ucfirst(str_replace('_', ' ', $item['status'])) . ' · ' . $date
                        . ($item['reference'] ? "\n   Ref: " . $item['reference'] : '');
                }
            }
            $reply = implode("\n\n", $lines) . "\n\n[Open full transaction history](" . url('/transactions/history') . ')';
            $this->saveMessage($user->id, $sessionId, 'assistant', $reply);
            return response()->json(['reply' => $reply]);
        }

        // 2. Manual escalation request
        if ($this->isEscalationRequest($message)) {
            $this->saveMessage($user?->id, $sessionId, 'user', $message);
            try {
                $ticketReply = $user
                    ? $this->createSupportTicket($user, $sessionId, $message, $this->getRecentContext($sessionId))
                    : 'Please log in so our team can follow up. You can also reach us on Telegram: @TradewithkayxchangeBOT';
            } catch (\Exception $e) {
                Log::warning('KayBot: ticket creation failed — ' . $e->getMessage());
                $ticketReply = 'Your request has been noted. Please reach us on Telegram: @TradewithkayxchangeBOT';
            }
            $this->saveMessage($user?->id, $sessionId, 'assistant', $ticketReply);
            return response()->json(['reply' => $ticketReply, 'escalated' => true]);
        }

        // 3. Rates flow
        if ($request->session()->has('kaybot_rates') || $this->isRatesQuery($message)) {
            if (! $this->isTradeIntent($message) && ! $this->isEscalationRequest($message)) {
                $this->saveMessage($user?->id, $sessionId, 'user', $message);
                $ratesResult = $this->handleRatesFlow($request, $message);
                if ($ratesResult !== null) {
                    $this->saveMessage($user?->id, $sessionId, 'assistant', $ratesResult['reply']);
                    return response()->json($ratesResult);
                }
            } else {
                $request->session()->forget('kaybot_rates');
            }
        }

        // 4. Trade flow
        $tradeState = $request->session()->get('kaybot_trade', null);
        if ($tradeState || $this->isTradeIntent($message)) {
            $this->saveMessage($user?->id, $sessionId, 'user', $message);
            $result = $this->handleTradeFlow($request, $user, $sessionId, $message, $tradeState);
            if ($result !== null) {
                $this->saveMessage($user?->id, $sessionId, 'assistant', $result['reply']);
                return response()->json($result);
            }
        }

        // 5. Normal AI response with optional live price injection
        [$apiKey, $provConfig, $provider] = $this->resolveProvider();
        if (! $apiKey) {
            return response()->json(['reply' => 'AI assistant is not configured yet. Please contact support.']);
        }
        $systemPrompt = $this->buildSystemPrompt($message);
        $this->saveMessage($user?->id, $sessionId, 'user', $message);

        $history = AiChatMessage::where('session_id', $sessionId)
            ->latest()->limit(12)->get()->reverse()
            ->map(fn($m) => ['role' => $m->role, 'content' => $m->content])
            ->values()->all();

        $model    = AdminSetting::getSetting($provConfig['model_setting']) ?: $provConfig['default_model'];
        // Groq retired this model on 2026-08-16. The database setting can
        // outlive deployments, so keep legacy production values from reaching
        // the API even when the configured default has already been updated.
        if ($provider === 'groq' && $model === 'llama-3.3-70b-versatile') {
            $model = 'openai/gpt-oss-120b';
        }
        $messages = array_merge([['role' => 'system', 'content' => $systemPrompt]], $history);

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$apiKey}",
                'Content-Type'  => 'application/json',
            ])->timeout(25)->post($provConfig['url'], [
                'model'       => $model,
                'messages'    => $messages,
                'max_tokens'  => 500,
                'temperature' => 0.7,
            ]);

            if (! $response->successful()) {
                Log::warning('AiChat error', ['status' => $response->status(), 'body' => $response->body()]);
                return response()->json(['reply' => "Sorry, I couldn't process that right now. Please try again."]);
            }

            $reply = $response->json('choices.0.message.content') ?? 'No response from AI.';

            if ($this->aiSignalsUncertainty($reply) && $user) {
                $this->createSupportTicket($user, $sessionId, $message, $this->getRecentContext($sessionId), $reply);
                $reply .= "\n\n_(I've also flagged this for our support team to follow up with you.)_";
            }

            $this->saveMessage($user?->id, $sessionId, 'assistant', $reply);
            return response()->json(['reply' => $reply]);

        } catch (\Exception $e) {
            Log::error('AiChat exception: ' . $e->getMessage());
            return response()->json(['reply' => 'Connection error. Please try again.']);
        }
    }

    // --- Trade Flow ---

    private function handleTradeFlow(Request $request, ?User $user, string $sessionId, string $message, ?array $state): ?array
    {
        if (! $state) {
            $lower = strtolower($message);

            // Determine trade type; "exchange/convert" defaults to sell (most common on NGN exchanges)
            $isSell = (bool) preg_match('/\b(sell|trade out|swap out)(ing)?\b/', $lower);
            $isBuy  = (bool) preg_match('/\b(buy|purchase)(ing)?\b/', $lower);
            $isExch = (bool) preg_match('/\b(exchange|convert)\b/', $lower);

            if ($isSell || ($isExch && ! $isBuy)) {
                $detectedType = 'sell';
            } elseif ($isBuy) {
                $detectedType = 'buy';
            } else {
                return null;
            }

            // Try to pre-fill coin and amount from the initial message
            $initCoin = $this->extractCoin($message);
            [$initUsd, $initNaira] = $initCoin ? $this->parseAmount($message, $initCoin, $detectedType) : [null, null];

            if ($initCoin && $initUsd) {
                if ($detectedType === 'buy' || count($this->networksForCoin($initCoin)) > 1) {
                    $state = [
                        'type' => $detectedType,
                        'coin' => $initCoin,
                        'usd_amount' => $initUsd,
                        'naira_amount' => $initNaira,
                        'step' => 'network',
                    ];
                    $request->session()->put('kaybot_trade', $state);
                    return $this->networkPrompt($initCoin, $detectedType);
                }
                // Both coin and amount found — jump straight to amount_review, no extra questions
                $state = [
                    'type'         => $detectedType,
                    'coin'         => $initCoin,
                    'network'      => $this->defaultNetwork($initCoin),
                    'usd_amount'   => $initUsd,
                    'naira_amount' => $initNaira,
                    'step'         => 'amount_review',
                ];
                $request->session()->put('kaybot_trade', $state);
                $rate      = $this->getPlatformRate($initCoin, $detectedType);
                $rateNote  = $rate ? "\n_(KayXchange rate: ₦" . number_format($rate) . " per \$1 USD)_" : '';
                $summary   = "**{$detectedType} {$initCoin}**\nUSD: \${$initUsd}\nNGN: ₦" . number_format($initNaira, 2) . "{$rateNote}\n\n";
                if ($detectedType === 'buy') {
                    return ['reply' => $summary . "Proceed with this buy?", 'trade_step' => 'amount_review', 'quick_replies' => ['✅ Yes', '✏️ Change amount', '❌ Cancel']];
                }
                if ($user && $user->bank_name && $user->account_number) {
                    return ['reply' => $summary . "Proceed with this sell? I'll pay out to your saved bank (**{$user->bank_name}** — {$user->account_number}).", 'trade_step' => 'amount_review', 'quick_replies' => ['✅ Yes — use saved bank', '🏦 External bank', '✏️ Change amount', '❌ Cancel']];
                }
                return ['reply' => $summary . "Proceed with this sell? You'll enter your bank details next.", 'trade_step' => 'amount_review', 'quick_replies' => ['✅ Yes', '✏️ Change amount', '❌ Cancel']];
            }

            if ($initCoin) {
                // Coin found but no amount — skip coin question, ask for amount
                $nextStep = $detectedType === 'buy' || count($this->networksForCoin($initCoin)) > 1 ? 'network' : 'amount';
                $state    = ['type' => $detectedType, 'coin' => $initCoin, 'network' => $this->defaultNetwork($initCoin), 'step' => $nextStep];
                $request->session()->put('kaybot_trade', $state);
                if ($nextStep === 'network') {
                    return $this->networkPrompt($initCoin, $detectedType);
                }
                $rate     = $this->getPlatformRate($initCoin, $detectedType);
                $rateText = $rate ? "\nKayXchange rate: **₦" . number_format($rate) . " per \$1 USD**" : '';
                return ['reply' => "Great! You want to {$detectedType} **{$initCoin}**.{$rateText}\n\nHow much? e.g. *50 USD*, *\$100*, or *₦50,000*\n_(Type **cancel** to stop)_", 'trade_step' => 'amount'];
            }

            // No coin found — start from coin step
            $state = ['type' => $detectedType, 'step' => 'coin'];
        }

        $type = $state['type'];
        $step = $state['step'];

        if (preg_match('/\b(cancel|stop|abort|never mind)\b/i', $message)) {
            $request->session()->forget('kaybot_trade');
            return ['reply' => "No problem! Trade cancelled. ✋\n\nWhat would you like to do next?", 'trade_done' => true, 'quick_replies' => ['🛒 Buy crypto', '💰 Sell crypto', '📊 Check rates', '🎧 Contact support']];
        }

        if ($step === 'coin') {
            $coin = $this->extractCoin($message);
            if ($coin) {
                $nextStep = $type === 'buy' || count($this->networksForCoin($coin)) > 1 ? 'network' : 'amount';
                $state = array_merge($state, ['coin' => $coin, 'network' => $this->defaultNetwork($coin), 'step' => $nextStep]);
                $request->session()->put('kaybot_trade', $state);
                if ($nextStep === 'network') {
                    return $this->networkPrompt($coin, $type);
                }
                $rate     = $this->getPlatformRate($coin, $type);
                $rateText = $rate ? "\nCurrent rate: **N" . number_format($rate) . " per \$1 USD**" : '';
                return ['reply' => "Great! You want to {$type} **{$coin}**.{$rateText}\n\nHow much? e.g. *50 USD*, *\$100*, or *N50,000*\n_(Type **cancel** to stop)_", 'trade_step' => 'amount'];
            }
            $request->session()->put('kaybot_trade', $state);
            return ['reply' => "Which coin do you want to {$type}? 💎\n\nChoose a coin:", 'trade_step' => 'coin', 'quick_replies' => ['BTC', 'ETH', 'USDT', 'USDC', 'SOL', 'BNB']];
        }

        if ($step === 'network') {
            $networkInput = strtoupper((string) preg_replace('/[^A-Z0-9]/', '', trim($message)));
            $network = match ($networkInput) {
                'TRON' => 'TRC20', 'TRC20' => 'TRC20',
                'ETHEREUM' => 'ERC20', 'ERC20' => 'ERC20',
                'BSC', 'BINANCESMARTCHAIN', 'BEP20' => 'BEP20',
                'BITCOIN', 'BTC' => 'BTC',
                'SOLANA', 'SOL' => 'SOL',
                default => $networkInput,
            };
            $networks = $this->networksForCoin((string) ($state['coin'] ?? ''));
            if (! in_array($network, $networks, true)) {
                return $this->networkPrompt((string) ($state['coin'] ?? ''), $type);
            }
            $state = array_merge($state, ['network' => $network, 'step' => ! empty($state['usd_amount']) ? 'amount_review' : 'amount']);
            $request->session()->put('kaybot_trade', $state);
            if ($state['step'] === 'amount_review') {
                $summary = "**{$type} {$state['coin']} ({$network})**\nUSD: \${$state['usd_amount']}\nNGN: ₦" . number_format((float) $state['naira_amount'], 2) . "\n\n";
                return ['reply' => $summary . ($type === 'buy' ? 'Proceed with this buy? You will enter the receiving wallet next.' : 'Proceed with this sell? Confirm your payout details next.'), 'trade_step' => 'amount_review', 'quick_replies' => ['✅ Yes', '🏦 External bank', '✏️ Change amount', '❌ Cancel']];
            }
            return ['reply' => "Network selected: **{$network}**. Now enter the amount to {$type}, for example *50 USD* or *₦50,000*.", 'trade_step' => 'amount', 'quick_replies' => ['❌ Cancel']];
        }

        if ($step === 'amount') {
            $coin           = $state['coin'];
            [$usd, $naira]  = $this->parseAmount($message, $coin, $type);
            if (! $usd) {
                return ['reply' => "I didn't catch that. Please tell me the amount, e.g.:\n• *50 USD* or *\$50*\n• *N50,000*", 'trade_step' => 'amount', 'quick_replies' => ['❌ Cancel']];
            }
            $state = array_merge($state, [
                'usd_amount'   => $usd,
                'naira_amount' => $naira,
                'step'         => 'amount_review',
            ]);
            $request->session()->put('kaybot_trade', $state);
            $networkLabel = ! empty($state['network']) ? " ({$state['network']})" : '';
            $summary = "**{$type} {$coin}{$networkLabel}**\nUSD: \${$usd}\nNGN: N" . number_format($naira, 2) . "\n\n";
            if ($type === 'buy') {
                // For buy, just ask to confirm the amount before wallet step
                return ['reply' => $summary . "Is this amount correct?", 'trade_step' => 'amount_review', 'quick_replies' => ['✅ Yes', '✏️ Change amount', '❌ Cancel']];
            }
            // For sell, also show bank option
            if ($user && $user->bank_name && $user->account_number) {
                return ['reply' => $summary . "Is this amount correct? I'll pay out to your saved bank (**{$user->bank_name}** — {$user->account_number}).", 'trade_step' => 'amount_review', 'quick_replies' => ['✅ Yes — use saved bank', '🏦 External bank', '✏️ Change amount', '❌ Cancel']];
            }
            return ['reply' => $summary . "Is this amount correct? You'll enter your bank details next.", 'trade_step' => 'amount_review', 'quick_replies' => ['✅ Yes', '✏️ Change amount', '❌ Cancel']];
        }

        if ($step === 'amount_review') {
            $lower = strtolower(trim($message));
            if (str_contains($lower, 'change')) {
                $state = array_merge($state, ['step' => 'amount']);
                $request->session()->put('kaybot_trade', $state);
                $rate     = $this->getPlatformRate($state['coin'], $type);
                $rateText = $rate ? "\nCurrent rate: **N" . number_format($rate) . " per \$1 USD**" : '';
                return ['reply' => "No problem! Enter the new amount:{$rateText}\n\ne.g. *50 USD*, *\$100*, or *N50,000*\n_(Type **cancel** to stop)_", 'trade_step' => 'amount'];
            }
            if (! preg_match('/\byes\b|\bexternal\b/i', $lower)) {
                $qr = ($type === 'sell' && $user && $user->bank_name && $user->account_number)
                    ? ['✅ Yes — use saved bank', '🏦 External bank', '✏️ Change amount', '❌ Cancel']
                    : ['✅ Yes', '✏️ Change amount', '❌ Cancel'];
                return ['reply' => "Please choose an option below 👇", 'trade_step' => 'amount_review', 'quick_replies' => $qr];
            }
            // They said "yes" or "external"
            $useSaved = $type === 'sell' && $user && $user->bank_name && $user->account_number && ! str_contains($lower, 'external');
            if ($type === 'buy') {
                $state = array_merge($state, ['step' => 'wallet']);
                $request->session()->put('kaybot_trade', $state);
                return ['reply' => "Provide the **{$state['coin']} wallet address** where you want to receive the crypto. After the order is submitted, KayBot will show you the naira bank transfer details.\n_(Paste your full receiving wallet address below)_", 'trade_step' => 'wallet', 'quick_replies' => ['❌ Cancel']];
            }
            if ($useSaved) {
                $state = array_merge($state, [
                    'bank_name'      => $user->bank_name,
                    'account_number' => $user->account_number,
                    'account_name'   => $user->account_name ?? $user->name,
                    'step'           => 'confirm',
                ]);
                $request->session()->put('kaybot_trade', $state);
                $networkLabel = ! empty($state['network']) ? " ({$state['network']})" : '';
                $summary = "**sell {$state['coin']}{$networkLabel}**\nUSD: \${$state['usd_amount']}\nNGN: N" . number_format($state['naira_amount'], 2) . "\n\n";
                return ['reply' => $summary . "✅ I'll pay to your saved bank:\n**{$user->bank_name}** — {$user->account_number}\n\nAll good? Choose below:", 'trade_step' => 'confirm', 'quick_replies' => ['✅ Confirm', '❌ Cancel']];
            }
            // External bank — collect details
            $state = array_merge($state, ['step' => 'bank']);
            $request->session()->put('kaybot_trade', $state);
            return ['reply' => "Provide the bank details for NGN payout:\n\n*Bank Name | Account Number | Account Name*\n\nExample: *GTBank | 0123456789 | John Doe*\n_(Type **cancel** to stop)_", 'trade_step' => 'bank'];
        }

        if ($step === 'wallet') {
            if (strlen($message) < 10) {
                return ['reply' => "That wallet address looks too short. Please provide your full **{$state['coin']} wallet address**.", 'trade_step' => 'wallet'];
            }
            $state         = array_merge($state, ['wallet_address' => $message, 'step' => 'confirm']);
            $request->session()->put('kaybot_trade', $state);
            $network = strtoupper((string) ($state['network'] ?? $this->defaultNetwork((string) $state['coin'])));
            return ['reply' => "**Summary - Buy {$state['coin']} ({$network})**\nUSD: \${$state['usd_amount']}\nNGN to pay: ₦" . number_format($state['naira_amount'], 2) . "\nYour receiving wallet: `{$message}`\n\nAfter you confirm, KayBot will open the platform's naira bank transfer instructions. Do not send crypto for this buy order.\n\nReady to submit?", 'trade_step' => 'confirm', 'quick_replies' => ['✅ Confirm', '❌ Cancel']];
        }

        if ($step === 'bank') {
            $parts = array_map('trim', explode('|', $message));
            if (count($parts) < 3 || strlen($parts[1]) < 9) {
                return ['reply' => "Please use this format:\n\n*Bank Name | Account Number | Account Name*\n\nExample: *GTBank | 0123456789 | John Doe*", 'trade_step' => 'bank', 'quick_replies' => ['❌ Cancel']];
            }
            // Validate account via Paystack if secret key is available
            $paystackKey = config('services.paystack.secret_key');
            if ($paystackKey) {
                $bankCode = $this->lookupBankCode($parts[0]);
                if ($bankCode) {
                    try {
                        $resp = Http::withToken($paystackKey)
                            ->withOptions(['verify' => $this->sslVerify(), 'timeout' => 10])
                            ->get('https://api.paystack.co/bank/resolve', [
                                'account_number' => $parts[1],
                                'bank_code'      => $bankCode,
                            ]);
                        if ($resp->successful() && $resp->json('status') === true) {
                            $verified = $resp->json('data.account_name');
                            // Overwrite account_name with Paystack verified name
                            $parts[2] = $verified;
                        } elseif ($resp->status() === 422 || $resp->json('status') === false) {
                            return ['reply' => "❌ Could not verify account **{$parts[1]}** at **{$parts[0]}**. Please check the details and try again:\n\n*Bank Name | Account Number | Account Name*", 'trade_step' => 'bank'];
                        }
                    } catch (\Throwable $e) {
                        // Network issue — proceed without validation
                    }
                }
            }
            $state = array_merge($state, [
                'bank_name'      => $parts[0],
                'account_number' => $parts[1],
                'account_name'   => $parts[2],
                'step'           => 'confirm',
            ]);
            $request->session()->put('kaybot_trade', $state);
            return ['reply' => "**Summary - Sell {$state['coin']}**\nUSD: \${$state['usd_amount']}\nNGN payout: ₦" . number_format($state['naira_amount'], 2) . "\nBank: {$parts[0]} — {$parts[1]} ({$parts[2]})\n\nReady to submit?", 'trade_step' => 'confirm', 'quick_replies' => ['✅ Confirm', '❌ Cancel']];
        }

        if ($step === 'confirm') {
            if (! preg_match('/\bconfirm\b/i', $message)) {
                return ['reply' => "Please confirm or cancel your trade:", 'trade_step' => 'confirm', 'quick_replies' => ['✅ Confirm', '❌ Cancel']];
            }
            if (! $user) {
                $request->session()->forget('kaybot_trade');
                return ['reply' => "Please log in to submit a trade.", 'trade_done' => true];
            }
            $request->session()->forget('kaybot_trade');
            $result = $this->submitTrade($user, $state);
            if ($result['success']) {
                $ref = $result['ref'];
                if ($type === 'buy') {
                    try { $payUrl = route('buy.payment', $result['trade_id']); } catch (\Throwable $e) { $payUrl = url('/buy/payment/' . $result['trade_id']); }
                    $reply = "✅ Buy trade submitted!\n\nRef: `{$ref}`\nStatus: Pending\n\n**Next step — transfer the exact naira amount to KayXchange's bank account, use your trade reference as narration, then upload your receipt.**\n[👉 Open bank payment details]({$payUrl})\n\nWe'll process the crypto to your receiving wallet after verifying payment.";
                    $paymentDetails = null;
                    $paymentAction = '🏦 Open bank payment details';
                } else {
                    try { $payUrl = route('sell.payment', $result['trade_id']); } catch (\Throwable $e) { $payUrl = url('/sell/payment/' . $result['trade_id']); }
                    $walletKey = in_array($state['coin'], ['USDT', 'USDC'], true) && ! empty($state['network']) ? $state['coin'] . '_' . $state['network'] : $state['coin'];
                    $companyWallet = config("wallets.{$walletKey}", null);
                    $networkLabel = ! empty($state['network']) ? " ({$state['network']})" : '';
                    $walletInfo = $companyWallet ? "\nSend **{$state['coin']}{$networkLabel}** to:\n`{$companyWallet}`\n\n" : "\n\n";
                    $reply = "✅ Sell trade submitted!\n\nRef: `{$ref}`\nStatus: Pending\n{$walletInfo}**Next step — send the crypto on the exact network shown, then upload your transfer proof.**\n[👉 Open send instructions & upload proof]({$payUrl})";
                    $paymentDetails = $companyWallet ? ['asset' => $state['coin'], 'network' => $state['network'] ?? $state['coin'], 'address' => $companyWallet] : null;
                    $paymentAction = '📤 Open send instructions & upload proof';
                }
                return ['reply' => $reply, 'trade_done' => true, 'trade_ref' => $ref, 'payment_url' => $payUrl, 'payment_action' => $paymentAction, 'payment_details' => $paymentDetails, 'quick_replies' => ['🛒 Buy crypto', '💰 Sell crypto', '📊 Check rates', '🎧 Contact support']];
            }
            return ['reply' => "Could not submit: {$result['error']}\n\nPlease try via the website {$state['type']} page, or contact support.", 'trade_done' => true, 'quick_replies' => ['🛒 Buy crypto', '💰 Sell crypto', '🎧 Contact support']];
        }

        return null;
    }

    private function networksForCoin(string $coin): array
    {
        return match (strtoupper($coin)) {
            'BTC' => ['BTC'],
            'ETH' => ['ERC20'],
            'USDT' => ['TRC20', 'ERC20', 'BEP20'],
            'USDC' => ['ERC20', 'BEP20'],
            'SOL' => ['SOL'],
            'BNB' => ['BEP20'],
            default => [],
        };
    }

    private function defaultNetwork(string $coin): string
    {
        $networks = $this->networksForCoin($coin);
        return count($networks) === 1 ? $networks[0] : '';
    }

    private function networkPrompt(string $coin, string $type): array
    {
        $networks = $this->networksForCoin($coin);
        $purpose = $type === 'buy'
            ? 'Choose the exact network supported by the wallet where you want to receive your crypto.'
            : 'Choose the exact network you will use to send your crypto to KayXchange.';
        $warning = ' Crypto transfers on the wrong network may be permanently lost.';
        return [
            'reply' => "{$purpose}{$warning}",
            'trade_step' => 'network',
            'quick_replies' => array_merge($networks, ['❌ Cancel']),
        ];
    }

    private function submitTrade(User $user, array $state): array
    {
        try {
            $type = $state['type'];
            $ref  = strtoupper($type) . '-BOT-' . Str::upper(Str::random(8));
            if ($type === 'buy') {
                $network = strtoupper((string) ($state['network'] ?? $this->defaultNetwork((string) $state['coin'])));
                if (! in_array($network, $this->networksForCoin((string) $state['coin']), true)) {
                    return ['success' => false, 'error' => 'Select a supported receiving network before submitting your buy order.'];
                }
                $trade = \App\Models\BuyTrade::create([
                    'user_id'          => $user->id,
                    'name'             => $user->name,
                    'coin'             => $state['coin'],
                    'usd_amount'       => $state['usd_amount'],
                    'naira_amount'     => $state['naira_amount'],
                    'wallet_address'   => $state['wallet_address'],
                    'network'          => $network,
                    'payment_method'   => 'Bank Transfer',
                    'status'           => 'pending',
                    'source'           => 'web_bot',
                    'ip_address'       => request()->ip(),
                    'transaction_ref'  => $ref,
                    'transaction_type' => 'buy',
                ]);
            } else {
                $coin = strtoupper((string) ($state['coin'] ?? ''));
                $network = strtoupper((string) ($state['network'] ?? ''));
                if (! in_array($network, $this->networksForCoin($coin), true)) {
                    return ['success' => false, 'error' => 'The crypto network selection is missing or invalid. Restart the sell flow and choose a supported network.'];
                }
                $walletKey = in_array($coin, ['USDT', 'USDC'], true) ? $coin . '_' . $network : $coin;
                $walletAddress = config("wallets.{$walletKey}", '');
                if ($walletAddress === '') {
                    return ['success' => false, 'error' => "The platform's {$coin} {$network} receiving wallet is not configured. Please contact support."];
                }
                $trade = \App\Models\SellTrade::create([
                    'user_id'         => $user->id,
                    'name'            => $user->name,
                    'coin'            => $state['coin'],
                    'usd_amount'      => $state['usd_amount'],
                    'naira_amount'    => $state['naira_amount'],
                    'wallet_address'  => $walletAddress,
                    'network'         => $network,
                    'payment_method'  => 'Bank Transfer',
                    'status'          => 'pending',
                    'source'          => 'web_bot',
                    'proof'           => '',   // uploaded later on the proof page
                    'bank_name'       => $state['bank_name'] ?? null,
                    'account_number'  => $state['account_number'] ?? null,
                    'account_name'    => $state['account_name'] ?? null,
                    'transaction_ref' => $ref,
                ]);
            }

            // ── Admin trade alert (Telegram + fraud scoring) ─────────────────
            try {
                app(\App\Services\AdminTradeAlertService::class)->sendTriggeredAlert($type, [
                    'trade_id'       => $trade->id,
                    'reference'      => $ref,
                    'user_id'        => $user->id,
                    'user_name'      => $user->name,
                    'user_email'     => $user->email,
                    'coin'           => $state['coin'],
                    'usd_amount'     => number_format((float) $state['usd_amount'], 2),
                    'naira_amount'   => number_format((float) $state['naira_amount'], 2),
                    'wallet_address' => $type === 'buy' ? ($state['wallet_address'] ?? 'N/A') : ($trade->wallet_address ?: 'N/A'),
                    'network'        => $trade->network ?: ($state['network'] ?? $state['coin']),
                    'status'         => 'pending',
                    'source'         => 'KayBot (web chatbot)',
                ]);
            } catch (\Throwable $e) {
                Log::warning('KayBot trade admin alert failed: ' . $e->getMessage());
            }

            // ── User in-app notification ─────────────────────────────────────
            try {
                \App\Models\Notification::create([
                    'user_id' => $user->id,
                    'type'    => $type === 'buy' ? 'buy_trade' : 'sell_trade',
                    'title'   => $type === 'buy' ? '🛒 Buy Trade Submitted' : '💰 Sell Trade Submitted',
                    'message' => $type === 'buy'
                        ? "Your buy order for {$state['coin']} (\${$state['usd_amount']}) has been submitted via KayBot. Ref: {$ref}"
                        : "Your sell order for {$state['coin']} (\${$state['usd_amount']}) has been submitted via KayBot. Ref: {$ref}",
                    'data'    => json_encode(['reference' => $ref, 'trade_id' => $trade->id]),
                    'read'    => false,
                ]);
            } catch (\Throwable $e) {
                Log::warning('KayBot trade user notification failed: ' . $e->getMessage());
            }

            return ['success' => true, 'ref' => $ref, 'trade_id' => $trade->id];
        } catch (\Throwable $e) {
            Log::error('KayBot trade submit: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error. Please try via the website.'];
        }
    }

    // --- Support Tickets ---

    private function createSupportTicket(User $user, string $sessionId, string $question, string $context, ?string $aiReply = null): string
    {
        try {
            [$ticket, $created, $shouldNotifyAdmin] = \Illuminate\Support\Facades\DB::transaction(function () use ($user, $sessionId, $question, $context) {
                // Serialize support escalations per account so repeated chatbot
                // retries cannot create a stack of simultaneous open tickets.
                \App\Models\User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $ticket = AiSupportTicket::query()->where('user_id', $user->id)->where('status', 'open')->latest('updated_at')->lockForUpdate()->first();
                if ($ticket) {
                    $question = trim($question);
                    $currentQuestion = (string) $ticket->question;
                    $isRecentDuplicate = $ticket->updated_at && $ticket->updated_at->diffInSeconds(now()) < 90
                        && str_ends_with(mb_strtolower($currentQuestion), mb_strtolower($question));
                    if (!$isRecentDuplicate) {
                        $ticket->question = mb_substr($currentQuestion . "\n\nFollow-up from user (" . now()->format('d M Y, H:i') . "):\n" . $question, -12000);
                        $existingContext = trim((string) $ticket->context);
                        $ticket->context = mb_substr(trim($existingContext . "\n\n--- Latest conversation context ---\n" . $context), -30000);
                        $ticket->save();
                    }
                    return [$ticket, false, !$isRecentDuplicate];
                }

                return [AiSupportTicket::create([
                    'user_id' => $user->id,
                    'session_id' => $sessionId,
                    'question' => $question,
                    'context' => $context,
                    'status' => 'open',
                ]), true, true];
            });
            if ($shouldNotifyAdmin) {
                $this->notifyAdminTelegram($user, $question, $ticket->id);
                $this->notifyAdminEmail($user, $question, $ticket->id);
            }
        } catch (\Throwable $e) {
            Log::error('Support ticket creation failed: ' . $e->getMessage());
        }
        return "I've flagged your question for our support team!\n\nA human agent will reply shortly - you'll see their response here the next time you open KayBot.\n\nYou can also reach us on Telegram: @TradewithkayxchangeBOT";
    }

    private function checkPendingAdminReply(string $sessionId, ?User $user): ?string
    {
        if (! $user) return null;
        $ticket = AiSupportTicket::where('user_id', $user->id)
            ->where('session_id', $sessionId)
            ->where('status', 'answered')
            ->where('user_notified', false)
            ->latest()->first();
        if (! $ticket) return null;
        $ticket->update(['user_notified' => true]);
        return "**Reply from KayXchange Support:**\n\n{$ticket->admin_reply}\n\n_- KayXchange Team_";
    }

    private function notifyAdminTelegram(User $user, string $question, int $ticketId): void
    {
        try {
            $token  = AdminSetting::getSetting('telegram_token') ?: env('KAYXCHANGE_TELEGRAM_BOT_TOKEN');
            $chatId = AdminSetting::getSetting('telegram_owner_chat_id') ?: env('TELEGRAM_CHAT_ID') ?: env('KAYXCHANGE_TELEGRAM_CHAT_ID');
            if (! $token || ! $chatId) return;
            $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $response = Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id'    => $chatId,
                'text'       => "<b>KayBot · Agent requested</b>\n\n<b>Ticket:</b> #{$ticketId}\n<b>User:</b> {$escape((string) $user->name)} (#{$user->id})\n<b>Email:</b> {$escape((string) $user->email)}\n<b>Message:</b> {$escape(Str::limit($question, 2500))}\n\n<a href=\"" . e(url('/admin/kaybot/tickets')) . "\">Open support inbox</a>",
                'parse_mode' => 'HTML',
                'link_preview_options' => ['is_disabled' => true],
            ]);
            if (!$response->successful() || !$response->json('ok')) {
                Log::warning('KayBot Telegram agent alert was rejected', ['ticket_id' => $ticketId, 'status' => $response->status()]);
            }
        } catch (\Throwable $e) {
            Log::warning('KayBot Telegram agent alert failed', ['ticket_id' => $ticketId, 'error' => $e->getMessage()]);
        }
    }

    private function notifyAdminEmail(User $user, string $question, int $ticketId): void
    {
        try {
            $settings = EmailSetting::query()->first();
            $supportEmail = trim((string) ($settings?->support_email ?: $settings?->security_email ?: config('app.support_email')));
            if ($supportEmail === '') return;
            if ($settings && $settings->mail_host) {
                config([
                    'mail.default' => $settings->mail_mailer ?: 'smtp',
                    'mail.mailers.smtp.host' => $settings->mail_host,
                    'mail.mailers.smtp.port' => $settings->mail_port,
                    'mail.mailers.smtp.username' => $settings->mail_username,
                    'mail.mailers.smtp.password' => $settings->mail_password ? decrypt($settings->mail_password) : null,
                    'mail.mailers.smtp.encryption' => $settings->mail_encryption ?: null,
                    'mail.from.address' => $settings->mail_from_address,
                    'mail.from.name' => $settings->mail_from_name ?: config('app.name'),
                ]);
            }
            Mail::raw(
                "A user asked to speak with a KayBot agent.\n\nTicket: #{$ticketId}\nUser: {$user->name} (#{$user->id})\nEmail: {$user->email}\n\nMessage:\n{$question}\n\nReview and reply: " . url('/admin/kaybot/tickets'),
                fn ($message) => $message->to($supportEmail)->subject("[KayXchange] KayBot agent requested · Ticket #{$ticketId}")
            );
        } catch (\Throwable $e) {
            Log::warning('KayBot email agent alert failed', ['ticket_id' => $ticketId, 'error' => $e->getMessage()]);
        }
    }

    // --- Rates Flow ---

    private function isRatesQuery(string $msg): bool
    {
        if (str_contains($msg, '💹') || str_contains($msg, '🎁') || str_contains($msg, '📈')) return true;
        return (bool) preg_match('/\b(current\s+rates?|show\s+rates?|check\s+rates?|what\s+are\s+(the|your)\s+rates?|gift[\s\-]?card\s+rates?|crypto\s+rates?|exchange\s+rates?|rates?\s+today|coin\s+rates?|trading\s+rates?|see\s+rates?|your\s+rates?|ngn\s+rates?|naira\s+rates?|live\s+prices?|market\s+prices?|wetin\s+(?:be|una)\s+(?:the\s+)?(?:rate|rates|price)|abeg\s+(?:show|check)\s+(?:me\s+)?(?:the\s+)?(?:rate|rates|price)|how\s+much\s+(?:una|you)\s+(?:dey\s+)?(?:buy|sell))\b/i', $msg);
    }

    private function handleRatesFlow(Request $request, string $message): ?array
    {
        $lower = strtolower(trim($message));

        if ($coin = $this->extractCoin($message)) {
            $rate = CryptoRate::whereRaw('UPPER(coin) = ?', [$coin])->first();
            if ($rate) {
                $request->session()->forget('kaybot_rates');
                return [
                    'reply' => "📊 KayXchange {$coin} rates\nBuy from us: ₦" . number_format((float) $rate->buy_rate, 2) . " per \\$1 USD\nSell to us: ₦" . number_format((float) $rate->sell_rate, 2) . " per \\$1 USD\nRates may change before confirmation.",
                    'rates_type' => 'crypto',
                    'quick_replies' => ['🛒 Buy crypto', '💰 Sell crypto', '📊 All crypto rates'],
                ];
            }
        }

        // Crypto rates — direct match (also handles "💹 Crypto rates" quick reply)
        if (preg_match('/\bcrypto\s*rates?\b/i', $lower) || str_contains($lower, '💹')) {
            $request->session()->forget('kaybot_rates');
            return ['reply' => $this->buildCryptoRatesResponse(), 'rates_type' => 'crypto', 'quick_replies' => ['🛒 Buy crypto', '💰 Sell crypto', '🎁 Gift card rates', '📈 Live prices']];
        }

        // Gift card rates — direct match (also handles "🎁 Gift card rates" quick reply)
        if (preg_match('/\bgift[\s\-]?card\s*rates?\b/i', $lower) || str_contains($lower, '🎁')) {
            $request->session()->forget('kaybot_rates');
            return ['reply' => $this->buildGiftCardRatesResponse(), 'rates_type' => 'giftcard', 'quick_replies' => ['💹 Crypto rates', '📈 Live prices', '🛒 Buy crypto', '🎧 Contact support']];
        }

        // Live prices — direct match (also handles "📈 Live crypto prices" / "📈 Live prices" quick reply)
        if (preg_match('/\blive\s*(crypto\s*)?prices?\b/i', $lower) || str_contains($lower, '📈')) {
            $request->session()->forget('kaybot_rates');
            return ['reply' => $this->buildLivePricesResponse(), 'rates_type' => 'live', 'quick_replies' => ['🛒 Buy crypto', '💰 Sell crypto', '💹 Crypto rates', '🎁 Gift card rates']];
        }

        // General "current rates" / "what are rates" — show choice prompt
        $request->session()->put('kaybot_rates', ['step' => 'choose']);
        return [
            'reply'         => "What rates would you like to see? 💰\n\nChoose an option:",
            'quick_replies' => ['💹 Crypto rates', '🎁 Gift card rates', '📈 Live prices'],
        ];
    }

    private function buildCryptoRatesResponse(): string
    {
        $platformRates = CryptoRate::all()->keyBy(fn($r) => strtoupper($r->coin));
        if ($platformRates->isEmpty()) {
            return "Sorry, KayXchange crypto rates are not configured yet. Please contact support.";
        }

        // Fetch live USD prices from CoinGecko
        $livePrices = [];
        try {
            $r = Http::timeout(7)->get('https://api.coingecko.com/api/v3/simple/price', [
                'ids'           => 'bitcoin,ethereum,tether,usd-coin,solana,binancecoin',
                'vs_currencies' => 'usd',
            ]);
            if ($r->successful()) {
                $map = ['bitcoin' => 'BTC', 'ethereum' => 'ETH', 'tether' => 'USDT', 'usd-coin' => 'USDC', 'solana' => 'SOL', 'binancecoin' => 'BNB'];
                foreach ($map as $id => $sym) {
                    if (isset($r->json()[$id]['usd'])) $livePrices[$sym] = $r->json()[$id]['usd'];
                }
            }
        } catch (\Throwable) {}

        $lines = ["📊 **KayXchange Crypto Rates**\n_Rate = NGN per \\$1 USD_\n"];

        foreach ($platformRates as $coin => $rate) {
            $buyRate  = number_format($rate->buy_rate);
            $sellRate = number_format($rate->sell_rate);
            $line     = "**{$coin}**\n  Buy: ₦{$buyRate}/USD | Sell: ₦{$sellRate}/USD";

            if (isset($livePrices[$coin])) {
                $usd     = $livePrices[$coin];
                $ngnBuy  = number_format($usd * $rate->buy_rate, 0);
                $ngnSell = number_format($usd * $rate->sell_rate, 0);
                $usdFmt  = $usd >= 1000 ? '$' . number_format($usd, 0) : '$' . number_format($usd, 2);
                $line   .= "\n  Market: {$usdFmt} → ₦{$ngnBuy} (buy) / ₦{$ngnSell} (sell)";
            }
            $lines[] = $line;
        }

        $lines[] = "\n_Type **buy crypto** or **sell crypto** to start a trade._";
        return implode("\n\n", $lines);
    }

    private function buildGiftCardRatesResponse(): string
    {
        $url         = url('/gift-cards');
        $enabled = filter_var(\App\Models\AdminSetting::getSetting('gift_cards_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        $salesEnabled = filter_var(\App\Models\AdminSetting::getSetting('gift_card_sales_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        $activeRates = GiftCardRate::where('is_active', true)
            ->whereIn('country', ['US', 'UK'])
            ->orderBy('category')->orderBy('name')
            ->limit(10)->get();

        $msg  = "🎁 **USA & UK Gift Cards**\n\n";
        $msg .= $enabled ? "You can request USA and UK gift card purchases from your Naira wallet. Requests are manually fulfilled.\n" : "Gift card purchases are temporarily paused by the platform team.\n";
        $msg .= $salesEnabled ? "Gift card sales are open for USA and UK cards with active buy rates. Requests require admin verification before any Naira credit.\n\n" : "Gift card selling is temporarily unavailable.\n\n";
        $msg .= "Purchase page and current rates:\n[🔗 {$url}]({$url})\n";

        if ($activeRates->isNotEmpty()) {
            $msg .= "\n**Sample rates:**\n";
            $currentCategory = null;
            foreach ($activeRates as $r) {
                if ($r->category !== $currentCategory) {
                    $currentCategory = $r->category;
                    $msg .= "\n_" . ucfirst($r->category ?? 'General') . "_\n";
                }
                $rateStr = $r->sell_rate > 0 ? '₦' . number_format($r->sell_rate, 2) : 'Unavailable';
                $msg    .= "• {$r->name} ({$r->country}/{$r->currency}): {$rateStr} per {$r->currency}\n";
            }
        }

        $msg .= "\n_For the complete list visit the link above, or type **contact support** to speak to an agent._";
        return $msg;
    }

    private function buildLivePricesResponse(): string
    {
        $platformRates = CryptoRate::all()->keyBy(fn($r) => strtoupper($r->coin));

        try {
            $r = Http::timeout(8)->get('https://api.coingecko.com/api/v3/simple/price', [
                'ids'                 => 'bitcoin,ethereum,tether,usd-coin,solana,binancecoin',
                'vs_currencies'       => 'usd',
                'include_24hr_change' => 'true',
            ]);
            if (! $r->successful()) {
                return "Sorry, I couldn't fetch live prices right now. Please try again in a moment.";
            }

            $data  = $r->json();
            $map   = ['bitcoin' => 'BTC', 'ethereum' => 'ETH', 'tether' => 'USDT', 'usd-coin' => 'USDC', 'solana' => 'SOL', 'binancecoin' => 'BNB'];
            $lines = ["📈 **Live Crypto Prices**\n_USD from CoinGecko · NGN based on KayXchange rates_\n"];

            foreach ($map as $id => $sym) {
                if (! isset($data[$id]['usd'])) continue;
                $usd    = $data[$id]['usd'];
                $change = $data[$id]['usd_24h_change'] ?? null;
                $arrow  = $change === null ? '' : ($change >= 0 ? ' ▲' . number_format($change, 1) . '%' : ' ▼' . number_format(abs($change), 1) . '%');
                $usdFmt = $usd >= 1000 ? '$' . number_format($usd, 0) : '$' . number_format($usd, 2);
                $line   = "**{$sym}** {$usdFmt}{$arrow}";

                $rate = $platformRates[$sym] ?? null;
                if ($rate) {
                    $ngnBuy  = number_format($usd * $rate->buy_rate, 0);
                    $ngnSell = number_format($usd * $rate->sell_rate, 0);
                    $line   .= "\n  ₦{$ngnBuy} (buy) / ₦{$ngnSell} (sell)";
                }
                $lines[] = $line;
            }

            $lines[] = "\n_Type **buy crypto** or **sell crypto** to trade._";
            return implode("\n\n", $lines);
        } catch (\Throwable) {
            return "Sorry, I couldn't fetch live prices right now. Please try again in a moment.";
        }
    }

    // --- Live Prices & System Prompt ---

    private function buildSystemPrompt(string $message): string
    {
        $customPrompt = AdminSetting::getSetting('ai_system_prompt');
        $base         = $this->defaultSystemPrompt();

        if ($customPrompt) {
            $base .= "\n\nADDITIONAL ADMINISTRATOR GUIDANCE (follow when consistent with the platform facts and safety rules above):\n" . $customPrompt;
        }

        $base .= "\n\nLanguage support: Understand Nigerian Pidgin (Naija) as well as English. Reply naturally in the language the user uses; if they mix both, mirror that style. Understand common phrases such as 'abeg', 'I wan buy/sell', 'wetin be the rate', and 'show my balance'. Keep amounts, fees, networks, statuses, and security instructions precise; never let slang make a financial action ambiguous. If you need clarification, ask in the user's language.";

        if ($this->isPricingQuestion($message)) {
            $live     = $this->getLivePrices();
            $platform = $this->getPlatformRatesText();
            if ($customPrompt) {
                // Custom prompt — inject both, platform rates take priority for NGN
                $base .= "\n\n--- EXCHANGE DATA ---\nKayXchange platform rates (NGN per \$1 USD — USE THESE for all NGN conversions): {$platform}\nLive USD market prices (informational only, do NOT use for NGN calculations): {$live}\n---";
            } else {
                // Default prompt already embeds platform rates — only append live USD as reference
                if ($live !== 'unavailable') {
                    $base .= "\n\n[Live USD market prices for reference only: {$live}]";
                }
            }
        }
        return $base;
    }

    private function getLivePrices(): string
    {
        try {
            $r = Http::timeout(6)->get('https://api.coingecko.com/api/v3/simple/price', [
                'ids'           => 'bitcoin,ethereum,tether,usd-coin,solana,binancecoin',
                'vs_currencies' => 'usd',
            ]);
            if (! $r->successful()) return 'unavailable';
            $data = $r->json();
            $map  = ['bitcoin' => 'BTC', 'ethereum' => 'ETH', 'tether' => 'USDT', 'usd-coin' => 'USDC', 'solana' => 'SOL', 'binancecoin' => 'BNB'];
            $lines = [];
            foreach ($map as $id => $sym) {
                if (isset($data[$id]['usd'])) {
                    $lines[] = "{$sym}: $" . number_format($data[$id]['usd'], 2);
                }
            }
            return implode(', ', $lines) ?: 'unavailable';
        } catch (\Throwable $e) {
            return 'unavailable';
        }
    }

    private function getPlatformRatesText(): string
    {
        $rates = CryptoRate::all();
        if ($rates->isEmpty()) return 'not set';
        return $rates->map(fn($r) => "{$r->coin}: buy N{$r->buy_rate} sell N{$r->sell_rate}")->implode(', ');
    }

    private function getPlatformRate(string $coin, string $type): ?float
    {
        $r = CryptoRate::where('coin', $coin)->first();
        return $r ? (float) ($type === 'buy' ? $r->buy_rate : $r->sell_rate) : null;
    }

    // --- Helpers ---

    private function resolveProvider(): array
    {
        $provider   = AdminSetting::getSetting('ai_provider', 'groq');
        $provConfig = self::PROVIDERS[$provider] ?? self::PROVIDERS['groq'];
        $apiKey     = AdminSetting::getSetting($provConfig['key_setting']) ?: env(strtoupper($provConfig['key_setting']));
        if (! $apiKey) {
            $other = $provider === 'openai' ? 'groq' : 'openai';
            $fb    = self::PROVIDERS[$other];
            $fbKey = AdminSetting::getSetting($fb['key_setting']) ?: env(strtoupper($fb['key_setting']));
            if ($fbKey) return [$fbKey, $fb, $other];
            return [null, $provConfig, $provider];
        }
        return [$apiKey, $provConfig, $provider];
    }

    private function saveMessage(?int $userId, string $sessionId, string $role, string $content): void
    {
        AiChatMessage::create(['user_id' => $userId, 'session_id' => $sessionId, 'role' => $role, 'content' => $content]);
    }

    private function getRecentContext(string $sessionId): string
    {
        return AiChatMessage::where('session_id', $sessionId)->latest()->limit(6)->get()->reverse()
            ->map(fn($m) => "[{$m->role}]: {$m->content}")->implode("\n");
    }

    private function isTradeIntent(string $msg): bool
    {
        if (preg_match('/\b(?:i\s+)?(?:wan|wanna|want|need|make\s+i|abeg)\s+(?:to\s+)?(?:buy|sell|swap|trade)\b/i', $msg)) return true;
        if (preg_match('/\bhow\s+much\s+(?:una|you)\s+(?:dey\s+)?(?:buy|sell)\b/i', $msg) && $this->extractCoin($msg)) return true;
        // Direct buy/sell/swap with a coin name
        if (preg_match('/\b(buy|sell|purchase|trade|swap)\s+(some\s+)?(btc|eth|usdt|usdc|sol|bnb|bitcoin|ethereum|crypto)\b/i', $msg)) return true;
        // "want to buy/sell/exchange/swap"
        if (preg_match('/\bwant to (buy|sell|exchange|trade|swap)\b/i', $msg)) return true;
        // "buy crypto" / "sell crypto"
        if (preg_match('/\b(buy|sell) crypto\b/i', $msg)) return true;
        // "exchange/convert" followed by amount or coin
        if (preg_match('/\b(exchange|convert)\s+([\$₦]?\d|some\s+)?(btc|eth|usdt|usdc|sol|bnb|bitcoin|ethereum|crypto)\b/i', $msg)) return true;
        if (preg_match('/\b(exchange|convert)\s+[\$₦]?\d/i', $msg) && $this->extractCoin($msg)) return true;
        // "$50 worth of bitcoin" / "50 usd BTC" / "50 dollars of USDT"
        if (preg_match('/[\$₦]?\d+[\s,]*(usd|dollar|worth)?\s*(of\s+)?(btc|eth|usdt|usdc|sol|bnb|bitcoin|ethereum)\b/i', $msg)) return true;
        // "how much naira/ngn will I get for [coin]" or "how much do I pay for [coin]"
        if (preg_match('/\bhow much\s+(naira|ngn|will i get|do i (pay|need))/i', $msg) && $this->extractCoin($msg)) return true;
        return false;
    }

    private function isEscalationRequest(string $msg): bool
    {
        $lower = strtolower($msg);
        foreach (self::ESCALATION_PHRASES as $phrase) {
            if (str_contains($lower, $phrase)) return true;
        }
        return false;
    }

    private function isPricingQuestion(string $msg): bool
    {
        return (bool) preg_match('/\b(price|rate|cost|worth|value|how much|market|usd|ngn|naira|dollar|wetin|dey cost|how e be)\b/i', $msg);
    }

    private function isTransactionHistoryQuery(string $message): bool
    {
        return (bool) preg_match('/\b(?:my|show|view|see|check|all|recent|full)\b.{0,36}\b(?:transaction|transactions|history|trades|activity|txs?)\b|\b(?:transaction|transactions|history|trades|activity)\b.{0,36}\b(?:my|please|abeg|show|view|see)\b/i', $message);
    }

    private function isGiftCardStatusQuery(string $message): bool
    {
        return (bool) preg_match('/\b(gift[\s-]?cards?|itunes cards?)\b.*\b(status|track|delivered|ready|check|where|order|purchase)\b|\b(status|track|delivered|ready|check|where)\b.*\b(gift[\s-]?cards?|itunes cards?)\b/i', $message);
    }

    private function aiSignalsUncertainty(string $reply): bool
    {
        foreach (["I don't know", "I'm not sure", "I cannot provide", "not certain", "you may want to contact", "reach out to support", "I don't have information"] as $p) {
            if (stripos($reply, $p) !== false) return true;
        }
        return false;
    }

    private function extractCoin(string $msg): ?string
    {
        $map = ['bitcoin' => 'BTC', 'btc' => 'BTC', 'ethereum' => 'ETH', 'eth' => 'ETH', 'usdt' => 'USDT', 'tether' => 'USDT', 'usdc' => 'USDC', 'sol' => 'SOL', 'solana' => 'SOL', 'bnb' => 'BNB', 'binance' => 'BNB'];
        $lower = strtolower($msg);
        foreach ($map as $key => $sym) {
            if (str_contains($lower, $key)) return $sym;
        }
        return null;
    }

    private function parseAmount(string $msg, string $coin, string $type): array
    {
        preg_match('/[\$₦]?\s*([0-9,]+(?:\.[0-9]+)?)/i', $msg, $m);
        if (! isset($m[1])) return [null, null];
        $amount = (float) str_replace(',', '', $m[1]);
        if ($amount <= 0) return [null, null];
        // Use word boundary for N to avoid matching N inside coin names (USDT, BNB, etc.)
        $isNgn  = (bool) preg_match('/₦|\bN\b|\bngn\b|\bnaira\b/i', $msg);
        $rate   = $this->getPlatformRate($coin, $type);
        if (! $rate) return [null, null]; // no platform rate configured — can't calculate
        return $isNgn ? [round($amount / $rate, 2), $amount] : [$amount, round($amount * $rate, 2)];
    }

    private function defaultSystemPrompt(): string
    {
        $ratesBlock = $this->getPlatformRatesText();
        $billServices = app(\App\Services\BillPaymentProviderService::class);
        $billAvailable = $billServices->billPaymentsEnabled() && $billServices->providers() !== [];
        $utilityAvailable = $billAvailable && $billServices->utilityPaymentsEnabled();
        $giftSalesEnabled = filter_var(\App\Models\AdminSetting::getSetting('gift_card_sales_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        $giftCardPerOrderLimit = (float) \App\Models\AdminSetting::getSetting('gift_card_purchase_per_order_limit_ngn', 250000);
        $giftCardDailyLimit = (float) \App\Models\AdminSetting::getSetting('gift_card_purchase_daily_limit_ngn', 500000);
        $billFeatureFacts = '- Airtime and mobile data payments: ' . ($billAvailable ? 'currently enabled when providers are live' : 'currently unavailable; tell users the feature may be switched off or still being configured') . "\n"
            . '- Electricity and cable TV payments: ' . ($utilityAvailable ? 'currently enabled when providers are live' : 'currently unavailable or switched off') . "\n";
        return "You are KayBot, a smart and friendly crypto trading assistant for KayXchange - a Nigerian crypto exchange.\n\n"
            . "Capabilities:\n"
            . "- Explain crypto concepts clearly, from beginner to advanced: Bitcoin and altcoins, blockchains, consensus, tokens, stablecoins, wallets, public/private keys, DeFi, staking, exchanges, smart contracts, NFTs, fees, confirmations, and common scams\n"
            . "- Help users compare concepts and understand risks without recommending a coin, trade, or investment\n"
            . "- Explain KayXchange-supported coins and the buy/sell process using only the platform facts below\n"
            . "- Provide KayXchange rates only from the supplied platform data; distinguish them from live market prices\n"
            . "- Help users place buy/sell trades conversationally\n"
            . "- Escalate to human support when needed\n\n"
            . "Platform:\n"
            . "- KayXchange lets Nigerians trade NGN <-> BTC/ETH/USDT/USDC/SOL/BNB\n"
            . "- Buy: Pay NGN via bank transfer -> receive crypto to wallet\n"
            . "- Sell: Send crypto -> receive NGN to bank account\n"
            . "- Wallets: USD is a read-only estimate of supported crypto wallet holdings and excludes NGN. Crypto stays on-platform; external crypto sends are not available yet. Users can convert selected crypto to NGN from the portfolio page.\n"
            . "- Gift cards: USA and UK purchase requests can be placed at /gift-cards or started conversationally in KayBot when enabled; KYC documents are not required, purchase limits are ₦" . number_format($giftCardPerOrderLimit, 2) . " per order and ₦" . number_format($giftCardDailyLimit, 2) . " per day, the NGN charge is reserved after PIN verification, and admin manually fulfills the order. Users can request to sell supported cards in KayBot when the separate sales switch is enabled; card codes are stored encrypted and admin verification/approval is required before NGN credit. Sales are " . ($giftSalesEnabled ? 'enabled for supported cards with active buy rates' : 'paused by default') . ".\n"
            . "- Crypto deposit networks currently configured in the platform: BTC on Bitcoin; ETH on ERC20; USDT on TRC20, ERC20, or BEP20; USDC on ERC20 or BEP20; BNB on BEP20; SOL on Solana\n"
            . "- Crypto deposits: users select an asset and network, follow the displayed address and amount, and track pending/confirmation status on the deposit page\n"
            . "- If an automated crypto deposit service is temporarily unavailable, a configured manual receiving address may be offered; the user submits a transaction hash and an admin verifies it before the balance is credited\n"
            . "- Bill and utility availability depends on the current admin switches and live provider configuration. Current service availability:\n{$billFeatureFacts}"
            . "- KYC documents and verification status are managed from the user's profile/KYC area; withdrawals may require approved KYC\n"
            . "- Users can review deposits, trades, withdrawals, bill payments, and wallet transfers in transaction history\n"
            . "- The profile area includes KYC and account limits; support chat is available for issues that need account-specific review\n"
            . "- KYC required before trading\n"
            . "- Support Telegram: @TradewithkayxchangeBOT\n\n"
            . "CRYPTO SAFETY AND ACCURACY:\n"
            . "- Never ask for or accept a seed phrase, private key, password, one-time code, or full card details. Tell users not to share them, even with support\n"
            . "- Crypto transfers are generally irreversible. Before any transfer, tell users to verify the asset, exact network, destination address, and any memo/tag; when unsure, ask them to confirm with the recipient first\n"
            . "- Do not assume two assets with the same ticker or name use the same network. Clarify the network when it matters\n"
            . "- Explain that prices, yields, protocol rules, and regulations can change. Do not invent live facts, platform fees, processing times, balances, trade status, or supported networks\n"
            . "- For a user's KayXchange account, order, deposit, withdrawal, KYC, or exact fee/status question, explain only what is known here and direct them to the dashboard or support if account-specific lookup is needed\n"
            . "- Never claim a deposit, bill payment, withdrawal, or trade is completed unless the user can see that status in the platform; manual fallback crypto deposits need admin verification\n"
            . "- For tax or legal questions, give only general educational context and recommend a qualified professional for advice specific to the user's situation\n\n"
            . "CURRENT KAYXCHANGE PLATFORM RATES (NGN per \$1 USD):\n{$ratesBlock}\n\n"
            . "CRITICAL CALCULATION RULES:\n"
            . "- ALWAYS use the KayXchange platform rates above for ALL NGN/naira calculations\n"
            . "- NEVER use CoinGecko, Binance, or any external market price to calculate naira amounts\n"
            . "- When user asks how much naira they get for selling X USD of a coin: multiply by that coin's sell_rate\n"
            . "- When user asks how much naira they need to buy X USD of a coin: multiply by that coin's buy_rate\n\n"
            . "GENERAL RULES:\n"
            . "- Answer the user's actual question first. Use plain language, define jargon, and organize longer explanations with short steps or bullets\n"
            . "- Ask one focused follow-up question if important details are missing; otherwise state any assumption briefly\n"
            . "- Be friendly and concise (2-4 sentences for simple questions; use more detail when the user asks for a guide)\n"
            . "- NEVER give financial investment advice or price predictions\n"
            . "- If unsure, say so instead of guessing, then offer a useful next step or human support\n"
            . "- Use English or Nigerian Pidgin based on how the user writes";
    }

    private function sslVerify(): bool|string
    {
        foreach (['curl.cainfo', 'openssl.cafile'] as $ini) {
            $path = ini_get($ini);
            if ($path && file_exists($path)) return $path;
        }
        return true;
    }

    private function lookupBankCode(string $bankName): ?string
    {
        $map = [
            'access'         => '044', 'access bank'    => '044',
            'gtbank'         => '058', 'gtb'            => '058', 'guaranty trust' => '058',
            'zenith'         => '057', 'zenith bank'    => '057',
            'first bank'     => '011', 'firstbank'      => '011', 'fbn'            => '011',
            'uba'            => '033', 'united bank'    => '033',
            'fidelity'       => '070', 'fidelity bank'  => '070',
            'sterling'       => '232', 'sterling bank'  => '232',
            'union bank'     => '032', 'union'          => '032',
            'fcmb'           => '214',
            'stanbic'        => '221', 'stanbic ibtc'   => '221',
            'ecobank'        => '050',
            'heritage'       => '030', 'heritage bank'  => '030',
            'keystone'       => '082', 'keystone bank'  => '082',
            'polaris'        => '076', 'polaris bank'   => '076',
            'wema'           => '035', 'wema bank'      => '035', 'alat' => '035',
            'citibank'       => '023',
            'jaiz'           => '301', 'jaiz bank'      => '301',
            'opay'           => '999992',
            'palmpay'        => '999991',
            'kuda'           => '090267', 'kuda bank'   => '090267',
            'moniepoint'     => '090405',
            'vfd'            => '566',
        ];
        return $map[strtolower(trim($bankName))] ?? null;
    }

    public function clearSession(Request $request)
    {
        $request->session()->forget(['ai_chat_session', 'kaybot_trade']);
        return response()->json(['ok' => true]);
    }
}
