/* Gogo Confirm Modal — replaces native browser confirm() dialogs across the admin panel */
(function () {
    'use strict';

    var overlay = null;
    var activeResolve = null;
    var lastFocused = null;

    var DESTRUCTIVE_RE = /\b(delete|remove|cancel|purge|refuse|disable|block|ignore|clear|drop|destroy|discard|lose)\b/i;

    function inferMeta(message) {
        var text = String(message || '').trim();
        var destructive = DESTRUCTIVE_RE.test(text);
        var title = 'Please confirm';
        var confirmLabel = 'Confirm';

        if (/delete.*payment/i.test(text)) {
            title = 'Delete payment';
            confirmLabel = 'Delete';
        } else if (/cancel.*booking/i.test(text)) {
            title = 'Cancel booking';
            confirmLabel = 'Cancel booking';
        } else if (/refuse/i.test(text)) {
            title = 'Refuse request';
            confirmLabel = 'Refuse';
        } else if (/purge/i.test(text)) {
            title = 'Delete permanently';
            confirmLabel = 'Delete permanently';
        } else if (/delete/i.test(text)) {
            title = 'Delete item';
            confirmLabel = 'Delete';
        } else if (/remove/i.test(text)) {
            title = 'Remove item';
            confirmLabel = 'Remove';
        } else if (/disable/i.test(text)) {
            title = 'Disable extension';
            confirmLabel = 'Disable';
        } else if (/restore/i.test(text)) {
            title = 'Restore item';
            confirmLabel = 'Restore';
        } else if (/for sale again|not block|ignore/i.test(text)) {
            title = 'Unblock nights';
            confirmLabel = 'Continue';
        } else if (destructive) {
            title = 'Confirm action';
            confirmLabel = 'Continue';
        }

        return { title: title, confirmLabel: confirmLabel, destructive: destructive };
    }

    function ensureModal() {
        if (overlay) {
            return overlay;
        }
        overlay = document.createElement('div');
        overlay.className = 'gogo-confirm-overlay';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-labelledby', 'gogo-confirm-title');
        overlay.setAttribute('aria-describedby', 'gogo-confirm-msg');
        overlay.hidden = true;

        overlay.innerHTML = ''
            + '<div class="gogo-confirm-card">'
            + '  <div class="gogo-confirm-icon" aria-hidden="true">'
            + '    <i class="fa-light fa-triangle-exclamation"></i>'
            + '  </div>'
            + '  <h3 class="gogo-confirm-title" id="gogo-confirm-title">Please confirm</h3>'
            + '  <p class="gogo-confirm-msg" id="gogo-confirm-msg"></p>'
            + '  <div class="gogo-confirm-actions">'
            + '    <button type="button" class="gogo-confirm-btn gogo-confirm-btn--cancel" data-gogo-cancel>Cancel</button>'
            + '    <button type="button" class="gogo-confirm-btn gogo-confirm-btn--ok" data-gogo-ok>Confirm</button>'
            + '  </div>'
            + '</div>';

        document.body.appendChild(overlay);

        overlay.addEventListener('click', function (event) {
            if (event.target === overlay) {
                closeModal(false);
            }
        });
        overlay.querySelector('[data-gogo-cancel]').addEventListener('click', function () {
            closeModal(false);
        });
        overlay.querySelector('[data-gogo-ok]').addEventListener('click', function () {
            closeModal(true);
        });

        document.addEventListener('keydown', function (event) {
            if (!overlay || overlay.hidden) {
                return;
            }
            if (event.key === 'Escape') {
                event.preventDefault();
                closeModal(false);
            }
        });

        return overlay;
    }

    function closeModal(confirmed) {
        if (!overlay || overlay.hidden) {
            return;
        }
        overlay.classList.remove('is-open');
        var resolve = activeResolve;
        activeResolve = null;

        window.setTimeout(function () {
            if (!activeResolve) {
                overlay.hidden = true;
            }
        }, 160);

        if (lastFocused && typeof lastFocused.focus === 'function') {
            try { lastFocused.focus(); } catch (e) {}
        }
        lastFocused = null;

        if (typeof resolve === 'function') {
            resolve(!!confirmed);
        }
    }

    function gogoConfirm(message, options) {
        var opts = options || {};
        var meta = inferMeta(message);
        var title = opts.title || meta.title;
        var confirmLabel = opts.confirmLabel || meta.confirmLabel;
        var cancelLabel = opts.cancelLabel || 'Cancel';
        var destructive = opts.destructive !== undefined ? !!opts.destructive : meta.destructive;

        var modal = ensureModal();
        var iconWrap = modal.querySelector('.gogo-confirm-icon');
        var iconEl = iconWrap.querySelector('i');
        var okBtn = modal.querySelector('[data-gogo-ok]');
        var cancelBtn = modal.querySelector('[data-gogo-cancel]');

        modal.querySelector('#gogo-confirm-title').textContent = title;
        modal.querySelector('#gogo-confirm-msg').textContent = String(message || '');
        okBtn.textContent = confirmLabel;
        cancelBtn.textContent = cancelLabel;

        modal.classList.toggle('is-danger', destructive);
        iconEl.className = destructive
            ? 'fa-light fa-trash-can'
            : 'fa-light fa-circle-question';
        if (/cancel|refuse|block|ban/i.test(title)) {
            iconEl.className = 'fa-light fa-ban';
        }

        lastFocused = document.activeElement;
        modal.hidden = false;
        window.requestAnimationFrame(function () {
            modal.classList.add('is-open');
            okBtn.focus();
        });

        return new Promise(function (resolve) {
            activeResolve = resolve;
        });
    }

    window.gogoConfirm = gogoConfirm;

    // Intercept forms using data-gogo-confirm or data-mr-confirm
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || form.tagName !== 'FORM') {
            return;
        }
        if (form.dataset.gogoConfirmed === '1') {
            delete form.dataset.gogoConfirmed;
            return;
        }
        var msg = form.getAttribute('data-gogo-confirm') || form.getAttribute('data-mr-confirm');
        if (!msg) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();

        var submitter = event.submitter || null;
        gogoConfirm(msg).then(function (ok) {
            if (!ok) {
                return;
            }
            form.dataset.gogoConfirmed = '1';
            if (typeof form.requestSubmit === 'function' && submitter) {
                form.requestSubmit(submitter);
            } else {
                form.submit();
            }
        });
    }, true);

    // Intercept clicks on buttons/links with data-gogo-confirm or data-confirm
    document.addEventListener('click', function (event) {
        var target = event.target;
        if (!target || !target.closest) {
            return;
        }
        var el = target.closest('[data-gogo-confirm], button[data-confirm], a[data-confirm]');
        if (!el || el.tagName === 'FORM') {
            return;
        }
        if (el.dataset.gogoConfirmed === '1') {
            delete el.dataset.gogoConfirmed;
            return;
        }
        var msg = el.getAttribute('data-gogo-confirm') || el.getAttribute('data-confirm');
        if (!msg || msg === 'season') {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();

        gogoConfirm(msg).then(function (ok) {
            if (!ok) {
                return;
            }
            el.dataset.gogoConfirmed = '1';
            if (el.tagName === 'A' && el.getAttribute('href') && el.getAttribute('href') !== '#') {
                window.location.href = el.href;
                return;
            }
            if (el.type === 'submit' && el.form) {
                if (typeof el.form.requestSubmit === 'function') {
                    el.form.requestSubmit(el);
                } else {
                    el.form.submit();
                }
                return;
            }
            el.click();
        });
    }, true);
})();
