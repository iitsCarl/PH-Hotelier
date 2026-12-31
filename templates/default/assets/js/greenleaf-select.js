/**
 * Greenleaf Global Custom Select Enhancer
 *
 * Replaces native OS dark-grey <select> popups across all public forms with a
 * themed Greenleaf frosted/white dropdown popover while keeping the underlying
 * <select> fully synced (value, change/input events, disabled states, validation).
 */
(function () {
    'use strict';

    var activeInstance = null;
    var ENHANCED_ATTR = 'data-gl-select-ready';
    var CHEVRON_SVG = '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5.5 7.75L10 12.25L14.5 7.75"/></svg>';
    var CHECK_SVG = '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 10.5L8.2 14.2L15.5 6.3"/></svg>';

    function shouldEnhance(select) {
        if (!select || select.tagName !== 'SELECT') return false;
        if (select.hasAttribute(ENHANCED_ATTR)) return false;
        if (select.dataset.glSkip === '1' || select.dataset.native === '1') return false;
        if (select.multiple || select.size > 1) return false;
        if (select.classList.contains('flatpickr-monthDropdown-months')) return false;
        if (select.classList.contains('select2-hidden-accessible')) return false;
        if (select.classList.contains('mr-stepper__native')) return false;
        if (select.closest('.mr-select, .mr-stepper, .mr-age-picker, .gl-select, .flatpickr-calendar, .ck, .swal2-container')) return false;
        if (select.hasAttribute('data-mr-stepper') || select.hasAttribute('data-mr-age')) return false;
        if (select.getAttribute('aria-hidden') === 'true') return false;
        if (select.tabIndex === -1 && select.style.display === 'none') return false;
        return true;
    }

    function closeActive() {
        if (activeInstance) {
            activeInstance.close();
            activeInstance = null;
        }
    }

    function enhanceSelect(select) {
        if (!shouldEnhance(select)) return;

        // Avoid enhancing hidden elements that a library already replaced
        var cs = window.getComputedStyle(select);
        if (cs.display === 'none' || cs.visibility === 'hidden') return;

        select.setAttribute(ENHANCED_ATTR, '1');

        var wrap = document.createElement('div');
        wrap.className = 'gl-select';

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'gl-select__btn';
        btn.setAttribute('aria-haspopup', 'listbox');
        btn.setAttribute('aria-expanded', 'false');

        // Mirror ID label association for accessibility
        if (select.id) {
            btn.setAttribute('data-gl-for', select.id);
            var lbl = document.querySelector('label[for="' + CSS.escape(select.id) + '"]');
            if (lbl) {
                if (!lbl.id) lbl.id = select.id + '-label';
                btn.setAttribute('aria-labelledby', lbl.id + ' ' + select.id + '-gl-text');
            }
        }

        var labelSpan = document.createElement('span');
        labelSpan.className = 'gl-select__text';
        if (select.id) labelSpan.id = select.id + '-gl-text';

        var chevSpan = document.createElement('span');
        chevSpan.className = 'gl-select__chev';
        chevSpan.innerHTML = CHEVRON_SVG;

        btn.appendChild(labelSpan);
        btn.appendChild(chevSpan);

        // Insert wrapper right where the select sits
        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        wrap.appendChild(btn);
        select.classList.add('gl-select__native');
        select.tabIndex = -1;

        var popover = null;
        var searchInput = null;
        var listEl = null;
        var isOpen = false;
        var typeBuffer = '';
        var typeTimer = null;

        function getSelectedOption() {
            if (select.selectedIndex >= 0 && select.options[select.selectedIndex]) {
                return select.options[select.selectedIndex];
            }
            return select.options[0] || null;
        }

        function syncLabel() {
            var opt = getSelectedOption();
            var text = opt ? (opt.textContent || '').trim() : '';
            var isEmpty = !opt || opt.value === '';
            labelSpan.textContent = text;
            wrap.classList.toggle('is-empty', isEmpty);
            wrap.classList.toggle('is-disabled', !!select.disabled);
            wrap.classList.toggle('is-invalid', select.classList.contains('is-invalid'));
            btn.disabled = !!select.disabled;
        }

        function buildOptions(filterText) {
            if (!listEl) return;
            listEl.innerHTML = '';
            var q = (filterText || '').trim().toLowerCase();
            var anyShown = false;

            function appendOption(opt) {
                var text = (opt.textContent || '').trim();
                if (q && text.toLowerCase().indexOf(q) === -1) return;
                anyShown = true;

                var item = document.createElement('button');
                item.type = 'button';
                item.className = 'gl-select-popover__opt';
                item.setAttribute('role', 'option');
                item.setAttribute('data-value', opt.value);
                var selected = opt === getSelectedOption();
                item.setAttribute('aria-selected', selected ? 'true' : 'false');
                if (selected) item.classList.add('is-selected');
                if (opt.value === '') item.classList.add('is-placeholder');
                if (opt.disabled) item.disabled = true;

                var txt = document.createElement('span');
                txt.className = 'gl-select-popover__label';
                txt.textContent = text;

                var chk = document.createElement('span');
                chk.className = 'gl-select-popover__check';
                if (selected) chk.innerHTML = CHECK_SVG;

                item.appendChild(txt);
                item.appendChild(chk);

                item.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (opt.disabled) return;
                    if (select.value !== opt.value || select.selectedIndex !== opt.index) {
                        select.value = opt.value;
                        select.selectedIndex = opt.index;
                        select.dispatchEvent(new Event('input', { bubbles: true }));
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    syncLabel();
                    close();
                    btn.focus();
                });

                listEl.appendChild(item);
            }

            Array.prototype.forEach.call(select.children, function (child) {
                if (child.tagName === 'OPTGROUP') {
                    var groupOpts = Array.prototype.filter.call(child.children, function (o) {
                        return o.tagName === 'OPTION' && (!q || (o.textContent || '').toLowerCase().indexOf(q) !== -1);
                    });
                    if (groupOpts.length === 0) return;
                    var grp = document.createElement('div');
                    grp.className = 'gl-select-popover__group';
                    grp.textContent = child.label || '';
                    listEl.appendChild(grp);
                    groupOpts.forEach(appendOption);
                } else if (child.tagName === 'OPTION') {
                    appendOption(child);
                }
            });

            if (!anyShown) {
                var empty = document.createElement('div');
                empty.className = 'gl-select-popover__empty';
                empty.textContent = 'No matching options';
                listEl.appendChild(empty);
            }
        }

        function positionPopover() {
            if (!popover) return;
            var rect = btn.getBoundingClientRect();
            var popW = Math.max(rect.width, 200);
            var maxW = window.innerWidth - 20;
            if (popW > maxW) popW = maxW;

            var left = rect.left;
            if (left + popW > window.innerWidth - 10) {
                left = Math.max(10, window.innerWidth - popW - 10);
            }

            popover.style.width = popW + 'px';
            popover.style.left = Math.round(left) + 'px';

            var popH = Math.min(popover.scrollHeight || 280, 320);
            var spaceBelow = window.innerHeight - rect.bottom - 12;
            var spaceAbove = rect.top - 12;

            if (spaceBelow < popH && spaceAbove > spaceBelow) {
                popover.classList.add('is-above');
                popover.style.top = 'auto';
                popover.style.bottom = Math.round(window.innerHeight - rect.top + 6) + 'px';
                if (listEl) listEl.style.maxHeight = Math.max(120, Math.min(260, spaceAbove - 56)) + 'px';
            } else {
                popover.classList.remove('is-above');
                popover.style.bottom = 'auto';
                popover.style.top = Math.round(rect.bottom + 6) + 'px';
                if (listEl) listEl.style.maxHeight = Math.max(120, Math.min(260, spaceBelow - 56)) + 'px';
            }
        }

        function open() {
            if (select.disabled) return;
            closeActive();

            popover = document.createElement('div');
            popover.className = 'gl-select-popover';
            popover.setAttribute('role', 'listbox');

            if (select.options.length >= 10) {
                var sw = document.createElement('div');
                sw.className = 'gl-select-popover__search';
                searchInput = document.createElement('input');
                searchInput.type = 'search';
                searchInput.className = 'gl-select-popover__search-input';
                searchInput.placeholder = 'Search options...';
                searchInput.addEventListener('input', function () {
                    buildOptions(searchInput.value);
                    positionPopover();
                });
                searchInput.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        close();
                        btn.focus();
                    } else if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        var first = listEl && listEl.querySelector('.gl-select-popover__opt:not(:disabled)');
                        if (first) first.focus();
                    }
                });
                sw.appendChild(searchInput);
                popover.appendChild(sw);
            } else {
                searchInput = null;
            }

            listEl = document.createElement('div');
            listEl.className = 'gl-select-popover__list';
            popover.appendChild(listEl);

            buildOptions('');
            document.body.appendChild(popover);
            positionPopover();

            requestAnimationFrame(function () {
                if (popover) popover.classList.add('is-open');
            });

            isOpen = true;
            wrap.classList.add('is-open');
            btn.setAttribute('aria-expanded', 'true');
            activeInstance = { close: close, contains: function (target) { return wrap.contains(target) || (popover && popover.contains(target)); } };

            var selectedBtn = listEl.querySelector('.gl-select-popover__opt.is-selected');
            if (selectedBtn && typeof selectedBtn.scrollIntoView === 'function') {
                selectedBtn.scrollIntoView({ block: 'nearest' });
            }
            if (searchInput) {
                setTimeout(function () { if (searchInput) searchInput.focus(); }, 20);
            }
        }

        function close() {
            if (!isOpen) return;
            isOpen = false;
            wrap.classList.remove('is-open');
            btn.setAttribute('aria-expanded', 'false');
            if (popover && popover.parentNode) {
                popover.parentNode.removeChild(popover);
            }
            popover = null;
            searchInput = null;
            listEl = null;
            if (activeInstance && activeInstance.close === close) {
                activeInstance = null;
            }
        }

        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (isOpen) {
                close();
            } else {
                open();
            }
        });

        btn.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                if (!isOpen) open();
                var target = listEl && (listEl.querySelector('.gl-select-popover__opt.is-selected:not(:disabled)') || listEl.querySelector('.gl-select-popover__opt:not(:disabled)'));
                if (target) target.focus();
            } else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                typeBuffer += e.key.toLowerCase();
                clearTimeout(typeTimer);
                typeTimer = setTimeout(function () { typeBuffer = ''; }, 600);
                for (var i = 0; i < select.options.length; i++) {
                    var o = select.options[i];
                    if (!o.disabled && (o.textContent || '').trim().toLowerCase().indexOf(typeBuffer) === 0) {
                        select.selectedIndex = i;
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        syncLabel();
                        break;
                    }
                }
            }
        });

        document.addEventListener('keydown', function (e) {
            if (!isOpen || !listEl) return;
            if (e.key === 'Escape') {
                close();
                btn.focus();
                return;
            }
            var opts = Array.prototype.slice.call(listEl.querySelectorAll('.gl-select-popover__opt:not(:disabled)'));
            var idx = opts.indexOf(document.activeElement);
            if (e.key === 'ArrowDown' && idx >= 0) {
                e.preventDefault();
                if (opts[idx + 1]) opts[idx + 1].focus();
            } else if (e.key === 'ArrowUp' && idx >= 0) {
                e.preventDefault();
                if (idx === 0 && searchInput) searchInput.focus();
                else if (opts[idx - 1]) opts[idx - 1].focus();
            }
        });

        select.addEventListener('change', syncLabel);
        select.addEventListener('gl:sync', syncLabel);
        select.addEventListener('invalid', function () {
            wrap.classList.add('is-invalid');
            btn.focus();
        });

        // Observe dynamic option/attribute changes on the native <select>
        if (typeof MutationObserver !== 'undefined') {
            var mo = new MutationObserver(function () {
                syncLabel();
                if (isOpen) {
                    buildOptions(searchInput ? searchInput.value : '');
                    positionPopover();
                }
            });
            mo.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'class', 'selected'] });
        }

        // Handle clicks on associated <label>
        if (select.id) {
            var assocLabel = document.querySelector('label[for="' + CSS.escape(select.id) + '"]');
            if (assocLabel) {
                assocLabel.addEventListener('click', function (e) {
                    e.preventDefault();
                    btn.focus();
                });
            }
        }

        syncLabel();
    }

    function enhanceAll(root) {
        var scope = root && root.querySelectorAll ? root : document;
        scope.querySelectorAll('select').forEach(enhanceSelect);
    }

    document.addEventListener('click', function (e) {
        if (activeInstance && !activeInstance.contains(e.target)) {
            closeActive();
        }
    });

    window.addEventListener('resize', closeActive);
    window.addEventListener('scroll', function (e) {
        if (activeInstance && e.target && e.target.closest && e.target.closest('.gl-select-popover')) {
            return;
        }
        closeActive();
    }, true);

    function boot() {
        // Delay briefly so extension enhancers (MultiResorts .mr-select / .mr-stepper / .mr-age-picker) finish first
        setTimeout(function () {
            enhanceAll(document);
            if (typeof MutationObserver !== 'undefined' && document.body) {
                var bodyObs = new MutationObserver(function (mutations) {
                    mutations.forEach(function (m) {
                        m.addedNodes.forEach(function (node) {
                            if (node.nodeType === 1) {
                                if (node.tagName === 'SELECT') enhanceSelect(node);
                                else if (node.querySelectorAll) enhanceAll(node);
                            }
                        });
                    });
                });
                bodyObs.observe(document.body, { childList: true, subtree: true });
            }
        }, 160);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
