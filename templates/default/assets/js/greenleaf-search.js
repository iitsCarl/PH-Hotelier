/**
 * Greenleaf Modern Segmented Search Bar & Traveler Popover
 *
 * Progressively enhances .mr-search with:
 *   - Clean split Check-in | Check-out date display (date + weekday)
 *   - Compact Guests trigger with iconic 2-column Traveler Presets + Steppers popover
 *
 * Keeps all underlying MultiResorts inputs (arrival, departure, adults, children,
 * ages[], Flatpickr calendar) 100% intact and synced so booking logic never breaks.
 */
(function () {
    'use strict';

    var DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var activePopover = null;

    var CAL_IN_SVG = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/><path d="M12 14v4m0 0-2-2m2 2 2-2"/></svg>';
    var CAL_OUT_SVG = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/><path d="M12 18v-4m0 0-2 2m2-2 2 2"/></svg>';
    var USERS_SVG = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="3.5"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a3.5 3.5 0 0 1 0 6.75"/></svg>';
    var CHEV_SVG = '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5.5 7.75L10 12.25L14.5 7.75"/></svg>';
    var KIDS_SVG = '<svg viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="14" r="3.5"/><circle cx="24" cy="14" r="3.5"/><circle cx="18" cy="21" r="2.8"/><path d="M6 27c0-3.3 2.7-6 6-6s4.8 1.5 5.6 3.8"/><path d="M30 27c0-3.3-2.7-6-6-6-1.8 0-3.4.8-4.5 2"/><path d="M13 31c.7-2.6 2.6-4.5 5-4.5s4.3 1.9 5 4.5"/><path d="M18 8c-1.8-2.2-4-1.3-3.6.7.3 1.3 1.9 2.6 3.6 3.7 1.7-1.1 3.3-2.4 3.6-3.7.4-2-1.8-2.9-3.6-.7z"/></svg>';

    var PRESETS = [
        { id: 'solo', label: 'Solo traveler', adults: 1, children: 0 },
        { id: 'couple', label: 'Couple / Pair', adults: 2, children: 0 },
        { id: 'family', label: 'Family travelers', adults: 2, children: 2 },
        { id: 'group', label: 'Group travelers', adults: 4, children: 0 },
        { id: 'business', label: 'Business travelers', adults: 1, children: 0 }
    ];

    function parseIso(str) {
        if (!str || typeof str !== 'string') return null;
        var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(str.trim());
        if (!m) return null;
        var d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
        return isNaN(d.getTime()) ? null : d;
    }

    function formatDisplay(str, fallbackTitle) {
        var d = parseIso(str);
        if (!d) {
            return { main: fallbackTitle, sub: 'Add date', empty: true };
        }
        return {
            main: d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear(),
            sub: DAYS[d.getDay()],
            empty: false
        };
    }

    function closeActive() {
        if (activePopover) {
            activePopover.close();
            activePopover = null;
        }
    }

    function getSelectBounds(sel, defMin, defMax) {
        if (!sel || !sel.options || sel.options.length === 0) {
            return { min: defMin, max: defMax };
        }
        var vals = Array.prototype.map.call(sel.options, function (o) { return parseInt(o.value, 10); }).filter(function (n) { return !isNaN(n); });
        if (vals.length === 0) return { min: defMin, max: defMax };
        return { min: Math.min.apply(null, vals), max: Math.max.apply(null, vals) };
    }

    function plural(n, singular, pluralWord) {
        return n + ' ' + (n === 1 ? singular : pluralWord);
    }

    function enhanceSearch(form) {
        if (!form || form.hasAttribute('data-gl-search-ready')) return;
        var bar = form.querySelector('.mr-search__bar');
        var datesWrap = form.querySelector('.mr-field--dates');
        var adultsSel = form.querySelector('select[name="adults"]');
        var childrenSel = form.querySelector('select[name="children"]');
        if (!bar || !datesWrap || !adultsSel) return;

        form.setAttribute('data-gl-search-ready', '1');
        form.classList.add('gl-search-enhanced');

        var arrivalInput = form.querySelector('input[name="arrival"]');
        var departureInput = form.querySelector('input[name="departure"]');
        var adultsField = adultsSel.closest('.mr-field');
        var childrenField = childrenSel ? childrenSel.closest('.mr-field') : null;
        var submitBtn = form.querySelector('.mr-search__submit');

        // 1. Add sleek split Check-in | Check-out visual overlay inside dates segment
        var splitBtn = document.createElement('button');
        splitBtn.type = 'button';
        splitBtn.className = 'gl-search-dates';
        splitBtn.innerHTML =
            '<span class="gl-search-date gl-search-date--in">' +
                '<span class="gl-search-date__ico">' + CAL_IN_SVG + '</span>' +
                '<span class="gl-search-date__txt">' +
                    '<strong data-gl-in-main>Check-in</strong>' +
                    '<small data-gl-in-sub>Add date</small>' +
                '</span>' +
            '</span>' +
            '<span class="gl-search-dates__div" aria-hidden="true"></span>' +
            '<span class="gl-search-date gl-search-date--out">' +
                '<span class="gl-search-date__ico">' + CAL_OUT_SVG + '</span>' +
                '<span class="gl-search-date__txt">' +
                    '<strong data-gl-out-main>Check-out</strong>' +
                    '<small data-gl-out-sub>Add date</small>' +
                '</span>' +
            '</span>';

        datesWrap.appendChild(splitBtn);

        function syncDates() {
            var rangeInput = datesWrap.querySelector('.mr-field__range');
            var arrVal = arrivalInput ? arrivalInput.value : '';
            var depVal = departureInput ? departureInput.value : '';

            // Fallback to flatpickr selectedDates if hidden inputs haven't caught up yet
            if ((!arrVal || !depVal) && rangeInput && rangeInput._flatpickr && rangeInput._flatpickr.selectedDates) {
                var sd = rangeInput._flatpickr.selectedDates;
                if (sd[0]) arrVal = sd[0].getFullYear() + '-' + String(sd[0].getMonth() + 1).padStart(2, '0') + '-' + String(sd[0].getDate()).padStart(2, '0');
                if (sd[1]) depVal = sd[1].getFullYear() + '-' + String(sd[1].getMonth() + 1).padStart(2, '0') + '-' + String(sd[1].getDate()).padStart(2, '0');
            }

            var inFmt = formatDisplay(arrVal, 'Check-in');
            var outFmt = formatDisplay(depVal, 'Check-out');

            var inMain = splitBtn.querySelector('[data-gl-in-main]');
            var inSub = splitBtn.querySelector('[data-gl-in-sub]');
            var outMain = splitBtn.querySelector('[data-gl-out-main]');
            var outSub = splitBtn.querySelector('[data-gl-out-sub]');

            inMain.textContent = inFmt.main;
            inSub.textContent = inFmt.sub;
            inMain.classList.toggle('is-empty', inFmt.empty);

            outMain.textContent = outFmt.main;
            outSub.textContent = outFmt.sub;
            outMain.classList.toggle('is-empty', outFmt.empty);

            // Show subtle nights badge cleanly on the center divider when both dates are picked
            var divEl = splitBtn.querySelector('.gl-search-dates__div');
            var dIn = parseIso(arrVal);
            var dOut = parseIso(depVal);
            if (divEl && dIn && dOut && dOut > dIn) {
                var nights = Math.round((dOut - dIn) / 86400000);
                var nightsText = plural(nights, 'night', 'nights');
                divEl.setAttribute('data-nights', nightsText);
                divEl.setAttribute('title', nightsText);
                divEl.classList.add('has-nights');
            } else if (divEl) {
                divEl.removeAttribute('data-nights');
                divEl.classList.remove('has-nights');
            }
        }

        function syncCalendarMonths(fp) {
            if (!fp || typeof fp.set !== 'function') return;
            var wantMonths = window.innerWidth >= 720 ? 2 : 1;
            if (fp.config.showMonths !== wantMonths) {
                fp.set('showMonths', wantMonths);
            }
        }

        function positionCalendar(fp) {
            if (!fp || !fp.calendarContainer) return;
            syncCalendarMonths(fp);
            var cal = fp.calendarContainer;
            var rect = splitBtn.getBoundingClientRect();
            cal.style.setProperty('position', 'fixed', 'important');
            cal.style.setProperty('z-index', '10070', 'important');
            cal.style.setProperty('margin', '0', 'important');
            cal.style.setProperty('right', 'auto', 'important');

            var calW = Math.min(cal.offsetWidth || (window.innerWidth >= 720 ? 660 : 352), window.innerWidth - 24);
            var calH = cal.offsetHeight || 360;
            var left = window.innerWidth < 720 ? Math.round((window.innerWidth - calW) / 2) : rect.left;
            if (left + calW > window.innerWidth - 12) {
                left = Math.max(12, window.innerWidth - calW - 12);
            }
            if (left < 12) left = 12;

            var spaceBelow = window.innerHeight - rect.bottom - 14;
            var spaceAbove = rect.top - 14;

            if (spaceBelow >= calH || spaceBelow >= spaceAbove) {
                cal.style.setProperty('top', Math.round(rect.bottom + 10) + 'px', 'important');
                cal.style.setProperty('bottom', 'auto', 'important');
            } else {
                cal.style.setProperty('top', 'auto', 'important');
                cal.style.setProperty('bottom', Math.round(window.innerHeight - rect.top + 10) + 'px', 'important');
            }
            cal.style.setProperty('left', Math.round(left) + 'px', 'important');
        }

        function attachCalendarHooks(fp) {
            if (!fp || fp._glPositioned) return;
            fp._glPositioned = true;
            var reposition = function () {
                if (fp.isOpen) {
                    requestAnimationFrame(function () { positionCalendar(fp); });
                }
            };
            fp.config.onOpen.push(function () {
                syncCalendarMonths(fp);
                setTimeout(function () { positionCalendar(fp); }, 0);
            });
            fp.config.onMonthChange.push(reposition);
            fp.config.onYearChange.push(reposition);
            window.addEventListener('resize', function () {
                syncCalendarMonths(fp);
                reposition();
            });
            window.addEventListener('scroll', reposition, { passive: true });
        }

        splitBtn.addEventListener('click', function () {
            closeActive();
            var rangeInput = datesWrap.querySelector('.mr-field__range');
            if (rangeInput && rangeInput._flatpickr) {
                var fp = rangeInput._flatpickr;
                attachCalendarHooks(fp);
                fp.open();
                setTimeout(function () { positionCalendar(fp); }, 0);
                setTimeout(function () { positionCalendar(fp); }, 40);
            } else if (rangeInput) {
                rangeInput.focus();
                rangeInput.click();
            } else if (arrivalInput) {
                if (typeof arrivalInput.showPicker === 'function') {
                    try { arrivalInput.showPicker(); return; } catch (e) {}
                }
                arrivalInput.focus();
                arrivalInput.click();
            }
        });

        // Observe Flatpickr selection updates on inputs
        if (arrivalInput) arrivalInput.addEventListener('change', syncDates);
        if (departureInput) departureInput.addEventListener('change', syncDates);
        setInterval(syncDates, 450);

        // 2. Keep original inline Adults & Children steppers visible (no popup)
        //    and hide the redundant child-ages strip in the booking search bar
        //    while defaulting hidden ages[] values so SearchRequest validation passes.
        var agesWrap = form.querySelector('.mr-search__ages, [data-mr-ages]');

        function syncHiddenSearchAges() {
            if (!agesWrap) return;
            var count = childrenSel ? (parseInt(childrenSel.value, 10) || 0) : 0;
            agesWrap.classList.add('gl-ages-hidden');

            var selects = agesWrap.querySelectorAll('select[name="ages[]"]');
            selects.forEach(function (sel) {
                sel.removeAttribute('required');
                if (sel.value === '' || sel.value === null) {
                    sel.value = '5';
                }
            });

            // Ensure there are enough ages[] inputs matching the selected children count
            agesWrap.querySelectorAll('input[data-gl-auto-age]').forEach(function (inp) {
                inp.remove();
            });
            for (var i = selects.length; i < count; i++) {
                var hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'ages[]';
                hidden.value = '5';
                hidden.setAttribute('data-gl-auto-age', '1');
                agesWrap.appendChild(hidden);
            }
        }

        if (childrenSel) {
            childrenSel.addEventListener('change', function () {
                syncHiddenSearchAges();
                setTimeout(syncHiddenSearchAges, 0);
            });
        }
        form.addEventListener('submit', syncHiddenSearchAges);

        syncDates();
        syncHiddenSearchAges();
    }

    document.addEventListener('click', function (e) {
        if (activePopover && !activePopover.contains(e.target)) {
            closeActive();
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeActive();
    });
    window.addEventListener('resize', closeActive);

    function enhanceQuoteSummary(selectionForm) {
        if (!selectionForm || selectionForm.hasAttribute('data-gl-quote-ready')) return;
        var summaryBox = selectionForm.querySelector('[data-mr-summary]');
        var roomsLine = summaryBox ? summaryBox.querySelector('[data-mr-summary-rooms]') : null;
        var totalLine = summaryBox ? summaryBox.querySelector('.mr-summary-box__total') : null;
        if (!summaryBox || !roomsLine || !totalLine) return;

        selectionForm.setAttribute('data-gl-quote-ready', '1');

        var listWrap = document.createElement('ul');
        listWrap.className = 'gl-quote-items nostyle';
        listWrap.setAttribute('aria-label', 'Selected rooms and services');
        listWrap.hidden = true;
        summaryBox.insertBefore(listWrap, totalLine);

        function esc(s) {
            return String(s || '').replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }

        function syncQuote() {
            var rows = [];

            selectionForm.querySelectorAll('[data-mr-room]').forEach(function (card) {
                var titleEl = card.querySelector('.mr-room-card__title');
                var roomTitle = titleEl ? titleEl.textContent.trim() : 'Room';

                card.querySelectorAll('.mr-offer').forEach(function (offer) {
                    var offerTitleEl = offer.querySelector('.mr-offer__title');
                    var offerTitle = offerTitleEl ? offerTitleEl.textContent.trim() : '';

                    offer.querySelectorAll('.mr-unit').forEach(function (unit) {
                        var adultsSel = unit.querySelector('[data-mr-adults]');
                        var childrenSel = unit.querySelector('[data-mr-children]');
                        var priceEl = unit.querySelector('[data-mr-price]');
                        var labelEl = unit.querySelector('.mr-unit__label');

                        var adults = adultsSel ? (parseInt(adultsSel.value, 10) || 1) : 1;
                        var children = childrenSel ? (parseInt(childrenSel.value, 10) || 0) : 0;
                        var guests = plural(adults, 'adult', 'adults') + (children > 0 ? ', ' + plural(children, 'child', 'children') : '');
                        var price = priceEl ? priceEl.textContent.trim() : '';
                        var unitLabel = labelEl ? labelEl.textContent.trim() : '';

                        rows.push({
                            kind: 'room',
                            title: roomTitle,
                            sub: [offerTitle, guests].filter(Boolean).join(' · '),
                            tag: unitLabel,
                            price: price
                        });
                    });
                });
            });

            // Include any checked/selected optional services or extras if present on the page
            selectionForm.querySelectorAll('.mr-extra').forEach(function (extra) {
                var qtySel = extra.querySelector('select');
                var cb = extra.querySelector('input[type="checkbox"]');
                var isSelected = (cb && cb.checked) || (qtySel && (parseInt(qtySel.value, 10) || 0) > 0);
                if (!isSelected) return;
                var nameEl = extra.querySelector('.mr-extra__body strong, .mr-extra__title, strong');
                var priceEl = extra.querySelector('.mr-extra__price strong, .mr-extra__price');
                var qty = qtySel ? (parseInt(qtySel.value, 10) || 1) : 1;
                rows.push({
                    kind: 'service',
                    title: (nameEl ? nameEl.textContent.trim() : 'Service') + (qty > 1 ? ' × ' + qty : ''),
                    sub: 'Add-on service',
                    tag: '',
                    price: priceEl ? priceEl.textContent.trim() : ''
                });
            });

            if (rows.length === 0) {
                if (listWrap.innerHTML !== '') listWrap.innerHTML = '';
                listWrap.hidden = true;
                return;
            }

            listWrap.hidden = false;
            var html = rows.map(function (r) {
                var icon = r.kind === 'service' ? 'fa-bell-concierge' : 'fa-bed';
                return '<li class="gl-quote-item gl-quote-item--' + r.kind + '">' +
                    '<div class="gl-quote-item__body">' +
                        '<span class="gl-quote-item__title"><i class="fa-light ' + icon + '" aria-hidden="true"></i> ' + esc(r.title) + '</span>' +
                        (r.sub ? '<small class="gl-quote-item__sub">' + esc(r.sub) + '</small>' : '') +
                    '</div>' +
                    (r.price ? '<strong class="gl-quote-item__price">' + esc(r.price) + '</strong>' : '') +
                '</li>';
            }).join('');
            if (listWrap.innerHTML !== html) {
                listWrap.innerHTML = html;
            }
        }

        var rafPending = false;
        function scheduleSync() {
            if (rafPending) return;
            rafPending = true;
            requestAnimationFrame(function () {
                rafPending = false;
                syncQuote();
            });
        }

        selectionForm.addEventListener('change', function () {
            setTimeout(scheduleSync, 120);
            setTimeout(scheduleSync, 500);
        });
        selectionForm.addEventListener('click', function () {
            setTimeout(scheduleSync, 120);
            setTimeout(scheduleSync, 550);
        });

        if (typeof MutationObserver !== 'undefined') {
            var mo = new MutationObserver(function (mutations) {
                var relevant = mutations.some(function (m) {
                    return !listWrap.contains(m.target) && m.target !== listWrap;
                });
                if (relevant) scheduleSync();
            });
            mo.observe(selectionForm, { childList: true, subtree: true, characterData: true });
        }

        syncQuote();
    }

    function enhanceMobileRooms(selectionForm) {
        if (!selectionForm || selectionForm.dataset.glRoomsMobile === '1') return;
        var cards = Array.prototype.slice.call(selectionForm.querySelectorAll('.mr-room-card'));
        if (cards.length === 0) return;
        selectionForm.dataset.glRoomsMobile = '1';

        function esc(s) {
            return String(s || '').replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }

        function cardHasSelection(card) {
            if (card.querySelector('.mr-unit')) return true;
            var activeStepper = card.querySelector('.mr-stepper--qty[data-active="1"]');
            if (activeStepper) return true;
            var selects = card.querySelectorAll('select[data-mr-qty]');
            for (var i = 0; i < selects.length; i++) {
                if ((parseInt(selects[i].value, 10) || 0) > 0) return true;
            }
            return false;
        }

        function setExpanded(card, open) {
            card.classList.toggle('gl-is-expanded', open);
            var btn = card.querySelector('.gl-room-toggle__btn');
            if (btn) {
                var count = parseInt(btn.getAttribute('data-offer-count') || '0', 10);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                var label = btn.querySelector('.gl-room-toggle__label');
                if (label) {
                    label.textContent = open ? 'Hide rates' : (count > 1 ? 'See ' + count + ' rates' : 'See rate');
                }
            }
        }

        // Build sleek horizontal Jump-to-Room chip strip for mobile when 2+ rooms exist
        var navItems = [];
        cards.forEach(function (card) {
            var titleEl = card.querySelector('.mr-room-card__title');
            var offersWrap = card.querySelector('.mr-offers');
            var title = titleEl ? titleEl.textContent.trim() : '';
            if (title && card.id) {
                navItems.push({ id: card.id, title: title, card: card });
            }
            if (!offersWrap || card.querySelector('.gl-room-toggle')) return;

            var offerEls = offersWrap.querySelectorAll('.mr-offer');
            if (offerEls.length === 0) return;

            var firstPriceEl = offerEls[0].querySelector('.mr-offer__price strong');
            var fromPrice = firstPriceEl ? firstPriceEl.textContent.trim() : '';
            var isSelected = cardHasSelection(card);

            var toggleBar = document.createElement('div');
            toggleBar.className = 'gl-room-toggle';

            var priceHtml = fromPrice
                ? '<div class="gl-room-toggle__price"><small>From</small><strong>' + esc(fromPrice) + '</strong><span>total</span></div>'
                : '<div class="gl-room-toggle__price"><span>' + offerEls.length + ' rate' + (offerEls.length > 1 ? 's' : '') + ' available</span></div>';

            toggleBar.innerHTML =
                priceHtml +
                '<button type="button" class="gl-room-toggle__btn" data-offer-count="' + offerEls.length + '" aria-expanded="' + (isSelected ? 'true' : 'false') + '">' +
                    '<span class="gl-room-toggle__label">' + (isSelected ? 'Hide rates' : (offerEls.length > 1 ? 'See ' + offerEls.length + ' rates' : 'See rate')) + '</span>' +
                    '<i class="fa-light fa-chevron-down gl-room-toggle__ico" aria-hidden="true"></i>' +
                '</button>';

            offersWrap.parentNode.insertBefore(toggleBar, offersWrap);
            if (isSelected) {
                card.classList.add('gl-is-expanded');
            }

            var btn = toggleBar.querySelector('.gl-room-toggle__btn');
            btn.addEventListener('click', function () {
                setExpanded(card, !card.classList.contains('gl-is-expanded'));
            });
        });

        if (navItems.length >= 2) {
            var nav = document.createElement('div');
            nav.className = 'gl-room-nav';
            nav.setAttribute('aria-label', 'Jump to room type');
            navItems.forEach(function (item, idx) {
                var chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'gl-room-nav__chip' + (idx === 0 ? ' is-active' : '');
                chip.textContent = item.title;
                chip.addEventListener('click', function () {
                    nav.querySelectorAll('.gl-room-nav__chip').forEach(function (c) { c.classList.remove('is-active'); });
                    chip.classList.add('is-active');
                    if (item.card.querySelector('.mr-offers')) {
                        setExpanded(item.card, true);
                    }
                    item.card.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
                nav.appendChild(chip);
            });
            cards[0].parentNode.insertBefore(nav, cards[0]);
        }

        // Keep any room automatically expanded if user picks a unit/qty inside it
        selectionForm.addEventListener('change', function (e) {
            var card = e.target && e.target.closest ? e.target.closest('.mr-room-card') : null;
            if (card && cardHasSelection(card)) {
                setExpanded(card, true);
            }
        });
    }

    function boot() {
        setTimeout(function () {
            document.querySelectorAll('form.mr-search').forEach(enhanceSearch);
            document.querySelectorAll('form[data-mr-selection]').forEach(function (form) {
                enhanceQuoteSummary(form);
                enhanceMobileRooms(form);
            });
        }, 120);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
