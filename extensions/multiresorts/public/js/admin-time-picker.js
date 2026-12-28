/**
 * Elegant Check-in / Check-out Time Picker for My Property edit (module=hotel).
 * Preserves the underlying text input value in 24-hour "HH:MM" format so
 * validation, autosave, and guest display continue working without changes.
 */
(function () {
    'use strict';

    var CONFIG = [
        {
            selector: 'input[rel^="hotel_check_in_"], input[name^="hotel_check_in_"]',
            kind: 'checkin',
            icon: 'fa-right-to-bracket',
            defaultTime: '15:00',
            hint: 'Standard guest check-in time',
            presets: ['12:00', '13:00', '14:00', '15:00', '16:00']
        },
        {
            selector: 'input[rel^="hotel_check_out_"], input[name^="hotel_check_out_"]',
            kind: 'checkout',
            icon: 'fa-right-from-bracket',
            defaultTime: '11:00',
            hint: 'Standard guest check-out time',
            presets: ['09:00', '10:00', '11:00', '12:00', '13:00']
        }
    ];

    var HOURS = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];
    var MINUTES = [0, 15, 30, 45];
    var openPicker = null;

    function pad(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function parseTime(str, fallback) {
        var raw = String(str || '').trim();
        var m24 = raw.match(/^(\d{1,2}):(\d{2})$/);
        if (m24) {
            var h = parseInt(m24[1], 10);
            var min = parseInt(m24[2], 10);
            if (h >= 0 && h <= 23 && min >= 0 && min <= 59) {
                return { hour24: h, minute: min };
            }
        }
        var m12 = raw.match(/^(\d{1,2})(?::(\d{2}))?\s*(am|pm)$/i);
        if (m12) {
            var h12 = parseInt(m12[1], 10);
            var min12 = m12[2] ? parseInt(m12[2], 10) : 0;
            var isPm = m12[3].toLowerCase() === 'pm';
            if (h12 >= 1 && h12 <= 12 && min12 >= 0 && min12 <= 59) {
                return { hour24: (h12 % 12) + (isPm ? 12 : 0), minute: min12 };
            }
        }
        return parseTime(fallback, '15:00');
    }

    function to24(state) {
        return pad(state.hour24) + ':' + pad(state.minute);
    }

    function to12Parts(state) {
        var isPm = state.hour24 >= 12;
        var h12 = state.hour24 % 12;
        if (h12 === 0) {
            h12 = 12;
        }
        return { h12: h12, minute: state.minute, mer: isPm ? 'PM' : 'AM' };
    }

    function format12(state) {
        var p = to12Parts(state);
        return p.h12 + ':' + pad(p.minute) + ' ' + p.mer;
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

    function closeCurrent() {
        if (openPicker) {
            openPicker.classList.remove('is-open');
            var btn = openPicker.querySelector('.mr-tp-control');
            if (btn) {
                btn.setAttribute('aria-expanded', 'false');
            }
            openPicker = null;
        }
    }

    function enhanceInput(input, cfg) {
        if (input.dataset.mrTimePicker === '1') {
            return;
        }
        input.dataset.mrTimePicker = '1';

        var state = parseTime(input.value, cfg.defaultTime);
        input.classList.add('mr-tp-native-hidden');

        var wrap = el('div', 'mr-tp-field');
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        // Hide the plain old "e.g. 3:00 pm" help line under this field if present
        var fieldParent = wrap.parentNode;
        if (fieldParent) {
            fieldParent.querySelectorAll('.field-notice, .form-text, small.text-muted').forEach(function (note) {
                if (note.textContent && note.textContent.toLowerCase().indexOf('3:00 pm') !== -1) {
                    note.style.display = 'none';
                }
            });
        }

        // Control button
        var control = el('button', 'mr-tp-control mr-tp-control--' + cfg.kind);
        control.type = 'button';
        control.setAttribute('aria-expanded', 'false');
        control.setAttribute('aria-haspopup', 'dialog');

        var iconWrap = el('span', 'mr-tp-icon');
        var icon = el('i', 'fa-light ' + cfg.icon);
        icon.setAttribute('aria-hidden', 'true');
        iconWrap.appendChild(icon);

        var values = el('span', 'mr-tp-values');
        var mainRow = el('span', 'mr-tp-main');
        var display12 = el('span', 'mr-tp-display');
        var badge24 = el('span', 'mr-tp-24h');
        mainRow.appendChild(display12);
        mainRow.appendChild(badge24);
        var sub = el('span', 'mr-tp-sub', cfg.hint);
        values.appendChild(mainRow);
        values.appendChild(sub);

        var caret = el('span', 'mr-tp-caret');
        var caretIcon = el('i', 'fa-light fa-chevron-down');
        caretIcon.setAttribute('aria-hidden', 'true');
        caret.appendChild(caretIcon);

        control.appendChild(iconWrap);
        control.appendChild(values);
        control.appendChild(caret);
        wrap.appendChild(control);

        // Popover
        var popover = el('div', 'mr-tp-popover');
        popover.setAttribute('role', 'dialog');

        popover.appendChild(el('div', 'mr-tp-presets-label', 'Quick select'));
        var presetRow = el('div', 'mr-tp-presets');
        var presetButtons = [];
        cfg.presets.forEach(function (presetVal) {
            var pState = parseTime(presetVal, cfg.defaultTime);
            var btn = el('button', 'mr-tp-preset', format12(pState));
            btn.type = 'button';
            btn.dataset.val = presetVal;
            btn.addEventListener('click', function () {
                state = parseTime(presetVal, cfg.defaultTime);
                commit(true);
            });
            presetButtons.push(btn);
            presetRow.appendChild(btn);
        });
        popover.appendChild(presetRow);

        var selectors = el('div', 'mr-tp-selectors');

        // Hours column
        var hCol = el('div');
        hCol.appendChild(el('div', 'mr-tp-col-label', 'Hour'));
        var hList = el('div', 'mr-tp-list');
        var hButtons = [];
        HOURS.forEach(function (h) {
            var b = el('button', 'mr-tp-option', pad(h));
            b.type = 'button';
            b.dataset.hour = String(h);
            b.addEventListener('click', function () {
                var p = to12Parts(state);
                state.hour24 = (h % 12) + (p.mer === 'PM' ? 12 : 0);
                commit(false);
            });
            hButtons.push(b);
            hList.appendChild(b);
        });
        hCol.appendChild(hList);

        // Minutes column
        var mCol = el('div');
        mCol.appendChild(el('div', 'mr-tp-col-label', 'Min'));
        var mList = el('div', 'mr-tp-list mr-tp-list--minutes');
        var mButtons = [];
        MINUTES.forEach(function (m) {
            var b = el('button', 'mr-tp-option', pad(m));
            b.type = 'button';
            b.dataset.min = String(m);
            b.addEventListener('click', function () {
                state.minute = m;
                commit(false);
            });
            mButtons.push(b);
            mList.appendChild(b);
        });
        mCol.appendChild(mList);

        // AM / PM column
        var merCol = el('div');
        merCol.appendChild(el('div', 'mr-tp-col-label', 'Period'));
        var merWrap = el('div', 'mr-tp-meridiem');
        var merButtons = [];
        ['AM', 'PM'].forEach(function (mer) {
            var b = el('button', 'mr-tp-meridiem-btn', mer);
            b.type = 'button';
            b.dataset.mer = mer;
            b.addEventListener('click', function () {
                var p = to12Parts(state);
                state.hour24 = (p.h12 % 12) + (mer === 'PM' ? 12 : 0);
                commit(false);
            });
            merButtons.push(b);
            merWrap.appendChild(b);
        });
        merCol.appendChild(merWrap);

        selectors.appendChild(hCol);
        selectors.appendChild(mCol);
        selectors.appendChild(merCol);
        popover.appendChild(selectors);

        // Footer
        var footer = el('div', 'mr-tp-footer');
        var preview = el('span', 'mr-tp-preview');
        var doneBtn = el('button', 'btn btn-primary btn-sm', 'Done');
        doneBtn.type = 'button';
        doneBtn.addEventListener('click', closeCurrent);
        footer.appendChild(preview);
        footer.appendChild(doneBtn);
        popover.appendChild(footer);

        wrap.appendChild(popover);

        function render() {
            var val24 = to24(state);
            var val12 = format12(state);
            var p = to12Parts(state);

            display12.textContent = val12;
            badge24.textContent = val24;
            preview.innerHTML = '';
            preview.appendChild(document.createTextNode('Selected: '));
            var strong = el('strong', '', val12 + ' (' + val24 + ')');
            preview.appendChild(strong);

            presetButtons.forEach(function (b) {
                b.classList.toggle('is-active', b.dataset.val === val24);
            });
            hButtons.forEach(function (b) {
                b.classList.toggle('is-active', parseInt(b.dataset.hour, 10) === p.h12);
            });
            mButtons.forEach(function (b) {
                b.classList.toggle('is-active', parseInt(b.dataset.min, 10) === state.minute);
            });
            merButtons.forEach(function (b) {
                b.classList.toggle('is-active', b.dataset.mer === p.mer);
            });
        }

        function commit(shouldClose) {
            var val24 = to24(state);
            if (input.value !== val24) {
                input.value = val24;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
            render();
            if (shouldClose) {
                closeCurrent();
            }
        }

        control.addEventListener('click', function () {
            if (wrap.classList.contains('is-open')) {
                closeCurrent();
            } else {
                closeCurrent();
                wrap.classList.add('is-open');
                control.setAttribute('aria-expanded', 'true');
                openPicker = wrap;
            }
        });

        render();
    }

    function init() {
        CONFIG.forEach(function (cfg) {
            document.querySelectorAll(cfg.selector).forEach(function (input) {
                enhanceInput(input, cfg);
            });
        });
    }

    document.addEventListener('click', function (e) {
        if (openPicker && !openPicker.contains(e.target)) {
            closeCurrent();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && openPicker) {
            closeCurrent();
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
