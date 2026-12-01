(() => {
    // Dialog: jalan tanpa bergantung pada prefers-reduced-motion.
    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-dialog-open]');

        if (opener) {
            const dialog = document.getElementById(opener.dataset.dialogOpen);
            if (dialog && typeof dialog.showModal === 'function') {
                event.preventDefault();
                dialog.showModal();
            }
            return;
        }

        const closer = event.target.closest('[data-dialog-close]');
        if (closer) {
            const dialog = closer.closest('dialog');
            if (dialog) {
                event.preventDefault();
                dialog.close();
            }
        }
    });

    document.querySelectorAll('dialog').forEach((dialog) => {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });

    const confirmDialog = document.getElementById('dialog-konfirmasi');
    const confirmText = document.getElementById('dialog-konfirmasi-teks');
    const confirmAction = document.getElementById('dialog-konfirmasi-aksi');

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === '1' || confirmDialog === null) {
                return;
            }

            event.preventDefault();
            confirmText.textContent = form.dataset.confirm;
            confirmAction.textContent = form.dataset.confirmLabel || 'LANJUTKAN';
            confirmDialog.returnValue = '';

            confirmDialog.addEventListener(
                'close',
                () => {
                    if (confirmDialog.returnValue === 'ok') {
                        form.dataset.confirmed = '1';
                        form.submit();
                    }
                },
                { once: true }
            );

            confirmDialog.showModal();
        });
    });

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
        '.row',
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
