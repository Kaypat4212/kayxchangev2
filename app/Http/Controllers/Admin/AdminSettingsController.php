<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSetting;
use App\Models\AiChatMessage;
use App\Services\CloudflareService;
use App\Services\NowPaymentsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class AdminSettingsController extends Controller
{
    private const GROUPS = ['cloudflare', 'ai', 'payment', 'telegram', 'general'];
    private const COUNTRY_OPTIONS = [
        'US' => 'United States', 'CA' => 'Canada', 'GB' => 'United Kingdom', 'NG' => 'Nigeria', 'GH' => 'Ghana',
        'KE' => 'Kenya', 'ZA' => 'South Africa', 'EG' => 'Egypt', 'AE' => 'United Arab Emirates', 'SA' => 'Saudi Arabia',
        'IN' => 'India', 'PK' => 'Pakistan', 'BD' => 'Bangladesh', 'CN' => 'China', 'HK' => 'Hong Kong',
        'JP' => 'Japan', 'KR' => 'South Korea', 'SG' => 'Singapore', 'MY' => 'Malaysia', 'ID' => 'Indonesia',
        'PH' => 'Philippines', 'TH' => 'Thailand', 'VN' => 'Vietnam', 'AU' => 'Australia', 'NZ' => 'New Zealand',
        'DE' => 'Germany', 'FR' => 'France', 'ES' => 'Spain', 'IT' => 'Italy', 'NL' => 'Netherlands',
        'BE' => 'Belgium', 'PL' => 'Poland', 'SE' => 'Sweden', 'NO' => 'Norway', 'CH' => 'Switzerland',
        'TR' => 'Turkey', 'RU' => 'Russia', 'UA' => 'Ukraine', 'BR' => 'Brazil', 'MX' => 'Mexico',
        'AR' => 'Argentina', 'CO' => 'Colombia', 'CL' => 'Chile', 'IR' => 'Iran', 'IL' => 'Israel',
    ];

    // ── Token limits & pricing per model (as of 2025) ──────────────────────────
    public const MODEL_INFO = [
        'gpt-4o' => [
            'name'         => 'GPT-4o',
            'context'      => 128000,
            'max_output'   => 16384,
            'input_cost'   => 2.50,   // USD per 1M tokens
            'output_cost'  => 10.00,
            'tier'         => 'Flagship',
            'color'        => '#a78bfa',
            'desc'         => 'Most capable multimodal model. Best quality.',
        ],
        'gpt-4o-mini' => [
            'name'         => 'GPT-4o mini',
            'context'      => 128000,
            'max_output'   => 16384,
            'input_cost'   => 0.15,
            'output_cost'  => 0.60,
            'tier'         => 'Affordable',
            'color'        => '#4ade80',
            'desc'         => 'Best price/performance. Recommended for chatbots.',
        ],
        'gpt-4-turbo' => [
            'name'         => 'GPT-4 Turbo',
            'context'      => 128000,
            'max_output'   => 4096,
            'input_cost'   => 10.00,
            'output_cost'  => 30.00,
            'tier'         => 'Premium',
            'color'        => '#f59e0b',
            'desc'         => 'High-quality with vision support.',
        ],
        'gpt-3.5-turbo' => [
            'name'         => 'GPT-3.5 Turbo',
            'context'      => 16385,
            'max_output'   => 4096,
            'input_cost'   => 0.50,
            'output_cost'  => 1.50,
            'tier'         => 'Legacy',
            'color'        => '#94a3b8',
            'desc'         => 'Fast and cheap. Good for simple tasks.',
        ],
        'o1-mini' => [
            'name'         => 'o1-mini',
            'context'      => 128000,
            'max_output'   => 65536,
            'input_cost'   => 1.10,
            'output_cost'  => 4.40,
            'tier'         => 'Reasoning',
            'color'        => '#38bdf8',
            'desc'         => 'Fast reasoning model. Great for math/logic.',
        ],
    ];

    // Default rate limits by OpenAI tier (RPM/TPM). Actual limits vary by account.
    public const TIER_LIMITS = [
        'Free'   => ['rpm' => 3,     'rpd' => 200,    'tpm' => 40000],
        'Tier 1' => ['rpm' => 500,   'rpd' => 10000,  'tpm' => 200000],
        'Tier 2' => ['rpm' => 5000,  'rpd' => null,   'tpm' => 2000000],
        'Tier 3' => ['rpm' => 5000,  'rpd' => null,   'tpm' => 4000000],
        'Tier 4' => ['rpm' => 10000, 'rpd' => null,   'tpm' => 10000000],
        'Tier 5' => ['rpm' => 30000, 'rpd' => null,   'tpm' => 150000000],
    ];

    // ── Groq model info ────────────────────────────────────────────────────────
    public const GROQ_MODEL_INFO = [
        'openai/gpt-oss-120b' => [
            'name'        => 'GPT-OSS 120B',
            'context'     => 131072,
            'max_output'  => 65536,
            'input_cost'  => 0.15,    // USD per 1M tokens
            'output_cost' => 0.75,
            'tier'        => 'Flagship',
            'color'       => '#f97316',
            'desc'        => 'Best Groq model. High quality, very fast.',
            'speed'       => '~500 tokens/s',
        ],
        'openai/gpt-oss-20b' => [
            'name'        => 'GPT-OSS 20B',
            'context'     => 131072,
            'max_output'  => 65536,
            'input_cost'  => 0.075,
            'output_cost' => 0.30,
            'tier'        => 'Fastest',
            'color'       => '#4ade80',
            'desc'        => 'Extremely fast & cheap. Best for simple queries.',
            'speed'       => '~1000 tokens/s',
        ],
        'qwen/qwen3.8-27b' => [
            'name'        => 'Qwen 3.8 27B',
            'context'     => 131072,
            'max_output'  => 32768,
            'input_cost'  => 0.20,
            'output_cost' => 0.20,
            'tier'        => 'Balanced',
            'color'       => '#a78bfa',
            'desc'        => 'Multimodal 27B with thinking/instruct modes and tool use.',
            'speed'       => '~400 tokens/s',
        ],
    ];

    // Groq free-tier rate limits (per model, per minute)
    public const GROQ_RATE_LIMITS = [
        'openai/gpt-oss-120b'       => ['rpm' => 30,  'rpd' => 1000, 'tpm' => 8000,    'tpd' => 200000],
        'openai/gpt-oss-20b'        => ['rpm' => 30,  'rpd' => 14400,'tpm' => 8000,    'tpd' => 500000],
        'qwen/qwen3.8-27b'          => ['rpm' => 30,  'rpd' => 14400,'tpm' => 8000,    'tpd' => 500000],
    ];

    // ── Index ──────────────────────────────────────────────────────────────────

    public function index()
    {
        try {
            AdminSetting::seedDefaults();

            $grouped = [];
            foreach (self::GROUPS as $g) {
                /** @var \Illuminate\Database\Eloquent\Builder $q */
                $q = AdminSetting::where('group', $g)->orderBy('id');
                $grouped[$g] = $q->get()->map(function ($row) {
                    $display = '';
                    $isCredential = $row->is_encrypted || AdminSetting::isSensitiveKey((string) $row->key);
                    if ($row->value && $isCredential) {
                        $plain = null;
                        try {
                            $plain = Crypt::decryptString($row->value);
                        } catch (\Exception $e) {
                            if (!AdminSetting::looksLikeCiphertext((string) $row->value)) $plain = (string) $row->value;
                        }
                        $display = $plain
                            ? (strlen($plain) <= 4 ? str_repeat('•', strlen($plain)) : str_repeat('•', min(8, strlen($plain) - 4)) . substr($plain, -4))
                            : '(encrypted; re-enter to replace)';
                        // Treat old sensitive settings as encrypted in this form
                        // even if a prior version saved a bad metadata flag.
                        $row->is_encrypted = true;
                    } elseif ($row->value) {
                        $display = $row->value;
                    }
                    $row->display_value = $display;
                    return $row;
                });
            }

            $cfStatus = null;
            if (AdminSetting::getSetting('cf_enabled') == '1') {
                try {
                    $cfStatus = app(CloudflareService::class)->getZoneDetails();
                } catch (\Exception $e) {
                    $cfStatus = ['error' => 'Cloudflare status could not be loaded. Check the saved credentials and try again.'];
                }
            }

            $countryOptions = self::COUNTRY_OPTIONS;
            $nowPaymentsCredentialStatus = [
                'api_key' => $this->credentialSource('nowpayments_api_key', 'api_key'),
                'ipn_secret' => $this->credentialSource('nowpayments_ipn_secret', 'ipn_secret'),
            ];
            $siteFaviconPath = AdminSetting::getSetting('site_favicon_path', 'Assests/favicon.png');
            return view('admin.settings.index', compact('grouped', 'cfStatus', 'countryOptions', 'nowPaymentsCredentialStatus', 'siteFaviconPath'));
        } catch (\Throwable $e) {
            // A missing settings migration or a temporary database outage should
            // give administrators recovery guidance instead of a raw 500 page.
            report($e);
            return response()->view('admin.settings.unavailable', [], 200);
        }
    }

    public function updateBranding(Request $request)
    {
        $request->validate([
            'favicon' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'dimensions:min_width=64,min_height=64,max_width=1024,max_height=1024,ratio=1', 'max:2048'],
        ]);

        $directory = public_path('assets/site-branding');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
        $file = $request->file('favicon');
        $extension = strtolower($file->extension());
        $filename = (string) \Illuminate\Support\Str::uuid() . '.' . $extension;
        $file->move($directory, $filename);
        $path = 'assets/site-branding/' . $filename;

        AdminSetting::updateOrCreate(
            ['key' => 'site_favicon_path'],
            ['value' => $path, 'is_encrypted' => false, 'group' => 'general', 'label' => 'Site logo and favicon', 'description' => 'Shared brand icon used on customer and admin pages.'],
        );

        return redirect()->route('admin.settings.index')->with('success', 'Site logo and favicon updated across the platform.');
    }

    public function updateLoaderTheme(Request $request)
    {
        $themes = ['classic', 'festive', 'christmas', 'aurora', 'orbit', 'gold', 'ocean', 'cosmic', 'matrix', 'neon'];
        $validated = $request->validate(['loader_theme' => ['required', 'in:' . implode(',', $themes)]]);
        AdminSetting::updateOrCreate(
            ['key' => 'loader_theme'],
            ['value' => $validated['loader_theme'], 'is_encrypted' => false, 'group' => 'general', 'label' => 'Platform loader theme', 'description' => 'Select and save one of ten animated platform loading styles.'],
        );

        $themeLabel = [
            'classic' => 'Original KayXchange intro', 'festive' => 'Festive 2027', 'christmas' => 'Christmas',
            'aurora' => 'Aurora Glow', 'orbit' => 'Neon Orbit', 'gold' => 'Golden Luxe',
            'ocean' => 'Ocean Wave', 'cosmic' => 'Cosmic Pulse', 'matrix' => 'Matrix Grid', 'neon' => 'Neon Pulse',
        ][$validated['loader_theme']];
        $message = $themeLabel . ' loader saved for user and admin pages.';
        return redirect()->route('admin.settings.index')->with('success', $message);
    }

    public function saveThemePalettes(Request $request)
    {
        $themes = ['dark', 'light', 'campaign'];
        $tokens = ['page', 'surface', 'text', 'muted', 'primary', 'accent', 'border'];
        $rules = [];
        foreach ($themes as $theme) {
            foreach ($tokens as $token) {
                $rules["palettes.$theme.$token"] = ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'];
            }
        }
        $validated = $request->validate($rules);

        DB::transaction(function () use ($validated, $themes) {
            foreach ($themes as $theme) {
                AdminSetting::updateOrCreate(
                    ['key' => 'theme_palette_' . $theme],
                    [
                        'value' => json_encode($validated['palettes'][$theme], JSON_THROW_ON_ERROR),
                        'is_encrypted' => false,
                        'group' => 'theme',
                        'label' => ucfirst($theme) . ' theme palette',
                        'description' => 'Shared semantic colors used by themed platform components.',
                    ]
                );
            }
        });

        return redirect()->route('admin.settings.index')->with('success', 'Theme palettes saved and applied across platform pages.');
    }

    public function updateHomepageScrollFx(Request $request)
    {
        AdminSetting::updateOrCreate(
            ['key' => 'homepage_scroll_fx_enabled'],
            [
                'value' => $request->boolean('enabled') ? '1' : '0',
                'is_encrypted' => false,
                'group' => 'general',
                'label' => 'Homepage Bitcoin matrix scroll reveal',
                'description' => 'Controls the Bitcoin particle reveal animation on homepage sections only.',
            ],
        );

        return redirect()->route('admin.settings.index')->with('success', $request->boolean('enabled')
            ? 'Homepage Bitcoin matrix scroll reveal enabled.'
            : 'Homepage Bitcoin matrix scroll reveal disabled.');
    }

    public function updateToolsPage(Request $request)
    {
        $validated = $request->validate(['enabled' => ['required', 'in:0,1']]);

        AdminSetting::updateOrCreate(
            ['key' => 'tools_page_enabled'],
            [
                'value' => $validated['enabled'],
                'is_encrypted' => false,
                'group' => 'general',
                'label' => 'User tools page',
                'description' => 'Show or hide the tools page and its lookup endpoints for users (1 = on, 0 = off).',
            ]
        );

        return response()->json([
            'success' => true,
            'enabled' => $validated['enabled'] === '1',
            'message' => $validated['enabled'] === '1'
                ? 'Tools page is now available to users.'
                : 'Tools page and its lookup endpoints are now hidden.',
        ]);
    }

    public function update(Request $request, \App\Services\AdminSecurityAlertService $securityAlerts)
    {
        $data = $request->except(['_token', '_method', 'action', 'clear_settings', \App\Services\PartialCryptoDepositService::AUTO_SETTING]);
        $requestedCredentialClears = array_values(array_unique((array) $request->input('clear_settings', [])));

        if (isset($data['runtime_mode']) && !in_array($data['runtime_mode'], ['production', 'local', 'off'], true)) {
            return back()->with('error', 'Choose Production, Local diagnostics, or Off.');
        }
        $request->validate([
            'blocked_country_codes' => ['nullable', 'string', 'max:500'],
            'navbar_logo_height' => ['sometimes', 'required', 'integer', 'min:36', 'max:80'],
            'withdrawal_new_recipient_hold_minutes' => ['sometimes', 'required', 'integer', 'min:0', 'max:1440'],
            'clear_settings' => ['sometimes', 'array'],
            'clear_settings.*' => ['string', 'max:100'],
        ]);

        // Multi-selects are omitted by browsers when nothing is selected.
        // Also tolerate a scalar/CSV value from older clients and admin forms.
        if (array_key_exists('blocked_country_codes', $data) || array_key_exists('blocked_countries', $data)) {
            $rawSelected = $request->input('blocked_countries', []);
            if (is_string($rawSelected)) {
                $rawSelected = preg_split('/[，,\s]+/u', strtoupper($rawSelected), -1, PREG_SPLIT_NO_EMPTY);
            }
            if (!is_array($rawSelected)) {
                return back()->with('error', 'Choose blocked countries from the list or enter two-letter country codes.');
            }
            $selected = [];
            foreach ($rawSelected as $code) {
                if (!is_string($code) || !preg_match('/^[A-Za-z]{2}$/', $code)) {
                    return back()->with('error', 'Blocked country entries must be two-letter ISO codes such as NG or US.');
                }
                $selected[] = strtoupper($code);
            }
            $customCodes = preg_split('/[,\s]+/', strtoupper((string) ($data['blocked_country_codes'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
            foreach ($customCodes as $code) {
                if (!preg_match('/^[A-Z]{2}$/', $code)) return back()->with('error', 'Use two-letter ISO country codes such as US, NG, or GB.');
            }
            $codes = array_values(array_unique(array_merge($selected, $customCodes)));
            $data['blocked_countries'] = json_encode($codes);
            unset($data['blocked_country_codes']);
        }

        if (isset($data['crypto_deposit_provider']) && !in_array($data['crypto_deposit_provider'], ['auto', 'cryptomus', 'nowpayments', 'manual'], true)) {
            return back()->with('error', 'Choose a supported crypto deposit provider.');
        }
        if (isset($data['convert_mode']) && !in_array($data['convert_mode'], ['compare', 'cryptomus', 'nowpayments', 'manual'], true)) {
            return back()->with('error', 'Choose a supported crypto conversion mode.');
        }
        if (isset($data['convert_fee_percent']) && (!is_numeric($data['convert_fee_percent']) || (float)$data['convert_fee_percent'] < 0 || (float)$data['convert_fee_percent'] > 19.5)) {
            return back()->with('error', 'The platform swap fee must be between 0% and 19.5%.');
        }
        foreach (['convert_min_usd' => 'minimum', 'convert_max_usd' => 'maximum'] as $limitKey => $label) {
            if (isset($data[$limitKey]) && (!is_numeric($data[$limitKey]) || (float) $data[$limitKey] <= 0 || (float) $data[$limitKey] > 100000000)) {
                return back()->with('error', 'The swap ' . $label . ' value must be greater than $0 and no more than $100,000,000.');
            }
        }
        $savedMinimum = AdminSetting::getSetting('convert_min_usd', null);
        $savedMaximum = AdminSetting::getSetting('convert_max_usd', null);
        $minimumSwap = (float) ($data['convert_min_usd'] ?? (is_numeric($savedMinimum) && (float)$savedMinimum > 0 ? $savedMinimum : 1));
        $maximumSwap = (float) ($data['convert_max_usd'] ?? (is_numeric($savedMaximum) && (float)$savedMaximum > 0 ? $savedMaximum : 1000));
        if ((isset($data['convert_min_usd']) || isset($data['convert_max_usd'])) && $maximumSwap < $minimumSwap) {
            return back()->with('error', 'The maximum swap value must be at least the minimum swap value.');
        }
        if (isset($data['swap_supported_coins'])) {
            $availableSwapCoins = ['BTC','ETH','USDT','USDC','BNB','SOL','XRP','DOGE','LTC','TRX','ADA','TON'];
            $symbols = preg_split('/[,\s]+/', strtoupper((string) $data['swap_supported_coins']), -1, PREG_SPLIT_NO_EMPTY);
            $unsupported = array_values(array_diff(array_unique($symbols), $availableSwapCoins));
            if ($unsupported) return back()->with('error', 'Unsupported swap coin symbol(s): ' . implode(', ', $unsupported) . '. Add a price feed and NOWPayments network mapping before enabling a new asset.');
            $data['swap_supported_coins'] = implode(',', array_values(array_unique($symbols)));
        }
        if (isset($data['homepage_captcha_mode']) && !in_array($data['homepage_captcha_mode'], ['off', 'custom', 'honeypot', 'turnstile'], true)) {
            return back()->with('error', 'Choose Off, Honeypot check, or Cloudflare Turnstile.');
        }

        $socialRules = [];
        foreach (['telegram', 'whatsapp', 'instagram', 'facebook', 'x', 'tiktok', 'snapchat'] as $network) {
            $socialRules["social_{$network}_url"] = ['bail', 'nullable', 'string', 'max:500', function ($attribute, $value, $fail) use ($network): void {
                if (\App\Support\FooterSocialLinks::url($network, $value) === '') {
                    $fail($network === 'whatsapp' ? 'Enter a WhatsApp number with its country code.' : 'Enter a valid username.');
                }
            }];
        }

        $request->validate([
            ...$socialRules,
            'resource_video_buy_url' => ['nullable', 'url', 'max:500', 'regex:/^https:\/\/(?:www\.|m\.)?(?:youtube\.com|youtu\.be|youtube-nocookie\.com)(?:\/|$)|^https:\/\/(?:www\.|player\.)?vimeo\.com(?:\/|$)/i'],
            'resource_video_sell_url' => ['nullable', 'url', 'max:500', 'regex:/^https:\/\/(?:www\.|m\.)?(?:youtube\.com|youtu\.be|youtube-nocookie\.com)(?:\/|$)|^https:\/\/(?:www\.|player\.)?vimeo\.com(?:\/|$)/i'],
            'resource_video_deposit_url' => ['nullable', 'url', 'max:500', 'regex:/^https:\/\/(?:www\.|m\.)?(?:youtube\.com|youtu\.be|youtube-nocookie\.com)(?:\/|$)|^https:\/\/(?:www\.|player\.)?vimeo\.com(?:\/|$)/i'],
            'resource_video_withdraw_url' => ['nullable', 'url', 'max:500', 'regex:/^https:\/\/(?:www\.|m\.)?(?:youtube\.com|youtu\.be|youtube-nocookie\.com)(?:\/|$)|^https:\/\/(?:www\.|player\.)?vimeo\.com(?:\/|$)/i'],
            'theme_name_dark' => ['nullable', 'string', 'min:2', 'max:24', 'regex:/^[\pL\pN _-]+$/u'],
            'theme_name_light' => ['nullable', 'string', 'min:2', 'max:24', 'regex:/^[\pL\pN _-]+$/u'],
            'theme_name_campaign' => ['nullable', 'string', 'min:2', 'max:32', 'regex:/^[\pL\pN _-]+$/u'],
            'social_telegram_enabled' => ['nullable', 'in:0,1'],
            'social_whatsapp_enabled' => ['nullable', 'in:0,1'],
            'social_instagram_enabled' => ['nullable', 'in:0,1'],
            'social_facebook_enabled' => ['nullable', 'in:0,1'],
            'social_x_enabled' => ['nullable', 'in:0,1'],
            'social_tiktok_enabled' => ['nullable', 'in:0,1'],
            'social_snapchat_enabled' => ['nullable', 'in:0,1'],
        ]);

        // Do not silently discard a form field when its AdminSetting row was
        // never seeded. This makes settings form failures visible instead of
        // telling the administrator that unsaved values were applied.
        $unregisteredKeys = [];
        foreach (array_keys($data) as $key) {
            if (!AdminSetting::where('key', $key)->exists()) $unregisteredKeys[] = $key;
        }
        if ($unregisteredKeys) {
            return back()->with('error', 'These settings have no registered database entry and were not saved: ' . implode(', ', $unregisteredKeys) . '.');
        }

        $changedCredentials = [];
        $clearedCredentials = [];
        $changedCriticalSettings = [];
        $criticalKeys = [
            'runtime_mode', 'site_maintenance', 'nowpayments_enabled', 'nowpayments_sandbox',
            'crypto_deposit_provider', 'convert_mode', 'blocked_countries', 'homepage_captcha_mode',
            'cf_enabled', 'cryptomus_enabled', 'cryptomus_convert_enabled', 'nowpayments_conversion_enabled', 'nowpayments_wallet_sell_enabled', 'nowpayments_sell_receive_enabled', 'nowpayments_crypto_withdrawals_enabled',
        ];

        DB::transaction(function () use ($data, $requestedCredentialClears, $request, $criticalKeys, &$changedCredentials, &$clearedCredentials, &$changedCriticalSettings): void {
        foreach ($data as $key => $value) {
            $row = AdminSetting::where('key', $key)->first();
            if (! $row) continue;

            // Keep credential rows encrypted even when older database metadata is wrong.
            $isCredential = $row->is_encrypted || preg_match('/api.?key|secret|password|token|credential/i', (string) $key);
            if ($isCredential) {
                if ($value === null || trim((string) $value) === '') continue;

                $plainValue = trim((string) $value);
                $previousValue = (string) AdminSetting::getSetting((string) $key, '');
                $changed = !hash_equals($previousValue, $plainValue);
                $row->is_encrypted = true;
                $row->value = Crypt::encryptString($plainValue);
                $row->save();

                if ($changed) $changedCredentials[] = $row->label ?: $key;
                continue;
            }

            $previousValue = $row->value;
            $row->value = $value;
            $row->save();
            if (in_array($key, $criticalKeys, true) && (string) $previousValue !== (string) $value) {
                $changedCriticalSettings[] = $row->label ?: $key;
            }
        }

        foreach ($requestedCredentialClears as $key) {
            // A replacement typed in the same submission wins over a checked
            // clear box, so the previous credential cannot overwrite it.
            if (array_key_exists($key, $data) && trim((string) $data[$key]) !== '') continue;
            $row = AdminSetting::where('key', $key)->first();
            if (!$row) continue;
            $isCredential = $row->is_encrypted || preg_match('/api.?key|secret|password|token|credential/i', (string) $key);
            if (!$isCredential) continue;

            // Clear the stored value directly. Decryption may fail on legacy
            // rows with stale metadata or an old APP_KEY, but that must not
            // prevent the administrator from removing the unusable secret.
            $hadStoredValue = $row->getRawOriginal('value') !== null
                && (string) $row->getRawOriginal('value') !== '';
            $row->is_encrypted = true;
            $row->value = '';
            $row->save();
            $clearedCredentials[] = $row->label ?: $key;
            if (!$hadStoredValue) {
                \Illuminate\Support\Facades\Log::info('Admin credential clear requested for an already-empty setting.', [
                    'setting_key' => $key,
                    'admin_id' => $request->user()->id,
                ]);
            }
        }
        });

        if ($changedCredentials) $securityAlerts->credentialChanged($request->user(), array_values(array_unique($changedCredentials)));
        if ($clearedCredentials) $securityAlerts->credentialCleared($request->user(), array_values(array_unique($clearedCredentials)));
        if ($changedCriticalSettings) $securityAlerts->criticalAdminChange($request->user(), implode(', ', array_unique($changedCriticalSettings)), 'Admin Settings');

        $successMessage = $clearedCredentials
            ? 'Saved credential(s) cleared from the database: ' . implode(', ', array_unique($clearedCredentials)) . '. Environment fallback credentials, if configured on the server, remain active.'
            : ($changedCredentials ? 'Settings saved. Updated credentials are encrypted and ready to use.' : 'Settings saved successfully.');
        return back()->with('success', $successMessage);
    }

    public function saveCardBinCheckCredential(Request $request, \App\Services\AdminSecurityAlertService $securityAlerts)
    {
        $data = $request->validate([
            'api_key' => ['required', 'string', 'min:8', 'max:1000'],
        ]);
        $plainValue = trim($data['api_key']);
        if ($plainValue === '') {
            return response()->json(['ok' => false, 'message' => 'Enter a CardBinCheck API key before saving.'], 422);
        }

        $setting = AdminSetting::firstOrNew(['key' => 'cardbincheck_api_key']);
        $previousValue = (string) AdminSetting::getSetting('cardbincheck_api_key', '');
        $changed = $previousValue === '' || !hash_equals($previousValue, $plainValue);
        $setting->fill([
            'group' => 'payment',
            'label' => 'CardBinCheck API Key',
            'description' => 'Optional X-Api-Key for higher lookup quota. Stored encrypted and used server-side only.',
            'is_encrypted' => true,
        ]);
        $setting->value = Crypt::encryptString($plainValue);
        $setting->save();

        if ($changed) {
            $securityAlerts->credentialChanged($request->user(), ['CardBinCheck API key']);
        }

        return response()->json([
            'ok' => true,
            'saved' => true,
            'message' => 'CardBinCheck API key was saved encrypted and is active for BIN lookups.',
        ])->header('Cache-Control', 'private, no-store, max-age=0')
          ->header('Pragma', 'no-cache');
    }

    private function credentialSource(string $settingKey, string $configKey): string
    {
        if (trim((string) AdminSetting::getSetting($settingKey, '')) !== '') return 'database';
        return trim((string) config('services.nowpayments.' . $configKey, '')) !== '' ? 'environment' : 'missing';
    }

    public function clearNowPaymentsCredential(Request $request, \App\Services\AdminSecurityAlertService $securityAlerts)
    {
        $data = $request->validate(['credential' => ['required', 'in:api_key,ipn_secret']]);
        $keys = [
            'api_key' => ['setting' => 'nowpayments_api_key', 'label' => 'NOWPayments API key', 'config' => 'api_key'],
            'ipn_secret' => ['setting' => 'nowpayments_ipn_secret', 'label' => 'NOWPayments IPN secret', 'config' => 'ipn_secret'],
        ];
        $selected = $keys[$data['credential']];
        $setting = AdminSetting::firstOrCreate(
            ['key' => $selected['setting']],
            ['group' => 'payment', 'is_encrypted' => true, 'label' => $selected['label']]
        );

        // Write NULL directly so the encrypted payload is physically removed
        // even if this row was created by an older app version or has bad metadata.
        $setting->value = null;
        $setting->is_encrypted = true;
        $setting->save();

        $securityAlerts->credentialCleared($request->user(), [$selected['label']]);
        $fallbackActive = trim((string) config('services.nowpayments.' . $selected['config'], '')) !== '';
        $message = $selected['label'] . ' was erased from the database.';
        $message .= $fallbackActive
            ? ' An environment fallback remains active on this server.'
            : ' No environment fallback is configured; this credential is now unset.';

        return response()->json([
            'ok' => true,
            'message' => $message,
            'source' => $fallbackActive ? 'environment' : 'missing',
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function saveNowPaymentsCredential(Request $request, \App\Services\AdminSecurityAlertService $securityAlerts)
    {
        $data = $request->validate([
            'credential' => ['required', 'in:api_key,ipn_secret'],
            'value' => ['required', 'string', 'max:2000'],
        ]);
        $keys = [
            'api_key' => ['setting' => 'nowpayments_api_key', 'label' => 'NOWPayments API key'],
            'ipn_secret' => ['setting' => 'nowpayments_ipn_secret', 'label' => 'NOWPayments IPN secret'],
        ];
        $selected = $keys[$data['credential']];
        $plainValue = trim($data['value']);
        if ($plainValue === '') {
            return response()->json(['ok' => false, 'message' => 'Enter a non-empty credential before saving.'], 422);
        }

        $setting = AdminSetting::firstOrNew(['key' => $selected['setting']]);
        $previousValue = (string) AdminSetting::getSetting($selected['setting'], '');
        $changed = $previousValue === '' || !hash_equals($previousValue, $plainValue);
        $setting->fill([
            'group' => 'payment',
            'label' => $selected['label'],
            'is_encrypted' => true,
        ]);
        $setting->value = Crypt::encryptString($plainValue);
        $setting->save();

        if ($changed) $securityAlerts->credentialChanged($request->user(), [$selected['label']]);

        return response()->json([
            'ok' => true,
            'source' => 'database',
            'masked' => str_repeat('•', max(4, min(8, strlen($plainValue) - 4))) . substr($plainValue, -4),
            'message' => $selected['label'] . ' was encrypted and saved to the database. It is now the active credential.',
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function testNowPayments(NowPaymentsService $provider)
    {
        try {
            $result = $provider->testConnection();
            try {
                $usdtBep20Minimum = $provider->minimumUsd('usdtbsc');
                $minimumMessage = $usdtBep20Minimum > 0
                    ? ' USDT BEP20 live minimum: $' . number_format($usdtBep20Minimum, 2) . '.'
                    : ' The live minimum endpoint returned no fiat minimum; invoice creation still uses NOWPayments validation.';
            } catch (\Throwable $minimumError) {
                Log::warning('NOWPayments API key test passed but minimum quote probe failed.', [
                    'environment' => $result['environment'],
                    'error' => $minimumError->getMessage(),
                ]);
                $minimumMessage = ' The key and currency list are valid, but the minimum quote probe failed; invoice creation will still be attempted and the payment endpoint will validate the amount.';
            }
            return response()->json([
                'ok' => true,
                'message' => 'NOWPayments ' . strtoupper($result['environment']) . ' API key accepted. Available currencies: ' . $result['currency_count'] . '.' . $minimumMessage,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok'=>false, 'message'=>$e->getMessage()], 422);
        }
    }

    public function testNowPaymentsCustody(NowPaymentsService $provider)
    {
        try {
            $result = $provider->testCustodyConnection();
            return response()->json(['ok' => true, 'message' => 'NOWPayments ' . strtoupper($result['environment']) . ' Custody conversion access verified.']);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /** Reveal the encrypted NOWPayments API key only after an explicit admin request. */
    public function previewNowPaymentsApiKey(\App\Services\AdminSecurityAlertService $securityAlerts, Request $request, NowPaymentsService $provider)
    {
        $apiKey = $provider->configuredApiKey();
        if ($apiKey === '') {
            return response()->json(['ok' => false, 'message' => 'No saved NOWPayments API key is available to preview.'], 404)
                ->header('Cache-Control', 'private, no-store, max-age=0')
                ->header('Pragma', 'no-cache');
        }

        $securityAlerts->credentialRevealed($request->user(), 'NOWPayments API key');

        return response()->json(['ok' => true, 'api_key' => $apiKey])
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    /** Reveal the encrypted NOWPayments IPN secret after an explicit admin request. */
    public function previewNowPaymentsIpnSecret(\App\Services\AdminSecurityAlertService $securityAlerts, Request $request, NowPaymentsService $provider)
    {
        $ipnSecret = $provider->configuredIpnSecret();
        if ($ipnSecret === '') {
            return response()->json(['ok' => false, 'message' => 'No saved NOWPayments IPN secret is available to preview.'], 404)
                ->header('Cache-Control', 'private, no-store, max-age=0')
                ->header('Pragma', 'no-cache');
        }

        $securityAlerts->credentialRevealed($request->user(), 'NOWPayments IPN secret');

        return response()->json(['ok' => true, 'ipn_secret' => $ipnSecret])
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function copyNowPaymentsCredential(Request $request, \App\Services\AdminSecurityAlertService $securityAlerts, NowPaymentsService $provider)
    {
        $data = $request->validate(['credential' => ['required', 'in:api_key,ipn_secret']]);
        $credentials = [
            'api_key' => ['setting' => 'nowpayments_api_key', 'label' => 'NOWPayments API key'],
            'ipn_secret' => ['setting' => 'nowpayments_ipn_secret', 'label' => 'NOWPayments IPN secret'],
        ];
        $selected = $credentials[$data['credential']];
        $value = $data['credential'] === 'api_key'
            ? $provider->configuredApiKey()
            : $provider->configuredIpnSecret();
        if ($value === '') {
            return response()->json(['ok' => false, 'message' => 'No saved credential is available to copy.'], 404)
                ->header('Cache-Control', 'private, no-store, max-age=0');
        }

        $securityAlerts->credentialCopied($request->user(), $selected['label']);
        return response()->json(['ok' => true, 'value' => $value])
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function cloudflareAction(Request $request)
    {
        $action = $request->input('action');
        $cf = app(CloudflareService::class);

        $result = match ($action) {
            'purge_all'  => $cf->purgeAllCache(),
            'purge_url'  => $cf->purgeUrls(array_filter(explode("\n", $request->input('urls', '')))),
            'dev_mode_on'  => $cf->setDevelopmentMode(true),
            'dev_mode_off' => $cf->setDevelopmentMode(false),
            default => ['success' => false, 'message' => 'Unknown action'],
        };

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return back()->with(
            $result['success'] ? 'success' : 'error',
            $result['message'] ?? ($result['success'] ? 'Done.' : 'Failed.')
        );
    }

    // ── AI Usage & Limits Dashboard ────────────────────────────────────────────

    public function aiUsage()
    {
        $apiKey       = AdminSetting::getSetting('openai_api_key');
        $currentModel = AdminSetting::getSetting('openai_model', 'gpt-4o-mini');

        // Local chat usage stats from our DB
        $localStats = [
            'today'       => AiChatMessage::where('role', 'user')->whereDate('created_at', today())->count(),
            'this_week'   => AiChatMessage::where('role', 'user')->whereBetween('created_at', [now()->startOfWeek(), now()])->count(),
            'this_month'  => AiChatMessage::where('role', 'user')->whereMonth('created_at', now()->month)->count(),
            'total'       => AiChatMessage::where('role', 'user')->count(),
            'sessions_today' => AiChatMessage::where('role', 'user')->whereDate('created_at', today())->distinct('session_id')->count('session_id'),
            'avg_per_session' => 0,
            'top_hours'   => AiChatMessage::where('role', 'user')
                ->whereDate('created_at', today())
                ->selectRaw('HOUR(created_at) as hr, COUNT(*) as cnt')
                ->groupBy('hr')
                ->orderByDesc('cnt')
                ->limit(3)
                ->get(),
        ];

        if ($localStats['sessions_today'] > 0) {
            $localStats['avg_per_session'] = round($localStats['today'] / $localStats['sessions_today'], 1);
        }

        // Estimate cost: average message pair ≈ ~300 tokens in + ~250 tokens out
        $avgTokensIn  = 300;
        $avgTokensOut = 250;
        $modelInfo    = self::MODEL_INFO[$currentModel] ?? self::MODEL_INFO['gpt-4o-mini'];
        $costPerMsg   = (($avgTokensIn * $modelInfo['input_cost']) + ($avgTokensOut * $modelInfo['output_cost'])) / 1_000_000;

        $localStats['est_cost_today']  = round($costPerMsg * $localStats['today'], 4);
        $localStats['est_cost_month']  = round($costPerMsg * $localStats['this_month'], 4);

        // Try to fetch real rate limit headers from OpenAI
        $rateLimitHeaders = null;
        $connectionOk     = false;
        $orgInfo          = null;

        if ($apiKey) {
            try {
                $resp = Http::withHeaders([
                    'Authorization' => "Bearer {$apiKey}",
                ])->timeout(8)->get('https://api.openai.com/v1/models/' . $currentModel);

                $connectionOk = $resp->successful();

                // OpenAI sends rate limit info in response headers
                $rateLimitHeaders = [
                    'rpm_limit'      => $resp->header('x-ratelimit-limit-requests'),
                    'rpm_remaining'  => $resp->header('x-ratelimit-remaining-requests'),
                    'rpm_reset'      => $resp->header('x-ratelimit-reset-requests'),
                    'tpm_limit'      => $resp->header('x-ratelimit-limit-tokens'),
                    'tpm_remaining'  => $resp->header('x-ratelimit-remaining-tokens'),
                    'tpm_reset'      => $resp->header('x-ratelimit-reset-tokens'),
                    'org_id'         => $resp->header('openai-organization'),
                    'model_id'       => $resp->json('id'),
                    'owned_by'       => $resp->json('owned_by'),
                ];

            } catch (\Exception $e) {
                $rateLimitHeaders = ['error' => $e->getMessage()];
            }
        }

        // Groq live check
        $groqApiKey       = AdminSetting::getSetting('groq_api_key');
        $groqModel        = AdminSetting::getSetting('groq_model', 'openai/gpt-oss-120b');
        $groqHeaders      = null;
        $groqConnectionOk = false;

        if ($groqApiKey) {
            try {
                $groqResp = Http::withHeaders(['Authorization' => "Bearer {$groqApiKey}"])
                    ->timeout(8)
                    ->get('https://api.groq.com/openai/v1/models/' . $groqModel);

                $groqConnectionOk = $groqResp->successful();
                $groqHeaders = [
                    'rpm_limit'      => $groqResp->header('x-ratelimit-limit-requests'),
                    'rpm_remaining'  => $groqResp->header('x-ratelimit-remaining-requests'),
                    'rpm_reset'      => $groqResp->header('x-ratelimit-reset-requests'),
                    'tpm_limit'      => $groqResp->header('x-ratelimit-limit-tokens'),
                    'tpm_remaining'  => $groqResp->header('x-ratelimit-remaining-tokens'),
                    'tpm_reset'      => $groqResp->header('x-ratelimit-reset-tokens'),
                    'rpd_limit'      => $groqResp->header('x-ratelimit-limit-requests-per-day'),
                    'rpd_remaining'  => $groqResp->header('x-ratelimit-remaining-requests-per-day'),
                    'model_id'       => $groqResp->json('id'),
                ];
            } catch (\Exception $e) {
                $groqHeaders = ['error' => $e->getMessage()];
            }
        }

        return view('admin.settings.ai-usage', [
            'modelInfo'        => self::MODEL_INFO,
            'tierLimits'       => self::TIER_LIMITS,
            'currentModel'     => $currentModel,
            'localStats'       => $localStats,
            'rateLimitHeaders' => $rateLimitHeaders,
            'connectionOk'     => $connectionOk,
            'apiKey'           => $apiKey,
            // Groq
            'groqModelInfo'    => self::GROQ_MODEL_INFO,
            'groqRateLimits'   => self::GROQ_RATE_LIMITS,
            'groqModel'        => $groqModel,
            'groqApiKey'       => $groqApiKey,
            'groqHeaders'      => $groqHeaders,
            'groqConnectionOk' => $groqConnectionOk,
            'activeProvider'   => AdminSetting::getSetting('ai_provider', 'openai'),
        ]);
    }

    /** AJAX: test OpenAI connection */
    public function aiTest()
    {
        $apiKey       = AdminSetting::getSetting('openai_api_key');
        $currentModel = AdminSetting::getSetting('openai_model', 'gpt-4o-mini');

        if (! $apiKey) {
            return response()->json(['ok' => false, 'error' => 'No OpenAI API key configured.']);
        }

        try {
            $resp = Http::withHeaders(['Authorization' => "Bearer {$apiKey}"])
                ->timeout(8)
                ->get('https://api.openai.com/v1/models/' . $currentModel);

            if (! $resp->successful()) {
                $err = $resp->json('error.message') ?? $resp->body();
                return response()->json(['ok' => false, 'error' => $err, 'status' => $resp->status()]);
            }

            return response()->json([
                'ok'            => true,
                'provider'      => 'openai',
                'model'         => $resp->json('id'),
                'owned_by'      => $resp->json('owned_by'),
                'rpm_limit'     => $resp->header('x-ratelimit-limit-requests'),
                'rpm_remaining' => $resp->header('x-ratelimit-remaining-requests'),
                'rpm_reset'     => $resp->header('x-ratelimit-reset-requests'),
                'tpm_limit'     => $resp->header('x-ratelimit-limit-tokens'),
                'tpm_remaining' => $resp->header('x-ratelimit-remaining-tokens'),
                'tpm_reset'     => $resp->header('x-ratelimit-reset-tokens'),
                'org_id'        => $resp->header('openai-organization'),
            ]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    /** AJAX: test Groq connection */
    public function groqTest()
    {
        $apiKey    = AdminSetting::getSetting('groq_api_key');
        $model     = AdminSetting::getSetting('groq_model', 'openai/gpt-oss-120b');

        if (! $apiKey) {
            return response()->json(['ok' => false, 'error' => 'No Groq API key configured.']);
        }

        try {
            $resp = Http::withHeaders(['Authorization' => "Bearer {$apiKey}"])
                ->timeout(8)
                ->get('https://api.groq.com/openai/v1/models/' . $model);

            if (! $resp->successful()) {
                $err = $resp->json('error.message') ?? $resp->body();
                return response()->json(['ok' => false, 'error' => $err, 'status' => $resp->status()]);
            }

            return response()->json([
                'ok'             => true,
                'provider'       => 'groq',
                'model'          => $resp->json('id'),
                'owned_by'       => $resp->json('owned_by'),
                'rpm_limit'      => $resp->header('x-ratelimit-limit-requests'),
                'rpm_remaining'  => $resp->header('x-ratelimit-remaining-requests'),
                'rpm_reset'      => $resp->header('x-ratelimit-reset-requests'),
                'tpm_limit'      => $resp->header('x-ratelimit-limit-tokens'),
                'tpm_remaining'  => $resp->header('x-ratelimit-remaining-tokens'),
                'tpm_reset'      => $resp->header('x-ratelimit-reset-tokens'),
                'rpd_limit'      => $resp->header('x-ratelimit-limit-requests-per-day'),
                'rpd_remaining'  => $resp->header('x-ratelimit-remaining-requests-per-day'),
            ]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    // ── Fee Settings (deposit + withdrawal) ───────────────────────────────────
    public function saveFeeSettings(Request $request)
    {
        $request->validate([
            'key'   => ['required', 'string', 'in:deposit_fee_type,deposit_fee_value,withdrawal_fee_type,withdrawal_fee_value'],
            'value' => ['required', 'string'],
        ]);

        $key   = $request->input('key');
        $value = $request->input('value');

        // Extra validation per key type
        if (str_ends_with($key, '_type') && ! in_array($value, ['none', 'flat', 'percentage'])) {
            return response()->json(['success' => false, 'error' => 'Invalid fee type.'], 422);
        }
        if (str_ends_with($key, '_value') && (! is_numeric($value) || (float) $value < 0)) {
            return response()->json(['success' => false, 'error' => 'Fee value must be a non-negative number.'], 422);
        }

        AdminSetting::set($key, $value);

        return response()->json(['success' => true]);
    }
}
