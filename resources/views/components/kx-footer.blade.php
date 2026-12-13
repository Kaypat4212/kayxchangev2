<footer class="kx-footer" id="footer">
@php
    $dbEmail = \App\Models\EmailSetting::current()->support_email;
    $supportEmail = $dbEmail ?: config('app.support_email');
    $footerValue = fn (string $key, string $default = '') => trim((string) ($siteContent[$key] ?? $default));
    $footerEnabled = fn (string $key) => $footerValue($key, '1') === '1';
    $footerHref = function (string $key, string $default) use ($footerValue): string {
        $value = $footerValue($key, $default);
        return preg_match('/^(https:\/\/|\/|mailto:|tel:)/i', $value) ? $value : $default;
    };
    $footerBrand = $footerValue('footer_brand_name', 'KayXchange');
    $footerEmail = $footerValue('contact_email', $supportEmail);
    $footerPhone = $footerValue('contact_phone', '+234 901 674 0523');
    $footerLocation = $footerValue('contact_location');
    $footerQuickLinks = Auth::check()
        ? [
            ['dashboard', 'bi-grid-1x2-fill'], ['rates', 'bi-graph-up-arrow'],
            ['buy', 'bi-arrow-down-circle-fill'], ['sell', 'bi-arrow-up-circle-fill'],
            ['transactions', 'bi-clock-history'], ['android', 'bi-google-play'],
        ]
        : [['home', 'bi-house-fill'], ['rates', 'bi-graph-up-arrow'], ['login', 'bi-box-arrow-in-right'], ['register', 'bi-person-plus-fill'], ['android', 'bi-google-play']];
    $footerAccountLinks = Auth::check()
        ? [['settings', 'bi-gear-fill'], ['referrals', 'bi-people-fill'], ['deposit', 'bi-wallet-fill'], ['withdraw', 'bi-cash-stack']]
        : [['guest', 'bi-person-fill']];
    $footerCompanyLinks = [['about', 'bi-info-circle'], ['faqs', 'bi-question-circle'], ['blog', 'bi-journal-text'], ['privacy', 'bi-shield-lock'], ['terms', 'bi-file-earmark-text'], ['status', 'bi-activity']];
@endphp
<div class="kx-footer-inner container-xl">
    <div class="kx-footer-grid">

        <!-- Brand -->
        <div class="kx-footer-brand-col">
            <a href="{{ url('/') }}" class="kx-footer-brand">
                <img src="{{ $siteFaviconUrl ?? asset('Assests/favicon.png') }}" alt="KayXchange">
                <span>@if($footerBrand === 'KayXchange')Kay<span class="kx-green">Xchange</span>@else{{ $footerBrand }}@endif</span>
            </a>
            <p class="kx-footer-tagline">{{ $footerValue('footer_tagline', "Nigeria's trusted crypto exchange platform. Fast, secure, and reliable.") }}</p>
            <div class="kx-footer-socials">
                @foreach(['telegram' => ['Telegram', 'bi-telegram'], 'whatsapp' => ['WhatsApp', 'bi-whatsapp'], 'instagram' => ['Instagram', 'bi-instagram'], 'facebook' => ['Facebook', 'bi-facebook'], 'x' => ['X', null], 'tiktok' => ['TikTok', 'bi-tiktok'], 'snapchat' => ['Snapchat', 'bi-snapchat']] as $network => [$label, $icon])
                    @if(!empty($siteSocialLinks[$network] ?? null))
                    <a href="{{ $siteSocialLinks[$network] }}" target="_blank" rel="noopener noreferrer" title="{{ $label }}" aria-label="{{ $label }}">
                        @if($network === 'x')<svg class="kx-social-x" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.638 7.584H.474l8.6-9.83L0 1.154h7.594l5.243 6.932zm-1.29 19.47h2.039L6.486 3.234H4.298z"/></svg>@else<i class="bi {{ $icon }}" aria-hidden="true"></i>@endif
                    </a>
                    @endif
                @endforeach
                <a href="mailto:{{ $supportEmail }}" title="Email support" aria-label="Email support"><i class="bi bi-envelope-fill" aria-hidden="true"></i></a>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="kx-footer-col">
            <h6 class="kx-footer-heading">{{ $footerValue('footer_quick_heading', 'Quick Links') }}</h6>
            <ul class="kx-footer-links">
                @unless(request()->is('dashboard'))
                <li><a href="{{ \App\Support\WindowsInstaller::link() }}"><i class="bi bi-windows me-2" aria-hidden="true"></i>Windows App</a></li>
                @endunless
                @foreach($footerQuickLinks as [$key, $icon])
                    @if($footerEnabled('footer_quick_'.$key.'_enabled'))
                    <li><a href="{{ $footerHref('footer_quick_'.$key.'_url', $key === 'android' ? '/app/android.apk' : '/'.$key) }}"><i class="bi {{ $icon }} me-2"></i>{{ $footerValue('footer_quick_'.$key.'_label', ucfirst($key)) }}</a></li>
                    @endif
                @endforeach
            </ul>
        </div>

        <!-- Account -->
        <div class="kx-footer-col">
            <h6 class="kx-footer-heading">{{ $footerValue('footer_account_heading', 'Account') }}</h6>
            <ul class="kx-footer-links">
                @foreach($footerAccountLinks as [$key, $icon])
                    @if($footerEnabled('footer_account_'.$key.'_enabled'))
                    <li><a href="{{ $footerHref('footer_account_'.$key.'_url', '/login') }}"><i class="bi {{ $icon }} me-2"></i>{{ $footerValue('footer_account_'.$key.'_label', ucfirst($key)) }}</a></li>
                    @endif
                @endforeach
            </ul>
        </div>

        <div class="kx-footer-col">
            <h6 class="kx-footer-heading">{{ $footerValue('footer_company_heading', 'Company') }}</h6>
            <ul class="kx-footer-links">
                @foreach($footerCompanyLinks as [$key, $icon])
                    @if($footerEnabled('footer_company_'.$key.'_enabled'))
                    <li><a href="{{ $footerHref('footer_company_'.$key.'_url', '/'.$key) }}"><i class="bi {{ $icon }} me-2"></i>{{ $footerValue('footer_company_'.$key.'_label', ucfirst($key)) }}</a></li>
                    @endif
                @endforeach
            </ul>
        </div>

        <!-- Contact -->
        <div class="kx-footer-col">
            <h6 class="kx-footer-heading">{{ $footerValue('footer_contact_heading', 'Contact Us') }}</h6>
            <ul class="kx-footer-links">
                @if(filter_var($footerEmail, FILTER_VALIDATE_EMAIL))
                <li><a href="mailto:{{ $footerEmail }}"><i class="bi bi-envelope-fill me-2"></i>{{ $footerEmail }}</a></li>
                @endif
                @if($footerPhone !== '')
                <li><a href="{{ $footerHref('contact_phone_url', 'tel:+2349016740523') }}"><i class="bi bi-telephone-fill me-2"></i>{{ $footerPhone }}</a></li>
                @endif
                @if($footerLocation !== '')
                <li><span><i class="bi bi-geo-alt-fill me-2"></i>{{ $footerLocation }}</span></li>
                @endif
                @if($footerEnabled('contact_telegram_enabled'))
                <li><a href="{{ $footerHref('contact_telegram_url', 'https://t.me/TradewithkayxchangeBOT') }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-telegram me-2"></i>{{ $footerValue('contact_telegram_label', 'Telegram Support') }}</a></li>
                @endif
            </ul>
        </div>

    </div>

    <div class="kx-footer-bottom">
        <span>© {{ date('Y') }} {{ $footerBrand }}. {{ $footerValue('footer_copyright', 'All rights reserved.') }}</span>
        @if($footerValue('footer_trust_badge', 'Secured & Trusted') !== '')
        <span class="kx-footer-badge"><i class="bi bi-shield-check-fill me-1"></i>{{ $footerValue('footer_trust_badge', 'Secured & Trusted') }}</span>
        @endif
    </div>
</div>
</footer>

<style>
.kx-footer {
    background: linear-gradient(180deg, #080e08 0%, #060c06 100%);
    border-top: 1px solid rgba(0, 204, 0, 0.12);
    padding: 48px 0 24px;
    margin-top: 40px;
    font-family: 'Poppins', sans-serif;
}
body.light-mode .kx-footer { background: #0f1a0f; border-top-color: rgba(0,153,0,0.18); }
.kx-footer-inner { max-width: 1280px; margin: 0 auto; padding: 0 20px; }
.kx-footer-grid {
    display: grid;
    grid-template-columns: 1.6fr repeat(4, 1fr);
    gap: 40px;
    margin-bottom: 36px;
}
@media (max-width: 991.98px) { .kx-footer-grid { grid-template-columns: 1fr 1fr; gap: 28px; } }
@media (max-width: 575.98px)  { .kx-footer-grid { grid-template-columns: 1fr; gap: 24px; } }

.kx-footer-brand { display: inline-flex; align-items: center; gap: 10px; text-decoration: none !important; color: #fff; font-size: 1.25rem; font-weight: 700; letter-spacing: -0.3px; margin-bottom: 12px; }
.kx-footer-brand img { width: 38px; height: 38px; border-radius: 8px; box-shadow: 0 0 14px rgba(0,204,0,0.4); }
.kx-footer-brand .kx-green { color: #00cc00; }
.kx-footer-tagline { color: rgba(255,255,255,0.42); font-size: 0.8rem; line-height: 1.6; margin: 10px 0 16px; max-width: 240px; }
.kx-footer-socials { display: flex; flex-wrap:wrap; gap: 10px; }
.kx-footer-socials a { width: 42px; height: 42px; flex:0 0 42px; border-radius: 12px; background: rgba(255,255,255,0.09); border: 1px solid rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; color: #e8f5e8!important; font-size: 1.12rem; text-decoration: none !important; transition: all 0.22s ease; }
.kx-footer-socials a:focus-visible{outline:3px solid #65df83;outline-offset:3px}
.kx-social-x{width:18px;height:18px;display:block;flex:0 0 18px}
.kx-footer-socials a:hover { background: rgba(0,204,0,0.15); border-color: rgba(0,204,0,0.4); color: #00cc00; }
.kx-footer-heading { color: #e8f5e8; font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 14px; }
.kx-footer-links { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 8px; }
.kx-footer-links li a { color: rgba(255,255,255,0.48); font-size: 0.82rem; text-decoration: none !important; transition: color 0.2s ease; display: flex; align-items: center; }
.kx-footer-links li > span { color: rgba(255,255,255,0.48); font-size: 0.82rem; display: flex; align-items: center; }
.kx-footer-links li a:hover { color: #00cc00; }
.kx-footer-bottom {
    border-top: 1px solid rgba(255,255,255,0.07);
    padding-top: 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    font-size: 0.78rem;
    color: rgba(255,255,255,0.3);
}
.kx-footer-badge { display: inline-flex; align-items: center; gap: 4px; background: rgba(0,204,0,0.1); border: 1px solid rgba(0,204,0,0.2); color: rgba(0,204,0,0.75); padding: 4px 12px; border-radius: 20px; font-size: 0.73rem; font-weight: 500; }
body.kx-theme-campaign .kx-footer{background:linear-gradient(180deg,#e8f6fa,#e8f3e3)!important;border-top-color:#bfd9c1!important;color:#24382a!important}
body.kx-theme-campaign .kx-footer :where(.kx-footer-brand,.kx-footer-heading,.kx-footer-tagline,.kx-footer-links a,.kx-footer-links li > span,.kx-footer-bottom){color:#24382a!important}
body.kx-theme-campaign .kx-footer-socials a{background:#fff!important;border-color:#b8cfbd!important;color:#176b32!important}
body.kx-theme-campaign .kx-footer-badge{background:#fff!important;color:#176b32!important;border-color:#b8d9be!important}
</style>
