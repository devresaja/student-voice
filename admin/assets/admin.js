(function () {
    'use strict';

    document.querySelectorAll('dialog').forEach(function (dialog) {
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });

    document.querySelectorAll('dialog [data-dialog-close]').forEach(function (button) {
        button.addEventListener('click', function () {
            var dialog = button.closest('dialog');

            if (dialog) {
                dialog.close();
            }
        });
    });

    var deleteDialog = document.getElementById('dialog-hapus');

    if (deleteDialog) {
        document.querySelectorAll('[data-delete-open]').forEach(function (button) {
            button.addEventListener('click', function () {
                var form = deleteDialog.querySelector('form');
                var title = deleteDialog.querySelector('[data-delete-title]');

                form.action = button.getAttribute('data-action');

                if (title) {
                    title.textContent = button.getAttribute('data-title') || '';
                }

                deleteDialog.showModal();
            });
        });
    }

    var releaseDialog = document.getElementById('dialog-rilis');

    if (releaseDialog) {
        document.querySelectorAll('[data-release-open]').forEach(function (button) {
            button.addEventListener('click', function () {
                var form = releaseDialog.querySelector('form');
                var title = releaseDialog.querySelector('[data-release-title]');

                form.action = button.getAttribute('data-action');

                if (title) {
                    title.textContent = button.getAttribute('data-title') || '';
                }

                releaseDialog.showModal();
            });
        });
    }

    document.querySelectorAll('[data-dialog-open]').forEach(function (button) {
        button.addEventListener('click', function () {
            var dialog = document.getElementById(button.getAttribute('data-dialog-open'));

            if (dialog) {
                dialog.showModal();
            }
        });
    });

    document.querySelectorAll('[data-autosubmit]').forEach(function (input) {
        input.addEventListener('change', function () {
            if (input.form) {
                input.form.submit();
            }
        });
    });

    document.querySelectorAll('[data-uppercase]').forEach(function (input) {
        input.addEventListener('input', function () {
            input.value = input.value.toUpperCase();
        });
    });

    document.querySelectorAll('[data-color-sync]').forEach(function (picker) {
        var target = document.getElementById(picker.getAttribute('data-color-sync'));

        if (!target) {
            return;
        }

        picker.addEventListener('input', function () {
            target.value = picker.value.toUpperCase();
        });

        target.addEventListener('input', function () {
            if (/^#[0-9a-fA-F]{6}$/.test(target.value)) {
                picker.value = target.value;
            }
        });
    });

    document.querySelectorAll('.switch input[type="checkbox"]').forEach(function (input) {
        var text = input.parentElement.querySelector('.switch-text');
        var on = input.getAttribute('data-switch-on');
        var off = input.getAttribute('data-switch-off');

        if (!text || !on || !off) {
            return;
        }

        input.addEventListener('change', function () {
            text.textContent = input.checked ? on : off;
        });
    });
}());
