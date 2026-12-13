@extends('layout')

@section('content')
<style>

    :root {
        --primary-green: #00cc00;
        --primary-red: #ef4444;
        --transition: all 0.28s ease;
    }

    /* ===== Base ===== */
    body {
        background: #060e06;
        color: #e8f5e8;
        font-family: 'Poppins', sans-serif;
        min-height: 100vh;
        overflow-x: hidden;
    }
    body.light-mode { background: #f2f7f2; color: #1a2e1a; }

    /* ===== Dashboard Container ===== */
    .kx-db { padding: 28px 0 70px; }

    /* Branded welcome panel inspired by the KayXchange street campaign. */
    .kx-welcome-panel{position:relative;isolation:isolate;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:24px;margin:0 0 26px;padding:clamp(20px,3vw,32px);border:1px solid rgba(155,255,61,.34);border-radius:24px;background:linear-gradient(112deg,#9edfff 0%,#d6f4ff 52%,#b6f28c 100%);color:#102018;box-shadow:0 18px 48px rgba(0,0,0,.18)}
    .kx-welcome-panel:before,.kx-welcome-panel:after{content:"";position:absolute;z-index:-1;border-radius:50%;pointer-events:none}
    .kx-welcome-panel:before{width:280px;height:280px;right:8%;top:-190px;background:rgba(255,255,255,.55);filter:blur(2px)}
    .kx-welcome-panel:after{width:340px;height:340px;right:-110px;bottom:-260px;background:rgba(103,220,43,.24)}
    .kx-welcome-brand{display:flex;align-items:center;gap:16px;min-width:0}
    .kx-welcome-logo{width:64px;height:64px;flex:0 0 64px;display:grid;place-items:center;border:3px solid rgba(255,255,255,.8);border-radius:20px;background:#071b11;box-shadow:0 8px 24px rgba(4,31,16,.22)}
    .kx-welcome-logo img{width:48px;height:48px;object-fit:contain;border-radius:13px}
    .kx-welcome-kicker{margin-bottom:3px;color:#255b2d;font-size:.7rem;font-weight:900;letter-spacing:.14em;text-transform:uppercase}
    .kx-welcome-title{margin:0;color:#101c16;font-size:clamp(1.55rem,3vw,2.5rem);font-weight:950;letter-spacing:-.045em;line-height:1.03}
    .kx-welcome-title span{color:#178a23}
    .kx-welcome-copy{margin:8px 0 0;color:#294238;font-size:.9rem;font-weight:650}
    .kx-welcome-side{display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:flex-end}
    .kx-welcome-pill{display:inline-flex;align-items:center;gap:8px;padding:10px 13px;border:1px solid rgba(12,64,31,.16);border-radius:14px;background:rgba(255,255,255,.58);color:#173b24;font-size:.78rem;font-weight:850;white-space:nowrap;backdrop-filter:blur(8px)}
    .kx-welcome-pill i{color:#138b2d;font-size:1.05rem}
    .kx-welcome-contact{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 15px;border:1px solid #07190d;border-radius:14px;background:#07190d;color:#fff!important;font-size:.78rem;font-weight:850;text-decoration:none;transition:transform .18s ease,background .18s ease}
    .kx-welcome-contact:hover{transform:translateY(-2px);background:#123d1e}
    .kx-stories-panel{padding:13px 15px;border:1px solid rgba(95,220,136,.17);border-radius:17px;background:linear-gradient(120deg,rgba(15,41,28,.8),rgba(12,20,27,.82))}
    .kx-stories-head{display:flex;align-items:center;justify-content:space-between;gap:10px}.kx-stories-head h2{margin:1px 0;color:#f0f9f2;font-size:.94rem;font-weight:850}.kx-stories-head p{margin:0;color:rgba(230,245,235,.48);font-size:.68rem}
    .kx-stories-row{display:flex;align-items:flex-start;gap:13px;overflow-x:auto;padding:11px 1px 4px;scroll-snap-type:x proximity;scrollbar-width:none}.kx-stories-row::-webkit-scrollbar{display:none}
    .kx-story-card,.kx-story-create-wrap{position:relative;flex:0 0 67px;width:67px;min-width:67px;scroll-snap-align:start;text-align:center}.kx-story-avatar-stack{position:relative;width:62px;height:62px;margin:0 auto}
    .kx-story-ring{position:relative;box-sizing:border-box;width:62px;height:62px;aspect-ratio:1;margin:0 auto;padding:3px;border:0;border-radius:50%;background:linear-gradient(135deg,#c42d92,#f3a331 52%,#7ed957);cursor:pointer;display:grid;place-items:center;overflow:visible}
    .kx-story-ring img{display:block;box-sizing:border-box;width:100%;height:100%;min-width:0;min-height:0;object-fit:cover;object-position:center;border:2px solid #101b14;border-radius:50%;background:#17231b}.kx-story-ring:focus-visible,.kx-story-create:focus-visible{outline:3px solid #66e889;outline-offset:3px}
    .kx-story-own-ring{background:linear-gradient(135deg,#c42d92,#f3a331 52%,#7ed957)}.kx-story-own-ring.is-new{background:#68766d;padding:2px}.kx-story-own-ring img.kx-story-own-avatar{border-color:#101b14}.kx-story-own-ring .kx-story-own-fallback{display:grid;width:100%;height:100%;place-items:center;border:2px solid #101b14;border-radius:50%;background:#183a26;color:#dff8e4;font-size:1.25rem;font-weight:850}
    .kx-story-add-badge{position:absolute;right:-2px;bottom:-2px;z-index:3;display:grid;box-sizing:border-box;width:24px;height:24px;min-width:24px;min-height:24px;aspect-ratio:1;place-items:center;flex:none;padding:0;border:3px solid #101b14;border-radius:50%;background:#55df78;color:#082414;font-size:.72rem;line-height:1;box-shadow:0 2px 8px rgba(0,0,0,.42);cursor:pointer;transition:transform .16s ease,filter .16s ease}.kx-story-add-badge:hover{transform:scale(1.08);filter:brightness(1.05)}.kx-story-add-badge:focus-visible{outline:2px solid #fff;outline-offset:2px}
    .kx-story-owner{display:block;width:67px;margin-top:5px;overflow:hidden;color:#e8f5e8;font-size:.63rem;font-weight:650;text-overflow:ellipsis;white-space:nowrap}
    .kx-story-create{width:62px;height:62px;margin:0 auto;padding:3px;border:0;border-radius:50%;background:transparent;cursor:pointer;display:grid;place-items:center}
    .kx-story-create-inner{width:56px;height:56px;border:1.5px dashed rgba(108,230,144,.68);border-radius:50%;background:rgba(50,190,96,.1);color:#baf2c8;display:grid;place-items:center;font-size:1.25rem}
    .kx-story-create-caption{display:block;margin-top:5px;color:#e8f5e8;font-size:.63rem;font-weight:650;white-space:nowrap}
    .kx-story-file{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;margin:-1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important;border:0!important}
    .kx-story-composer{display:flex;align-items:center;gap:9px;margin-top:8px;padding:8px;border:1px solid rgba(116,235,151,.18);border-radius:13px;background:rgba(0,0,0,.13)}.kx-story-composer[hidden]{display:none!important}
    .kx-story-composer-thumb{width:42px;height:50px;flex:0 0 42px;object-fit:cover;border-radius:7px;background:#101b14}.kx-story-composer-fields{min-width:0;flex:1}.kx-story-caption{width:100%;padding:7px 9px;border:1px solid rgba(255,255,255,.12);border-radius:8px;background:rgba(0,0,0,.18);color:#fff;font-size:.72rem}
    .kx-story-submit{padding:8px 11px;border:0;border-radius:9px;background:#58dc77;color:#092414;font-size:.7rem;font-weight:850;white-space:nowrap}.kx-story-submit:disabled{opacity:.5;cursor:not-allowed}
    .kx-story-hint,.kx-story-error,.kx-story-success{display:block;margin:6px 2px 0;color:rgba(230,245,235,.58);font-size:.65rem;line-height:1.4}.kx-story-error{color:#ffaaa4}.kx-story-success{color:#69e98d}
    .kx-story-viewer,.kx-story-editor{position:fixed;inset:0;z-index:1200;display:grid;place-items:center;padding:16px;background:rgba(0,0,0,.82);backdrop-filter:blur(10px)}.kx-story-viewer[hidden],.kx-story-editor[hidden]{display:none!important}
    .kx-story-viewer-card{position:relative;width:min(100%,420px);height:min(88dvh,760px);min-height:360px;overflow:hidden;border:1px solid rgba(255,255,255,.16);border-radius:24px;background:#080c09;box-shadow:0 28px 90px rgba(0,0,0,.58);isolation:isolate}.kx-story-viewer-image{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;background:#050706;z-index:-1}.kx-story-viewer-shade{position:absolute;inset:0;z-index:-1;pointer-events:none;background:linear-gradient(180deg,rgba(0,0,0,.76),transparent 24%,transparent 66%,rgba(0,0,0,.82))}.kx-story-progress{position:absolute;top:12px;left:13px;right:13px;display:flex;gap:4px;z-index:3}.kx-story-progress-segment{height:3px;min-width:0;flex:1;overflow:hidden;border-radius:99px;background:rgba(255,255,255,.34)}.kx-story-progress-segment.is-viewed{background:#fff}.kx-story-viewer-top,.kx-story-viewer-bottom{position:absolute;left:14px;right:14px;display:flex;align-items:center;gap:10px;color:#fff;z-index:2}.kx-story-viewer-top{top:24px}.kx-story-viewer-bottom{bottom:16px;align-items:flex-end;justify-content:space-between}.kx-story-viewer-owner{min-width:0;overflow:hidden;font-size:.82rem;font-weight:800;text-overflow:ellipsis;white-space:nowrap}.kx-story-viewer-count{margin-left:auto;color:rgba(255,255,255,.76);font-size:.68rem;font-weight:700;white-space:nowrap}.kx-story-viewer-caption{max-width:70%;font-size:.84rem;line-height:1.4;overflow-wrap:anywhere}.kx-story-viewer-nav{display:flex;gap:7px}.kx-story-control{display:grid;width:40px;height:40px;flex:0 0 40px;place-items:center;border:1px solid rgba(255,255,255,.34);border-radius:50%;background:rgba(8,12,10,.48);color:#fff;font-size:1rem;backdrop-filter:blur(10px);cursor:pointer;transition:transform .15s ease,background .15s ease}.kx-story-control:hover{transform:scale(1.06);background:rgba(255,255,255,.2)}.kx-story-control:focus-visible{outline:2px solid #fff;outline-offset:3px}.kx-story-control[hidden]{display:none!important}
    .kx-story-editor-card{display:grid;grid-template-columns:minmax(180px,300px) minmax(230px,310px);gap:18px;width:min(100%,660px);max-height:min(92vh,760px);overflow:auto;padding:17px;border:1px solid rgba(255,255,255,.16);border-radius:20px;background:#101a13;color:#eef8f0;box-shadow:0 24px 80px rgba(0,0,0,.5)}.kx-story-editor-preview{position:relative;aspect-ratio:9/16;overflow:hidden;border-radius:14px;background:#050806}.kx-story-editor-preview img{width:100%;height:100%;object-fit:cover;transform-origin:center;transition:filter .18s,transform .18s}.kx-story-editor-controls{display:flex;flex-direction:column;gap:13px;min-width:0}.kx-story-editor-controls h3{margin:0;font-size:1rem}.kx-story-edit-actions{display:flex;gap:8px;flex-wrap:wrap}.kx-story-filter{padding:7px 10px;border:1px solid rgba(255,255,255,.15);border-radius:999px;background:transparent;color:#eaf4ec;font-size:.7rem}.kx-story-filter[aria-pressed="true"]{border-color:#5cdd7d;background:rgba(69,218,112,.15);color:#8cf5a9}.kx-story-editor-controls input[type=range]{width:100%;accent-color:#4bdc78}.kx-story-editor-actions{display:flex;gap:8px;margin-top:auto}.kx-story-editor-actions button{flex:1;padding:9px 11px;border:1px solid rgba(255,255,255,.14);border-radius:9px;background:rgba(255,255,255,.06);color:#fff;font-weight:750;font-size:.73rem}.kx-story-editor-actions .primary{background:#58dc77;color:#092414;border-color:transparent}
    .kx-story-review-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:10px;margin-top:15px}
    .kx-story-review-card{display:flex;align-items:center;gap:12px;min-width:0;padding:10px;border:1px solid rgba(255,255,255,.1);border-radius:14px;background:rgba(5,12,9,.28)}
    .kx-story-review-image{width:58px;height:72px;flex:0 0 58px;object-fit:cover;border-radius:9px;background:#101b14}
    .kx-story-review-copy{min-width:0;flex:1}.kx-story-review-copy strong{display:block;color:#f0f8f2;font-size:.75rem}.kx-story-review-copy p{margin:4px 0;color:rgba(230,245,235,.62);font-size:.68rem;overflow-wrap:anywhere}
    .kx-story-status{display:inline-flex;align-items:center;gap:5px;padding:4px 8px;border-radius:999px;background:rgba(251,191,36,.12);color:#f7d778;font-size:.63rem;font-weight:800}
    .kx-story-status.rejected{background:rgba(239,68,68,.12);color:#ffaaa4}
    body.light-mode .kx-story-review-card{background:#fff;border-color:#dce8df}body.light-mode .kx-story-review-copy strong{color:#203729}body.light-mode .kx-story-review-copy p{color:#617368}
    body.kx-theme-campaign .kx-story-review-card{background:rgba(255,255,255,.92);border-color:rgba(32,109,54,.18)}body.kx-theme-campaign .kx-story-review-copy strong{color:#14271b}body.kx-theme-campaign .kx-story-review-copy p{color:#526b58}body.kx-theme-campaign .kx-story-hint{color:#536b59}
    body.light-mode .kx-stories-panel{background:linear-gradient(120deg,#effaf1,#fff);border-color:#dcebe0}body.light-mode .kx-story-caption{background:#fff;color:#18311f;border-color:#d9e4dc}body.light-mode .kx-story-hint{color:#68776d}body.light-mode .kx-stories-head h2{color:#18291e}body.light-mode .kx-stories-head p{color:#64766b}body.light-mode .kx-story-owner,body.light-mode .kx-story-create-caption{color:#26392d}body.kx-theme-campaign .kx-stories-panel{background:linear-gradient(120deg,#f0f9f1,#fff);border-color:#cfe2d2}body.kx-theme-campaign .kx-stories-head h2,body.kx-theme-campaign .kx-story-owner,body.kx-theme-campaign .kx-story-create-caption{color:#203328}body.kx-theme-campaign .kx-stories-head p{color:#52645a}body.kx-theme-campaign .kx-story-create-inner{color:#176b32;background:#eaf6ec}
    @media(max-width:620px){.kx-stories-panel{padding:11px}.kx-stories-row{gap:9px}.kx-story-card,.kx-story-create-wrap{flex-basis:61px;width:61px;min-width:61px}.kx-story-avatar-stack{width:56px;height:56px}.kx-story-ring,.kx-story-create{width:56px;height:56px}.kx-story-create-inner{width:50px;height:50px}.kx-story-add-badge{width:23px;height:23px;min-width:23px;min-height:23px;aspect-ratio:1;right:-1px;bottom:-1px}.kx-story-owner,.kx-story-create-caption{width:61px;font-size:.6rem}.kx-story-composer{align-items:flex-start;flex-wrap:wrap}.kx-story-composer-fields{flex-basis:calc(100% - 55px)}.kx-story-submit{margin-left:auto}.kx-story-editor-card{grid-template-columns:minmax(0,1fr);gap:11px;padding:12px;width:min(100%,360px)}.kx-story-editor-preview{width:min(100%,200px);max-height:40vh;aspect-ratio:9/16;margin:auto}.kx-story-editor-controls{gap:8px}.kx-story-editor-controls h3{font-size:.9rem}.kx-story-viewer{padding:0}.kx-story-viewer-card{width:100%;height:100dvh;max-height:100dvh;min-height:0;border:0;border-radius:0}.kx-story-viewer-top{top:max(26px,env(safe-area-inset-top))}.kx-story-viewer-bottom{bottom:max(18px,env(safe-area-inset-bottom))}.kx-story-control{width:42px;height:42px;flex-basis:42px}}
    @media(max-width:760px){.kx-welcome-panel{align-items:flex-start;flex-direction:column;gap:17px;border-radius:19px}.kx-welcome-side{justify-content:flex-start}.kx-welcome-pill{padding:8px 10px;font-size:.72rem}.kx-welcome-contact{width:100%}.kx-welcome-logo{width:54px;height:54px;flex-basis:54px;border-radius:17px}.kx-welcome-logo img{width:41px;height:41px}}
    @media(prefers-reduced-motion:reduce){.kx-welcome-contact{transition:none}}

    /* ===== Cards ===== */
    .kx-card {
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.07);
        border-radius: 20px;
        transition: border-color 0.28s ease, box-shadow 0.28s ease;
        position: relative;
        overflow: hidden;
    }
    .kx-card::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, rgba(255,255,255,0.02) 0%, transparent 60%);
        pointer-events: none;
        border-radius: 20px;
    }
    .kx-card:hover { border-color: rgba(0,204,0,0.18); box-shadow: 0 10px 36px rgba(0,0,0,0.32); }
    body.light-mode .kx-card { background: #fff; border-color: rgba(0,0,0,0.07); box-shadow: 0 2px 14px rgba(0,0,0,0.05); }
    body.light-mode .kx-card:hover { border-color: rgba(0,153,0,0.2); box-shadow: 0 8px 24px rgba(0,0,0,0.1); }

    /* ===== Dashboard Header ===== */
    .kx-db-head { margin-bottom: 32px; padding-bottom: 24px; border-bottom: 1px solid rgba(255,255,255,0.06); }
    body.light-mode .kx-db-head { border-color: rgba(0,0,0,0.07); }
    .kx-db-label { font-size: 0.75rem; color: rgba(255,255,255,0.38); letter-spacing: 0.6px; text-transform: uppercase; font-weight: 500; margin-bottom: 4px; }
    body.light-mode .kx-db-label { color: rgba(0,0,0,0.38); }
    /* AI insight text colours */
    #ai-insight-text { color: rgba(255,255,255,.72); }
    body.light-mode #ai-insight-text { color: #1a2e1a !important; }
    body.light-mode #ai-insight-text * { color: #1a2e1a !important; }
    .ai-insight-unavailable { color: rgba(255,255,255,.3); }
    body.light-mode .ai-insight-unavailable { color: rgba(0,0,0,.4) !important; }
    .kx-db-name { font-size: clamp(1.5rem,3.5vw,2.3rem); font-weight: 800; color: #fff; margin: 0 0 12px; line-height: 1.15; }
    body.light-mode .kx-db-name { color: #0a1a0a; }
    .kx-db-badge { display:inline-flex; align-items:center; gap:5px; font-size:0.7rem; font-weight:600; padding:4px 11px; border-radius:20px; }
    .kx-db-badge-ok  { background:rgba(0,204,0,0.12); border:1px solid rgba(0,204,0,0.28); color:#00cc00; }
    .kx-db-badge-warn{ background:rgba(255,165,0,0.12); border:1px solid rgba(255,165,0,0.28); color:#ffa500; }

    /* ===== KYC Banner ===== */
    .kx-kyc-banner { background:linear-gradient(135deg,rgba(255,140,0,0.12) 0%,rgba(255,100,0,0.08) 100%); border:1.5px solid rgba(255,140,0,0.35); border-radius:14px; padding:1rem 1.25rem; animation:kx-pulse-border 2.5s ease-in-out infinite; }
    @keyframes kx-pulse-border { 0%,100% { border-color:rgba(255,140,0,0.35); } 50% { border-color:rgba(255,140,0,0.7); } }
    .kx-kyc-icon { width:44px;height:44px;border-radius:12px;background:rgba(255,140,0,0.15);display:flex;align-items:center;justify-content:center;font-size:1.3rem;color:#ffa040;flex-shrink:0; }
    .kx-kyc-title { font-size:0.9rem;font-weight:700;color:#ffb347;margin-bottom:2px; }
    .kx-kyc-sub { font-size:0.77rem;color:rgba(255,255,255,0.55);line-height:1.4; }
    .kx-kyc-btn { display:inline-flex;align-items:center;background:rgba(255,140,0,0.18);border:1px solid rgba(255,140,0,0.45);color:#ffb347;font-size:0.78rem;font-weight:700;padding:8px 16px;border-radius:10px;text-decoration:none;white-space:nowrap;transition:all .2s; }
    .kx-kyc-btn:hover { background:rgba(255,140,0,0.3);color:#ffd080;border-color:rgba(255,160,0,0.7); }
    @media(max-width:576px) { .kx-kyc-btn { width:100%;justify-content:center;margin-top:.5rem; } }

    /* ===== Balance Card ===== */
    .kx-balance-card {
        background: linear-gradient(135deg, rgba(0,70,0,0.65) 0%, rgba(0,30,0,0.9) 100%);
        border: 1px solid rgba(0,204,0,0.2);
        border-radius: 22px;
        padding: 28px;
        position: relative;
        overflow: hidden;
        height: 100%;
    }
    .kx-balance-card::before { content:''; position:absolute; top:-60px; right:-60px; width:200px; height:200px; background:radial-gradient(circle,rgba(0,204,0,0.14),transparent 70%); border-radius:50%; pointer-events:none; }
    .kx-balance-card::after  { content:''; position:absolute; bottom:-40px; left:-40px; width:150px; height:150px; background:radial-gradient(circle,rgba(0,204,0,0.08),transparent 70%); border-radius:50%; pointer-events:none; }
    body.light-mode .kx-balance-card { background:linear-gradient(135deg,#e8f5e8 0%,#d4ecd4 100%); border-color:rgba(0,153,0,0.22); }
    .kx-balance-label { font-size:0.75rem; color:rgba(255,255,255,0.45); text-transform:uppercase; letter-spacing:0.8px; font-weight:600; margin-bottom:6px; }
    body.light-mode .kx-balance-label { color:rgba(0,80,0,0.55); }
    .kx-balance-amount { font-size:clamp(1.65rem,4vw,2.6rem); font-weight:800; color:#fff; line-height:1; margin-bottom:4px; }
    body.light-mode .kx-balance-amount { color:#0a2a0a; }
    .kx-balance-sub { font-size:0.75rem; color:rgba(255,255,255,0.3); }
    body.light-mode .kx-balance-sub { color:rgba(0,80,0,0.4); }
    .kx-balance-activity-link{position:relative;z-index:2;display:inline-flex;align-items:center;gap:5px;padding:4px 9px;border:1px solid rgba(0,204,0,.25);border-radius:99px;background:rgba(0,204,0,.1);color:#70e890;text-decoration:none;font-weight:700;transition:transform .18s ease,background .18s ease}
    .kx-balance-activity-link:hover{transform:translateY(-1px);background:rgba(0,204,0,.2);color:#a5ffba}
    body.light-mode .kx-balance-activity-link{color:#087a27;background:rgba(0,140,30,.08);border-color:rgba(0,120,30,.22)}
    .kx-usd-equiv {
        display:inline-flex; align-items:center; gap:.25rem;
        background:rgba(0,204,0,0.08); border:1px solid rgba(0,204,0,0.18);
        color:#4ade80; border-radius:20px; padding:.1rem .55rem;
        font-size:.7rem; font-weight:700; cursor:help;
    }
    body.light-mode .kx-usd-equiv { color:#007a0c; background:rgba(0,120,0,.08); border-color:rgba(0,120,0,.2); }
    .kx-bal-actions { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin-top:1rem; position:relative; z-index:1; }
    @media(max-width:400px){ .kx-bal-actions { grid-template-columns:1fr 1fr; } .kx-bal-actions a:last-child { grid-column:1/-1; } }
    .kx-bal-btn { display:flex; align-items:center; justify-content:center; gap:6px; font-size:0.82rem; font-weight:600; padding:11px 10px; border-radius:14px; text-decoration:none !important; transition:all 0.22s ease; cursor:pointer; white-space:nowrap; position:relative; z-index:1; }
    .kx-bal-btn i { font-size:1rem; flex-shrink:0; }
    .kx-bal-dep { background:rgba(0,136,204,0.2); border:1px solid rgba(0,136,204,0.3); color:#3ab5e5 !important; }
    .kx-bal-dep:hover { background:rgba(0,136,204,0.35); color:#fff !important; transform:translateY(-2px); }
    .kx-bal-wd  { background:rgba(251,191,36,0.15); border:1px solid rgba(251,191,36,0.28); color:#fbbf24 !important; }
    .kx-bal-wd:hover  { background:rgba(251,191,36,0.28); color:#fff !important; transform:translateY(-2px); }
    .kx-bal-send { background:rgba(0,204,0,0.12); border:1px solid rgba(0,204,0,0.3); color:#00cc00 !important; }
    .kx-bal-send:hover { background:rgba(0,204,0,0.28); color:#fff !important; transform:translateY(-2px); }

    /* ===== Stat Mini Cards ===== */
    .kx-stat { padding: 20px 22px; }
    .kx-stats-grid { min-width:0; }
    .kx-activity-grid { display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px; }
    .kx-activity-item { display:flex;align-items:flex-start;gap:12px;min-width:0;padding:13px;border:1px solid rgba(255,255,255,.07);border-radius:14px;background:rgba(255,255,255,.025); }
    .kx-activity-icon { width:38px;height:38px;flex:0 0 38px;display:grid;place-items:center;border-radius:12px;background:rgba(0,204,0,.12);color:#54df78;font-size:1rem; }
    .kx-activity-copy { min-width:0;flex:1; }
    .kx-activity-title { color:#eef8f0;font-size:.84rem;font-weight:750;line-height:1.35; }
    .kx-activity-detail { color:rgba(255,255,255,.52);font-size:.73rem;line-height:1.45;overflow-wrap:anywhere;margin-top:3px; }
    .kx-activity-meta { display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-top:7px;color:rgba(255,255,255,.38);font-size:.67rem; }
    .kx-activity-status { display:inline-flex;padding:3px 8px;border-radius:99px;background:rgba(255,255,255,.07);color:#c8d6cc;font-weight:700;text-transform:capitalize; }
    .kx-activity-amount { color:#c7f6d0;font-size:.79rem;font-weight:800;white-space:nowrap;margin-left:auto; }
    .kx-activity-values { display:flex;flex-wrap:wrap;gap:6px 12px;margin-top:7px;color:rgba(255,255,255,.66);font-size:.7rem; }
    .kx-activity-values strong { color:#edf8ef;font-weight:750; }
    .kx-activity-effect { display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:99px;background:rgba(255,255,255,.06);font-weight:700; }
    .kx-activity-effect.is-in { color:#5be28b;background:rgba(0,204,80,.1); }
    .kx-activity-effect.is-out { color:#ffbd6b;background:rgba(251,146,60,.1); }
    body.light-mode .kx-activity-values { color:#637268; }
    body.light-mode .kx-activity-values strong { color:#203126; }
    body.light-mode .kx-activity-item { background:#fff;border-color:rgba(0,0,0,.08); }
    body.light-mode .kx-activity-title { color:#142319; }
    body.light-mode .kx-activity-detail,body.light-mode .kx-activity-meta { color:#66736a; }
    @media(max-width:575.98px){.kx-stat{padding:15px 14px}.kx-stat-icon{width:38px;height:38px;margin-bottom:10px}.kx-stat-val{font-size:1.15rem}.kx-activity-grid{grid-template-columns:minmax(0,1fr)}.kx-activity-item{padding:11px}.kx-activity-amount{font-size:.74rem}}
    .kx-stat-icon { width:44px; height:44px; border-radius:13px; display:flex; align-items:center; justify-content:center; font-size:1.18rem; margin-bottom:14px; }
    .kx-stat-icon-g { background:rgba(0,204,0,0.12); color:#00cc00; }
    .kx-stat-icon-b { background:rgba(0,136,204,0.12); color:#0088cc; }
    .kx-stat-icon-a { background:rgba(251,191,36,0.12); color:#fbbf24; }
    .kx-stat-icon-p { background:rgba(147,51,234,0.12); color:#9333ea; }
    .kx-stat-label { font-size:0.72rem; color:rgba(255,255,255,0.38); text-transform:uppercase; letter-spacing:0.6px; font-weight:500; margin-bottom:4px; }
    body.light-mode .kx-stat-label { color:rgba(0,0,0,0.38); }
    .kx-stat-val { font-size:1.3rem; font-weight:800; color:#fff; }
    body.light-mode .kx-stat-val { color:#0a1a0a; }

    /* ===== Quick Actions ===== */
    .kx-quick { display:grid; grid-template-columns:repeat(6,1fr); gap:12px; }
    .kx-qbtn {
        display:flex; flex-direction:column; align-items:center; gap:9px;
        padding:18px 10px; border-radius:18px;
        font-size:0.76rem; font-weight:600;
        text-decoration:none !important; transition:all 0.25s ease;
        background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.07);
        cursor:pointer; color:rgba(255,255,255,0.72) !important;
    }
    button.kx-qbtn { width:100%; font-family:inherit; }
    .kx-qbtn.kx-coming-soon { opacity:.76; }
    .kx-qbtn.kx-coming-soon small { color:#93a3b2; font-size:.65rem; font-weight:500; margin-top:-6px; }
    body.light-mode .kx-qbtn { background:#fff; border-color:rgba(0,0,0,0.07); color:#1a2a1a !important; }
    .kx-qbtn:hover { transform:translateY(-3px); box-shadow:0 10px 28px rgba(0,0,0,0.3); color:#fff !important; }
    body.light-mode .kx-qbtn:hover { box-shadow:0 8px 20px rgba(0,0,0,0.1); border-color:rgba(0,120,0,0.2); }
    .kx-qicon { width:46px; height:46px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:1.2rem; transition:transform 0.25s ease; }
    .kx-qbtn:hover .kx-qicon { transform:scale(1.1); }
    .kx-qi-buy  .kx-qicon { background:rgba(0,204,0,0.12); color:#00cc00; }
    .kx-qi-sell .kx-qicon { background:rgba(239,68,68,0.12); color:#ef4444; }
    .kx-qi-dep  .kx-qicon { background:rgba(0,136,204,0.12); color:#0e9cda; }
    .kx-qi-wd   .kx-qicon { background:rgba(251,191,36,0.12); color:#fbbf24; }
    .kx-qi-hist .kx-qicon { background:rgba(147,51,234,0.12); color:#9333ea; }
    .kx-qi-ref  .kx-qicon { background:rgba(236,72,153,0.12); color:#ec4899; }

    /* ===== Tables ===== */
    .kx-db-tbl { width:100%; border-collapse:separate; border-spacing:0; }
    .kx-db-tbl th { font-size:0.7rem; text-transform:uppercase; letter-spacing:0.7px; color:rgba(255,255,255,0.32); font-weight:600; padding:11px 16px; border-bottom:1px solid rgba(255,255,255,0.06); white-space:nowrap; }
    body.light-mode .kx-db-tbl th { color:rgba(0,0,0,0.35); border-color:rgba(0,0,0,0.07); }
    .kx-db-tbl td { padding:14px 16px; font-size:0.85rem; color:rgba(255,255,255,0.72); border-bottom:1px solid rgba(255,255,255,0.04); vertical-align:middle; white-space:nowrap; }
    body.light-mode .kx-db-tbl td { color:#2a3a2a; border-color:rgba(0,0,0,0.05); }
    .kx-db-tbl tbody tr:hover td { background:rgba(0,204,0,0.04); }
    body.light-mode .kx-db-tbl tbody tr:hover td { background:rgba(0,100,0,0.04); }
    .kx-db-tbl tbody tr:last-child td { border-bottom:none; }
    .kx-rate-buy  { color:#00cc00 !important; font-weight:600; }
    .kx-rate-sell { color:#ef4444 !important; font-weight:600; }
    .kx-coin-row  { display:flex; align-items:center; gap:8px; }
    .kx-coin-row img { width:26px; height:26px; border-radius:50%; flex-shrink:0; }

    /* ===== Live Price Rows ===== */
    .kx-pr-row { display:flex; align-items:center; gap:12px; padding:11px 14px; border-radius:12px; transition:background 0.22s ease; }
    .kx-pr-row:hover { background:rgba(0,204,0,0.05); }
    body.light-mode .kx-pr-row:hover { background:rgba(0,80,0,0.04); }
    .kx-pr-img { width:34px; height:34px; border-radius:50%; flex-shrink:0; }
    .kx-pr-sym  { font-size:0.88rem; font-weight:700; color:#fff; }
    body.light-mode .kx-pr-sym { color:#0a1a0a; }
    .kx-pr-name { font-size:0.68rem; color:rgba(255,255,255,0.34); }
    body.light-mode .kx-pr-name { color:rgba(0,0,0,0.36); }
    .kx-pr-usd  { font-size:0.9rem; font-weight:700; color:#fff; white-space:nowrap; }
    body.light-mode .kx-pr-usd { color:#0a1a0a; }
    .kx-pr-chg  { font-size:0.7rem; font-weight:600; padding:2px 7px; border-radius:6px; white-space:nowrap; }
    .kx-pr-up { color:#00cc00; background:rgba(0,204,0,0.1); }
    .kx-pr-dn { color:#ef4444; background:rgba(239,68,68,0.1); }

    /* ===== Transaction Badges ===== */
    .kx-tx-badge { display:inline-flex; align-items:center; gap:4px; font-size:0.7rem; font-weight:600; padding:3px 9px; border-radius:8px; text-transform:capitalize; }
    .kx-tx-buy  { background:rgba(0,204,0,0.12); color:#00cc00; }
    .kx-tx-sell { background:rgba(239,68,68,0.12); color:#ef4444; }
    .kx-tx-wd   { background:rgba(251,191,36,0.12); color:#fbbf24; }
    .kx-tx-dep  { background:rgba(0,136,204,0.12); color:#0e9cda; }
    .kx-tx-other{ background:rgba(255,255,255,0.07); color:rgba(255,255,255,0.5); }
    .kx-status  { display:inline-block; font-size:0.7rem; font-weight:600; padding:3px 9px; border-radius:20px; text-transform:capitalize; }
    .kx-status-pending  { background:rgba(251,191,36,0.12); color:#fbbf24; }
    .kx-status-approved,.kx-status-completed { background:rgba(0,204,0,0.12); color:#00cc00; }
    .kx-status-rejected,.kx-status-failed    { background:rgba(239,68,68,0.12); color:#ef4444; }

    /* ===== Scrollable Table ===== */
    .kx-tx-scroll { overflow-x:auto; overflow-y:auto; max-height:340px; border-radius:0 0 14px 14px; }
    .kx-tx-scroll::-webkit-scrollbar { width:4px; height:4px; }
    .kx-tx-scroll::-webkit-scrollbar-track { background:transparent; }
    .kx-tx-scroll::-webkit-scrollbar-thumb { background:rgba(0,204,0,0.25); border-radius:4px; }

    /* ===== Section Title ===== */
    .kx-sec-title { font-size:1rem; font-weight:700; color:#fff; display:flex; align-items:center; gap:9px; flex-wrap:wrap; }
    body.light-mode .kx-sec-title { color:#0a1a0a; }
    .kx-sec-title i { color:#00cc00; font-size:1rem; }
    .kx-sec-tag { font-size:0.68rem; background:rgba(0,204,0,0.1); border:1px solid rgba(0,204,0,0.2); color:#00cc00; padding:3px 9px; border-radius:20px; font-weight:600; }

    /* ===== Inputs ===== */
    .kx-db-inp { background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.1); border-radius:10px; color:#fff; font-size:0.82rem; padding:8px 14px; transition:border-color 0.22s,box-shadow 0.22s; outline:none; font-family:'Poppins',sans-serif; }
    .kx-db-inp:focus { border-color:rgba(0,204,0,0.42); box-shadow:0 0 0 3px rgba(0,204,0,0.08); }
    body.light-mode .kx-db-inp { background:#f8fdf8; border-color:rgba(0,0,0,0.1); color:#1a2a1a; }
    .kx-db-inp::placeholder { color:rgba(255,255,255,0.28); }
    body.light-mode .kx-db-inp::placeholder { color:rgba(0,0,0,0.28); }

    /* ===== Mode / Notif Buttons ===== */
    .kx-hbtn { width:40px; height:40px; background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.1); border-radius:12px; display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:1rem; color:rgba(255,255,255,0.58); transition:all 0.22s ease; flex-shrink:0; outline:none; }
    .kx-hbtn:hover { background:rgba(255,255,255,0.12); color:#fff; }
    body.light-mode .kx-hbtn { background:#fff; border-color:rgba(0,0,0,0.1); color:#1a2a1a; }
    .kx-notif-dot { position:absolute; top:7px; right:7px; width:7px; height:7px; background:#00cc00; border-radius:50%; border:2px solid #060e06; display:none; }
    body.light-mode .kx-notif-dot { border-color:#f2f7f2; }

    /* ===== View More Button ===== */
    .kx-btn-more { display:inline-flex; align-items:center; gap:7px; background:transparent; border:1.5px solid rgba(0,204,0,0.35); color:#00cc00 !important; text-decoration:none !important; padding:9px 22px; border-radius:50px; font-weight:600; font-size:0.85rem; transition:all 0.25s ease; }
    .kx-btn-more:hover { background:rgba(0,204,0,0.1); border-color:#00cc00; transform:translateY(-1px); }

    /* ===== Skeletons ===== */
    .kx-skel { background:rgba(255,255,255,0.06); border-radius:8px; animation:kxSkel 1.4s ease-in-out infinite; }
    body.light-mode .kx-skel { background:rgba(0,0,0,0.06); }
    @keyframes kxSkel { 0%,100%{opacity:0.45} 50%{opacity:0.85} }
    @keyframes kx-pulse { 0%,100%{opacity:0.6} 50%{opacity:1} }

    /* First visit dashboard guide */
    .kx-tour-trigger { display:inline-flex;align-items:center;gap:7px;padding:8px 13px;border:1px solid rgba(0,204,0,.28);border-radius:999px;background:rgba(0,204,0,.08);color:#8df58d;font:600 .76rem 'Poppins',sans-serif;transition:all .2s ease; }
    .kx-tour-trigger:hover { background:rgba(0,204,0,.16);color:#fff;transform:translateY(-1px); }
    body.light-mode .kx-tour-trigger { color:#087b18;background:rgba(0,153,0,.07); }
    #kxDashboardTour { position:fixed;inset:0;z-index:20000;display:none; }
    #kxDashboardTour.is-open { display:block; }
    #kxDashboardTour::before { content:'';position:absolute;inset:0;z-index:0; }
    .kx-tour-mask { position:absolute;inset:0;z-index:1;width:100%;height:100%;pointer-events:none; }
    .kx-tour-tip { position:fixed;z-index:20003;width:min(360px,calc(100vw - 32px));max-height:min(560px,calc(100dvh - 32px));overflow-y:auto;padding:20px;border:1px solid rgba(130,255,150,.22);border-radius:20px;background:linear-gradient(145deg,#142018,#0b120d);color:#f2fff3;box-shadow:0 24px 80px rgba(0,0,0,.55);animation:kxTourEnter .28s cubic-bezier(.2,.8,.2,1) both; }
    body.light-mode .kx-tour-tip { background:linear-gradient(145deg,#fff,#f2faf3);color:#142318;border-color:rgba(0,130,20,.2);box-shadow:0 24px 80px rgba(20,60,20,.22); }
    .kx-tour-tip.is-centered { position:fixed;top:50%;left:50%;transform:translate(-50%,-50%); }
    .kx-tour-eyebrow { display:flex;align-items:center;gap:8px;color:#75e987;font-size:.67rem;font-weight:700;letter-spacing:.11em;text-transform:uppercase;margin-bottom:9px; }
    body.light-mode .kx-tour-eyebrow { color:#11852a; }
    .kx-tour-eyebrow i { font-size:1rem; }
    .kx-tour-title { margin:0 0 7px;font-size:1.13rem;font-weight:700;letter-spacing:-.02em; }
    .kx-tour-copy { margin:0;color:rgba(235,247,236,.68);font-size:.83rem;line-height:1.65; }
    body.light-mode .kx-tour-copy { color:#526557; }
    .kx-tour-progress { display:flex;gap:5px;margin:17px 0 15px; }
    .kx-tour-progress span { height:4px;flex:1;border-radius:5px;background:rgba(255,255,255,.1);transition:background .2s,transform .2s; }
    body.light-mode .kx-tour-progress span { background:rgba(0,0,0,.1); }
    .kx-tour-progress span.is-active,.kx-tour-progress span.is-done { background:#00cc4a; }
    .kx-tour-progress span.is-active { transform:scaleY(1.5); }
    .kx-tour-never { display:flex;align-items:center;gap:8px;margin:0 0 14px;color:#b9c7bd;font-size:.78rem;cursor:pointer; }
    .kx-tour-never input { accent-color:#00cc4a;width:16px;height:16px; }
    body.light-mode .kx-tour-never { color:#45534a; }
    .kx-tour-footer { display:flex;align-items:center;gap:9px; }
    .kx-tour-step-count { margin-right:auto;color:rgba(235,247,236,.45);font-size:.7rem;font-weight:600; }
    body.light-mode .kx-tour-step-count { color:#78877b; }
    .kx-tour-button { border:1px solid rgba(255,255,255,.12);border-radius:11px;padding:9px 12px;background:rgba(255,255,255,.05);color:inherit;font:600 .75rem 'Poppins',sans-serif;transition:all .18s; }
    body.light-mode .kx-tour-button { border-color:rgba(0,0,0,.12);background:#fff; }
    .kx-tour-button:hover { transform:translateY(-1px);border-color:rgba(0,204,70,.45); }
    .kx-tour-button:disabled { opacity:.4;cursor:not-allowed;transform:none; }
    .kx-tour-button-primary { background:linear-gradient(135deg,#00c83d,#078d29);color:#031306;border-color:transparent;font-weight:700;min-width:82px; }
    .kx-tour-highlight { position:relative!important;z-index:20001!important;outline:2px solid rgba(86,255,119,.92)!important;outline-offset:5px!important;border-radius:16px!important;animation:kxTourGlow 1.7s ease-in-out infinite; }
    body.kx-tour-running .kx-tour-highlight { pointer-events:none!important; }
    @keyframes kxTourGlow { 0%,100%{filter:drop-shadow(0 0 0 rgba(0,255,74,0))} 50%{filter:drop-shadow(0 0 9px rgba(0,255,74,.52))} }
    @keyframes kxTourEnter { from{opacity:0;translate:0 9px} to{opacity:1;translate:0 0} }
    @media(max-width:575.98px) { .kx-tour-tip{padding:17px;border-radius:17px}.kx-tour-footer{gap:6px;flex-wrap:wrap}.kx-tour-step-count{order:-1;width:100%;margin:0 0 2px}.kx-tour-title{font-size:1.03rem}.kx-tour-copy{font-size:.78rem}.kx-tour-button{padding:9px 10px} }
    @media(prefers-reduced-motion:reduce) { .kx-tour-tip,.kx-tour-highlight{animation:none!important;transition:none!important} }

    /* ===== Notification Dropdown ===== */
    .kx-dropdown { background:#0f1e0f; border:1px solid rgba(255,255,255,0.08); border-radius:16px; padding:8px; min-width:300px; max-width:340px; box-shadow:0 16px 48px rgba(0,0,0,0.5); max-height:420px; overflow-y:auto; }
    body.light-mode .kx-dropdown { background:#fff; border-color:rgba(0,0,0,0.08); box-shadow:0 8px 28px rgba(0,0,0,0.12); }
    .kx-notif-item { display:flex; align-items:flex-start; gap:10px; padding:10px 12px; border-radius:10px; font-size:0.82rem; color:rgba(255,255,255,0.72); border:none; background:none; transition:background 0.2s; width:100%; }
    .kx-notif-item:hover { background:rgba(255,255,255,0.05) !important; }
    body.light-mode .kx-notif-item { color:#1a2a1a; }
    body.light-mode .kx-notif-unread { background:rgba(0,153,0,0.06) !important; }

    /* ===== Responsive ===== */
    @media (max-width:991.98px) { .kx-quick { grid-template-columns:repeat(3,1fr); } }
    @media (max-width:575.98px) {
        .kx-db { padding:18px 0 50px; }
        .kx-quick { grid-template-columns:repeat(3,1fr); gap:8px; }
        .kx-qbtn { padding:14px 8px; font-size:0.7rem; }
        .kx-qicon { width:40px; height:40px; font-size:1.05rem; }
        .kx-balance-amount { font-size:1.65rem; }
        .kx-sec-title { flex-direction:column; align-items:flex-start; gap:8px; }
    }
.kx-dashboard-stacks{display:flex;flex-direction:column;gap:0}.kx-stack-toolbar{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:15px 18px;border:1px solid rgba(95,220,136,.16);border-radius:16px;background:linear-gradient(110deg,rgba(13,43,26,.72),rgba(15,24,30,.78))}.kx-stack-eyebrow{color:#59df84;text-transform:uppercase;font-size:.63rem;font-weight:850;letter-spacing:.14em}.kx-stack-toolbar-title{font-size:.9rem;font-weight:800;color:#edf7f0;margin-top:2px}.kx-stack-toolbar-copy{color:rgba(230,245,235,.48);font-size:.72rem;margin-top:2px}.kx-stack-button{display:inline-flex;align-items:center;gap:7px;border:1px solid rgba(255,255,255,.13);border-radius:10px;padding:9px 12px;background:rgba(255,255,255,.045);color:#eaf5ed;font-size:.74rem;font-weight:750}.kx-stack-button:hover{border-color:rgba(74,222,128,.46);background:rgba(74,222,128,.09)}.kx-stack-button.kx-stack-save{background:linear-gradient(135deg,#22c55e,#0c9b43);color:#06160b;border-color:transparent}.kx-stack-visibility{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:8px;padding:14px;border:1px solid rgba(255,255,255,.08);border-radius:15px;background:rgba(6,13,10,.38)}.kx-stack-check{display:flex;align-items:center;gap:9px;padding:9px 10px;border:1px solid rgba(255,255,255,.075);border-radius:10px;color:#cfddd4;font-size:.74rem;cursor:pointer}.kx-stack-check input{accent-color:#20c55a}.kx-dashboard-stacks.is-editing [data-dashboard-stack]{position:relative;border-style:dashed!important;border-color:rgba(74,222,128,.38)!important;cursor:grab}.kx-dashboard-stacks.is-editing [data-dashboard-stack]:active{cursor:grabbing}.kx-stack-card-tools{display:flex;justify-content:flex-end;gap:5px;margin:-3px 0 10px}.kx-stack-tool{width:30px;height:29px;display:grid;place-items:center;border:1px solid rgba(255,255,255,.12);border-radius:8px;background:rgba(255,255,255,.06);color:#e2f1e7}.kx-stack-drag{cursor:grab}.kx-dashboard-stacks [data-dashboard-stack][hidden]{display:none!important}.kx-dashboard-stacks.is-editing [data-dashboard-stack].is-dragging{opacity:.42;transform:scale(.99)}body.light-mode .kx-stack-toolbar{background:linear-gradient(110deg,#f0faf2,#fff);border-color:#d8ebdc}body.light-mode .kx-stack-toolbar-title{color:#17251c}body.light-mode .kx-stack-toolbar-copy{color:#64766b}body.light-mode .kx-stack-button{color:#26392d;border-color:#d8e2da;background:#fff}body.light-mode .kx-stack-visibility{background:#f8fbf8;border-color:#dce8df}body.light-mode .kx-stack-check{color:#26392d;border-color:#e0e9e2}body.light-mode .kx-stack-tool{color:#24372b;background:#fff;border-color:#dce8df}@media(max-width:620px){.kx-stack-toolbar{align-items:flex-start;flex-direction:column}.kx-stack-toolbar>div:last-child{width:100%;display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))}.kx-stack-button{justify-content:center;padding:9px 7px}.kx-stack-visibility{grid-template-columns:1fr 1fr}}@media(prefers-reduced-motion:reduce){.kx-stack-button,.kx-stack-tool{transition:none!important}}
.kx-windows-promo{display:flex;align-items:center;gap:1rem;margin:0 0 1.25rem;padding:clamp(.9rem,2.2vw,1.25rem);border:1px solid rgba(87,220,126,.3);border-radius:16px;background:radial-gradient(circle at 0% 0%,rgba(34,197,94,.15),transparent 45%),linear-gradient(120deg,rgba(13,32,22,.98),rgba(12,19,23,.98));box-shadow:0 12px 32px rgba(0,0,0,.16)}.kx-windows-promo[hidden]{display:none!important}.kx-windows-promo-mark{width:48px;height:48px;display:grid;place-items:center;flex:0 0 48px;border-radius:14px;background:rgba(52,211,108,.14);color:#51e47d;font-size:1.4rem}.kx-windows-promo-copy{min-width:0;flex:1}.kx-windows-promo-kicker{color:#65e68b;font-size:.64rem;font-weight:850;letter-spacing:.12em;text-transform:uppercase}.kx-windows-promo h2{color:#f1f8f2;font-size:clamp(.95rem,2vw,1.12rem);font-weight:800;line-height:1.25;margin:.15rem 0 .25rem;overflow-wrap:anywhere}.kx-windows-promo p{color:rgba(232,245,235,.66);font-size:.76rem;line-height:1.45;margin:0}.kx-windows-promo-action{display:inline-flex;align-items:center;justify-content:center;gap:.45rem;min-height:42px;padding:.65rem .95rem;border-radius:11px;background:linear-gradient(135deg,#4ade80,#16a34a);color:#06200e!important;font-size:.76rem;font-weight:800;text-decoration:none;white-space:nowrap;transition:transform .2s,box-shadow .2s}.kx-windows-promo-action:hover{transform:translateY(-1px);box-shadow:0 8px 20px rgba(34,197,94,.25)}body.light-mode .kx-windows-promo{background:linear-gradient(120deg,#f1fff4,#fff);border-color:#ccebd4}body.light-mode .kx-windows-promo h2{color:#17271c}body.light-mode .kx-windows-promo p{color:#5d7063}body.kx-theme-campaign .kx-windows-promo{background:linear-gradient(120deg,#effcf2,#f8fcf8);border-color:#c9ddcd}body.kx-theme-campaign .kx-windows-promo h2{color:#203328}body.kx-theme-campaign .kx-windows-promo p{color:#53645a}@media(max-width:575.98px){.kx-windows-promo{align-items:flex-start;gap:.7rem;border-radius:13px}.kx-windows-promo-mark{width:40px;height:40px;flex-basis:40px;font-size:1.15rem}.kx-windows-promo-action{flex:0 0 auto;padding:.58rem .7rem;font-size:.7rem}}
</style>

<div class="kx-db">
    <div class="container-xl">

        <section class="kx-welcome-panel" aria-label="KayXchange welcome">
            <div class="kx-welcome-brand">
                <div class="kx-welcome-logo"><img src="{{ asset('Assests/favicon.png') }}" alt="KayXchange logo"></div>
                <div>
                    <div class="kx-welcome-kicker">Welcome to KayXchange</div>
                    <h2 class="kx-welcome-title">For traders <span>wey sabi.</span></h2>
                    <p class="kx-welcome-copy">Crypto to naira, made simple. Your trusted plug for digital assets.</p>
                </div>
            </div>
            <div class="kx-welcome-side">
                <span class="kx-welcome-pill"><i class="bi bi-lightning-charge-fill"></i>Fast trades</span>
                <span class="kx-welcome-pill"><i class="bi bi-shield-check"></i>Secure account</span>
                <a class="kx-welcome-contact" href="https://wa.me/2349016740523" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i>Chat with support</a>
            </div>
        </section>

        <section class="kx-stories-panel mb-4" aria-labelledby="kxStoriesHeading">
            <div class="kx-stories-head"><div><div class="kx-stack-eyebrow">Community</div><h2 id="kxStoriesHeading">Stories</h2><p>Moments from the KayXchange community · 24 hours</p></div></div>
            @unless($storiesAvailable ?? false)<div class="alert alert-warning py-2 mt-3 mb-1" role="status"><i class="bi bi-hourglass-split me-1"></i>Stories are being prepared and will be available shortly.</div>@endunless
            <div class="kx-stories-row">
                @if($storiesAvailable ?? false)
                @php $myLiveStory = ($stories ?? collect())->first(fn ($item) => (int) $item->user_id === (int) Auth::id()); @endphp
                <div class="kx-story-create-wrap">
                    <div class="kx-story-avatar-stack">
                    @if($myLiveStory)
                    <button class="kx-story-ring kx-story-own-ring kx-story-open" type="button" data-story-src="{{ route('stories.image', $myLiveStory) }}" data-story-owner="{{ Auth::user()->name }}" data-story-caption="{{ $myLiveStory->caption ?? '' }}" aria-label="View your live story">
                        @if(Auth::user()->profile_picture && str_starts_with(Auth::user()->profile_picture, 'user-profile/'))<img class="kx-story-own-avatar" src="{{ route('profile.photo', Auth::user()) }}" alt="">@else<span class="kx-story-own-fallback" aria-hidden="true">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>@endif
                    </button>
                    <button class="kx-story-add-badge" type="button" id="storyCreateButton" aria-label="Add another story"><i class="bi bi-plus-lg"></i></button>
                    @else
                    <button class="kx-story-ring kx-story-own-ring is-new" type="button" id="storyCreateButton" aria-label="Add to your story">
                        @if(Auth::user()->profile_picture && str_starts_with(Auth::user()->profile_picture, 'user-profile/'))<img class="kx-story-own-avatar" src="{{ route('profile.photo', Auth::user()) }}" alt="">@else<span class="kx-story-own-fallback" aria-hidden="true">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>@endif
                        <span class="kx-story-add-badge" aria-hidden="true"><i class="bi bi-plus-lg"></i></span>
                    </button>
                    @endif
                    </div>
                    <span class="kx-story-create-caption">Your story</span>
                </div>
                @endif
                @foreach(($stories ?? collect())->reject(fn ($item) => (int) $item->user_id === (int) Auth::id()) as $story)
                    <article class="kx-story-card">
                        <button class="kx-story-ring kx-story-open" type="button" data-story-src="{{ route('stories.image', $story) }}" data-story-owner="{{ $story->user->name }}" data-story-caption="{{ $story->caption ?? '' }}" aria-label="View story by {{ $story->user->name }}">
                            <img src="{{ route('stories.image', $story) }}" alt="" loading="lazy">
                        </button>
                        <span class="kx-story-owner">{{ $story->user->name }}</span>
                    </article>
                @endforeach
            </div>
            @if($storiesAvailable ?? false)
                <form class="kx-story-composer" id="storyForm" action="{{ route('stories.store') }}" method="post" enctype="multipart/form-data" aria-label="Create a story" @unless($errors->has('story_image') || $errors->has('caption')) hidden @endunless>
                    @csrf
                    <input id="story_image" name="story_image" class="kx-story-file" type="file" accept="image/jpeg,image/png,image/webp" required aria-label="Choose a story photo">
                    <img class="kx-story-composer-thumb" id="storyComposerThumb" alt="Edited story preview">
                    <div class="kx-story-composer-fields"><input id="storyCaption" name="caption" type="text" maxlength="180" class="kx-story-caption" placeholder="Add a caption…" aria-label="Story caption"><small id="storyFileStatus" class="kx-story-hint" aria-live="polite">JPG, PNG, or WebP · max 5 MB</small></div>
                    <button class="kx-story-submit" id="storySubmit" type="submit" disabled>Share story</button>
                    @error('story_image')<small class="kx-story-error">{{ $message }}</small>@enderror
                    @error('caption')<small class="kx-story-error">{{ $message }}</small>@enderror
                    @if(session('story_success'))<small class="kx-story-success">{{ session('story_success') }}</small>@endif
                </form>
                <small class="kx-story-hint" id="storyReviewHint" @if(session('story_success')) style="color:#69e98d" @endif aria-live="polite">@if(session('story_success')){{ session('story_success') }}@elseYour photo is reviewed before it goes live.@endif</small>
            @endif
            @if(($myStorySubmissions ?? collect())->isNotEmpty())
                <div class="kx-story-review-list" aria-label="Your stories awaiting or completing review">
                    @foreach($myStorySubmissions as $submission)
                        <article class="kx-story-review-card">
                            <img class="kx-story-review-image" src="{{ route('stories.image', $submission) }}" alt="Preview of your {{ $submission->status }} story" loading="lazy">
                            <div class="kx-story-review-copy">
                                <span class="kx-story-status {{ $submission->status === 'rejected' ? 'rejected' : '' }}"><i class="bi {{ $submission->status === 'rejected' ? 'bi-x-circle' : ($submission->status === 'approved' ? 'bi-broadcast' : 'bi-hourglass-split') }}"></i>{{ $submission->status === 'rejected' ? 'Needs changes' : ($submission->status === 'approved' ? 'Live story' : 'Under review') }}</span>
                                <strong class="mt-1">{{ $submission->caption ?: 'Your story' }}</strong>
                                <p class="mb-0">{{ $submission->status === 'rejected' ? ($submission->review_note ?: 'This story was not approved. Contact support if you need help.') : ($submission->status === 'approved' ? 'Visible to the community until it expires.' : 'We’ll notify you when it is approved and goes live.') }}</p>
                            </div>
                            <form action="{{ route('stories.destroy', $submission) }}" method="post">@csrf @method('delete')<button type="submit" aria-label="Remove your story" onclick="return confirm('Remove this story submission?')"><i class="bi bi-trash3"></i></button></form>
                        </article>
                    @endforeach
                </div>
            @endif
            @if(($myStorySubmissions ?? collect())->isEmpty())<p class="kx-story-hint">Up to five stories can be awaiting review or live at once.</p>@endif
        </section>
        @if($storiesAvailable ?? false)
        <div class="kx-story-viewer" id="storyViewer" role="dialog" aria-modal="true" aria-label="Story viewer" hidden>
            <div class="kx-story-viewer-card" role="document">
                <img class="kx-story-viewer-image" id="storyViewerImage" alt="">
                <div class="kx-story-viewer-shade"></div>
                <div class="kx-story-progress" id="storyViewerProgress" aria-hidden="true"></div>
                <div class="kx-story-viewer-top"><span class="kx-story-viewer-owner" id="storyViewerOwner"></span><span class="kx-story-viewer-count" id="storyViewerCount" aria-live="polite"></span><button class="kx-story-control" type="button" id="storyViewerClose" aria-label="Close story"><i class="bi bi-x-lg"></i></button></div>
                <div class="kx-story-viewer-bottom"><span class="kx-story-viewer-caption" id="storyViewerCaption"></span><div class="kx-story-viewer-nav"><button class="kx-story-control" type="button" id="storyViewerPrev" aria-label="Previous story"><i class="bi bi-chevron-left"></i></button><button class="kx-story-control" type="button" id="storyViewerNext" aria-label="Next story"><i class="bi bi-chevron-right"></i></button></div></div>
            </div>
        </div>
        <div class="kx-story-editor" id="storyEditor" role="dialog" aria-modal="true" aria-labelledby="storyEditorTitle" hidden>
            <div class="kx-story-editor-card" role="document">
                <div class="kx-story-editor-preview"><img id="storyEditorImage" alt="Story image editing preview"></div>
                <div class="kx-story-editor-controls">
                    <div class="d-flex align-items-center justify-content-between gap-2"><h3 id="storyEditorTitle">Edit your story</h3><button class="kx-story-close" type="button" id="storyEditorClose" aria-label="Close editor"><i class="bi bi-x-lg"></i></button></div>
                    <small class="kx-story-hint">Crop, brighten, or style your photo before sharing.</small>
                    <div class="d-flex flex-column gap-2"><span class="small fw-bold">Look</span><div class="kx-story-edit-actions" role="group" aria-label="Photo filters"><button class="kx-story-filter" type="button" data-story-filter="natural" aria-pressed="true">Original</button><button class="kx-story-filter" type="button" data-story-filter="vivid" aria-pressed="false">Vivid</button><button class="kx-story-filter" type="button" data-story-filter="warm" aria-pressed="false">Warm</button><button class="kx-story-filter" type="button" data-story-filter="mono" aria-pressed="false">Mono</button><button class="kx-story-filter" type="button" data-story-filter="bright" aria-pressed="false">Bright</button></div></div>
                    <label class="small fw-bold" for="storyZoom">Zoom / crop <input id="storyZoom" type="range" min="1" max="2.4" step="0.05" value="1"></label>
                    <button class="kx-story-filter align-self-start" id="storyRotate" type="button"><i class="bi bi-arrow-clockwise me-1"></i>Rotate</button>
                    <small id="storyEditorStatus" class="kx-story-hint" aria-live="polite">Your original stays on your device; the edited photo is uploaded when you share.</small>
                    <div class="kx-story-editor-actions"><button type="button" id="storyEditorCancel">Cancel</button><button type="button" class="primary" id="storyEditorApply"><i class="bi bi-check2 me-1"></i>Use photo</button></div>
                </div>
            </div>
        </div>
        @endif
        @push('scripts')
        <script>
        (() => {
            const input = document.getElementById('story_image');
            const form = document.getElementById('storyForm');
            const createButton = document.getElementById('storyCreateButton');
            const composer = document.getElementById('storyForm');
            const submit = document.getElementById('storySubmit');
            const status = document.getElementById('storyFileStatus');
            const composerThumb = document.getElementById('storyComposerThumb');
            const editor = document.getElementById('storyEditor');
            const editorImage = document.getElementById('storyEditorImage');
            const zoomInput = document.getElementById('storyZoom');
            const editorStatus = document.getElementById('storyEditorStatus');
            const viewer = document.getElementById('storyViewer');
            const viewerImage = document.getElementById('storyViewerImage');
            const viewerOwner = document.getElementById('storyViewerOwner');
            const viewerCaption = document.getElementById('storyViewerCaption');
            const viewerCount = document.getElementById('storyViewerCount');
            const viewerProgress = document.getElementById('storyViewerProgress');
            const viewerPrev = document.getElementById('storyViewerPrev');
            const viewerNext = document.getElementById('storyViewerNext');
            if (!input || !form || !createButton || !submit || !status) return;

            const filterCss = { natural: 'none', vivid: 'saturate(1.45) contrast(1.06)', warm: 'sepia(.2) saturate(1.2)', mono: 'grayscale(1)', bright: 'brightness(1.12) saturate(1.08)' };
            let sourceImage = null;
            let sourceUrl = null;
            let editedBlob = null;
            let editedUrl = null;
            let currentFilter = 'natural';
            let rotation = 0;
            let zoom = 1;
            let viewerIndex = -1;
            let lastFocus = null;
            let touchStart = null;
            const storyButtons = Array.from(document.querySelectorAll('.kx-story-open'));
            const viewerCard = viewer?.querySelector('.kx-story-viewer-card');

            const openEditor = (file) => {
                if (sourceUrl) URL.revokeObjectURL(sourceUrl);
                sourceUrl = URL.createObjectURL(file);
                sourceImage = new Image();
                sourceImage.onload = () => {
                    currentFilter = 'natural'; rotation = 0; zoom = 1;
                    zoomInput.value = '1';
                    submit.disabled = true;
                    document.querySelectorAll('[data-story-filter]').forEach(button => button.setAttribute('aria-pressed', button.dataset.storyFilter === 'natural' ? 'true' : 'false'));
                    renderEditorPreview();
                    lastFocus = document.activeElement;
                    editor.hidden = false;
                    document.body.style.overflow = 'hidden';
                    document.getElementById('storyEditorClose').focus();
                };
                sourceImage.onerror = () => { status.textContent = 'That image could not be opened. Please choose another photo.'; status.classList.add('kx-story-error'); };
                sourceImage.src = sourceUrl;
            };
            const renderEditorPreview = () => {
                if (!sourceImage || !editorImage) return;
                editorImage.src = sourceUrl;
                editorImage.style.filter = filterCss[currentFilter];
                editorImage.style.transform = `rotate(${rotation}deg) scale(${zoom})`;
            };
            const closeEditor = () => {
                editor.hidden = true; document.body.style.overflow = '';
                submit.disabled = !editedBlob;
                lastFocus?.focus();
            };

            createButton.addEventListener('click', () => input.click());
            input.addEventListener('change', () => {
                const file = input.files?.[0];
                if (!file) return;
                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
                    input.value = '';
                    status.textContent = 'Choose a JPG, PNG, or WebP image no larger than 5 MB.';
                    status.classList.add('kx-story-error');
                    return;
                }
                status.classList.remove('kx-story-error');
                status.textContent = 'Preparing your preview…';
                openEditor(file);
            });

            document.querySelectorAll('[data-story-filter]').forEach(button => button.addEventListener('click', () => {
                currentFilter = button.dataset.storyFilter;
                document.querySelectorAll('[data-story-filter]').forEach(item => item.setAttribute('aria-pressed', item === button ? 'true' : 'false'));
                renderEditorPreview();
            }));
            zoomInput?.addEventListener('input', () => { zoom = Number(zoomInput.value); renderEditorPreview(); });
            document.getElementById('storyRotate')?.addEventListener('click', () => { rotation = (rotation + 90) % 360; renderEditorPreview(); });
            document.getElementById('storyEditorClose')?.addEventListener('click', closeEditor);
            document.getElementById('storyEditorCancel')?.addEventListener('click', closeEditor);
            editor?.addEventListener('click', event => { if (event.target === editor) closeEditor(); });
            document.getElementById('storyEditorApply')?.addEventListener('click', () => {
                if (!sourceImage) return;
                const canvas = document.createElement('canvas');
                canvas.width = 1080; canvas.height = 1920;
                const context = canvas.getContext('2d');
                const sideways = rotation % 180 !== 0;
                const sourceWidth = sideways ? sourceImage.naturalHeight : sourceImage.naturalWidth;
                const sourceHeight = sideways ? sourceImage.naturalWidth : sourceImage.naturalHeight;
                const scale = Math.max(canvas.width / sourceWidth, canvas.height / sourceHeight) * zoom;
                context.translate(canvas.width / 2, canvas.height / 2);
                context.rotate(rotation * Math.PI / 180);
                context.scale(scale, scale);
                context.filter = filterCss[currentFilter];
                context.drawImage(sourceImage, -sourceImage.naturalWidth / 2, -sourceImage.naturalHeight / 2);
                canvas.toBlob(blob => {
                    if (!blob) { editorStatus.textContent = 'Could not prepare the edited image. Try again.'; return; }
                    if (blob.size > 5 * 1024 * 1024) { editorStatus.textContent = 'Edited image is too large. Reduce zoom or use another photo.'; return; }
                    if (editedUrl) URL.revokeObjectURL(editedUrl);
                    editedBlob = blob;
                    if (editedUrl) URL.revokeObjectURL(editedUrl);
                    editedUrl = URL.createObjectURL(blob);
                    composerThumb.src = editedUrl;
                    composer.hidden = false;
                    status.textContent = 'Photo ready · add an optional caption, then share for review.';
                    submit.disabled = false;
                    closeEditor();
                    composer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }, 'image/jpeg', .9);
            });

            const showStory = index => {
                if (!storyButtons.length || !viewer) return;
                viewerIndex = (index + storyButtons.length) % storyButtons.length;
                const button = storyButtons[viewerIndex];
                viewerImage.src = button.dataset.storySrc;
                viewerImage.alt = `Story by ${button.dataset.storyOwner}`;
                viewerOwner.textContent = button.dataset.storyOwner || 'KayXchange community';
                viewerCaption.textContent = button.dataset.storyCaption || '';
                viewerCount.textContent = `${viewerIndex + 1} / ${storyButtons.length}`;
                viewerProgress.replaceChildren(...storyButtons.map((_, segmentIndex) => {
                    const segment = document.createElement('span');
                    segment.className = `kx-story-progress-segment${segmentIndex <= viewerIndex ? ' is-viewed' : ''}`;
                    return segment;
                }));
                viewerPrev.hidden = viewerNext.hidden = storyButtons.length < 2;
                viewer.hidden = false; document.body.style.overflow = 'hidden';
                document.getElementById('storyViewerClose').focus();
            };
            const closeViewer = () => {
                viewer.hidden = true; viewerImage.src = ''; document.body.style.overflow = '';
                storyButtons[viewerIndex]?.focus();
            };
            storyButtons.forEach((button, index) => button.addEventListener('click', () => showStory(index)));
            document.getElementById('storyViewerClose')?.addEventListener('click', closeViewer);
            viewerPrev?.addEventListener('click', () => showStory(viewerIndex - 1));
            viewerNext?.addEventListener('click', () => showStory(viewerIndex + 1));
            viewerCard?.addEventListener('touchstart', event => {
                const touch = event.changedTouches[0];
                touchStart = { x: touch.clientX, y: touch.clientY };
            }, { passive: true });
            viewerCard?.addEventListener('touchend', event => {
                if (!touchStart || storyButtons.length < 2) return;
                const touch = event.changedTouches[0];
                const dx = touch.clientX - touchStart.x;
                const dy = touch.clientY - touchStart.y;
                touchStart = null;
                if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy) * 1.2) showStory(viewerIndex + (dx < 0 ? 1 : -1));
            }, { passive: true });
            viewer?.addEventListener('click', event => { if (event.target === viewer) closeViewer(); });

            form.addEventListener('submit', event => {
                if (!editedBlob || submit.disabled) { event.preventDefault(); input.focus(); return; }
                const file = new File([editedBlob], 'kayx-story.jpg', { type: 'image/jpeg', lastModified: Date.now() });
                const transfer = new DataTransfer(); transfer.items.add(file); input.files = transfer.files;
                submit.disabled = true; submit.textContent = 'Sending for review…';
            });
            document.addEventListener('keydown', event => {
                if (editor && !editor.hidden && event.key === 'Escape') closeEditor();
                else if (viewer && !viewer.hidden) {
                    if (event.key === 'Escape') closeViewer();
                    else if (event.key === 'ArrowRight') showStory(viewerIndex + 1);
                    else if (event.key === 'ArrowLeft') showStory(viewerIndex - 1);
                }
            });
            window.addEventListener('pagehide', () => {
                [sourceUrl, editedUrl].filter(Boolean).forEach(url => URL.revokeObjectURL(url));
            }, { once: true });
        })();
        </script>
        @endpush

        {{-- ===== KYC Verification Banner ===== --}}
        @if(!Auth::user()->kyc_verified)
        @php
            $dashKyc = \App\Models\Kyc::where('user_id', Auth::id())->latest()->first();
        @endphp
        <div class="kx-kyc-banner mb-4" id="kx-kyc-banner"
            @if($dashKyc && $dashKyc->status === 'rejected') style="border-color:rgba(220,53,69,0.35);background:rgba(220,53,69,0.06);" @endif>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <div class="kx-kyc-icon" @if($dashKyc && $dashKyc->status === 'rejected') style="background:rgba(220,53,69,0.15);color:#dc3545;" @endif>
                    <i class="bi bi-{{ ($dashKyc && $dashKyc->status === 'rejected') ? 'x-circle-fill' : 'shield-exclamation' }}"></i>
                </div>
                <div class="kx-kyc-content">
                    @if($dashKyc && $dashKyc->status === 'rejected')
                        <div class="kx-kyc-title" style="color:#ff6b6b;">KYC Verification Rejected</div>
                        @if($dashKyc->rejection_reason)
                        <div class="kx-kyc-sub" style="color:rgba(255,180,180,0.8);">
                            <strong>Reason:</strong> {{ $dashKyc->rejection_reason }}
                        </div>
                        @else
                        <div class="kx-kyc-sub">Your documents were rejected. Please re-submit with valid, clear documents.</div>
                        @endif
                    @elseif($dashKyc && $dashKyc->status === 'pending')
                        <div class="kx-kyc-title">KYC Documents Under Review</div>
                        <div class="kx-kyc-sub">Your documents have been submitted. We'll notify you once verification is complete — usually 1–24 hours.</div>
                    @else
                        <div class="kx-kyc-title">Complete KYC Verification</div>
                        <div class="kx-kyc-sub">Verify your identity to unlock full trading features — buy crypto, higher limits &amp; faster processing.</div>
                    @endif
                </div>
                <a href="{{ route('kyc.form') }}" class="kx-kyc-btn ms-auto"
                    @if($dashKyc && $dashKyc->status === 'rejected') style="background:#dc3545;" @endif>
                    <i class="bi bi-arrow-right-circle-fill me-1"></i>
                    {{ ($dashKyc && $dashKyc->status === 'rejected') ? 'Re-submit Documents' : (($dashKyc && $dashKyc->status === 'pending') ? 'View Status' : 'Verify Now') }}
                </a>
            </div>
        </div>
        @endif

        <!-- ===== Dashboard Header ===== -->
        <div class="kx-db-head" id="kx-tour-welcome">
            <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
                <div>
                    <div class="kx-db-label">Dashboard</div>
                    <h1 class="kx-db-name">{{ Auth::user()->name }}</h1>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        @if(Auth::user()->kyc_verified)
                            <span class="kx-db-badge kx-db-badge-ok"><i class="bi bi-patch-check-fill"></i>KYC Verified</span>
                        @else
                            <span class="kx-db-badge kx-db-badge-warn"><i class="bi bi-exclamation-triangle-fill"></i>KYC Pending</span>
                            <a href="{{ route('kyc.form') }}" class="btn btn-sm" style="background:rgba(251,191,36,.12);border:1px solid rgba(251,191,36,.32);color:#fbbf24;border-radius:999px;font-size:.72rem;font-weight:600;padding:.22rem .65rem;">
                                <i class="bi bi-arrow-right-circle me-1"></i>Verify Now
                            </a>
                        @endif
                        <span style="font-size:0.72rem;color:rgba(255,255,255,0.26)">{{ now()->format('l, d M Y') }}</span>
                    </div>
                </div>
                <button type="button" class="kx-tour-trigger" id="kx-start-dashboard-tour"><i class="bi bi-magic"></i>Dashboard guide</button>
            </div>
        </div>

        <aside class="kx-windows-promo" id="kxWindowsAppPromo" hidden aria-label="KayXchange Windows app">
            <div class="kx-windows-promo-mark"><i class="bi bi-windows" aria-hidden="true"></i></div>
            <div class="kx-windows-promo-copy">
                <div class="kx-windows-promo-kicker">Windows desktop</div>
                <h2>KayXchange on your PC</h2>
                <p>Open your trading dashboard in a dedicated Windows app.</p>
            </div>
            <a class="kx-windows-promo-action" href="{{ route('app.windows.download') }}"><i class="bi bi-download" aria-hidden="true"></i>Get the app</a>
        </aside>
        <script>
        (() => {
            const platform = navigator.userAgentData?.platform || navigator.platform || '';
            const isWindowsDesktop = /windows|win32|win64/i.test(platform) && navigator.userAgentData?.mobile !== true;
            if (isWindowsDesktop) document.getElementById('kxWindowsAppPromo')?.removeAttribute('hidden');
        })();
        </script>

        <section id="kxDashboardStacks" class="kx-dashboard-stacks" aria-label="Customizable dashboard stacks">
            <div class="kx-stack-toolbar mb-3">
                <div><div class="kx-stack-eyebrow">Your workspace</div><div class="kx-stack-toolbar-title">Arrange your dashboard</div><div class="kx-stack-toolbar-copy">Move the sections you use most to the top. Hide or show sections any time.</div></div>
                <div class="d-flex gap-2 flex-wrap"><span class="kx-stack-status align-self-center small" id="kxStackStatus" aria-live="polite"></span><button type="button" class="kx-stack-button" id="kxCustomizeStacks"><i class="bi bi-sliders2"></i>Customize</button><button type="button" class="kx-stack-button kx-stack-save" id="kxSaveStacks" hidden><i class="bi bi-check2"></i>Save layout</button><button type="button" class="kx-stack-button" id="kxCancelStacks" hidden>Cancel</button><button type="button" class="kx-stack-button" id="kxResetStacks" hidden><i class="bi bi-arrow-counterclockwise"></i>Reset to default</button></div>
            </div>
            <div class="kx-stack-visibility mb-3" id="kxStackVisibility" hidden aria-label="Show or hide dashboard sections"></div>

        <!-- ===== Balance + Stats Row ===== -->
        <div class="row g-4 mb-4" id="kx-tour-balance" data-dashboard-stack="balance_stats" data-dashboard-title="Balances and account stats">
            <div class="col-12 col-md-5 col-lg-4">
                <div class="d-grid gap-3">
                <div class="kx-balance-card" style="height:auto">
                    <div class="kx-balance-label">Available Balance</div>
                    <div class="kx-balance-amount">₦{{ number_format(Auth::user()->balance, 2) }}</div>
                    <div class="kx-balance-sub" style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                        <span>KayXchange Naira Wallet</span>
                        <a href="{{ route('wallet.naira-activity') }}" class="kx-balance-activity-link" title="View Naira wallet activity" aria-label="View Naira wallet activity"><i class="bi bi-clock-history"></i><span>Activity</span></a>
                    </div>
                    <div class="kx-bal-actions">
                        <a href="{{ route('deposits.index') }}" class="kx-bal-btn kx-bal-dep">
                            <i class="bi bi-arrow-down-circle-fill"></i>Deposit
                        </a>
                        <a href="{{ route('withdraw') }}" class="kx-bal-btn kx-bal-wd">
                            <i class="bi bi-arrow-up-circle-fill"></i>Withdraw
                        </a>
                        <a href="{{ route('wallet.send') }}" class="kx-bal-btn kx-bal-send">
                            <i class="bi bi-send-fill"></i>Send
                        </a>
                    </div>
                </div>
                <div class="kx-balance-card" style="height:auto;min-height:0;padding:22px 26px">
                    <div class="kx-balance-label">USD Crypto Portfolio</div>
                    <div class="kx-balance-amount">{{ $cryptoPortfolioUsd !== null ? '$'.number_format($cryptoPortfolioUsd, 2) : '—' }}</div>
                    <div class="kx-balance-sub">{{ $cryptoPortfolioStale ? 'Crypto value estimate · market data may be delayed' : 'Estimated USD value of your crypto wallet balances' }}</div>
                    <div class="kx-bal-actions" style="grid-template-columns:repeat(2,minmax(0,1fr));margin-top:.75rem">
                        <a href="{{ route('wallet.usd') }}" class="kx-bal-btn kx-bal-send"><i class="bi bi-wallet2"></i>USD Wallet</a>
                        <a href="{{ route('wallet.usd', ['withdraw' => 1]) }}" class="kx-bal-btn kx-bal-wd"><i class="bi bi-arrow-left-right"></i>Withdraw to NGN</a>
                    </div>
                    <div aria-label="Crypto wallet balances" style="display:flex;gap:.5rem;overflow-x:auto;padding:.8rem 1px .2rem;scrollbar-width:thin">
                        @foreach(($cryptoWallets ?? collect()) as $cryptoWallet)
                            @php
                                $assetSymbol = strtoupper((string) $cryptoWallet->currency);
                                $assetIcon = ['BTC' => 'bi-currency-bitcoin', 'LTC' => 'bi-lightning-charge-fill', 'ETH' => 'bi-gem', 'USDT' => 'bi-cash-coin', 'USDC' => 'bi-cash-coin', 'BNB' => 'bi-hexagon-fill', 'SOL' => 'bi-sun-fill'][$assetSymbol] ?? 'bi-coin';
                            @endphp
                            <div title="{{ $assetSymbol }} available balance" style="display:flex;align-items:center;gap:.4rem;flex:0 0 auto;padding:.42rem .62rem;border-radius:11px;background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.08);font-size:.73rem;transition:transform .2s ease,border-color .2s ease" onmouseover="this.style.transform='translateY(-2px)';this.style.borderColor='rgba(0,204,0,.4)'" onmouseout="this.style.transform='';this.style.borderColor='rgba(255,255,255,.08)'">
                                <i class="bi {{ $assetIcon }}" style="color:#62e58a"></i><strong>{{ $assetSymbol }}</strong><span style="color:rgba(255,255,255,.68)">{{ number_format((float)$cryptoWallet->balance,8) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                </div>
            </div>
            <div class="col-12 col-md-7 col-lg-8">
                <div class="row g-3 h-100 kx-stats-grid">
                    <div class="col-6 col-sm-4">
                        <div class="kx-card kx-stat h-100">
                            <div class="kx-stat-icon kx-stat-icon-g"><i class="bi bi-arrow-left-right"></i></div>
                            <div class="kx-stat-label">Total Trades</div>
                            <div class="kx-stat-val">{{ number_format($totalTradeCount ?? 0) }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-4">
                        <div class="kx-card kx-stat h-100">
                            <div class="kx-stat-icon kx-stat-icon-a"><i class="bi bi-clock-history"></i></div>
                            <div class="kx-stat-label">Pending</div>
                            <div class="kx-stat-val" id="kx-pending-count">{{ number_format($pendingCount ?? 0) }}</div>
                        </div>
                    </div>
                    <div class="col-6 col-sm-4">
                        <div class="kx-card kx-stat h-100">
                            <div class="kx-stat-icon kx-stat-icon-p"><i class="bi bi-people-fill"></i></div>
                            <div class="kx-stat-label">Referrals</div>
                            <div class="kx-stat-val">{{ isset($referralCount) ? $referralCount : '–' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== Recent Account Activity ===== -->
        <section class="kx-card p-3 p-md-4 mb-4" id="kx-account-activity" data-dashboard-stack="recent_activity" data-dashboard-title="Recent account activity" aria-labelledby="kx-activity-title">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
                <div><div class="kx-sec-title mb-1" id="kx-activity-title"><i class="bi bi-activity"></i>Recent account activity</div><div class="small" style="color:rgba(255,255,255,.42)">Your latest transactions, account updates and successful sign-ins.</div></div>
                <a href="{{ route('account.activity.index') }}" class="kx-btn-more"><i class="bi bi-clock-history"></i>Full activity</a>
            </div>
            @if(isset($recentActivities) && $recentActivities->isNotEmpty())
            <div class="kx-activity-grid">
                @foreach($recentActivities as $activity)
                @php
                    $activityStatus = strtolower((string)($activity['status'] ?? 'update'));
                    $activityStatusColor = in_array($activityStatus, ['completed','approved','success','secure'], true) ? '#38d977' : (in_array($activityStatus, ['failed','rejected','cancelled'], true) ? '#fb7185' : '#fbbf24');
                @endphp
                <article class="kx-activity-item">
                    <div class="kx-activity-icon"><i class="bi {{ $activity['icon'] ?? 'bi-activity' }}"></i></div>
                    <div class="kx-activity-copy">
                        <div class="d-flex align-items-start gap-2 flex-wrap"><div class="kx-activity-title">{{ $activity['title'] ?? 'Account activity' }}</div>@if(isset($activity['amount']) && $activity['amount'] !== null)<div class="kx-activity-amount">{{ ($activity['currency'] ?? 'NGN') === 'NGN' ? '₦' : '' }}{{ number_format((float)$activity['amount'], ($activity['currency'] ?? 'NGN') === 'NGN' ? 2 : 8) }} {{ ($activity['currency'] ?? 'NGN') !== 'NGN' ? $activity['currency'] : '' }}</div>@endif</div>
                        <div class="kx-activity-detail">{{ ($activity['type'] ?? '') === 'account' ? \Illuminate\Support\Str::limit($activity['detail'] ?? '', 150) : ($activity['detail'] ?? '') }}</div>
                        @if(isset($activity['amount_ngn']) || isset($activity['amount_usd']))<div class="kx-activity-values">@if(isset($activity['amount_ngn']) && $activity['amount_ngn'] !== null)<span>NGN value <strong>₦{{ number_format((float)$activity['amount_ngn'],2) }}</strong></span>@endif @if(isset($activity['amount_usd']) && $activity['amount_usd'] !== null)<span>USD value <strong>${{ number_format((float)$activity['amount_usd'],2) }}</strong></span>@endif</div>@endif
                        <div class="kx-activity-meta"><span>{{ $activity['created_at']?->timezone('Africa/Lagos')->format('d M Y · H:i') }}</span><span class="kx-activity-status" style="color:{{ $activityStatusColor }}">{{ str_replace('_',' ',$activityStatus) }}</span>@if(!empty($activity['balance_effect']))<span class="kx-activity-effect {{ ($activity['direction'] ?? '') === 'in' ? 'is-in' : ((($activity['direction'] ?? '') === 'out') ? 'is-out' : '') }}"><i class="bi {{ ($activity['direction'] ?? '') === 'in' ? 'bi-arrow-down-left' : ((($activity['direction'] ?? '') === 'out') ? 'bi-arrow-up-right' : 'bi-hourglass-split') }}"></i>{{ $activity['balance_effect'] }}</span>@endif @if(!empty($activity['reference']))<span>Ref {{ $activity['reference'] }}</span>@endif</div>
                        @if(!empty($activity['url']))<a href="{{ $activity['url'] }}" class="kx-btn-more mt-2"><i class="bi bi-eye"></i>{{ $activity['action'] ?? 'View details' }}</a>@endif
                    </div>
                </article>
                @endforeach
            </div>
            @else
            <div class="text-center py-4"><div class="kx-activity-icon mx-auto mb-2"><i class="bi bi-stars"></i></div><div class="fw-semibold">You’re all caught up</div><div class="small mt-1" style="color:rgba(255,255,255,.45)">Your recent account activity will appear here.</div></div>
            @endif
        </section>

        <!-- ===== AI Personalised Insight ===== -->
        <div class="kx-card mb-4" id="ai-insight-card" data-dashboard-stack="ai_insight" data-dashboard-title="KayBot insight" style="padding:1.1rem 1.4rem;border-color:rgba(0,204,0,.18);min-height:62px;display:flex;align-items:center;gap:.875rem">
            <div style="width:36px;height:36px;border-radius:10px;background:rgba(0,204,0,.12);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--primary-green);font-size:1rem">
                <i class="bi bi-robot"></i>
            </div>
            <div id="ai-insight-text" style="font-size:.83rem">
                <span class="spinner-border spinner-border-sm me-1" style="color:var(--primary-green)"></span> Loading your AI insight…
            </div>
        </div>

        <!-- ===== Badges Widget ===== -->
        @php
            $pinnedBadges = Auth::user()->pinnedBadges()->with('badge')->get();
            $totalBadgeCount = Auth::user()->badges()->count();
        @endphp
        @if($pinnedBadges->count() > 0 || $totalBadgeCount > 0)
        <div class="kx-card mb-4" data-dashboard-stack="badges" data-dashboard-title="Achievements" style="padding:1rem 1.4rem;">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="kx-sec-title mb-0" style="font-size:.85rem">
                    <i class="bi bi-award-fill" style="color:#fbbf24"></i> My Badges
                    <span class="kx-sec-tag ms-2">{{ $totalBadgeCount }} earned</span>
                </div>
                <a href="{{ route('badges.index') }}" style="font-size:.75rem;color:var(--primary-green);text-decoration:none;">View all &rarr;</a>
            </div>
            @if($pinnedBadges->count() > 0)
            <div class="d-flex gap-3 flex-wrap">
                @foreach($pinnedBadges as $ub)
                @php $b = $ub->badge; @endphp
                <div class="d-flex align-items-center gap-2" style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:10px;padding:.45rem .75rem;">
                    <span style="font-size:1.4rem;line-height:1">{{ $b->emoji }}</span>
                    <div>
                        <div style="font-size:.75rem;font-weight:600;color:{{ $b->color ?? '#00cc00' }}">{{ $b->name }}</div>
                        <div style="font-size:.65rem;color:var(--text-muted);text-transform:capitalize">{{ $b->rarity }}</div>
                    </div>
                </div>
                @endforeach
            </div>
            @else
            <p style="font-size:.78rem;color:var(--text-muted);margin:0">
                You haven't pinned any badges yet. <a href="{{ route('badges.index') }}" style="color:var(--primary-green)">Choose your favourites</a>.
            </p>
            @endif
        </div>
        @endif

        <!-- ===== Quick Actions Row ===== -->
        <div class="kx-card p-3 mb-4" id="kx-tour-actions" data-dashboard-stack="quick_actions" data-dashboard-title="Quick actions">
            <div class="kx-quick">
                <a href="{{ Auth::user()->kyc_verified ? route('buy') : route('kyc.form') }}" class="kx-qbtn kx-qi-buy">
                    <div class="kx-qicon"><i class="bi bi-cart-fill"></i></div>
                    Buy Crypto
                </a>
                <a href="{{ route('sell.form') }}" class="kx-qbtn kx-qi-sell">
                    <div class="kx-qicon"><i class="bi bi-bag-fill"></i></div>
                    Sell Crypto
                </a>
                <a href="{{ route('deposits.index') }}" class="kx-qbtn kx-qi-dep">
                    <div class="kx-qicon"><i class="bi bi-arrow-down-circle-fill"></i></div>
                    Deposit
                </a>
                <a href="{{ route('withdraw') }}" class="kx-qbtn kx-qi-wd">
                    <div class="kx-qicon"><i class="bi bi-arrow-up-circle-fill"></i></div>
                    Withdraw
                </a>
                <a href="{{ route('wallet.send') }}" class="kx-qbtn" style="background:rgba(0,204,0,0.07);border-color:rgba(0,204,0,0.2);">
                    <div class="kx-qicon" style="background:rgba(0,204,0,0.15);"><i class="bi bi-send-fill" style="color:#00cc00"></i></div>
                    Send Money
                </a>
                <a href="{{ route('wallet.transfers') }}" class="kx-qbtn" style="background:rgba(0,180,255,0.05);border-color:rgba(0,180,255,0.15);">
                    <div class="kx-qicon" style="background:rgba(0,180,255,0.12);"><i class="bi bi-arrow-left-right" style="color:#38bdf8"></i></div>
                    Transfers
                </a>
                <a href="{{ route('forum.index') }}" class="kx-qbtn" id="kx-tour-forum" style="background:rgba(56,189,248,0.05);border-color:rgba(56,189,248,0.18);">
                    <div class="kx-qicon" style="background:rgba(56,189,248,0.12);"><i class="bi bi-chat-square-heart-fill" style="color:#38bdf8"></i></div>
                    Community Forum
                </a>
                <a href="{{ route('transactions.history') }}" class="kx-qbtn kx-qi-hist">
                    <div class="kx-qicon"><i class="bi bi-clock-history"></i></div>
                    History
                </a>
                <a href="{{ route('referrals') }}" class="kx-qbtn kx-qi-ref">
                    <div class="kx-qicon"><i class="bi bi-people-fill"></i></div>
                    Referrals
                </a>
            </div>
        </div>

        <div class="kx-card p-3 mb-4" id="kx-tour-bills" data-dashboard-stack="bills_utilities" data-dashboard-title="Bills and utilities">
            <div class="kx-sec-title mb-3"><i class="bi bi-lightning-charge-fill"></i>Bills & Utilities <span class="kx-sec-tag ms-auto">Airtime · Data · Utilities</span></div>
            <div class="kx-quick">
                @foreach([
                    ['title'=>'Airtime','icon'=>'bi-phone-fill','category'=>'airtime','enabled'=>$billPaymentsEnabled],
                    ['title'=>'Data','icon'=>'bi-wifi','category'=>'data','enabled'=>$billPaymentsEnabled],
                    ['title'=>'Electricity','icon'=>'bi-lightning-charge-fill','category'=>'electricity','enabled'=>$utilityPaymentsEnabled],
                    ['title'=>'Cable TV','icon'=>'bi-tv-fill','category'=>'cable_tv','enabled'=>$utilityPaymentsEnabled],
                    ['title'=>'All Bills','icon'=>'bi-grid-fill','category'=>'','enabled'=>$billPaymentsEnabled],
                ] as $billAction)
                    @if($billAction['enabled'])
                        <a href="{{ route('bills.index', $billAction['category'] ? ['category'=>$billAction['category']] : []) }}" class="kx-qbtn"><div class="kx-qicon"><i class="bi {{ $billAction['icon'] }}"></i></div>{{ $billAction['title'] }}</a>
                    @else
                        <button type="button" class="kx-qbtn kx-coming-soon" data-coming-soon="{{ $billAction['title'] }}"><div class="kx-qicon"><i class="bi {{ $billAction['icon'] }}"></i></div>{{ $billAction['title'] }}<small>Coming soon</small></button>
                    @endif
                @endforeach
            </div>
        </div>

        @php
            $giftCardPurchasesEnabled = filter_var(\App\Models\AdminSetting::getSetting('gift_cards_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
            $giftCardSalesEnabled = filter_var(\App\Models\AdminSetting::getSetting('gift_card_sales_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        @endphp
        <div class="kx-card p-3 mb-4" id="kx-tour-gift-cards" data-dashboard-stack="gift_cards" data-dashboard-title="Gift cards">
            <div class="kx-sec-title mb-3"><i class="bi bi-gift-fill"></i>Gift Cards <span class="kx-sec-tag ms-auto">USA · UK</span></div>
            <div class="kx-quick">
                @if($giftCardPurchasesEnabled)
                    <a href="{{ route('gift-cards.index') }}" class="kx-qbtn"><div class="kx-qicon"><i class="bi bi-bag-check-fill"></i></div>Buy Gift Cards</a>
                @else
                    <button type="button" class="kx-qbtn" disabled aria-disabled="true"><div class="kx-qicon"><i class="bi bi-bag-check-fill"></i></div>Buy Gift Cards<small>Temporarily unavailable</small></button>
                @endif
                @if($giftCardSalesEnabled)
                    <a href="{{ route('gift-cards.index') }}#sell-gift-card" class="kx-qbtn"><div class="kx-qicon"><i class="bi bi-credit-card-2-front-fill"></i></div>Sell Gift Cards</a>
                @else
                    <button type="button" class="kx-qbtn" disabled aria-disabled="true"><div class="kx-qicon"><i class="bi bi-credit-card-2-front-fill"></i></div>Sell Gift Cards<small>Temporarily unavailable</small></button>
                @endif
                <a href="{{ route('giftcard.rates') }}" class="kx-qbtn"><div class="kx-qicon"><i class="bi bi-graph-up-arrow"></i></div>Gift Card Rates</a>
            </div>
        </div>

        <div class="kx-card p-3 mb-4" id="kx-tour-wallets" data-dashboard-stack="wallets" data-dashboard-title="Wallet shortcuts">
            <div class="kx-sec-title mb-3"><i class="bi bi-wallet2"></i>Wallets <span class="kx-sec-tag ms-auto">USD and crypto</span></div>
            <div class="kx-quick">
                <a href="{{ route('wallet.usd') }}" class="kx-qbtn"><div class="kx-qicon"><i class="bi bi-currency-dollar"></i></div>USD Wallet</a>
                <a href="{{ route('wallet.crypto') }}" class="kx-qbtn"><div class="kx-qicon"><i class="bi bi-currency-bitcoin"></i></div>Crypto Wallets</a>
                <a href="{{ route('wallet.index') }}" class="kx-qbtn"><div class="kx-qicon"><i class="bi bi-wallet-fill"></i></div>Wallet Overview</a>
                <a href="{{ route('portfolio.index') }}" class="kx-qbtn"><div class="kx-qicon"><i class="bi bi-pie-chart-fill"></i></div>Crypto Portfolio</a>
            </div>
        </div>

        <!-- ===== Rates + Prices Row ===== -->
        <div class="row g-4 mb-4" data-dashboard-stack="rates_prices" data-dashboard-title="Rates and live prices">
            <!-- Buy/Sell Rates -->
            <div class="col-12 col-lg-6">
                <div class="kx-card p-4 h-100">
                    <div class="kx-sec-title mb-4">
                        <i class="bi bi-graph-up-arrow"></i>Buy / Sell Rates
                        <span class="kx-sec-tag ms-auto">₦ Naira</span>
                    </div>
                    <div class="table-responsive">
                        <table class="kx-db-tbl">
                            <thead><tr><th>Coin</th><th>Buy Rate</th><th>Sell Rate</th></tr></thead>
                            <tbody id="rates-container">
                                <tr><td colspan="3" class="text-center py-4">
                                    <div class="kx-skel" style="height:14px;width:55%;margin:0 auto 8px"></div>
                                    <div class="kx-skel" style="height:14px;width:40%;margin:0 auto"></div>
                                </td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!-- Live Prices -->
            <div class="col-12 col-lg-6">
                <div class="kx-card p-4 h-100">
                    <div class="kx-sec-title mb-3">
                        <i class="bi bi-currency-bitcoin"></i>Live Prices
                        <span class="kx-sec-tag ms-auto" style="display:inline-flex;align-items:center;gap:5px">
                            <span style="width:6px;height:6px;background:#00cc00;border-radius:50%;display:inline-block;animation:kx-pulse 2s ease-in-out infinite"></span>Live
                        </span>
                    </div>
                    <div id="prices-container">
                        <div class="kx-skel" style="height:48px;border-radius:12px;margin-bottom:8px"></div>
                        <div class="kx-skel" style="height:48px;border-radius:12px;margin-bottom:8px"></div>
                        <div class="kx-skel" style="height:48px;border-radius:12px;margin-bottom:8px"></div>
                        <div class="kx-skel" style="height:48px;border-radius:12px;margin-bottom:8px"></div>
                        <div class="kx-skel" style="height:48px;border-radius:12px"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== Transaction History ===== -->
        <div class="kx-card p-4 mb-4" id="kx-tour-history" data-dashboard-stack="transaction_history" data-dashboard-title="Transaction history">
            <div class="kx-sec-title mb-4">
                <i class="bi bi-receipt-cutoff"></i>Transaction History
                <div class="ms-auto d-flex gap-2 flex-wrap">
                    <input type="text" id="transaction-search" class="kx-db-inp" placeholder="Search coin or bank…" oninput="fetchTransactions()" style="width:160px">
                    <select id="transaction-filter" class="kx-db-inp" onchange="fetchTransactions()">
                        <option value="all">All Types</option>
                        <option value="buy">Buy</option>
                        <option value="sell">Sell</option>
                        <option value="deposit">Deposits</option>
                        <option value="withdrawal">Withdrawal</option>
                    </select>
                </div>
            </div>
            <div class="kx-tx-scroll">
                <table class="kx-db-tbl">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Coin / Bank</th>
                            <th>Amount (₦)</th>
                            <th>Value (USD)</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="transactions-container">
                        @if(isset($transactions) && !$transactions->isEmpty())
                            @foreach($transactions as $transaction)
                                <tr>
                                    <td>{{ $transaction['created_at']->toDateString() }}</td>
                                    <td>
                                        @php $t = $transaction['type']; @endphp
                                        <span class="kx-tx-badge kx-tx-{{ $t === 'buy' ? 'buy' : ($t === 'sell' ? 'sell' : ($t === 'withdrawal' ? 'wd' : ($t === 'deposit' ? 'dep' : 'other'))) }}">{{ ucfirst($t) }}</span>
                                    </td>
                                    <td>{{ $t === 'withdrawal' ? ($transaction['bank_account'] ?? 'N/A') : ($transaction['coin'] ?? 'N/A') }}</td>
                                    <td class="{{ $t === 'buy' ? 'kx-rate-buy' : ($t === 'sell' ? 'kx-rate-sell' : '') }}">{{ $transaction['amount_ngn'] ? '₦' . number_format($transaction['amount_ngn'], 2) : 'N/A' }}</td>
                                    <td>{{ $transaction['amount_usd'] ? '$' . number_format($transaction['amount_usd'], 2) : 'N/A' }}</td>
                                    <td><span class="kx-status kx-status-{{ strtolower($transaction['status'] ?? 'other') }}">{{ $transaction['status'] ?? 'N/A' }}</span></td>
                                </tr>
                            @endforeach
                        @else
                            <tr><td colspan="6" class="text-center py-5" style="color:rgba(255,255,255,0.3)"><i class="bi bi-inbox me-2"></i>No transactions found</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
            @if(isset($transactions) && $transactions->count() > 3)
                <div class="text-center mt-4">
                    <a href="{{ route('transactions.history') }}" class="kx-btn-more"><i class="bi bi-list-ul"></i>View All Transactions</a>
                </div>
            @endif
        </div>

        @if(isset($blogPosts) && $blogPosts->isNotEmpty())
        <!-- ===== Blog Carousel ===== -->
        <div class="kx-card p-4 mb-4" data-dashboard-stack="blog" data-dashboard-title="Latest news">
            <div class="kx-sec-title mb-3">
                <i class="bi bi-newspaper"></i>Latest Blog Posts
                <a href="{{ url('/blog') }}" class="kx-sec-tag ms-auto" style="text-decoration:none;cursor:pointer;">View All <i class="bi bi-arrow-right"></i></a>
            </div>
            <style>
            .kx-db-blog-wrap { overflow: hidden; position: relative; }
            .kx-db-blog-track {
                display: flex;
                gap: 16px;
                animation: kxDbBlogScroll linear infinite;
                width: max-content;
            }
            .kx-db-blog-wrap:hover .kx-db-blog-track { animation-play-state: paused; }
            @keyframes kxDbBlogScroll {
                0%   { transform: translateX(0); }
                100% { transform: translateX(-50%); }
            }
            .kx-db-bc {
                flex: 0 0 240px;
                background: rgba(255,255,255,0.03);
                border: 1px solid rgba(0,204,0,0.1);
                border-radius: 14px;
                overflow: hidden;
                text-decoration: none !important;
                transition: border-color .25s, transform .25s;
                display: flex;
                flex-direction: column;
            }
            .kx-db-bc:hover { border-color: rgba(0,204,0,0.32); transform: translateY(-4px); }
            body.light-mode .kx-db-bc { background: #f9fdf9; border-color: rgba(0,130,17,0.12); }
            .kx-db-bc-img { width:100%; height:120px; object-fit:cover; display:block; background:rgba(0,80,0,0.2); }
            .kx-db-bc-ph  { width:100%; height:120px; background:linear-gradient(135deg,rgba(0,50,0,.5),rgba(0,20,0,.8)); display:flex; align-items:center; justify-content:center; font-size:1.8rem; color:rgba(0,204,0,0.25); }
            .kx-db-bc-body { padding:12px 14px; flex:1; display:flex; flex-direction:column; gap:5px; }
            .kx-db-bc-cat { font-size:.65rem; font-weight:700; letter-spacing:.5px; text-transform:uppercase; color:#00cc00; }
            .kx-db-bc-title { font-size:.82rem; font-weight:700; color:#e8f5e8; line-height:1.35; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
            body.light-mode .kx-db-bc-title { color:#0a1a0a; }
            .kx-db-bc-date { font-size:.68rem; color:rgba(255,255,255,.3); margin-top:auto; }
            body.light-mode .kx-db-bc-date { color:rgba(0,0,0,.35); }
            </style>
            <div class="kx-db-blog-wrap">
                <div class="kx-db-blog-track" id="kxDbBlogTrack">
                    @foreach($blogPosts as $post)
                    <a href="{{ url('/blog/'.$post->slug) }}" class="kx-db-bc">
                        @if($post->cover_image)
                            <img class="kx-db-bc-img" src="{{ $post->coverImageUrl() }}" alt="{{ $post->title }}" loading="lazy"
                                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                            <div class="kx-db-bc-ph" style="display:none"><i class="bi bi-newspaper"></i></div>
                        @else
                            <div class="kx-db-bc-ph"><i class="bi bi-newspaper"></i></div>
                        @endif
                        <div class="kx-db-bc-body">
                            @if($post->category)<span class="kx-db-bc-cat">{{ $post->category }}</span>@endif
                            <div class="kx-db-bc-title">{{ $post->title }}</div>
                            <div class="kx-db-bc-date"><i class="bi bi-calendar3 me-1"></i>{{ $post->published_at?->format('M d, Y') }}</div>
                        </div>
                    </a>
                    @endforeach
                    {{-- Duplicate for seamless infinite scroll --}}
                    @foreach($blogPosts as $post)
                    <a href="{{ url('/blog/'.$post->slug) }}" class="kx-db-bc" aria-hidden="true" tabindex="-1">
                        @if($post->cover_image)
                            <img class="kx-db-bc-img" src="{{ $post->coverImageUrl() }}" alt="{{ $post->title }}" loading="lazy"
                                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                            <div class="kx-db-bc-ph" style="display:none"><i class="bi bi-newspaper"></i></div>
                        @else
                            <div class="kx-db-bc-ph"><i class="bi bi-newspaper"></i></div>
                        @endif
                        <div class="kx-db-bc-body">
                            @if($post->category)<span class="kx-db-bc-cat">{{ $post->category }}</span>@endif
                            <div class="kx-db-bc-title">{{ $post->title }}</div>
                            <div class="kx-db-bc-date"><i class="bi bi-calendar3 me-1"></i>{{ $post->published_at?->format('M d, Y') }}</div>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>
            <script>
            (function(){
                var t = document.getElementById('kxDbBlogTrack');
                if (!t) return;
                var count = {{ $blogPosts->count() }};
                // card 240 + gap 16 = 256px per card
                var dur = Math.max(count * 3.5, 16);
                t.style.animationDuration = dur + 's';
            })();
            </script>
        </div>
        @endif

        </section>

    </div>
</div>

<div class="modal fade" id="featureComingSoonModal" tabindex="-1" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-secondary" style="background:#121b25;color:#eef4f8;border-radius:18px">
  <div class="modal-header border-secondary"><h2 class="modal-title fs-5 fw-bold"><i class="bi bi-hourglass-split text-success me-2"></i><span id="comingSoonTitle">Coming soon</span></h2><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button></div>
  <div class="modal-body text-secondary">We’re getting this service ready. Please check back soon.</div>
  <div class="modal-footer border-secondary"><button type="button" class="btn btn-success" data-bs-dismiss="modal">Got it</button></div>
 </div></div>
</div>

<div id="kxDashboardTour" aria-hidden="true">
    <svg class="kx-tour-mask" aria-hidden="true" preserveAspectRatio="none">
        <defs>
            <mask id="kxTourCutout" maskUnits="userSpaceOnUse" x="0" y="0" width="100%" height="100%">
                <rect id="kxTourMaskBase" x="0" y="0" width="100%" height="100%" fill="#fff" />
                <rect id="kxTourMaskHole" x="0" y="0" width="0" height="0" rx="18" fill="#000" />
            </mask>
        </defs>
        <rect id="kxTourShade" x="0" y="0" width="100%" height="100%" fill="rgba(2,8,4,.78)" mask="url(#kxTourCutout)" />
    </svg>
    <section class="kx-tour-tip is-centered" id="kxTourTip" role="dialog" aria-modal="true" aria-labelledby="kxTourTitle" aria-describedby="kxTourCopy" tabindex="-1">
        <div class="kx-tour-eyebrow"><i class="bi bi-stars" aria-hidden="true"></i><span id="kxTourEyebrow">WELCOME TO KAYXCHANGE</span></div>
        <h2 class="kx-tour-title" id="kxTourTitle">Your dashboard, at a glance</h2>
        <p class="kx-tour-copy" id="kxTourCopy">We’ll show you where to find your balances, trading tools and account activity. This short guide is optional and can be opened again any time.</p>
        <div class="kx-tour-progress" id="kxTourProgress" aria-hidden="true"></div>
        <label class="kx-tour-never"><input type="checkbox" id="kxTourNeverShow"> Don’t show this guide again</label>
        <div class="kx-tour-footer">
            <button type="button" class="kx-tour-button" id="kxTourSkip">Skip guide</button>
            <span class="kx-tour-step-count" id="kxTourStepCount">Welcome</span>
            <button type="button" class="kx-tour-button" id="kxTourBack">Back</button>
            <button type="button" class="kx-tour-button kx-tour-button-primary" id="kxTourNext">Start <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></button>
        </div>
    </section>
</div>

<script>
(function () {
    const tour = document.getElementById('kxDashboardTour');
    if (!tour) return;

    const userKey = @json('kayxchange_dashboard_tour_v1_' . Auth::id());
    const steps = [
        { title: 'Your dashboard, at a glance', copy: 'We’ll show you where to find your balances, trading tools and account activity. This short guide is optional and can be opened again any time.', icon: 'bi-stars', eyebrow: 'WELCOME TO KAYXCHANGE' },
        { selector: '#kx-tour-balance', title: 'Your money overview', copy: 'See your available Naira and USD balances, combined wallet value, and use the wallet shortcuts to add or move funds.', icon: 'bi-wallet2', eyebrow: 'BALANCES' },
        { selector: '#kx-tour-actions .kx-qi-buy', title: 'Buy crypto', copy: 'Start a crypto purchase here. You’ll review the rate, amount and payment instructions before confirming.', icon: 'bi-cart-check', eyebrow: 'BUY' },
        { selector: '#kx-tour-actions .kx-qi-sell', title: 'Sell crypto', copy: 'Create a sell request and follow its status from your dashboard. Check the coin and network details carefully before sending.', icon: 'bi-arrow-left-right', eyebrow: 'SELL' },
        { selector: '#kx-tour-actions .kx-qi-dep', title: 'Deposit to your account', copy: 'Choose a deposit method and follow the displayed instructions. Always match the asset and network shown on the deposit page.', icon: 'bi-arrow-down-circle', eyebrow: 'DEPOSIT' },
        { selector: '#kx-tour-actions .kx-qi-wd', title: 'Withdraw securely', copy: 'Request a withdrawal from here. Some withdrawals require identity verification and admin review before processing.', icon: 'bi-shield-lock', eyebrow: 'WITHDRAW' },
        { selector: '#kx-tour-bills', title: 'Bills and utilities', copy: 'When enabled, this section lets you access services such as airtime, data, electricity and cable TV. Unavailable services are labelled.', icon: 'bi-lightning-charge', eyebrow: 'EVERYDAY PAYMENTS' },
        { selector: '#kx-tour-wallets', title: 'Explore your wallets', copy: 'Open your USD wallet, supported crypto wallets, wallet overview or crypto portfolio from these shortcuts.', icon: 'bi-coin', eyebrow: 'WALLETS' },
        { selector: '#kx-tour-forum', title: 'Join the community', copy: 'Ask questions, discuss crypto news and learn from other members. Posts are moderated; never share your PIN, password or wallet recovery phrase.', icon: 'bi-chat-square-heart', eyebrow: 'COMMUNITY' },
        { selector: '#kx-tour-history', title: 'Track activity', copy: 'Review recent transactions here, then open the full history when you need more detail. You can restart this guide from the Dashboard guide button.', icon: 'bi-clock-history', eyebrow: 'HISTORY' }
    ];

    const tip = document.getElementById('kxTourTip');
    const title = document.getElementById('kxTourTitle');
    const copy = document.getElementById('kxTourCopy');
    const eyebrow = document.getElementById('kxTourEyebrow');
    const count = document.getElementById('kxTourStepCount');
    const nextButton = document.getElementById('kxTourNext');
    const backButton = document.getElementById('kxTourBack');
    const hole = document.getElementById('kxTourMaskHole');
    const svg = tour.querySelector('svg');
    let current = 0;
    let activeTarget = null;
    let isOpen = false;

    function rememberDone() {
        try {
            localStorage.setItem(userKey, document.getElementById('kxTourNeverShow')?.checked ? 'never' : 'done');
        } catch (_) {}
    }

    function clearTarget() {
        if (activeTarget) activeTarget.classList.remove('kx-tour-highlight');
        activeTarget = null;
        document.body.classList.remove('kx-tour-running');
        hole.setAttribute('width', '0');
        hole.setAttribute('height', '0');
    }

    function closeTour() {
        if (!isOpen) return;
        clearTarget();
        isOpen = false;
        tour.classList.remove('is-open');
        tour.setAttribute('aria-hidden', 'true');
        rememberDone();
        document.getElementById('kx-start-dashboard-tour')?.focus({ preventScroll: true });
    }

    function placeTip(target) {
        tip.classList.remove('is-centered');
        const viewport = window.visualViewport;
        const viewportLeft = viewport ? viewport.offsetLeft : 0;
        const viewportTop = viewport ? viewport.offsetTop : 0;
        const viewportWidth = viewport ? viewport.width : window.innerWidth;
        const viewportHeight = viewport ? viewport.height : window.innerHeight;
        const gap = 16;
        tip.style.maxHeight = Math.max(180, viewportHeight - gap * 2) + 'px';
        tip.style.left = (viewportLeft + gap) + 'px';
        tip.style.top = (viewportTop + gap) + 'px';
        if (!target) {
            tip.classList.add('is-centered');
            // Remove the inline corner coordinates so CSS can center the welcome card.
            tip.style.left = '';
            tip.style.top = '';
            return;
        }

        const rect = target.getBoundingClientRect();
        const width = Math.min(360, viewportWidth - gap * 2);
        const tipHeight = tip.offsetHeight;
        const minLeft = viewportLeft + gap;
        const maxLeft = viewportLeft + viewportWidth - width - gap;
        const left = Math.max(minLeft, Math.min(maxLeft, rect.left + rect.width / 2 - width / 2));
        const below = rect.bottom + gap + tipHeight <= viewportTop + viewportHeight - gap;
        const preferredTop = below ? rect.bottom + gap : rect.top - tipHeight - gap;
        const top = Math.max(viewportTop + gap, Math.min(viewportTop + viewportHeight - tipHeight - gap, preferredTop));
        tip.style.left = left + 'px';
        tip.style.top = top + 'px';
    }

    function paintMask(target) {
        const w = window.innerWidth;
        const h = window.innerHeight;
        svg.setAttribute('viewBox', `0 0 ${w} ${h}`);
        if (!target) {
            hole.setAttribute('width', '0');
            hole.setAttribute('height', '0');
            return;
        }
        const rect = target.getBoundingClientRect();
        const pad = 8;
        const x = Math.max(4, rect.left - pad);
        const y = Math.max(4, rect.top - pad);
        const right = Math.min(w - 4, rect.right + pad);
        const bottom = Math.min(h - 4, rect.bottom + pad);
        hole.setAttribute('x', x);
        hole.setAttribute('y', y);
        hole.setAttribute('width', Math.max(0, right - x));
        hole.setAttribute('height', Math.max(0, bottom - y));
    }

    function showStep(index) {
        if (index >= steps.length) { closeTour(); return; }
        current = Math.max(0, index);
        clearTarget();
        const step = steps[current];
        activeTarget = step.selector ? document.querySelector(step.selector) : null;
        if (step.selector && !activeTarget) { showStep(current + 1); return; }
        if (activeTarget) {
            // Settle the target before measuring it; smooth scrolling caused the guide
            // to calculate against its old position and appear at the top of the page.
            activeTarget.scrollIntoView({ behavior: 'auto', block: 'center', inline: 'nearest' });
            activeTarget.classList.add('kx-tour-highlight');
            document.body.classList.add('kx-tour-running');
        }

        title.textContent = step.title;
        copy.textContent = step.copy;
        eyebrow.innerHTML = `<i class="bi ${step.icon}" aria-hidden="true"></i><span>${step.eyebrow}</span>`;
        count.textContent = current === 0 ? 'Welcome' : `${current} of ${steps.length - 1}`;
        backButton.disabled = current === 0;
        nextButton.innerHTML = current === steps.length - 1 ? 'Finish <i class="bi bi-check2 ms-1" aria-hidden="true"></i>' : (current === 0 ? 'Start <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>' : 'Next <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>');
        document.getElementById('kxTourProgress').innerHTML = steps.slice(1).map((_, i) => `<span class="${i + 1 < current ? 'is-done' : ''} ${i + 1 === current ? 'is-active' : ''}"></span>`).join('');

        requestAnimationFrame(() => requestAnimationFrame(() => {
            if (activeTarget && !activeTarget.isConnected) { showStep(current + 1); return; }
            paintMask(activeTarget);
            placeTip(activeTarget);
        }));
    }

    function startTour() {
        try { if (localStorage.getItem(userKey) === 'never') return; } catch (_) {}
        isOpen = true;
        current = 0;
        tour.classList.add('is-open');
        tour.setAttribute('aria-hidden', 'false');
        showStep(0);
        window.setTimeout(() => tip.focus({ preventScroll: true }), 80);
    }

    const guideButton = document.getElementById('kx-start-dashboard-tour');
    const neverShow = document.getElementById('kxTourNeverShow');
    try {
        if (localStorage.getItem(userKey) === 'never') {
            if (guideButton) guideButton.hidden = true;
            if (neverShow) neverShow.checked = true;
        }
    } catch (_) {}
    neverShow?.addEventListener('change', () => {
        try {
            if (neverShow.checked) {
                localStorage.setItem(userKey, 'never');
                if (guideButton) guideButton.hidden = true;
                if (isOpen) closeTour();
            } else {
                localStorage.removeItem(userKey);
                if (guideButton) guideButton.hidden = false;
            }
        } catch (_) {}
    });
    guideButton?.addEventListener('click', startTour);
    document.getElementById('kxTourSkip').addEventListener('click', closeTour);
    backButton.addEventListener('click', () => showStep(current - 1));
    nextButton.addEventListener('click', () => showStep(current + 1));
    window.addEventListener('resize', () => { if (isOpen) { paintMask(activeTarget); placeTip(activeTarget); } });
    window.visualViewport?.addEventListener('resize', () => { if (isOpen) { paintMask(activeTarget); placeTip(activeTarget); } });
    window.addEventListener('scroll', () => { if (isOpen) { paintMask(activeTarget); placeTip(activeTarget); } }, { passive: true });
    document.addEventListener('keydown', (event) => { if (isOpen && event.key === 'Escape') closeTour(); });

    let seen = false;
    try { seen = ['done', 'never'].includes(localStorage.getItem(userKey)); } catch (_) {}
    if (!seen) window.setTimeout(startTour, 650);
})();
</script>

<script>
document.querySelectorAll('[data-coming-soon]').forEach(button=>button.addEventListener('click',()=>{
 const title=document.getElementById('comingSoonTitle'); if(title) title.textContent=button.dataset.comingSoon+' is coming soon';
 if(window.bootstrap?.Modal) bootstrap.Modal.getOrCreateInstance(document.getElementById('featureComingSoonModal')).show();
 else window.alert(button.dataset.comingSoon+' is coming soon. Please check back soon.');
}));
</script>

<script>
    let allTransactions = @json($transactions);

    document.addEventListener('DOMContentLoaded', () => {
        // ---- Pending count ----
        fetchRates();
        fetchPrices();
        renderTransactions(allTransactions);
    });

    // ---- Rates ----
    const dashboardRateFallback = @json($rates ?? []);

    function rateRowsFromMap(rateMap) {
        if (!rateMap || typeof rateMap !== 'object') return [];
        return Object.entries(rateMap).map(([coin, rates]) => ({
            coin,
            buy_rate: rates?.buy_rate,
            sell_rate: rates?.sell_rate
        }));
    }

    function fetchRates() {
        const c = document.getElementById('rates-container');
        if (!c) return;
        // Show the controller's current rates right away while the live refresh runs.
        const fallbackRows = rateRowsFromMap(dashboardRateFallback);
        if (fallbackRows.length) renderRates(fallbackRows);
        else c.innerHTML = '<tr><td colspan="3" class="text-center py-4"><div class="kx-skel" style="height:14px;width:55%;margin:0 auto 6px"></div><div class="kx-skel" style="height:14px;width:40%;margin:0 auto"></div></td></tr>';

        fetch('{{ route('calc.rates') }}', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(data => {
                const liveRows = rateRowsFromMap(data);
                if (!liveRows.length) throw new Error('No live trade rates returned.');
                renderRates(liveRows);
            })
            .catch(() => {
                if (!fallbackRows.length) {
                    c.innerHTML = '<tr><td colspan="3" class="text-center py-4" style="color:rgba(255,255,255,0.3)"><i class="bi bi-wifi-off me-2"></i>Unable to load rates</td></tr>';
                }
            });
    }

    function renderRates(rates) {
        const c = document.getElementById('rates-container');
        if (!c) return;
        if (!rates || !rates.length) { c.innerHTML = '<tr><td colspan="3" class="text-center py-4" style="color:rgba(255,255,255,0.3)">No rates available</td></tr>'; return; }
        const formatRate = value => Number.isFinite(Number(value)) && Number(value) > 0
            ? '₦' + Number(value).toLocaleString('en-NG', {minimumFractionDigits:2, maximumFractionDigits:2})
            : '—';
        c.innerHTML = rates.map(r => `
            <tr>
                <td><div class="kx-coin-row"><span style="font-weight:600">${r.coin}</span></div></td>
                <td class="kx-rate-buy">${formatRate(r.buy_rate)}</td>
                <td class="kx-rate-sell">${formatRate(r.sell_rate)}</td>
            </tr>`).join('');
    }

    // ---- Prices ----
    function fetchPrices() {
        const c = document.getElementById('prices-container');
        fetch('https://api.coingecko.com/api/v3/coins/markets?vs_currency=usd&ids=bitcoin,ethereum,tether,binancecoin,litecoin&order=market_cap_desc&price_change_percentage=24h', { headers: { 'Accept': 'application/json' } })
            .then(r => { if (!r.ok) throw 0; return r.json(); })
            .then(data => renderPrices(data))
            .catch(() => {
                const fb = @json(isset($prices) ? $prices : []);
                if (Object.keys(fb).length) {
                    renderPrices(Object.entries(fb).map(([coin, p]) => ({ id: coin.toLowerCase(), symbol: coin, current_price: p.usd, image: p.image, price_change_percentage_24h: 0 })));
                } else {
                    c.innerHTML = '<div style="padding:20px;text-align:center;font-size:0.85rem;color:rgba(255,255,255,0.3)"><i class="bi bi-wifi-off me-2"></i>Unable to load prices</div>';
                }
            });
    }

    function renderPrices(prices) {
        const c = document.getElementById('prices-container');
        if (!prices || !prices.length) { c.innerHTML = '<div style="padding:16px;text-align:center;color:rgba(255,255,255,0.3)">No data available</div>'; return; }
        c.innerHTML = prices.map(p => {
            const chg = p.price_change_percentage_24h || 0;
            const up  = chg >= 0;
            const price = p.current_price >= 1000
                ? '$' + p.current_price.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})
                : '$' + p.current_price.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:4});
            return `<div class="kx-pr-row">
                <img class="kx-pr-img" src="${p.image||''}" alt="${p.symbol}" loading="lazy">
                <div style="flex:1;min-width:0">
                    <div class="kx-pr-sym">${p.symbol.toUpperCase()}</div>
                    <div class="kx-pr-name">${p.name||''}</div>
                </div>
                <div style="text-align:right">
                    <div class="kx-pr-usd">${price}</div>
                    <span class="kx-pr-chg ${up?'kx-pr-up':'kx-pr-dn'}"><i class="bi bi-arrow-${up?'up':'down'}-right"></i>${up?'+':''}${chg.toFixed(2)}%</span>
                </div>
            </div>`;
        }).join('');
    }

    // ---- Transactions ----
    function fetchTransactions() {
        const q = document.getElementById('transaction-search').value;
        const t = document.getElementById('transaction-filter').value;
        fetch(`/transactions?search=${encodeURIComponent(q)}&type=${t}&limit=5`, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(data => { allTransactions = data; renderTransactions(data); })
            .catch(err => {
                document.getElementById('transactions-container').innerHTML =
                    `<tr><td colspan="6" class="text-center py-4" style="color:#ef4444"><i class="bi bi-exclamation-triangle me-2"></i>Error loading transactions: ${err.message}</td></tr>`;
            });
    }

    function renderTransactions(transactions) {
        const c = document.getElementById('transactions-container');
        if (!transactions || !transactions.length) {
            c.innerHTML = '<tr><td colspan="6" class="text-center py-5" style="color:rgba(255,255,255,0.3)"><i class="bi bi-inbox me-2"></i>No transactions found</td></tr>';
            return;
        }
        c.innerHTML = transactions.map(tx => {
            const typ = tx.type || '';
            const typClass = typ === 'buy' ? 'kx-tx-buy' : (typ === 'sell' ? 'kx-tx-sell' : (typ === 'withdrawal' ? 'kx-tx-wd' : (typ === 'deposit' ? 'kx-tx-dep' : 'kx-tx-other')));
            const amtClass  = typ === 'buy' ? 'kx-rate-buy' : (typ === 'sell' ? 'kx-rate-sell' : '');
            const sts = (tx.status || '').toLowerCase();
            const stsClass = sts === 'pending' ? 'kx-status-pending' : (sts === 'approved' || sts === 'completed' ? 'kx-status-approved' : (sts === 'rejected' || sts === 'failed' ? 'kx-status-rejected' : 'kx-status-pending'));
            return `<tr>
                <td>${new Date(tx.created_at).toLocaleDateString('en-NG')}</td>
                <td><span class="kx-tx-badge ${typClass}">${typ.charAt(0).toUpperCase()+typ.slice(1)}</span></td>
                <td>${typ === 'withdrawal' ? (tx.bank_account||'N/A') : (tx.coin||'N/A')}</td>
                <td class="${amtClass}">${tx.amount_ngn ? '₦'+parseFloat(tx.amount_ngn).toLocaleString('en-NG',{minimumFractionDigits:2,maximumFractionDigits:2}) : 'N/A'}</td>
                <td>${tx.amount_usd ? '$'+parseFloat(tx.amount_usd).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2}) : 'N/A'}</td>
                <td><span class="kx-status ${stsClass}">${tx.status||'N/A'}</span></td>
            </tr>`;
        }).join('');
    }
</script>

<script>
// Auto-load personalised AI insight
(function(){
    const el = document.getElementById('ai-insight-text');
    const greetingName = @json(explode(' ', trim(Auth::user()->name ?? 'there'))[0]);
    const greeting = 'Hi ' + greetingName + '! Welcome to KayXchange. Explore the latest crypto rates, and contact support if you need a hand getting started.';
    if (el) el.textContent = greeting;
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 10000);
    fetch('{{ route("ai.dashboard-insight") }}', {
        method: 'POST',
        headers: {'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body: JSON.stringify({}),
        signal: controller.signal
    })
    .then(r => { if (!r.ok) throw new Error('Insight request unavailable'); return r.json(); })
    .then(data => {
        clearTimeout(timeout);
        if (el && typeof data.insight === 'string' && data.insight.trim()) el.textContent = data.insight;
    })
    .catch(() => {
        clearTimeout(timeout);
        if (el) el.textContent = greeting;
    });
})();
</script>

<script>
(function(){
    const root=document.getElementById('kxDashboardStacks');
    if(!root)return;
    const layoutUrl=@json(route('dashboard.layout.update'));
    const csrf=@json(csrf_token());
    const initial=@json($dashboardLayout ?? ['order'=>[],'visible'=>[]]);
    const nodes=()=>Array.from(root.children).filter(node=>node.hasAttribute('data-dashboard-stack'));
    const all=nodes();
    let current={order:[...(initial.order||[])],visible:[...(initial.visible||[])]};
    let original=JSON.parse(JSON.stringify(current));
    let editing=false,dragging=null;
    const byId=Object.fromEntries(all.map(node=>[node.dataset.dashboardStack,node]));
    const orderNodes=order=>{const ids=[...order,...all.map(n=>n.dataset.dashboardStack).filter(id=>!order.includes(id))];ids.forEach(id=>{if(byId[id])root.appendChild(byId[id])})};
    const setVisible=visible=>all.forEach(node=>node.hidden=!visible.includes(node.dataset.dashboardStack));
    orderNodes(current.order);setVisible(current.visible);
    const customize=document.getElementById('kxCustomizeStacks'),save=document.getElementById('kxSaveStacks'),cancel=document.getElementById('kxCancelStacks'),reset=document.getElementById('kxResetStacks'),panel=document.getElementById('kxStackVisibility'),status=document.getElementById('kxStackStatus');
    function announce(message,error=false){if(status){status.textContent=message;status.style.color=error?'#fb9c9c':'#7ce39b'}}
    function syncCurrent(){current.order=nodes().map(node=>node.dataset.dashboardStack);current.visible=all.filter(node=>!node.hidden).map(node=>node.dataset.dashboardStack)}
    function move(node,delta){const visible=nodes().filter(item=>!item.hidden),index=visible.indexOf(node),target=visible[index+delta];if(!target)return;if(delta<0)root.insertBefore(node,target);else root.insertBefore(target,node);syncCurrent()}
    function buildEditor(){
        panel.innerHTML='';
        all.forEach(node=>{
            const id=node.dataset.dashboardStack,label=node.dataset.dashboardTitle||id;
            const row=document.createElement('label');row.className='kx-stack-check';
            const checkbox=document.createElement('input');checkbox.type='checkbox';checkbox.checked=!node.hidden;checkbox.dataset.stackVisible=id;
            checkbox.addEventListener('change',()=>{if(!checkbox.checked&&panel.querySelectorAll('input[type="checkbox"]:checked').length===0){checkbox.checked=true;announce('Keep at least one dashboard section visible.',true);return}node.hidden=!checkbox.checked;syncCurrent()});
            const text=document.createElement('span');text.textContent=label;
            row.append(checkbox,text);panel.appendChild(row);
            const tools=document.createElement('div');tools.className='kx-stack-card-tools';
            const grip=document.createElement('button');grip.type='button';grip.className='kx-stack-tool kx-stack-drag';grip.draggable=true;grip.title='Drag to move';grip.setAttribute('aria-label','Drag to rearrange '+label);grip.innerHTML='<i class="bi bi-grip-vertical"></i>';
            grip.addEventListener('dragstart',event=>{dragging=node;node.classList.add('is-dragging');event.dataTransfer.effectAllowed='move';event.dataTransfer.setData('text/plain',id)});
            grip.addEventListener('dragend',()=>{node.classList.remove('is-dragging');dragging=null;syncCurrent()});
            const up=document.createElement('button');up.type='button';up.className='kx-stack-tool';up.title='Move up';up.setAttribute('aria-label','Move '+label+' up');up.innerHTML='<i class="bi bi-arrow-up"></i>';up.addEventListener('click',()=>move(node,-1));
            const down=document.createElement('button');down.type='button';down.className='kx-stack-tool';down.title='Move down';down.setAttribute('aria-label','Move '+label+' down');down.innerHTML='<i class="bi bi-arrow-down"></i>';down.addEventListener('click',()=>move(node,1));
            tools.append(grip,up,down);node.prepend(tools);
            node.addEventListener('dragover',event=>{if(!editing||!dragging||dragging===node)return;event.preventDefault();const rect=node.getBoundingClientRect();const after=event.clientY>rect.top+rect.height/2;root.insertBefore(dragging,after?node.nextSibling:node)});
        });
    }
    function setEditing(on){editing=on;root.classList.toggle('is-editing',on);customize.hidden=on;save.hidden=!on;cancel.hidden=!on;reset.hidden=!on;panel.hidden=!on;if(on){original=JSON.parse(JSON.stringify(current));buildEditor();announce('Drag sections or use the arrow controls. Choose what stays visible.')}else{root.querySelectorAll('.kx-stack-card-tools').forEach(el=>el.remove());announce('')}}
    customize?.addEventListener('click',()=>setEditing(true));
    cancel?.addEventListener('click',()=>{current=JSON.parse(JSON.stringify(original));orderNodes(current.order);setVisible(current.visible);setEditing(false)});
    save?.addEventListener('click',async()=>{
        syncCurrent();
        const rendered=new Set(current.order);current.order.push(...(original.order||[]).filter(id=>!rendered.has(id)));
        const visibleSet=new Set(current.visible);current.visible.push(...(original.visible||[]).filter(id=>!all.some(node=>node.dataset.dashboardStack===id)&&!visibleSet.has(id)));
        save.disabled=true;announce('Saving your arrangement…');
        try{const response=await fetch(layoutUrl,{method:'PUT',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(current)});const data=await response.json();if(!response.ok)throw new Error(data.message||'Could not save your layout.');setEditing(false);announce(data.message||'Layout saved.');}
        catch(error){announce(error.message||'Could not save your layout.',true)}finally{save.disabled=false}
    });
    reset?.addEventListener('click',async()=>{
        reset.disabled=true;announce('Restoring the admin default…');
        try{const response=await fetch(layoutUrl,{method:'PUT',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({reset:true})});const data=await response.json();if(!response.ok)throw new Error(data.message||'Could not reset the layout.');location.reload()}
        catch(error){announce(error.message||'Could not reset the layout.',true);reset.disabled=false}
    });
})();
</script>
@endsection
