/**
 * Modern Gogo-styled Month Picker replacing the native <input type="month">
 * on the Rates Calendar (module=rate&view=list).
 */
(function () {
    'use strict';

    var MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var MONTHS_LONG = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ];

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

    var openWrap = null;

    function closeCurrent() {
        if (openWrap) {
            openWrap.classList.remove('is-open');
            var t = openWrap.querySelector('.mr-mp-trigger');
            if (t) {
                t.setAttribute('aria-expanded', 'false');
            }
            openWrap = null;
        }
    }

    function enhance(input) {
        if (input.dataset.mrMonthPicker === '1') {
            return;
        }
        var template = input.getAttribute('data-mr-month') || '';
        if (!template) {
            return;
        }
        input.dataset.mrMonthPicker = '1';

        var match = String(input.value || '').match(/^(\d{4})-(\d{2})$/);
        var now = new Date();
        var todayYear = now.getFullYear();
        var todayMonth = now.getMonth() + 1;
        var selectedYear = match ? parseInt(match[1], 10) : todayYear;
        var selectedMonth = match ? parseInt(match[2], 10) : todayMonth;
        var viewYear = selectedYear;

        input.style.display = 'none';
        input.setAttribute('aria-hidden', 'true');
        input.tabIndex = -1;

        var wrap = el('div', 'mr-mp');
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var trigger = el('button', 'mr-mp-trigger');
        trigger.type = 'button';
        trigger.setAttribute('aria-haspopup', 'dialog');
        trigger.setAttribute('aria-expanded', 'false');

        var calIcon = el('i', 'fa-light fa-calendar mr-mp-icon');
        calIcon.setAttribute('aria-hidden', 'true');
        var label = el('span', 'mr-mp-label', MONTHS_LONG[selectedMonth - 1] + ' ' + selectedYear);
        var caret = el('i', 'fa-light fa-chevron-down mr-mp-caret');
        caret.setAttribute('aria-hidden', 'true');

        trigger.appendChild(calIcon);
        trigger.appendChild(label);
        trigger.appendChild(caret);
        wrap.appendChild(trigger);

        var popover = el('div', 'mr-mp-popover');
        popover.setAttribute('role', 'dialog');
        popover.setAttribute('aria-label', 'Choose month');

        var head = el('div', 'mr-mp-head');
        var prevBtn = el('button', 'mr-mp-year-btn');
        prevBtn.type = 'button';
        prevBtn.setAttribute('aria-label', 'Previous year');
        var prevIcon = el('i', 'fa-light fa-chevron-left');
        prevIcon.setAttribute('aria-hidden', 'true');
        prevBtn.appendChild(prevIcon);

        var yearDisplay = el('span', 'mr-mp-year', String(viewYear));

        var nextBtn = el('button', 'mr-mp-year-btn');
        nextBtn.type = 'button';
        nextBtn.setAttribute('aria-label', 'Next year');
        var nextIcon = el('i', 'fa-light fa-chevron-right');
        nextIcon.setAttribute('aria-hidden', 'true');
        nextBtn.appendChild(nextIcon);

        head.appendChild(prevBtn);
        head.appendChild(yearDisplay);
        head.appendChild(nextBtn);
        popover.appendChild(head);

        var grid = el('div', 'mr-mp-grid');
        var monthButtons = [];
        MONTHS_SHORT.forEach(function (name, idx) {
            var m = idx + 1;
            var btn = el('button', 'mr-mp-month', name);
            btn.type = 'button';
            btn.dataset.month = String(m);
            btn.addEventListener('click', function () {
                var ym = viewYear + '-' + pad(m);
                window.location.href = template.replace('__MONTH__', ym);
            });
            monthButtons.push(btn);
            grid.appendChild(btn);
        });
        popover.appendChild(grid);

        var footer = el('div', 'mr-mp-footer');
        var thisMonthBtn = el('button', 'mr-mp-action', 'This month');
        thisMonthBtn.type = 'button';
        thisMonthBtn.addEventListener('click', function () {
            var ym = todayYear + '-' + pad(todayMonth);
            window.location.href = template.replace('__MONTH__', ym);
        });

        var closeBtn = el('button', 'mr-mp-close', 'Close');
        closeBtn.type = 'button';
        closeBtn.addEventListener('click', closeCurrent);

        footer.appendChild(thisMonthBtn);
        footer.appendChild(closeBtn);
        popover.appendChild(footer);
        wrap.appendChild(popover);

        function render() {
            yearDisplay.textContent = String(viewYear);
            monthButtons.forEach(function (btn) {
                var m = parseInt(btn.dataset.month, 10);
                btn.classList.toggle('is-selected', viewYear === selectedYear && m === selectedMonth);
                btn.classList.toggle('is-current', viewYear === todayYear && m === todayMonth);
            });
        }

        prevBtn.addEventListener('click', function () {
            viewYear--;
            render();
        });

        nextBtn.addEventListener('click', function () {
            viewYear++;
            render();
        });

        trigger.addEventListener('click', function () {
            if (wrap.classList.contains('is-open')) {
                closeCurrent();
            } else {
                closeCurrent();
                viewYear = selectedYear;
                render();
                wrap.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
                openWrap = wrap;
            }
        });

        render();
    }

    function init() {
        document.querySelectorAll('input[type="month"][data-mr-month]').forEach(enhance);
    }

    document.addEventListener('click', function (e) {
        if (openWrap && !openWrap.contains(e.target)) {
            closeCurrent();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && openWrap) {
            closeCurrent();
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
