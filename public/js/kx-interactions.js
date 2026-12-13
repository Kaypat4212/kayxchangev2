(function () {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const selectors = 'button, .btn, [role="button"], .kx-bnav-item, .kx-bnav-center-btn';
    const originalPositions = new WeakMap();

    function pressFeedback(element) {
        element.classList.add('kx-pressed');
        window.setTimeout(() => element.classList.remove('kx-pressed'), 150);
    }

    function ripple(element, clientX, clientY) {
        if (!element || element.matches(':disabled, [aria-disabled="true"]')) return;
        const rect = element.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        if (getComputedStyle(element).position === 'absolute') {
            pressFeedback(element);
            return;
        }

        if (getComputedStyle(element).position === 'static') {
            if (!originalPositions.has(element)) originalPositions.set(element, element.style.position);
            element.style.position = 'relative';
        }

        const diameter = Math.max(rect.width, rect.height) * 2;
        const x = Number.isFinite(clientX) ? clientX - rect.left : rect.width / 2;
        const y = Number.isFinite(clientY) ? clientY - rect.top : rect.height / 2;
        const mark = document.createElement('span');
        element.classList.add('kx-ripple-host');
        mark.className = 'kx-ripple';
        mark.setAttribute('aria-hidden', 'true');
        mark.style.width = `${diameter}px`;
        mark.style.height = `${diameter}px`;
        mark.style.left = `${x - diameter / 2}px`;
        mark.style.top = `${y - diameter / 2}px`;
        element.appendChild(mark);
        pressFeedback(element);

        window.setTimeout(() => {
            mark.remove();
            if (!element.querySelector('.kx-ripple')) element.classList.remove('kx-ripple-host');
            if (!element.querySelector('.kx-ripple') && originalPositions.has(element)) {
                element.style.position = originalPositions.get(element);
                originalPositions.delete(element);
            }
        }, 620);
    }

    document.addEventListener('pointerdown', (event) => {
        if (event.button !== undefined && event.button !== 0) return;
        const element = event.target.closest(selectors);
        if (element) ripple(element, event.clientX, event.clientY);
    }, { passive: true });

    document.addEventListener('keydown', (event) => {
        if (event.repeat || (event.key !== 'Enter' && event.key !== ' ')) return;
        const element = event.target.closest(selectors);
        if (element) ripple(element);
    });
})();
