/**
 * Global custom dropdown & visual Star Rating picker for PH Hotelier / DevCarl CMS admin.
 * - Upgrades hotel "Stars" select (hotel_class_*) to an interactive amber 5-star picker.
 * - Upgrades single <select class="form-select"> controls globally to a sleek
 *   Gogo-styled floating menu rendered in document.body (with live search for > 10 options).
 * Keeps every original <select> live and synced via value + input/change events.
 */
(function () {
    'use strict';

    var active = null; // { select, trigger, menu, close }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (typeof text === 'string') node.textContent = text;
        return node;
    }

    function starSvg(filled) {
        return '<svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true">'
            + '<path d="M10 1.6l2.58 5.23 5.77.84-4.18 4.07.99 5.75L10 14.77l-5.16 2.72.99-5.75-4.18-4.07 5.77-.84L10 1.6z"'
            + ' fill="' + (filled ? 'currentColor' : 'none') + '"'
            + ' stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>';
    }

    function enhanceStars(select) {
        if (!select || select.getAttribute('data-gogo-sel-ready') === '1') return;
        select.setAttribute('data-gogo-sel-ready', '1');
        select.classList.add('gogo-sel-native-hidden');

        var wrap = el('div', 'gogo-stars');
        var buttons = [];
        var badge = el('span', 'gogo-stars__label', '');

        function currentVal() {
            return parseInt(select.value, 10) || 0;
        }

        function paint(hoverVal) {
            var target = hoverVal > 0 ? hoverVal : currentVal();
            buttons.forEach(function (b, idx) {
                var starNum = idx + 1;
                b.classList.toggle('is-filled', starNum <= target);
                b.setAttribute('aria-pressed', starNum === currentVal() ? 'true' : 'false');
            });
            badge.textContent = target > 0 ? (target + (target === 1 ? ' star' : ' stars')) : 'Unrated';
        }

        for (var i = 1; i <= 5; i++) {
            (function (val) {
                var btn = el('button', 'gogo-stars__btn');
                btn.type = 'button';
                btn.title = val + (val === 1 ? ' star' : ' stars');
                btn.setAttribute('aria-label', btn.title);
                btn.innerHTML = starSvg(true);
                btn.addEventListener('mouseenter', function () { paint(val); });
                btn.addEventListener('mouseleave', function () { paint(0); });
                btn.addEventListener('click', function () {
                    select.value = String(val);
                    select.dispatchEvent(new Event('input', { bubbles: true }));
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    paint(0);
                });
                buttons.push(btn);
                wrap.appendChild(btn);
            })(i);
        }

        wrap.appendChild(badge);
        select.parentNode.insertBefore(wrap, select.nextSibling);
        select.addEventListener('change', function () { paint(0); });
        paint(0);
    }

    function closeActive() {
        if (!active) return;
        active.menu.remove();
        active.trigger.classList.remove('is-open');
        active.trigger.setAttribute('aria-expanded', 'false');
        active = null;
    }

    function positionMenu(trigger, menu) {
        var r = trigger.getBoundingClientRect();
        var w = Math.max(r.width, 190);
        menu.style.minWidth = Math.round(w) + 'px';
        menu.style.maxWidth = Math.min(380, window.innerWidth - 24) + 'px';
        var menuW = menu.offsetWidth || w;
        var menuH = menu.offsetHeight || 240;

        var left = r.left;
        if (left + menuW > window.innerWidth - 12) {
            left = Math.max(12, window.innerWidth - menuW - 12);
        }
        var top = r.bottom + 6;
        if (top + menuH > window.innerHeight - 12 && r.top - menuH - 6 > 12) {
            top = r.top - menuH - 6;
        }
        menu.style.left = Math.round(left) + 'px';
        menu.style.top = Math.round(top) + 'px';
    }

    function selectedLabel(select) {
        var opt = select.options[select.selectedIndex];
        return opt ? opt.text : '';
    }

    function openMenu(select, trigger) {
        if (active && active.select === select) {
            closeActive();
            return;
        }
        closeActive();

        var menu = el('div', 'gogo-sel-menu');
        menu.setAttribute('role', 'listbox');

        var totalOpts = 0;
        Array.prototype.forEach.call(select.options, function (opt) {
            if (!opt.hidden && opt.style.display !== 'none') totalOpts++;
        });

        var searchInput = null;
        if (totalOpts > 10) {
            var sWrap = el('div', 'gogo-sel-search-wrap');
            searchInput = el('input', 'gogo-sel-search');
            searchInput.type = 'search';
            searchInput.placeholder = 'Search options…';
            searchInput.setAttribute('aria-label', 'Search options');
            sWrap.appendChild(searchInput);
            menu.appendChild(sWrap);
        }

        var list = el('div', 'gogo-sel-list admin-scroll');
        menu.appendChild(list);

        function renderOptions() {
            var q = searchInput ? (searchInput.value || '').trim().toLowerCase() : '';
            list.innerHTML = '';
            var shown = 0;

            Array.prototype.forEach.call(select.options, function (opt) {
                if (opt.hidden || opt.style.display === 'none') return;
                if (q && opt.text.toLowerCase().indexOf(q) === -1) return;
                shown++;
                var btn = el('button', 'gogo-sel-opt');
                btn.type = 'button';
                btn.setAttribute('role', 'option');
                var isSelected = opt.value === select.value;
                btn.classList.toggle('is-selected', isSelected);
                btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                if (opt.disabled) btn.disabled = true;

                btn.appendChild(el('span', 'gogo-sel-opt__text', opt.text));
                if (isSelected) {
                    var check = el('span', 'gogo-sel-opt__check');
                    check.innerHTML = '<svg viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.2 8.4 6.5 11.7 12.8 4.8"/></svg>';
                    btn.appendChild(check);
                }

                btn.addEventListener('click', function () {
                    select.value = opt.value;
                    select.dispatchEvent(new Event('input', { bubbles: true }));
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    syncTrigger(select, trigger);
                    closeActive();
                });
                list.appendChild(btn);
            });

            if (shown === 0) {
                list.appendChild(el('div', 'gogo-sel-empty', 'No matches'));
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', renderOptions);
        }

        document.body.appendChild(menu);
        renderOptions();
        positionMenu(trigger, menu);

        var cur = list.querySelector('.is-selected');
        if (cur) {
            list.scrollTop = Math.max(0, cur.offsetTop - list.clientHeight / 2 + cur.offsetHeight / 2);
        }
        if (searchInput) {
            window.setTimeout(function () { searchInput.focus(); }, 20);
        }

        trigger.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
        active = { select: select, trigger: trigger, menu: menu, close: closeActive };
    }

    function syncTrigger(select, trigger) {
        var textSpan = trigger.querySelector('.gogo-sel-trigger__text');
        if (textSpan) {
            var lbl = selectedLabel(select);
            textSpan.textContent = lbl !== '' ? lbl : 'Select…';
            textSpan.classList.toggle('is-placeholder', select.value === '');
        }
        trigger.disabled = !!select.disabled;
    }

    function shouldSkip(select) {
        if (!select || select.multiple) return true;
        if (select.getAttribute('data-gogo-sel-ready') === '1') return true;
        if (select.getAttribute('data-no-gogo-select') === '1') return true;
        if (select.closest('.gogo-dl-host, .mr-tp-field, .input-datetime, .tox-tinymce, .cke')) return true;
        if (select.name === 'multiple_actions_file' || select.name === 'multiple_actions') return true;
        // Skip very small inline pagination / length selectors inside DataTables.
        if (select.closest('.dataTables_length')) return true;
        return false;
    }

    function enhanceSelect(select) {
        if (select.name && /^hotel_class_/.test(select.name)) {
            enhanceStars(select);
            return;
        }
        if (shouldSkip(select)) return;

        select.setAttribute('data-gogo-sel-ready', '1');
        select.classList.add('gogo-sel-native-hidden');

        var trigger = el('button', 'form-control gogo-sel-trigger');
        trigger.type = 'button';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        var text = el('span', 'gogo-sel-trigger__text', selectedLabel(select));
        var chev = el('span', 'gogo-sel-trigger__chev');
        chev.innerHTML = '<svg viewBox="0 0 16 16" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6l4 4 4-4"/></svg>';

        trigger.appendChild(text);
        trigger.appendChild(chev);

        select.parentNode.insertBefore(trigger, select.nextSibling);
        syncTrigger(select, trigger);

        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (select.disabled) return;
            openMenu(select, trigger);
        });

        select.addEventListener('change', function () {
            syncTrigger(select, trigger);
        });
    }

    function scan(root) {
        (root || document).querySelectorAll('select.form-select, select[name^="hotel_class_"]').forEach(enhanceSelect);
    }

    document.addEventListener('click', function (e) {
        if (!active) return;
        if (!active.menu.contains(e.target) && !active.trigger.contains(e.target)) {
            closeActive();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && active) closeActive();
    });

    window.addEventListener('resize', function () {
        if (active) positionMenu(active.trigger, active.menu);
    });

    window.addEventListener('scroll', function (e) {
        if (active && !active.menu.contains(e.target)) {
            positionMenu(active.trigger, active.menu);
        }
    }, true);

    function start() {
        scan(document);
        if (window.MutationObserver) {
            new MutationObserver(function (mutations) {
                mutations.forEach(function (m) {
                    m.addedNodes.forEach(function (node) {
                        if (node.nodeType === 1) {
                            if (node.matches && node.matches('select.form-select, select[name^="hotel_class_"]')) {
                                enhanceSelect(node);
                            }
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
