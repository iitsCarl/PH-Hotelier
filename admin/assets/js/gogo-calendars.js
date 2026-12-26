/**
 * Global Gogo-styled Date & Month Picker for the DevCarl CMS / PH Hotelier Admin.
 * Automatically replaces native <input type="date"> and <input type="month">
 * popups (including inside modals/offcanvas drawers added dynamically) with a
 * sleek floating calendar popover rendered in document.body so it never clips.
 */
(function () {
    'use strict';

    var MONTHS_LONG = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ];
    var MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var DOW_SHORT = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];

    var active = null; // { input, trigger, popover, type, close }

    function pad(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (typeof text === 'string') {
            node.textContent = text;
        }
        return node;
    }

    function parseDate(str) {
        var m = String(str || '').trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (!m) {
            return null;
        }
        return { y: parseInt(m[1], 10), m: parseInt(m[2], 10), d: parseInt(m[3], 10) };
    }

    function parseMonth(str) {
        var m = String(str || '').trim().match(/^(\d{4})-(\d{2})$/);
        if (!m) {
            return null;
        }
        return { y: parseInt(m[1], 10), m: parseInt(m[2], 10) };
    }

    function formatDateHuman(p) {
        return p ? (MONTHS_SHORT[p.m - 1] + ' ' + p.d + ', ' + p.y) : 'Select date';
    }

    function formatMonthHuman(p) {
        return p ? (MONTHS_LONG[p.m - 1] + ' ' + p.y) : 'Select month';
    }

    function isoDate(y, m, d) {
        return y + '-' + pad(m) + '-' + pad(d);
    }

    function isoMonth(y, m) {
        return y + '-' + pad(m);
    }

    function closeActive() {
        if (!active) {
            return;
        }
        if (active.popover && active.popover.parentNode) {
            active.popover.parentNode.removeChild(active.popover);
        }
        active.trigger.classList.remove('is-open');
        active.trigger.setAttribute('aria-expanded', 'false');
        active = null;
    }

    function positionPopover(trigger, popover) {
        var rect = trigger.getBoundingClientRect();
        var popW = popover.offsetWidth || 308;
        var popH = popover.offsetHeight || 340;
        var vw = window.innerWidth;
        var vh = window.innerHeight;
        var gap = 8;

        var left = rect.left;
        if (left + popW > vw - 12) {
            left = Math.max(12, vw - popW - 12);
        }
        if (left < 12) {
            left = 12;
        }

        var top = rect.bottom + gap;
        if (top + popH > vh - 12 && rect.top - popH - gap >= 12) {
            top = rect.top - popH - gap;
        } else if (top + popH > vh - 12) {
            top = Math.max(12, vh - popH - 12);
        }

        popover.style.left = Math.round(left) + 'px';
        popover.style.top = Math.round(top) + 'px';
    }

    function commitValue(input, newVal) {
        if (input.value !== newVal) {
            input.value = newVal;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function openDatePopover(input, trigger, updateLabel) {
        var now = new Date();
        var todayIso = isoDate(now.getFullYear(), now.getMonth() + 1, now.getDate());
        var selected = parseDate(input.value);
        var viewY = selected ? selected.y : now.getFullYear();
        var viewM = selected ? selected.m : (now.getMonth() + 1);
        var mode = 'days'; // 'days' or 'months'
        var minIso = input.getAttribute('min') || '';
        var maxIso = input.getAttribute('max') || '';

        var popover = el('div', 'gogo-cal-popover');
        popover.setAttribute('role', 'dialog');
        popover.setAttribute('aria-label', 'Choose date');

        function render() {
            popover.innerHTML = '';

            // Header
            var head = el('div', 'gogo-cal-head');
            var prevBtn = el('button', 'gogo-cal-nav-btn');
            prevBtn.type = 'button';
            prevBtn.setAttribute('aria-label', mode === 'days' ? 'Previous month' : 'Previous year');
            prevBtn.appendChild(el('i', 'fa-light fa-chevron-left'));

            var titleBtn = el('button', 'gogo-cal-title-btn', mode === 'days' ? (MONTHS_LONG[viewM - 1] + ' ' + viewY) : String(viewY));
            titleBtn.type = 'button';
            var titleCaret = el('i', 'fa-light fa-chevron-down gogo-cal-title-caret');
            titleBtn.appendChild(titleCaret);

            var nextBtn = el('button', 'gogo-cal-nav-btn');
            nextBtn.type = 'button';
            nextBtn.setAttribute('aria-label', mode === 'days' ? 'Next month' : 'Next year');
            nextBtn.appendChild(el('i', 'fa-light fa-chevron-right'));

            prevBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (mode === 'days') {
                    viewM--;
                    if (viewM < 1) { viewM = 12; viewY--; }
                } else {
                    viewY--;
                }
                render();
                positionPopover(trigger, popover);
            });
            nextBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (mode === 'days') {
                    viewM++;
                    if (viewM > 12) { viewM = 1; viewY++; }
                } else {
                    viewY++;
                }
                render();
                positionPopover(trigger, popover);
            });
            titleBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                mode = mode === 'days' ? 'months' : 'days';
                render();
                positionPopover(trigger, popover);
            });

            head.appendChild(prevBtn);
            head.appendChild(titleBtn);
            head.appendChild(nextBtn);
            popover.appendChild(head);

            if (mode === 'months') {
                var mGrid = el('div', 'gogo-cal-month-grid');
                MONTHS_SHORT.forEach(function (name, idx) {
                    var mNum = idx + 1;
                    var btn = el('button', 'gogo-cal-month-cell', name);
                    btn.type = 'button';
                    if (viewM === mNum) { btn.classList.add('is-selected'); }
                    btn.addEventListener('click', function (e) {
                        e.stopPropagation();
                        viewM = mNum;
                        mode = 'days';
                        render();
                        positionPopover(trigger, popover);
                    });
                    mGrid.appendChild(btn);
                });
                popover.appendChild(mGrid);
            } else {
                var dowRow = el('div', 'gogo-cal-dow-row');
                DOW_SHORT.forEach(function (d) {
                    dowRow.appendChild(el('span', 'gogo-cal-dow', d));
                });
                popover.appendChild(dowRow);

                var grid = el('div', 'gogo-cal-days');
                var firstDay = new Date(viewY, viewM - 1, 1).getDay();
                var daysInMonth = new Date(viewY, viewM, 0).getDate();
                var prevMonthDays = new Date(viewY, viewM - 1, 0).getDate();

                var cells = [];
                for (var i = firstDay - 1; i >= 0; i--) {
                    var py = viewM === 1 ? viewY - 1 : viewY;
                    var pm = viewM === 1 ? 12 : viewM - 1;
                    cells.push({ y: py, m: pm, d: prevMonthDays - i, outside: true });
                }
                for (var d = 1; d <= daysInMonth; d++) {
                    cells.push({ y: viewY, m: viewM, d: d, outside: false });
                }
                var rem = cells.length % 7;
                if (rem !== 0) {
                    var ny = viewM === 12 ? viewY + 1 : viewY;
                    var nm = viewM === 12 ? 1 : viewM + 1;
                    for (var nd = 1; nd <= 7 - rem; nd++) {
                        cells.push({ y: ny, m: nm, d: nd, outside: true });
                    }
                }

                var selIso = input.value;
                cells.forEach(function (c) {
                    var iso = isoDate(c.y, c.m, c.d);
                    var btn = el('button', 'gogo-cal-day', String(c.d));
                    btn.type = 'button';
                    if (c.outside) { btn.classList.add('is-outside'); }
                    if (iso === todayIso) { btn.classList.add('is-today'); }
                    if (iso === selIso) { btn.classList.add('is-selected'); }
                    if ((minIso && iso < minIso) || (maxIso && iso > maxIso)) {
                        btn.disabled = true;
                        btn.classList.add('is-disabled');
                    }
                    btn.addEventListener('click', function (e) {
                        e.stopPropagation();
                        commitValue(input, iso);
                        updateLabel();
                        closeActive();
                    });
                    grid.appendChild(btn);
                });
                popover.appendChild(grid);
            }

            // Footer
            var foot = el('div', 'gogo-cal-footer');
            var todayBtn = el('button', 'gogo-cal-foot-primary', 'Today');
            todayBtn.type = 'button';
            todayBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                commitValue(input, todayIso);
                updateLabel();
                closeActive();
            });
            foot.appendChild(todayBtn);

            var rightFoot = el('div', 'gogo-cal-foot-right');
            if (!input.required) {
                var clearBtn = el('button', 'gogo-cal-foot-link', 'Clear');
                clearBtn.type = 'button';
                clearBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    commitValue(input, '');
                    updateLabel();
                    closeActive();
                });
                rightFoot.appendChild(clearBtn);
            }
            var closeBtn = el('button', 'gogo-cal-foot-link', 'Close');
            closeBtn.type = 'button';
            closeBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                closeActive();
            });
            rightFoot.appendChild(closeBtn);
            foot.appendChild(rightFoot);
            popover.appendChild(foot);
        }

        render();
        document.body.appendChild(popover);
        positionPopover(trigger, popover);
        trigger.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
        active = { input: input, trigger: trigger, popover: popover, type: 'date' };
    }

    function openMonthPopover(input, trigger, updateLabel) {
        var now = new Date();
        var todayYm = isoMonth(now.getFullYear(), now.getMonth() + 1);
        var selected = parseMonth(input.value);
        var viewY = selected ? selected.y : now.getFullYear();

        var popover = el('div', 'gogo-cal-popover gogo-cal-popover--month');
        popover.setAttribute('role', 'dialog');
        popover.setAttribute('aria-label', 'Choose month');

        function render() {
            popover.innerHTML = '';
            var head = el('div', 'gogo-cal-head');
            var prevBtn = el('button', 'gogo-cal-nav-btn');
            prevBtn.type = 'button';
            prevBtn.appendChild(el('i', 'fa-light fa-chevron-left'));
            var title = el('span', 'gogo-cal-title-static', String(viewY));
            var nextBtn = el('button', 'gogo-cal-nav-btn');
            nextBtn.type = 'button';
            nextBtn.appendChild(el('i', 'fa-light fa-chevron-right'));

            prevBtn.addEventListener('click', function (e) { e.stopPropagation(); viewY--; render(); });
            nextBtn.addEventListener('click', function (e) { e.stopPropagation(); viewY++; render(); });

            head.appendChild(prevBtn);
            head.appendChild(title);
            head.appendChild(nextBtn);
            popover.appendChild(head);

            var mGrid = el('div', 'gogo-cal-month-grid');
            MONTHS_SHORT.forEach(function (name, idx) {
                var mNum = idx + 1;
                var ym = isoMonth(viewY, mNum);
                var btn = el('button', 'gogo-cal-month-cell', name);
                btn.type = 'button';
                if (ym === input.value) { btn.classList.add('is-selected'); }
                if (ym === todayYm) { btn.classList.add('is-today'); }
                btn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    commitValue(input, ym);
                    updateLabel();
                    closeActive();
                });
                mGrid.appendChild(btn);
            });
            popover.appendChild(mGrid);

            var foot = el('div', 'gogo-cal-footer');
            var thisBtn = el('button', 'gogo-cal-foot-primary', 'This month');
            thisBtn.type = 'button';
            thisBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                commitValue(input, todayYm);
                updateLabel();
                closeActive();
            });
            foot.appendChild(thisBtn);
            var closeBtn = el('button', 'gogo-cal-foot-link', 'Close');
            closeBtn.type = 'button';
            closeBtn.addEventListener('click', function (e) { e.stopPropagation(); closeActive(); });
            foot.appendChild(closeBtn);
            popover.appendChild(foot);
        }

        render();
        document.body.appendChild(popover);
        positionPopover(trigger, popover);
        trigger.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
        active = { input: input, trigger: trigger, popover: popover, type: 'month' };
    }

    function enhanceInput(input) {
        if (
            input.dataset.gogoCal === '1'
            || input.dataset.mrMonthPicker === '1'
            || input.hasAttribute('data-mr-month')
            || input.type !== 'date' && input.type !== 'month'
        ) {
            return;
        }
        var type = input.type;
        input.dataset.gogoCal = '1';

        var isSm = input.classList.contains('form-control-sm');
        var wrap = el('div', 'gogo-cal-wrap' + (isSm ? ' is-sm' : ''));
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        input.classList.add('gogo-cal-native-hidden');
        input.tabIndex = -1;
        input.setAttribute('aria-hidden', 'true');

        var trigger = el('button', 'gogo-cal-trigger' + (isSm ? ' is-sm' : ''));
        trigger.type = 'button';
        trigger.setAttribute('aria-haspopup', 'dialog');
        trigger.setAttribute('aria-expanded', 'false');
        if (input.disabled) {
            trigger.disabled = true;
        }

        var icon = el('i', 'fa-light fa-calendar gogo-cal-trigger-icon');
        icon.setAttribute('aria-hidden', 'true');
        var textSpan = el('span', 'gogo-cal-trigger-text');
        var caret = el('i', 'fa-light fa-chevron-down gogo-cal-trigger-caret');
        caret.setAttribute('aria-hidden', 'true');

        trigger.appendChild(icon);
        trigger.appendChild(textSpan);
        trigger.appendChild(caret);
        wrap.appendChild(trigger);

        function updateLabel() {
            if (type === 'date') {
                var pd = parseDate(input.value);
                textSpan.textContent = formatDateHuman(pd);
                textSpan.classList.toggle('is-placeholder', !pd);
            } else {
                var pm = parseMonth(input.value);
                textSpan.textContent = formatMonthHuman(pm);
                textSpan.classList.toggle('is-placeholder', !pm);
            }
        }

        // Keep label synced when scripts (e.g. Rates drawer / drag select) set input.value directly.
        var descriptor = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
        if (descriptor && descriptor.set && descriptor.get) {
            Object.defineProperty(input, 'value', {
                configurable: true,
                get: function () { return descriptor.get.call(this); },
                set: function (val) {
                    descriptor.set.call(this, val);
                    updateLabel();
                }
            });
        }

        input.addEventListener('change', updateLabel);
        input.addEventListener('input', updateLabel);

        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (trigger.disabled || input.readOnly) {
                return;
            }
            if (active && active.trigger === trigger) {
                closeActive();
                return;
            }
            closeActive();
            if (type === 'date') {
                openDatePopover(input, trigger, updateLabel);
            } else {
                openMonthPopover(input, trigger, updateLabel);
            }
        });

        updateLabel();
    }

    function scan(root) {
        if (!root || !root.querySelectorAll) {
            return;
        }
        root.querySelectorAll('input[type="date"], input[type="month"]').forEach(enhanceInput);
    }

    document.addEventListener('click', function (e) {
        if (active && !active.popover.contains(e.target) && !active.trigger.contains(e.target)) {
            closeActive();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && active) {
            closeActive();
        }
    });

    window.addEventListener('resize', function () {
        if (active) {
            positionPopover(active.trigger, active.popover);
        }
    });

    window.addEventListener('scroll', function () {
        if (active) {
            positionPopover(active.trigger, active.popover);
        }
    }, true);

    function start() {
        scan(document);
        if (typeof MutationObserver !== 'undefined') {
            new MutationObserver(function (mutations) {
                mutations.forEach(function (m) {
                    m.addedNodes.forEach(function (node) {
                        if (node.nodeType === 1) {
                            if (node.matches && node.matches('input[type="date"], input[type="month"]')) {
                                enhanceInput(node);
                            }
                            scan(node);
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
