<?php

namespace App\Http\Controllers;

use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppController extends Controller
{
    private WhatsAppService $wa;

    public function __construct(WhatsAppService $wa)
    {
        $this->wa = $wa;
    }

    /**
     * GET /whatsapp/webhook
     * Meta verification handshake — called once when you register the webhook.
     */
    public function verify(Request $request)
    {
        $mode      = $request->query('hub_mode');
        $token     = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        $expectedToken = (string) config('services.whatsapp.verify_token', '');

        if ($mode === 'subscribe' && $expectedToken !== '' && hash_equals($expectedToken, (string) $token)) {
            Log::info('WhatsApp webhook verified');
            return response((string) $challenge, 200)->header('Content-Type', 'text/plain');
        }

        Log::warning('WhatsApp webhook verification failed', [
            'mode'  => $mode,
        ]);
        return response('Forbidden', 403);
    }

    /**
     * POST /whatsapp/webhook
     * Receives all incoming WhatsApp messages and status updates.
     */
    public function webhook(Request $request)
    {
        // Validate Meta's HMAC signature against the exact raw request bytes.
        // Fail closed until the app secret is configured to prevent forged actions.
        $appSecret = (string) config('services.whatsapp.app_secret', '');
        $signature = (string) $request->header('X-Hub-Signature-256', '');
        if ($appSecret === '' || !preg_match('/^sha256=[a-f0-9]{64}$/i', $signature)) {
            Log::warning('WhatsApp webhook rejected: signature verification is not configured or signature is missing');
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $expectedSignature = 'sha256=' . hash_hmac('sha256', $request->getContent(), $appSecret);
        if (!hash_equals($expectedSignature, strtolower($signature))) {
            Log::warning('WhatsApp webhook rejected: signature mismatch');
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $payload = $request->all();

        // Basic structural check
        if (($payload['object'] ?? '') !== 'whatsapp_business_account') {
            return response()->json(['status' => 'ignored'], 200);
        }

        $this->wa->processWebhook($payload);

        // Always respond 200 quickly — Meta will retry if we don't
        return response()->json(['status' => 'ok'], 200);
    }
}
