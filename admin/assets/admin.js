(() => {
    // ---------- dialog ----------
    const openDialog = (dialog) => {
        if (dialog && typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
    };

    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-dialog-open]');

        if (opener) {
            event.preventDefault();
            openDialog(document.getElementById(opener.dataset.dialogOpen));
            return;
        }

        const closer = event.target.closest('[data-dialog-close]');
        if (closer) {
            event.preventDefault();
            const dialog = closer.closest('dialog');
            if (dialog) {
                dialog.close();
            }
            return;
        }

        const deleteBtn = event.target.closest('[data-delete-open]');
        if (deleteBtn) {
            event.preventDefault();
            const dialog = document.getElementById('dialog-hapus');
            const form = dialog ? dialog.querySelector('form') : null;

            if (form) {
                form.action = deleteBtn.dataset.action || '';
                const title = dialog.querySelector('[data-delete-title]');
                if (title) {
                    title.textContent = deleteBtn.dataset.title || '';
                }
                form.dataset.confirmed = '0';
                openDialog(dialog);
            }
            return;
        }

        const releaseBtn = event.target.closest('[data-release-open]');
        if (releaseBtn) {
            event.preventDefault();
            const dialog = document.getElementById('dialog-rilis');
            const form = dialog ? dialog.querySelector('form') : null;

            if (form) {
                form.action = releaseBtn.dataset.action || '';
                const title = dialog.querySelector('[data-release-title]');
                if (title) {
                    title.textContent = releaseBtn.dataset.title || '';
                }
                openDialog(dialog);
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

    // ---------- konfirmasi generik ----------
    const confirmDialog = document.getElementById('dialog-konfirmasi');
    const confirmText = document.getElementById('dialog-konfirmasi-teks');
    const confirmAction = document.getElementById('dialog-konfirmasi-aksi');

    const revertSwitch = (form) => {
        const toggle = form.querySelector('[data-autosubmit]');
        if (toggle && toggle.dataset.initial !== undefined) {
            toggle.checked = toggle.dataset.initial === '1';
        }
    };

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === '1' || confirmDialog === null) {
                return;
            }

            event.preventDefault();

            if (confirmText) {
                confirmText.textContent = form.dataset.confirm;
            }
            if (confirmAction) {
                confirmAction.textContent = form.dataset.confirmLabel || 'LANJUTKAN';
            }

            confirmDialog.returnValue = '';
            confirmDialog.addEventListener(
                'close',
                () => {
                    if (confirmDialog.returnValue === 'ok') {
                        form.dataset.confirmed = '1';
                        form.submit();
                    } else {
                        revertSwitch(form);
                    }
                },
                { once: true }
            );

            openDialog(confirmDialog);
        });
    });

    // ---------- sakelar visibilitas ----------
    document.querySelectorAll('[data-autosubmit]').forEach((input) => {
        input.dataset.initial = input.checked ? '1' : '0';
        input.addEventListener('change', () => {
            const form = input.closest('form');
            if (form) {
                form.dataset.confirmed = '0';
                form.requestSubmit();
            }
        });
    });

    // ---------- animasi ----------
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
