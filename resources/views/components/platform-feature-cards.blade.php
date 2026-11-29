@if(!empty($promotedFeatures))
<section class="kx-feature-showcase" aria-labelledby="kx-feature-showcase-title">
    <div class="kx-feature-showcase-head">
        <span class="kx-feature-eyebrow">KayXchange services</span>
        <h2 id="kx-feature-showcase-title">Tools for your next move</h2>
        <p>Explore services currently enabled on the platform. Availability can change as services are updated.</p>
    </div>
    <div class="kx-feature-grid">
        @foreach($promotedFeatures as $feature)
            <a class="kx-feature-card" href="{{ url($feature['url']) }}">
                <span class="kx-feature-icon"><i class="bi {{ $feature['icon'] }}" aria-hidden="true"></i></span>
                <span class="kx-feature-title">{{ $feature['title'] }}</span>
                <span class="kx-feature-description">{{ $feature['description'] }}</span>
                <span class="kx-feature-link">Explore <i class="bi bi-arrow-up-right" aria-hidden="true"></i></span>
            </a>
        @endforeach
    </div>
    <style>
        .kx-feature-showcase{max-width:1180px;margin:38px auto;padding:clamp(22px,5vw,54px) clamp(14px,3vw,28px);border:1px solid rgba(67,205,112,.16);border-radius:26px;background:linear-gradient(145deg,rgba(12,30,19,.96),rgba(9,18,15,.98));color:#eff8f0}
        .kx-feature-showcase-head{max-width:680px;margin-bottom:24px}.kx-feature-eyebrow{font-size:.7rem;text-transform:uppercase;letter-spacing:.14em;color:#62d783;font-weight:800}.kx-feature-showcase-head h2{margin:.5rem 0;font-size:clamp(1.5rem,4vw,2.25rem);font-weight:850;color:inherit}.kx-feature-showcase-head p{color:#a8b9ad;margin:0;line-height:1.65}
        .kx-feature-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr));gap:12px}.kx-feature-card{display:flex;flex-direction:column;min-height:205px;padding:18px;border:1px solid rgba(255,255,255,.09);border-radius:17px;background:rgba(255,255,255,.035);color:inherit;text-decoration:none;transition:transform .2s,border-color .2s,background .2s}.kx-feature-card:hover{transform:translateY(-3px);border-color:rgba(76,220,121,.5);background:rgba(49,132,72,.12);color:inherit}.kx-feature-icon{display:grid;place-items:center;width:42px;height:42px;margin-bottom:14px;border-radius:13px;background:rgba(56,211,103,.12);color:#69e18a;font-size:1.1rem}.kx-feature-title{font-weight:800;font-size:.98rem}.kx-feature-description{margin-top:7px;color:#a8b9ad;font-size:.8rem;line-height:1.55;flex:1}.kx-feature-link{display:flex;justify-content:space-between;align-items:center;margin-top:15px;color:#70e58d;font-weight:750;font-size:.76rem}
        [data-bs-theme="light"] .kx-feature-showcase{background:linear-gradient(145deg,#eff9f1,#fff);color:#1a3322;border-color:#cfe5d4}[data-bs-theme="light"] .kx-feature-showcase-head p,[data-bs-theme="light"] .kx-feature-description{color:#5d7063}[data-bs-theme="light"] .kx-feature-card{background:#fff;border-color:#dbe9de}
        @media(prefers-reduced-motion:reduce){.kx-feature-card{transition:none}}
    </style>
</section>
@endif
