(() => {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce) {
        return;
    }

    const revealSelectors = [
        '.hero-copy',
        '.hero-stats',
        '.metric-primary',
        '.stat-row .stat',
        '.list .item',
        '.page-head',
        '.stat-cell',
        '.card',
        '.panel',
        '.filters',
        '.metric',
    ];

    const targets = [];
    revealSelectors.forEach((selector) => {
        document.querySelectorAll(selector).forEach((el) => targets.push(el));
    });

    targets.forEach((el, index) => {
        el.classList.add('sv-reveal');
        el.style.animationDelay = `${Math.min(index, 8) * 45}ms`;
    });

    const easeOut = (t) => 1 - Math.pow(1 - t, 3);

    document.querySelectorAll('[data-count]').forEach((el) => {
        const target = Number(el.getAttribute('data-count'));
        if (!Number.isFinite(target) || target <= 0) {
            return;
        }

        const duration = 720;
        const start = performance.now();
        el.textContent = '0';

        const tick = (now) => {
            const progress = Math.min(1, (now - start) / duration);
            el.textContent = String(Math.round(target * easeOut(progress)));

            if (progress < 1) {
                requestAnimationFrame(tick);
            }
        };

        requestAnimationFrame(tick);
    });
})();
