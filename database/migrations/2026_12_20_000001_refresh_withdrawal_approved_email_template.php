<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('email_templates')
            ->where('key', 'withdrawal_approved')
            ->where('body', 'like', '%Your withdrawal of%approved and processed%')
            ->update([
                'description' => 'Sent when an admin approves a Naira bank withdrawal payout.',
                'body' => <<<'HTML'
<p style="margin:0 0 18px;color:#33483a;font-size:16px;line-height:1.65;">Hi {{user_name}},</p>
<p style="margin:0 0 20px;color:#33483a;font-size:15px;line-height:1.7;">Your Naira withdrawal has been approved and marked as sent to your bank account.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border:1px solid #d7e7dc;border-radius:14px;background:#ffffff;">
<tr><td style="padding:18px 20px 8px;color:#63766a;font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;">Payout amount</td></tr>
<tr><td style="padding:0 20px 18px;color:#126b35;font-size:30px;font-weight:800;line-height:1.2;">₦{{amount}}</td></tr>
<tr><td style="padding:14px 20px;border-top:1px solid #e7efe9;color:#33483a;font-size:14px;line-height:1.8;">
<strong>Bank:</strong> {{account_details}}<br>
<strong>Reference:</strong> {{reference}}<br>
<strong>Processed:</strong> {{processed_at}}
</td></tr>
</table>
<p style="margin:0;color:#63766a;font-size:13px;line-height:1.65;">Please allow your bank time to post the transfer. If it does not appear, contact KayXchange support and include the reference above.</p>
HTML,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Keep the refreshed transactional email copy in place on rollback.
    }
};
