/**
 * Global no-reload form save handler for PH Hotelier Admin.
 *
 * Intercepts eligible POST forms in the bubble phase (after gogo-confirm.js
 * capture-phase confirmation and any custom AJAX handlers), saves via fetch(),
 * shows a sleek top progress bar + button spinner + floating toast, and swaps
 * the page workspace in place so there is no full page reload flash.
 */
(function () {
    'use strict';

    if (window.__gogoNoLoadSaveInitialized) {
        return;
    }
    window.__gogoNoLoadSaveInitialized = true;

    var PENDING_TOAST_KEY = 'gogo-pending-toasts';
    var CUSTOM_AJAX_SELECTOR = '[data-mr-panel-form], [data-mr-copy-form], [data-mr-profile], [data-mr-calendar-form]';
    var ACTIVE_FETCH_COUNT = 0;

    function injectStyles() {
        if (document.getElementById('gogo-nls-styles')) {
            return;
        }
        var style = document.createElement('style');
        style.id = 'gogo-nls-styles';
        style.textContent = [
            '#gogo-save-bar{position:fixed;top:0;left:0;height:3px;width:0;z-index:2090;pointer-events:none;',
            'background:linear-gradient(90deg,var(--gogo-primary,#922c88),var(--gogo-secondary,#6f42c1),var(--gogo-primary,#922c88));',
            'background-size:200% 100%;box-shadow:0 0 10px rgba(146,44,136,.45);opacity:0;',
            'transition:width .28s ease,opacity .22s ease;animation:gogoSaveShimmer 1.1s linear infinite;}',
            '#gogo-save-bar.is-active{opacity:1;}',
            '@keyframes gogoSaveShimmer{0%{background-position:200% 0;}100%{background-position:-200% 0;}}',
            '#gogo-toast-wrap{position:fixed;top:1rem;right:1rem;z-index:2095;display:flex;flex-direction:column;',
            'gap:.6rem;max-width:min(420px,calc(100vw - 2rem));pointer-events:none;}',
            '.gogo-toast{pointer-events:auto;display:flex;align-items:flex-start;gap:.7rem;padding:.78rem .95rem;',
            'border-radius:.85rem;background:#fff;color:#0f172a;border:1px solid rgba(15,23,42,.1);',
            'box-shadow:0 12px 32px rgba(15,23,42,.14);font-size:.875rem;line-height:1.4;',
            'opacity:0;transform:translateY(-8px) scale(.98);transition:opacity .2s ease,transform .2s ease;}',
            '.gogo-toast.is-visible{opacity:1;transform:translateY(0) scale(1);}',
            '.gogo-toast__icon{font-size:1.05rem;line-height:1.25;flex-shrink:0;margin-top:.05rem;}',
            '.gogo-toast__msg{flex:1;min-width:0;white-space:pre-line;word-break:break-word;font-weight:600;}',
            '.gogo-toast__close{border:0;background:transparent;color:inherit;opacity:.5;padding:0 .1rem;',
            'font-size:.95rem;line-height:1;cursor:pointer;flex-shrink:0;margin-top:.05rem;}',
            '.gogo-toast__close:hover{opacity:1;}',
            '.gogo-toast--success{border-left:4px solid #16a34a;}',
            '.gogo-toast--success .gogo-toast__icon{color:#16a34a;}',
            '.gogo-toast--error{border-left:4px solid #dc2626;}',
            '.gogo-toast--error .gogo-toast__icon{color:#dc2626;}',
            '.gogo-toast--notice{border-left:4px solid #d97706;}',
            '.gogo-toast--notice .gogo-toast__icon{color:#d97706;}',
            'html.dark .gogo-toast{background:#1f2430;color:#e5e7eb;border-color:rgba(255,255,255,.12);',
            'box-shadow:0 16px 38px rgba(0,0,0,.45);}',
            '.gogo-btn-saving{position:relative;cursor:progress !important;}',
            '.gogo-btn-spinner{display:inline-block;width:.88em;height:.88em;margin-right:.4em;',
            'border:2px solid currentColor;border-right-color:transparent;border-radius:50%;',
            'vertical-align:-.12em;animation:gogoBtnSpin .65s linear infinite;}',
            '@keyframes gogoBtnSpin{to{transform:rotate(360deg);}}'
        ].join('');
        document.head.appendChild(style);
    }

    function getProgressBar() {
        var bar = document.getElementById('gogo-save-bar');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'gogo-save-bar';
            bar.setAttribute('aria-hidden', 'true');
            document.body.appendChild(bar);
        }
        return bar;
    }

    var progressTimer = null;
    function startProgress() {
        ACTIVE_FETCH_COUNT += 1;
        var bar = getProgressBar();
        if (progressTimer) {
            clearTimeout(progressTimer);
            progressTimer = null;
        }
        bar.style.width = '18%';
        bar.classList.add('is-active');
        progressTimer = setTimeout(function () {
            if (ACTIVE_FETCH_COUNT > 0) {
                bar.style.width = '68%';
            }
        }, 160);
    }

    function finishProgress() {
        ACTIVE_FETCH_COUNT = Math.max(0, ACTIVE_FETCH_COUNT - 1);
        if (ACTIVE_FETCH_COUNT > 0) {
            return;
        }
        var bar = getProgressBar();
        if (progressTimer) {
            clearTimeout(progressTimer);
            progressTimer = null;
        }
        bar.style.width = '100%';
        setTimeout(function () {
            bar.classList.remove('is-active');
            setTimeout(function () {
                if (ACTIVE_FETCH_COUNT === 0) {
                    bar.style.width = '0';
                }
            }, 220);
        }, 180);
    }

    function getToastWrap() {
        var wrap = document.getElementById('gogo-toast-wrap');
        if (!wrap) {
            wrap = document.createElement('div');
            wrap.id = 'gogo-toast-wrap';
            wrap.setAttribute('aria-live', 'polite');
            wrap.setAttribute('aria-atomic', 'false');
            document.body.appendChild(wrap);
        }
        return wrap;
    }

    function showToast(type, message) {
        var text = String(message || '').trim();
        if (!text) {
            return;
        }
        injectStyles();
        var wrap = getToastWrap();
        var toast = document.createElement('div');
        var kind = (type === 'error' || type === 'notice') ? type : 'success';
        toast.className = 'gogo-toast gogo-toast--' + kind;
        toast.setAttribute('role', kind === 'error' ? 'alert' : 'status');

        var iconClass = kind === 'error'
            ? 'fa-circle-exclamation'
            : (kind === 'notice' ? 'fa-circle-info' : 'fa-circle-check');

        var icon = document.createElement('i');
        icon.className = 'fa-light fa-fw ' + iconClass + ' gogo-toast__icon';
        icon.setAttribute('aria-hidden', 'true');

        var msgEl = document.createElement('div');
        msgEl.className = 'gogo-toast__msg';
        msgEl.textContent = text;

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'gogo-toast__close';
        closeBtn.setAttribute('aria-label', 'Close');
        closeBtn.innerHTML = '<i class="fa-light fa-xmark" aria-hidden="true"></i>';

        toast.appendChild(icon);
        toast.appendChild(msgEl);
        toast.appendChild(closeBtn);
        wrap.appendChild(toast);

        var dismissed = false;
        function dismiss() {
            if (dismissed) {
                return;
            }
            dismissed = true;
            toast.classList.remove('is-visible');
            setTimeout(function () {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 220);
        }

        closeBtn.addEventListener('click', dismiss);
        requestAnimationFrame(function () {
            toast.classList.add('is-visible');
        });
        setTimeout(dismiss, kind === 'error' ? 7500 : 4500);
    }

    function showMessagesAsToasts(messages) {
        if (!messages || typeof messages !== 'object') {
            return;
        }
        var shown = 0;
        ['error', 'notice', 'success'].forEach(function (kind) {
            var list = Array.isArray(messages[kind]) ? messages[kind] : [];
            if (list.length > 0) {
                showToast(kind, list.join('\n'));
                shown += 1;
            }
        });
        return shown;
    }

    function flushPendingToasts() {
        try {
            var raw = window.sessionStorage.getItem(PENDING_TOAST_KEY);
            if (!raw) {
                return;
            }
            window.sessionStorage.removeItem(PENDING_TOAST_KEY);
            var parsed = JSON.parse(raw);
            showMessagesAsToasts(parsed);
        } catch (e) {
            // ignore storage errors
        }
    }

    function savePendingToasts(messages) {
        if (!messages || typeof messages !== 'object') {
            return;
        }
        var hasAny = (Array.isArray(messages.error) && messages.error.length)
            || (Array.isArray(messages.success) && messages.success.length)
            || (Array.isArray(messages.notice) && messages.notice.length);
        if (!hasAny) {
            return;
        }
        try {
            window.sessionStorage.setItem(PENDING_TOAST_KEY, JSON.stringify(messages));
        } catch (e) {
            // ignore storage errors
        }
    }

    function parseAdminMessages(doc) {
        var el = doc.getElementById('admin-messages-data');
        if (!el) {
            return { error: [], success: [], notice: [] };
        }
        try {
            var data = JSON.parse(el.textContent || '{}');
            return {
                error: Array.isArray(data.error) ? data.error : [],
                success: Array.isArray(data.success) ? data.success : [],
                notice: Array.isArray(data.notice) ? data.notice : []
            };
        } catch (e) {
            return { error: [], success: [], notice: [] };
        }
    }

    function hasMessage(messages) {
        return (messages.error.length + messages.success.length + messages.notice.length) > 0;
    }

    function extractRouteKey(rawUrl) {
        var url;
        try {
            url = new URL(rawUrl, window.location.href);
        } catch (e) {
            return { module: '', view: '', path: '' };
        }
        var path = url.pathname || '';
        var mod = url.searchParams.get('module') || '';
        var view = url.searchParams.get('view') || '';
        if (!mod) {
            var m = path.match(/module=([^&/]+)/i);
            if (m) {
                mod = decodeURIComponent(m[1]);
            }
        }
        if (!view) {
            var v = path.match(/view=([^&/]+)/i);
            if (v) {
                view = decodeURIComponent(v[1]);
            }
        }
        return {
            module: String(mod).toLowerCase(),
            view: String(view || 'list').toLowerCase(),
            path: path.split('module=')[0]
        };
    }

    function resolveActionUrl(form, submitter) {
        var raw = (submitter && submitter.getAttribute('formaction')) || form.getAttribute('action') || window.location.href;
        try {
            return new URL(raw, window.location.href);
        } catch (e) {
            return null;
        }
    }

    function canNoLoadSave(form, submitter) {
        if (!form || form.tagName !== 'FORM') {
            return false;
        }
        if (typeof window.fetch !== 'function' || typeof window.FormData !== 'function' || typeof window.DOMParser !== 'function') {
            return false;
        }
        var method = String((submitter && submitter.getAttribute('formmethod')) || form.getAttribute('method') || 'get').toLowerCase();
        if (method !== 'post') {
            return false;
        }
        if (form.hasAttribute('data-no-ajax') || form.dataset.reload === '1') {
            return false;
        }
        if (submitter && (submitter.hasAttribute('data-no-ajax') || submitter.hasAttribute('download'))) {
            return false;
        }
        if (submitter && submitter.name && /export|download|csv|pdf/i.test(submitter.name)) {
            return false;
        }
        var target = String((submitter && submitter.getAttribute('formtarget')) || form.getAttribute('target') || '').toLowerCase();
        if (target && target !== '_self') {
            return false;
        }
        if (form.matches(CUSTOM_AJAX_SELECTOR)) {
            return false;
        }
        // Only operate inside the authenticated admin layout (skip login/setup standalone views).
        if (!document.querySelector('main')) {
            return false;
        }
        var actionUrl = resolveActionUrl(form, submitter);
        if (!actionUrl) {
            return false;
        }
        if (actionUrl.origin !== window.location.origin) {
            return false;
        }
        var actionStr = actionUrl.href.toLowerCase();
        if (actionStr.indexOf('module=login') !== -1 || actionStr.indexOf('module=setup') !== -1 || actionStr.indexOf('action=logout') !== -1) {
            return false;
        }
        var doVal = '';
        var doInput = form.querySelector('input[name="do"]');
        if (doInput) {
            doVal = String(doInput.value || '').toLowerCase();
        }
        if (doVal.indexOf('export') !== -1 || doVal.indexOf('download') !== -1 || doVal === 'csv') {
            return false;
        }
        return true;
    }

    // Expose globally so utils.js skips the fullscreen Lottie overlay on eligible saves.
    window.gogoCanNoLoadSave = canNoLoadSave;
    window.gogoToast = showToast;

    function buildFormData(form, submitter) {
        var fd;
        if (submitter) {
            try {
                fd = new FormData(form, submitter);
            } catch (e) {
                fd = new FormData(form);
            }
        } else {
            fd = new FormData(form);
        }
        if (submitter && submitter.name && !fd.has(submitter.name)) {
            fd.append(submitter.name, submitter.value || '');
        }
        return fd;
    }

    function hasSelectedFiles(form) {
        var inputs = form.querySelectorAll('input[type="file"]');
        for (var i = 0; i < inputs.length; i++) {
            if (inputs[i].files && inputs[i].files.length > 0) {
                return true;
            }
        }
        return false;
    }

    function setButtonSaving(submitter, saving) {
        if (!submitter || (submitter.tagName !== 'BUTTON' && submitter.tagName !== 'INPUT')) {
            return null;
        }
        if (saving) {
            var state = {
                el: submitter,
                disabled: submitter.disabled,
                html: submitter.tagName === 'BUTTON' ? submitter.innerHTML : submitter.value
            };
            submitter.disabled = true;
            submitter.classList.add('gogo-btn-saving');
            if (submitter.tagName === 'BUTTON') {
                var spinner = document.createElement('span');
                spinner.className = 'gogo-btn-spinner';
                spinner.setAttribute('aria-hidden', 'true');
                submitter.insertBefore(spinner, submitter.firstChild);
            }
            return state;
        }
        return null;
    }

    function restoreButton(state) {
        if (!state || !state.el) {
            return;
        }
        try {
            state.el.disabled = state.disabled;
            state.el.classList.remove('gogo-btn-saving');
            if (state.el.tagName === 'BUTTON') {
                state.el.innerHTML = state.html;
            }
        } catch (e) {
            // button may have been replaced by swap
        }
    }

    function cleanupModals() {
        document.querySelectorAll('.modal.show').forEach(function (modalEl) {
            try {
                if (window.bootstrap && window.bootstrap.Modal) {
                    var inst = window.bootstrap.Modal.getInstance(modalEl);
                    if (inst) {
                        inst.dispose();
                    }
                }
            } catch (e) {
                // ignore
            }
            modalEl.classList.remove('show');
            modalEl.style.display = 'none';
            modalEl.setAttribute('aria-hidden', 'true');
        });
        document.querySelectorAll('.modal-backdrop').forEach(function (bd) {
            bd.parentNode.removeChild(bd);
        });
        document.body.classList.remove('modal-open');
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('padding-right');
    }

    function findMainContainer(doc) {
        var main = doc.querySelector('main');
        if (!main) {
            return null;
        }
        var outer = main.closest('.container-fluid');
        if (outer && outer.id !== 'demo-mode-banner' && outer.id !== 'pending-updates') {
            return outer;
        }
        return main;
    }

    function isInlineJsScript(el) {
        if (!el || el.tagName !== 'SCRIPT') {
            return false;
        }
        if (el.hasAttribute('src')) {
            return false;
        }
        var type = String(el.getAttribute('type') || '').trim().toLowerCase();
        return type === '' || type === 'text/javascript' || type === 'application/javascript';
    }

    function runInlineScript(code) {
        var src = String(code || '').trim();
        if (!src) {
            return;
        }
        try {
            var s = document.createElement('script');
            // Wrap in an IIFE so top-level const/let declarations do not collide on re-swap.
            s.textContent = '(function(){\n' + src + '\n})();';
            document.body.appendChild(s);
            document.body.removeChild(s);
        } catch (err) {
            if (window.console && console.warn) {
                console.warn('[no-load-save] Inline script warning after swap:', err);
            }
        }
    }

    function syncDemoBanner(parsedDoc) {
        var oldBanner = document.getElementById('demo-mode-banner');
        var newBanner = parsedDoc.getElementById('demo-mode-banner');
        if (oldBanner && newBanner) {
            oldBanner.outerHTML = newBanner.outerHTML;
        } else if (oldBanner && !newBanner) {
            oldBanner.parentNode.removeChild(oldBanner);
        } else if (!oldBanner && newBanner) {
            var anchor = document.getElementById('pending-updates') || document.getElementById('sidebarMenu');
            if (anchor && anchor.parentNode) {
                anchor.insertAdjacentHTML('afterend', newBanner.outerHTML);
            }
            var next = newBanner.nextElementSibling;
            if (next && isInlineJsScript(next)) {
                runInlineScript(next.textContent);
            }
        }
    }

    function syncSiblingScripts(oldContainer, parsedContainer, parsedDoc) {
        var scriptsToRun = [];
        var cursor = parsedContainer.nextElementSibling;
        while (cursor && cursor.tagName !== 'FOOTER') {
            if (cursor.tagName === 'SCRIPT') {
                var type = String(cursor.getAttribute('type') || '').trim().toLowerCase();
                if (type === 'application/json' && cursor.id) {
                    var existingJson = document.getElementById(cursor.id);
                    if (existingJson) {
                        existingJson.textContent = cursor.textContent;
                    } else {
                        var copy = document.createElement('script');
                        copy.type = 'application/json';
                        copy.id = cursor.id;
                        copy.textContent = cursor.textContent;
                        oldContainer.insertAdjacentElement('afterend', copy);
                    }
                } else if (isInlineJsScript(cursor)) {
                    scriptsToRun.push(cursor.textContent);
                }
            }
            cursor = cursor.nextElementSibling;
        }
        return scriptsToRun;
    }

    function syncMessagesData(parsedDoc) {
        var oldMsg = document.getElementById('admin-messages-data');
        var newMsg = parsedDoc.getElementById('admin-messages-data');
        if (oldMsg && newMsg) {
            oldMsg.textContent = newMsg.textContent;
        }
    }

    function handleBlobDownload(response) {
        var dispo = response.headers.get('Content-Disposition') || '';
        var match = dispo.match(/filename\*?=(?:UTF-8''|")?([^";]+)/i);
        var filename = match ? decodeURIComponent(match[1].replace(/"/g, '').trim()) : 'download';
        return response.blob().then(function (blob) {
            var blobUrl = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = blobUrl;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            setTimeout(function () { URL.revokeObjectURL(blobUrl); }, 2000);
        });
    }

    function refreshCsrfTokens(parsedDoc) {
        var newInput = parsedDoc.querySelector('input[name="csrf_token"]');
        if (!newInput || !newInput.value) {
            return;
        }
        document.querySelectorAll('input[name="csrf_token"]').forEach(function (inp) {
            inp.value = newInput.value;
        });
    }

    function syncAlertsInContainer(messages) {
        // Hide any server-rendered inline flash boxes inside swapped content so we don't duplicate floating toasts.
        document.querySelectorAll('.alert-container .alert').forEach(function (el) {
            el.style.display = 'none';
        });
    }

    function getActiveTabHash() {
        var active = document.querySelector('.admin-panel-tabs .nav-link.active[href^="#"], .nav-tabs .nav-link.active[href^="#"]');
        if (active) {
            var href = active.getAttribute('href') || '';
            if (/^#[a-z][a-z0-9_-]*$/i.test(href)) {
                return href;
            }
        }
        return /^#[a-z][a-z0-9_-]*$/i.test(window.location.hash || '') ? window.location.hash : '';
    }

    function restoreActiveTabHash(hash) {
        if (!hash || !/^#[a-z][a-z0-9_-]*$/i.test(hash)) {
            return;
        }
        var tab = document.querySelector('.nav-tabs .nav-link[href="' + hash + '"]');
        var pane = document.getElementById(hash.substring(1));
        if (!tab || !pane) {
            return;
        }
        var nav = tab.closest('.nav-tabs');
        if (nav) {
            nav.querySelectorAll('.nav-link.active').forEach(function (el) {
                el.classList.remove('active');
            });
        }
        var paneParent = pane.parentElement;
        if (paneParent) {
            paneParent.querySelectorAll(':scope > .tab-pane.active').forEach(function (el) {
                el.classList.remove('active', 'show');
            });
        }
        tab.classList.add('active');
        pane.classList.add('active', 'show');
    }

    function applySwap(parsedDoc, responseUrl, messages) {
        var scrollY = window.scrollY || window.pageYOffset || 0;
        var activeTabHash = getActiveTabHash();
        var oldContainer = findMainContainer(document);
        var parsedContainer = findMainContainer(parsedDoc);
        if (!oldContainer || !parsedContainer) {
            savePendingToasts(messages);
            window.location.assign(responseUrl);
            return;
        }

        cleanupModals();
        syncDemoBanner(parsedDoc);
        syncMessagesData(parsedDoc);

        // Queue inline JS inside the new container BEFORE insertion so we run each once.
        var insideScripts = [];
        parsedContainer.querySelectorAll('script').forEach(function (sc) {
            if (isInlineJsScript(sc)) {
                insideScripts.push(sc.textContent);
                sc.parentNode.removeChild(sc);
            }
        });

        var siblingScripts = syncSiblingScripts(oldContainer, parsedContainer, parsedDoc);

        var newEl = document.importNode(parsedContainer, true);
        oldContainer.parentNode.replaceChild(newEl, oldContainer);

        if (parsedDoc.title && document.title !== parsedDoc.title) {
            document.title = parsedDoc.title;
        }

        var finalUrl = responseUrl || window.location.href;
        if (activeTabHash && finalUrl.indexOf('#') === -1) {
            finalUrl += activeTabHash;
        }
        if (finalUrl && finalUrl !== window.location.href) {
            try {
                window.history.replaceState(null, '', finalUrl);
            } catch (e) {
                // ignore history errors
            }
        }

        insideScripts.forEach(runInlineScript);
        siblingScripts.forEach(runInlineScript);

        // Preserve active tab unless the swapped page highlighted a tab with validation errors.
        if (activeTabHash && !document.querySelector('.settings-tab-error')) {
            restoreActiveTabHash(activeTabHash);
        }

        syncAlertsInContainer(messages);

        try {
            document.dispatchEvent(new CustomEvent('admin:content-updated', {
                detail: { url: finalUrl, messages: messages }
            }));
        } catch (err) {
            if (window.console && console.warn) {
                console.warn('[no-load-save] content-updated listener warning:', err);
            }
        }

        if (messages.error.length > 0) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else {
            window.scrollTo(0, scrollY);
        }

        showMessagesAsToasts(messages);
    }

    document.addEventListener('submit', function (event) {
        if (event.defaultPrevented) {
            return;
        }
        var form = event.target;
        var submitter = event.submitter || null;
        if (!canNoLoadSave(form, submitter)) {
            return;
        }
        if (form.dataset.gogoSaving === '1') {
            event.preventDefault();
            return;
        }
        if (!form.noValidate && typeof form.checkValidity === 'function' && !form.checkValidity()) {
            return;
        }

        var actionUrl = resolveActionUrl(form, submitter);
        if (!actionUrl) {
            return;
        }

        event.preventDefault();
        injectStyles();

        var formData = buildFormData(form, submitter);
        var hasCkEditor = !!form.querySelector('.ck-editor');
        var filesSelected = hasSelectedFiles(form);
        var btnState = setButtonSaving(submitter, true);

        form.dataset.gogoSaving = '1';
        startProgress();

        fetch(actionUrl.href, {
            method: 'POST',
            body: formData,
            mode: 'same-origin',
            credentials: 'same-origin',
            redirect: 'follow',
            headers: {
                'Accept': 'text/html'
            }
        }).then(function (response) {
            var contentType = String(response.headers.get('Content-Type') || '').toLowerCase();
            if (contentType && contentType.indexOf('text/html') === -1) {
                if (response.ok) {
                    return handleBlobDownload(response).then(function () {
                        showToast('success', 'Download started.');
                    });
                }
                if (window.console && console.error) {
                    console.error('[no-load-save] Non-HTML error response:', response.status, response.url);
                }
                showToast('error', 'Server returned an error (HTTP ' + response.status + '). Please try again.');
                return;
            }

            return response.text().then(function (html) {
                var responseUrl = response.url || actionUrl.href;
                var parsedDoc = new DOMParser().parseFromString(html, 'text/html');
                var messages = parseAdminMessages(parsedDoc);

                if (!response.ok) {
                    if (window.console && console.error) {
                        console.error('[no-load-save] HTTP error saving form:', response.status, responseUrl);
                    }
                    if (hasMessage(messages)) {
                        showMessagesAsToasts(messages);
                    } else {
                        showToast('error', 'Server returned an error (HTTP ' + response.status + '). Please try again.');
                    }
                    return;
                }

                // If server redirected to login page (session expired), navigate there.
                var destKey = extractRouteKey(responseUrl);
                var currKey = extractRouteKey(window.location.href);
                if (destKey.module === 'login' || destKey.module === 'setup') {
                    window.location.assign(responseUrl);
                    return;
                }

                // Cross-module or cross-view redirect (e.g. Save & exit, QR scan, Room transfer).
                if (destKey.module !== currKey.module || destKey.view !== currKey.view) {
                    savePendingToasts(messages);
                    window.location.assign(responseUrl);
                    return;
                }

                // On Settings, if branding assets were uploaded, reload cleanly so <head> favicon/assets refresh.
                if (currKey.module === 'settings' && filesSelected && messages.error.length === 0) {
                    savePendingToasts(messages);
                    var hash = getActiveTabHash();
                    window.location.assign(responseUrl + (hash && responseUrl.indexOf('#') === -1 ? hash : ''));
                    return;
                }

                // Keep live CKEditor 5 DOM intact when saving an existing record without errors or file uploads.
                var sameUrlNoHash = responseUrl.split('#')[0] === window.location.href.split('#')[0];
                if (hasCkEditor && !filesSelected && messages.error.length === 0 && sameUrlNoHash) {
                    refreshCsrfTokens(parsedDoc);
                    syncMessagesData(parsedDoc);
                    if (!hasMessage(messages)) {
                        showToast('success', 'Saved successfully.');
                    } else {
                        showMessagesAsToasts(messages);
                    }
                    return;
                }

                try {
                    applySwap(parsedDoc, responseUrl, messages);
                } catch (swapErr) {
                    if (window.console && console.error) {
                        console.error('[no-load-save] Swap failed, reloading page:', swapErr);
                    }
                    savePendingToasts(messages);
                    window.location.assign(responseUrl);
                }
            });
        }).catch(function (err) {
            if (window.console && console.error) {
                console.error('[no-load-save] Request failed:', err);
            }
            if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                showToast('error', 'You appear to be offline. Please check your internet connection and try again.');
            } else {
                var detail = (err && err.message) ? ' (' + err.message + ')' : '';
                showToast('error', 'Could not save changes' + detail + '. Please try again.');
            }
        }).finally(function () {
            delete form.dataset.gogoSaving;
            restoreButton(btnState);
            finishProgress();
        });
    }, false);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', flushPendingToasts);
    } else {
        flushPendingToasts();
    }
})();
