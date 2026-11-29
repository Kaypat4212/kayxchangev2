(function () {
    'use strict';
    var modes = ['dark', 'light', 'campaign'];
    var icons = {
        dark: 'bi bi-moon-stars-fill',
        light: 'bi bi-sun-fill',
        campaign: 'bi bi-stars'
    };

    function apply(theme) {
        theme = modes.indexOf(theme) !== -1 ? theme : 'dark';
        var body = document.body;
        var root = document.documentElement;
        root.setAttribute('data-kx-theme', theme);
        root.setAttribute('data-bs-theme', theme === 'dark' ? 'dark' : 'light');
        if (!body) return theme;
        body.classList.toggle('light-mode', theme === 'light');
        body.classList.toggle('kx-light', theme === 'light');
        body.classList.toggle('dark-mode', theme === 'dark');
        body.classList.toggle('kx-theme-campaign', theme === 'campaign');
        body.setAttribute('data-kx-theme', theme);

        var palettes = window.KXThemePalettes || {};
        var palette = palettes[theme] || {};
        var tokens = { page: '--kx-theme-page', surface: '--kx-theme-surface', text: '--kx-theme-ink', muted: '--kx-theme-muted', primary: '--kx-theme-primary', accent: '--kx-theme-accent', border: '--kx-theme-border' };
        Object.keys(tokens).forEach(function (key) {
            var value = palette[key];
            if (typeof value === 'string' && /^#[0-9a-f]{6}$/i.test(value)) root.style.setProperty(tokens[key], value);
        });

        var icon = document.getElementById('mode-icon') || document.getElementById('adminModeIcon');
        if (icon) icon.className = icons[theme];
        var label = document.getElementById('mode-label');
        var labels = window.KXThemeLabels || { dark: 'Dark', light: 'Light', campaign: 'KayXchange Flyer' };
        if (label) label.textContent = labels[theme] || theme;
        ['toggle-mode', 'adminModeToggleBtn', 'themeToggle', 'lx-theme-btn'].forEach(function (id) {
            var button = document.getElementById(id);
            if (button) {
                button.setAttribute('aria-pressed', theme !== 'dark' ? 'true' : 'false');
                button.title = 'Current theme: ' + (labels[theme] || theme) + '. Click to change.';
                button.setAttribute('aria-label', 'Current theme: ' + (labels[theme] || theme) + '. Activate to change theme.');
            }
        });
        var legacyIcon = document.getElementById('themeIcon');
        if (legacyIcon) legacyIcon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        return theme;
    }

    function current() {
        var stored = localStorage.getItem('theme');
        if (modes.indexOf(stored) !== -1) return stored;
        // Migrate the older dashboard-only preference once.
        var old = localStorage.getItem('dashboardTheme');
        return old === 'light' ? 'light' : 'dark';
    }

    function toggle() {
        var next = { dark: 'light', light: 'campaign', campaign: 'dark' }[current()];
        localStorage.setItem('theme', next);
        localStorage.setItem('dashboardTheme', next);
        apply(next);
    }

    window.KXTheme = { apply: apply, toggle: toggle, current: current };
    apply(current());
    document.addEventListener('click', function (event) {
        var button = event.target.closest('#toggle-mode, #adminModeToggleBtn, #themeToggle, #lx-theme-btn');
        if (!button) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        toggle();
    }, true);
    window.addEventListener('storage', function (event) {
        if (event.key === 'theme') apply(event.newValue);
    });
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { apply(current()); });
    }
})();
