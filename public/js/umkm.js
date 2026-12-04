(function () {
    'use strict';

    window.formatRupiah = function (value) {
        var num = Number(value) || 0;
        var abs = Math.abs(Math.round(num));
        var formatted = new Intl.NumberFormat('id-ID').format(abs);
        return (num < 0 ? '-Rp ' : 'Rp ') + formatted;
    };

    window.formatNumberId = function (value, maxDecimals) {
        var num = Number(value) || 0;
        return new Intl.NumberFormat('id-ID', {
            maximumFractionDigits: typeof maxDecimals === 'number' ? maxDecimals : 2
        }).format(num);
    };

    document.addEventListener('DOMContentLoaded', function () {
        // Initialize Bootstrap tooltips for friendly term explanations.
        if (window.bootstrap && window.bootstrap.Tooltip) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
                new window.bootstrap.Tooltip(el);
            });
        }

        // Confirmation modal / fallback for delete forms using data-confirm.
        var modalEl = document.getElementById('umkmConfirmModal');
        var modalMsg = document.getElementById('umkmConfirmMessage');
        var modalOk = document.getElementById('umkmConfirmOk');
        var confirmModal = modalEl && window.bootstrap && window.bootstrap.Modal
            ? new window.bootstrap.Modal(modalEl)
            : null;
        var pendingForm = null;

        if (modalOk) {
            modalOk.addEventListener('click', function () {
                if (pendingForm) {
                    var formToSubmit = pendingForm;
                    pendingForm = null;
                    formToSubmit.dataset.confirmed = '1';
                    if (confirmModal) confirmModal.hide();
                    formToSubmit.submit();
                }
            });
        }

        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            var message = form.getAttribute('data-confirm');
            if (!message || form.dataset.confirmed === '1') return;

            event.preventDefault();
            if (confirmModal && modalMsg) {
                pendingForm = form;
                modalMsg.textContent = message;
                confirmModal.show();
            } else if (window.confirm(message)) {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });

        // Toggle expand/collapse all detail sections on reports.
        document.querySelectorAll('[data-expand-group]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var group = btn.getAttribute('data-expand-group');
                var action = btn.getAttribute('data-expand-action');
                var targets = document.querySelectorAll('.collapse[data-group="' + group + '"]');
                targets.forEach(function (el) {
                    if (!window.bootstrap || !window.bootstrap.Collapse) return;
                    var instance = window.bootstrap.Collapse.getOrCreateInstance(el, { toggle: false });
                    if (action === 'show') {
                        instance.show();
                    } else {
                        instance.hide();
                    }
                });
            });
        });
    });
})();
