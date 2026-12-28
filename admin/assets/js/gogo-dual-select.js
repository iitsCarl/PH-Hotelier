/**
 * Global modern dual-list picker for PH Hotelier / DevCarl CMS admin forms.
 * Replaces ugly native <select multiple> pairs (Pages, Facilities, Rooms,
 * Hotels, Themes, etc.) with a compact, searchable, side-by-side Available <->
 * Selected card picker. Single click moves items; keeps the hidden original
 * <select> elements 100% synced for form submit, hotel optfilter, and autosave.
 */
(function () {
    'use strict';

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (typeof text === 'string') node.textContent = text;
        return node;
    }

    function enhanceContainer(container) {
        if (!container || container.getAttribute('data-gogo-dl-ready') === '1') return;

        var selects = container.querySelectorAll('select[multiple]');
        if (selects.length !== 2) return;

        // Determine which select is "available" (_tmp) and which is "selected" (submitted name[]).
        var availSel = selects[0];
        var chosenSel = selects[1];
        if (/_tmp(\[\])?$/.test(chosenSel.getAttribute('name') || '') && !/_tmp(\[\])?$/.test(availSel.getAttribute('name') || '')) {
            availSel = selects[1];
            chosenSel = selects[0];
        }

        container.setAttribute('data-gogo-dl-ready', '1');
        container.classList.add('gogo-dl-host');

        // Hide original controls visually (keep in DOM for form submit + JS handlers).
        Array.prototype.forEach.call(container.children, function (child) {
            child.classList.add('gogo-dl-native-hidden');
        });

        var root = el('div', 'gogo-dl');

        // Left pane: Available
        var availPane = el('div', 'gogo-dl__pane');
        var availHead = el('div', 'gogo-dl__head');
        availHead.appendChild(el('span', 'gogo-dl__title', 'Available'));
        var availCount = el('span', 'gogo-dl__count', '0');
        availHead.appendChild(availCount);
        availPane.appendChild(availHead);

        var searchWrap = el('div', 'gogo-dl__search-wrap');
        var searchIcon = el('i', 'fa-light fa-magnifying-glass gogo-dl__search-icon');
        searchIcon.setAttribute('aria-hidden', 'true');
        var searchInput = el('input', 'gogo-dl__search');
        searchInput.type = 'search';
        searchInput.placeholder = 'Filter items…';
        searchInput.setAttribute('aria-label', 'Filter available items');
        searchWrap.appendChild(searchIcon);
        searchWrap.appendChild(searchInput);
        availPane.appendChild(searchWrap);

        var availList = el('div', 'gogo-dl__list admin-scroll');
        availPane.appendChild(availList);

        // Center controls
        var mid = el('div', 'gogo-dl__mid');
        var addAllBtn = el('button', 'gogo-dl__arrow');
        addAllBtn.type = 'button';
        addAllBtn.title = 'Add all visible';
        addAllBtn.setAttribute('aria-label', 'Add all visible');
        addAllBtn.innerHTML = '<svg viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 3.5 9 8l-4.5 4.5"/><path d="M9 3.5 13.5 8 9 12.5"/></svg>';

        var removeAllBtn = el('button', 'gogo-dl__arrow');
        removeAllBtn.type = 'button';
        removeAllBtn.title = 'Remove all';
        removeAllBtn.setAttribute('aria-label', 'Remove all');
        removeAllBtn.innerHTML = '<svg viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11.5 3.5 7 8l4.5 4.5"/><path d="M7 3.5 2.5 8 7 12.5"/></svg>';

        mid.appendChild(addAllBtn);
        mid.appendChild(removeAllBtn);

        // Right pane: Selected
        var chosenPane = el('div', 'gogo-dl__pane gogo-dl__pane--selected');
        var chosenHead = el('div', 'gogo-dl__head');
        chosenHead.appendChild(el('span', 'gogo-dl__title', 'Selected'));
        var chosenCount = el('span', 'gogo-dl__count gogo-dl__count--active', '0');
        chosenHead.appendChild(chosenCount);
        chosenPane.appendChild(chosenHead);

        var chosenList = el('div', 'gogo-dl__list admin-scroll');
        chosenPane.appendChild(chosenList);

        root.appendChild(availPane);
        root.appendChild(mid);
        root.appendChild(chosenPane);
        container.appendChild(root);

        function sortOptions(sel) {
            var opts = Array.prototype.slice.call(sel.options);
            opts.sort(function (a, b) {
                return a.text.localeCompare(b.text, undefined, { sensitivity: 'base' });
            });
            opts.forEach(function (opt) { sel.appendChild(opt); });
        }

        function markChosenSelected() {
            Array.prototype.forEach.call(chosenSel.options, function (opt) {
                opt.selected = true;
            });
            Array.prototype.forEach.call(availSel.options, function (opt) {
                opt.selected = false;
            });
        }

        function moveOption(opt, fromSel, toSel) {
            if (!opt || opt.disabled) return;
            toSel.appendChild(opt);
            sortOptions(toSel);
            markChosenSelected();
            chosenSel.dispatchEvent(new Event('change', { bubbles: true }));
            availSel.dispatchEvent(new Event('change', { bubbles: true }));
            render();
        }

        function render() {
            var query = (searchInput.value || '').trim().toLowerCase();
            availList.innerHTML = '';
            chosenList.innerHTML = '';

            var availVisible = 0;
            Array.prototype.forEach.call(availSel.options, function (opt) {
                if (opt.value === '' || opt.hidden || opt.style.display === 'none') return;
                if (query && opt.text.toLowerCase().indexOf(query) === -1) return;
                availVisible++;
                var item = el('button', 'gogo-dl__item');
                item.type = 'button';
                item.appendChild(el('span', 'gogo-dl__item-text', opt.text));
                var plus = el('i', 'fa-light fa-plus gogo-dl__item-ico');
                plus.setAttribute('aria-hidden', 'true');
                item.appendChild(plus);
                item.addEventListener('click', function () {
                    moveOption(opt, availSel, chosenSel);
                });
                availList.appendChild(item);
            });

            if (availVisible === 0) {
                availList.appendChild(el('div', 'gogo-dl__empty', query ? 'No matches' : 'All items selected'));
            }

            var chosenVisible = 0;
            Array.prototype.forEach.call(chosenSel.options, function (opt) {
                if (opt.value === '' || opt.hidden || opt.style.display === 'none') return;
                chosenVisible++;
                var item = el('button', 'gogo-dl__item gogo-dl__item--selected');
                item.type = 'button';
                item.appendChild(el('span', 'gogo-dl__item-text', opt.text));
                var minus = el('i', 'fa-light fa-xmark gogo-dl__item-ico');
                minus.setAttribute('aria-hidden', 'true');
                item.appendChild(minus);
                item.addEventListener('click', function () {
                    moveOption(opt, chosenSel, availSel);
                });
                chosenList.appendChild(item);
            });

            if (chosenVisible === 0) {
                chosenList.appendChild(el('div', 'gogo-dl__empty', 'None selected'));
            }

            availCount.textContent = String(availVisible);
            chosenCount.textContent = String(chosenVisible);
            addAllBtn.disabled = availVisible === 0;
            removeAllBtn.disabled = chosenVisible === 0;
        }

        addAllBtn.addEventListener('click', function () {
            var query = (searchInput.value || '').trim().toLowerCase();
            var toMove = [];
            Array.prototype.forEach.call(availSel.options, function (opt) {
                if (opt.value === '' || opt.hidden || opt.style.display === 'none') return;
                if (query && opt.text.toLowerCase().indexOf(query) === -1) return;
                toMove.push(opt);
            });
            if (!toMove.length) return;
            toMove.forEach(function (opt) { chosenSel.appendChild(opt); });
            sortOptions(chosenSel);
            markChosenSelected();
            chosenSel.dispatchEvent(new Event('change', { bubbles: true }));
            render();
        });

        removeAllBtn.addEventListener('click', function () {
            var toMove = Array.prototype.slice.call(chosenSel.options).filter(function (o) {
                return o.value !== '';
            });
            if (!toMove.length) return;
            toMove.forEach(function (opt) { availSel.appendChild(opt); });
            sortOptions(availSel);
            markChosenSelected();
            chosenSel.dispatchEvent(new Event('change', { bubbles: true }));
            render();
        });

        searchInput.addEventListener('input', render);

        // Ensure chosen options are always selected when the form submits.
        var form = container.closest('form');
        if (form) {
            form.addEventListener('submit', markChosenSelected);
        }

        // Re-sync if another filter (e.g. hotel -> rooms optfilter) hides/shows options.
        if (window.MutationObserver) {
            var mo = new MutationObserver(function () {
                render();
            });
            mo.observe(availSel, { childList: true, attributes: true, subtree: true, attributeFilter: ['style', 'hidden'] });
            mo.observe(chosenSel, { childList: true, attributes: true, subtree: true, attributeFilter: ['style', 'hidden'] });
        }

        markChosenSelected();
        render();
    }

    function scan() {
        document.querySelectorAll('.gogo-dual-select, .input-multiselect, .mr-svc-rooms-picker').forEach(enhanceContainer);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scan);
    } else {
        scan();
    }
    document.addEventListener('admin:content-updated', scan);
})();
