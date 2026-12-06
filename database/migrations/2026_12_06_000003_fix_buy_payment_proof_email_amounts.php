<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('email_templates')) return;

        DB::table('email_templates')
            ->where('key', 'buy_trade_payment_uploaded')
            ->update([
                'subject' => 'Payment proof received – {{reference}}',
                'body' => <<<'HTML'
<p>Hi {{user_name}},</p>
<p>We have received the payment proof for your buy order. Here are the order details:</p>
<ul>
    <li><strong>Order value:</strong> ${{usd_amount}} USD (₦{{naira_amount}})</li>
    <li><strong>Crypto to be sent:</strong> {{crypto_amount}} {{currency}}</li>
    <li><strong>Order reference:</strong> {{reference}}</li>
</ul>
<p>Our team will review the proof and email you with an update once the order is approved and the crypto has been sent.</p>
<p>Thank you for your patience.</p>
HTML,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Keep the corrected template in place on rollback; the previous
        // version contained placeholders that were not supplied by the sender.
    }
};
