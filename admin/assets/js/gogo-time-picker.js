/**
 * Global Gogo-styled 12-hour Time Picker for the DevCarl CMS / PH Hotelier Admin.
 * Replaces native OS <input type="time"> popups with a sleek floating popover
 * rendered in document.body (Light & Dark mode, quick presets, AM/PM pills),
 * keeping the underlying input's 24-hour HH:MM value synced via input/change events.
 */
(function () {
    'use strict';

    var active = null; // { input, trigger, popover, close }
    var PRESETS = [
        { label: '9:00 AM', h: 9, m: 0 },
        { label: '12:00 PM', h: 12, m: 0 },
        { label: '3:00 PM', h: 15, m: 0 },
        { label: '6:00 PM', h: 18, m: 0 }
    ];

    function pad(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function parseTime(val) {
        var m = String(val || '').trim().match(/^(\d{1,2}):(\d{2})/);
        if (!m) return null;
        var h24 = Math.max(0, Math.min(23, parseInt(m[1], 10)));
        var min = Math.max(0, Math.min(59, parseInt(m[2], 10)));
        return { h24: h24, min: min };
    }

    function to12(h24) {
        var period = h24 >= 12 ? 'PM' : 'AM';
        var h12 = h24 % 12;
        if (h12 === 0) h12 = 12;
        return { h12: h12, period: period };
    }

    function to24(h12, period) {
        if (period === 'AM') return h12 === 12 ? 0 : h12;
        return h12 === 12 ? 12 : h12 + 12;
    }

    function formatHuman(val) {
        var p = parseTime(val);
        if (!p) return 'Select time';
        var t = to12(p.h24);
        return t.h12 + ':' + pad(p.min) + ' ' + t.period;
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (typeof text === 'string') node.textContent = text;
        return node;
    }

    function setInputTime(input, h24, min) {
        input.value = pad(h24) + ':' + pad(min);
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function clearInputTime(input) {
        input.value = '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function syncTrigger(input, trigger) {
        var val = (input.value || '').trim();
        var textSpan = trigger.querySelector('.gogo-tp-trigger__text');
        if (textSpan) {
            textSpan.textContent = formatHuman(val);
            textSpan.classList.toggle('is-empty', !parseTime(val));
        }
        trigger.disabled = !!input.disabled;
    }

    function closeActive() {
        if (!active) return;
        active.popover.remove();
        active.trigger.classList.remove('is-open');
        active.trigger.setAttribute('aria-expanded', 'false');
        active = null;
    }

    function positionPopover(trigger, popover) {
        var rect = trigger.getBoundingClientRect();
        var popW = popover.offsetWidth || 280;
        var popH = popover.offsetHeight || 340;
        var left = rect.left;
        if (left + popW > window.innerWidth - 12) {
            left = Math.max(12, window.innerWidth - popW - 12);
        }
        var top = rect.bottom + 8;
        if (top + popH > window.innerHeight - 12 && rect.top - popH - 8 > 12) {
            top = rect.top - popH - 8;
        }
        popover.style.left = Math.round(left) + 'px';
        popover.style.top = Math.round(top) + 'px';
    }

    function openPopover(input, trigger) {
        if (active && active.input === input) {
            closeActive();
            return;
        }
        closeActive();

        var now = new Date();
        var parsed = parseTime(input.value) || { h24: now.getHours(), min: now.getMinutes() };
        var t12 = to12(parsed.h24);
        var selH12 = t12.h12;
        var selMin = parsed.min;
        var selPeriod = t12.period;

        var pop = el('div', 'gogo-tp-popover');
        pop.setAttribute('role', 'dialog');
        pop.setAttribute('aria-label', 'Select time');

        // Header live preview + Now button
        var head = el('div', 'gogo-tp-head');
        var preview = el('div', 'gogo-tp-preview', selH12 + ':' + pad(selMin) + ' ' + selPeriod);
        var nowBtn = el('button', 'gogo-tp-now', 'Now');
        nowBtn.type = 'button';
        head.appendChild(preview);
        head.appendChild(nowBtn);
        pop.appendChild(head);

        // Quick preset chips
        var presetsWrap = el('div', 'gogo-tp-presets');
        PRESETS.forEach(function (pr) {
            var b = el('button', 'gogo-tp-preset', pr.label);
            b.type = 'button';
            b.addEventListener('click', function () {
                var p12 = to12(pr.h);
                selH12 = p12.h12;
                selMin = pr.m;
                selPeriod = p12.period;
                commit();
                refreshSelection();
            });
            presetsWrap.appendChild(b);
        });
        pop.appendChild(presetsWrap);

        // 3-column Hour / Minute / AM-PM body
        var cols = el('div', 'gogo-tp-cols');

        var hColWrap = el('div', 'gogo-tp-col-wrap');
        hColWrap.appendChild(el('div', 'gogo-tp-col-label', 'Hour'));
        var hCol = el('div', 'gogo-tp-col');
        var hBtns = [];
        for (var h = 1; h <= 12; h++) {
            (function (val) {
                var b = el('button', 'gogo-tp-item', pad(val));
                b.type = 'button';
                b.addEventListener('click', function () {
                    selH12 = val;
                    commit();
                    refreshSelection();
                });
                hBtns.push({ val: val, btn: b });
                hCol.appendChild(b);
            })(h);
        }
        hColWrap.appendChild(hCol);

        var mColWrap = el('div', 'gogo-tp-col-wrap');
        mColWrap.appendChild(el('div', 'gogo-tp-col-label', 'Min'));
        var mCol = el('div', 'gogo-tp-col');
        var mBtns = [];
        for (var m = 0; m < 60; m++) {
            (function (val) {
                var b = el('button', 'gogo-tp-item', pad(val));
                b.type = 'button';
                b.addEventListener('click', function () {
                    selMin = val;
                    commit();
                    refreshSelection();
                });
                mBtns.push({ val: val, btn: b });
                mCol.appendChild(b);
            })(m);
        }
        mColWrap.appendChild(mCol);

        var pColWrap = el('div', 'gogo-tp-col-wrap gogo-tp-col-wrap--period');
        pColWrap.appendChild(el('div', 'gogo-tp-col-label', 'Period'));
        var pCol = el('div', 'gogo-tp-period');
        var pBtns = [];
        ['AM', 'PM'].forEach(function (val) {
            var b = el('button', 'gogo-tp-period-btn', val);
            b.type = 'button';
            b.addEventListener('click', function () {
                selPeriod = val;
                commit();
                refreshSelection();
            });
            pBtns.push({ val: val, btn: b });
            pCol.appendChild(b);
        });
        pColWrap.appendChild(pCol);

        cols.appendChild(hColWrap);
        cols.appendChild(mColWrap);
        cols.appendChild(pColWrap);
        pop.appendChild(cols);

        // Footer Clear / Done
        var foot = el('div', 'gogo-tp-foot');
        var clearBtn = el('button', 'gogo-tp-btn gogo-tp-btn--ghost', 'Clear');
        clearBtn.type = 'button';
        var doneBtn = el('button', 'gogo-tp-btn gogo-tp-btn--primary', 'Done');
        doneBtn.type = 'button';
        foot.appendChild(clearBtn);
        foot.appendChild(doneBtn);
        pop.appendChild(foot);

        function commit() {
            preview.textContent = selH12 + ':' + pad(selMin) + ' ' + selPeriod;
            setInputTime(input, to24(selH12, selPeriod), selMin);
            syncTrigger(input, trigger);
        }

        function refreshSelection() {
            hBtns.forEach(function (o) { o.btn.classList.toggle('is-active', o.val === selH12); });
            mBtns.forEach(function (o) { o.btn.classList.toggle('is-active', o.val === selMin); });
            pBtns.forEach(function (o) { o.btn.classList.toggle('is-active', o.val === selPeriod); });
        }

        function scrollActiveIntoView() {
            var activeH = hCol.querySelector('.is-active');
            var activeM = mCol.querySelector('.is-active');
            if (activeH) hCol.scrollTop = Math.max(0, activeH.offsetTop - hCol.clientHeight / 2 + activeH.offsetHeight / 2);
            if (activeM) mCol.scrollTop = Math.max(0, activeM.offsetTop - mCol.clientHeight / 2 + activeM.offsetHeight / 2);
        }

        nowBtn.addEventListener('click', function () {
            var n = new Date();
            var n12 = to12(n.getHours());
            selH12 = n12.h12;
            selMin = n.getMinutes();
            selPeriod = n12.period;
            commit();
            refreshSelection();
            scrollActiveIntoView();
        });

        clearBtn.addEventListener('click', function () {
            clearInputTime(input);
            syncTrigger(input, trigger);
            closeActive();
        });

        doneBtn.addEventListener('click', function () {
            commit();
            closeActive();
        });

        document.body.appendChild(pop);
        refreshSelection();
        positionPopover(trigger, pop);
        scrollActiveIntoView();

        trigger.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
        active = { input: input, trigger: trigger, popover: pop, close: closeActive };
    }

    function enhance(input) {
        if (!input || input.getAttribute('data-gogo-tp-ready') === '1') return;
        // Skip inputs managed by the dedicated hotel check-in/out picker.
        if (input.closest('.mr-tp-wrap') || input.getAttribute('data-no-gogo-tp') === '1') return;

        input.setAttribute('data-gogo-tp-ready', '1');
        input.classList.add('gogo-tp-native-hidden');

        var trigger = el('button', 'form-control gogo-tp-trigger');
        trigger.type = 'button';
        trigger.setAttribute('aria-haspopup', 'dialog');
        trigger.setAttribute('aria-expanded', 'false');

        var icon = el('i', 'fa-light fa-clock gogo-tp-trigger__icon');
        icon.setAttribute('aria-hidden', 'true');
        var text = el('span', 'gogo-tp-trigger__text', formatHuman(input.value));
        var chev = el('i', 'fa-light fa-chevron-down gogo-tp-trigger__chev');
        chev.setAttribute('aria-hidden', 'true');

        trigger.appendChild(icon);
        trigger.appendChild(text);
        trigger.appendChild(chev);

        input.parentNode.insertBefore(trigger, input.nextSibling);
        syncTrigger(input, trigger);

        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (input.disabled) return;
            openPopover(input, trigger);
        });

        input.addEventListener('change', function () {
            syncTrigger(input, trigger);
        });
    }

    function scan(root) {
        (root || document).querySelectorAll('input[type="time"]').forEach(enhance);
    }

    document.addEventListener('click', function (e) {
        if (!active) return;
        if (!active.popover.contains(e.target) && !active.trigger.contains(e.target)) {
            closeActive();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && active) closeActive();
    });

    window.addEventListener('resize', function () {
        if (active) positionPopover(active.trigger, active.popover);
    });

    window.addEventListener('scroll', function (e) {
        if (active && !active.popover.contains(e.target)) {
            positionPopover(active.trigger, active.popover);
        }
    }, true);

    function start() {
        scan(document);
        if (window.MutationObserver) {
            new MutationObserver(function (mutations) {
                mutations.forEach(function (m) {
                    m.addedNodes.forEach(function (node) {
                        if (node.nodeType === 1) {
                            if (node.matches && node.matches('input[type="time"]')) enhance(node);
                            if (node.querySelectorAll) scan(node);
                        }
                    });
                });
            }).observe(document.body, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
