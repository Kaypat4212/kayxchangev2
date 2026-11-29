(function () {
    'use strict';

    const storageKey = 'kayxchange_sound_effects_enabled_v1';
    let context = null;
    let master = null;

    function enabled() {
        try {
            const value = localStorage.getItem(storageKey);
            return value !== 'off';
        } catch (_) { return true; }
    }

    function audio() {
        const AudioContext = window.AudioContext || window.webkitAudioContext;
        if (!AudioContext) return null;
        if (!context) {
            context = new AudioContext();
            master = context.createGain();
            master.gain.value = 0.14;
            master.connect(context.destination);
        }
        if (context.state === 'suspended') context.resume().catch(function () {});
        return context;
    }

    function tone(frequency, start, duration, type, volume, endFrequency) {
        const ctx = audio();
        if (!ctx || !enabled()) return;
        const oscillator = ctx.createOscillator();
        const gain = ctx.createGain();
        oscillator.type = type || 'sine';
        oscillator.frequency.setValueAtTime(frequency, start);
        if (endFrequency) oscillator.frequency.exponentialRampToValueAtTime(endFrequency, start + duration);
        gain.gain.setValueAtTime(0.0001, start);
        gain.gain.exponentialRampToValueAtTime(volume || 0.18, start + Math.min(0.012, duration / 3));
        gain.gain.exponentialRampToValueAtTime(0.0001, start + duration);
        oscillator.connect(gain);
        gain.connect(master);
        oscillator.start(start);
        oscillator.stop(start + duration + 0.01);
    }

    function play(name) {
        if (!enabled()) return;
        const ctx = audio();
        if (!ctx) return;
        const now = ctx.currentTime + 0.005;
        if (name === 'tap') tone(560, now, 0.045, 'sine', 0.11, 760);
        else if (name === 'success') {
            tone(523.25, now, 0.12, 'sine', 0.17);
            tone(659.25, now + 0.09, 0.13, 'sine', 0.16);
            tone(783.99, now + 0.18, 0.18, 'sine', 0.15);
        } else if (name === 'error') {
            tone(392, now, 0.13, 'triangle', 0.13, 311);
            tone(311, now + 0.12, 0.17, 'triangle', 0.11, 247);
        } else if (name === 'notification') {
            tone(659.25, now, 0.12, 'sine', 0.14);
            tone(880, now + 0.13, 0.2, 'sine', 0.12);
        } else if (name === 'complete') {
            tone(440, now, 0.13, 'sine', 0.16);
            tone(554.37, now + 0.1, 0.14, 'sine', 0.15);
            tone(659.25, now + 0.2, 0.23, 'sine', 0.14);
        }
    }

    function setEnabled(value) {
        try { localStorage.setItem(storageKey, value ? 'on' : 'off'); } catch (_) {}
        document.dispatchEvent(new CustomEvent('kx:sounds-changed', { detail: { enabled: !!value } }));
    }

    window.KXSoundEffects = { play: play, isEnabled: enabled, setEnabled: setEnabled, storageKey: storageKey };

    document.addEventListener('click', function (event) {
        const target = event.target instanceof Element ? event.target.closest('button:not([disabled]), input[type="submit"], a[href]') : null;
        if (!target || target.closest('[data-kx-sound-control], [data-bs-dismiss], .kx-theme-btn, #toggle-mode, #adminModeToggleBtn')) return;
        if (target.matches('button[type="submit"], input[type="submit"]') || target.closest('a[href*="/buy"],a[href*="/sell"],a[href*="deposit"],a[href*="withdraw"],a[href*="/wallet"],a[href*="gift-cards"]')) play('tap');
    }, true);

    const sounded = new WeakSet();
    function inspect(node) {
        if (!(node instanceof Element)) return;
        const candidates = [node, ...node.querySelectorAll('.alert, [role="alert"], [data-kx-toast]')];
        for (const item of candidates) {
            if (sounded.has(item)) continue;
            const text = (item.innerText || '').trim();
            if (!text) continue;
            if (item.matches('.alert-success,[data-kx-toast="success"],.toast-success')) { sounded.add(item); play(/deposit|received|credited|payment|trade|sent|withdraw|purchase|converted|complete/i.test(text) ? 'complete' : 'success'); }
            else if (item.matches('.alert-danger,[data-kx-toast="error"],.toast-error')) { sounded.add(item); play('error'); }
            else if (item.matches('.alert-warning,[data-kx-toast="info"],.toast-info')) { sounded.add(item); play('notification'); }
        }
    }
    if ('MutationObserver' in window) new MutationObserver(function (records) {
        records.forEach(function (record) { record.addedNodes.forEach(inspect); });
    }).observe(document.documentElement, { childList: true, subtree: true });
})();
