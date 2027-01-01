/*
 * Panda Multi Resorts front script. Every page works without it; the script
 * adds a range calendar to the stay dates, one age field per child, photo
 * galleries, and, on a hotel page, the choice of rooms with their guests,
 * priced again by the server at each change.
 */
(function () {
    'use strict';

    function format(text, value) {
        return String(text).replace(/%(d|s)/, value);
    }

    function pad(number) {
        return (number < 10 ? '0' : '') + number;
    }

    // Calendar dates are "Y-m-d" strings, read and written in local time.
    function toYmd(date) {
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
    }

    function fromYmd(ymd) {
        return new Date(+ymd.slice(0, 4), +ymd.slice(5, 7) - 1, +ymd.slice(8, 10));
    }

    function addDays(ymd, days) {
        var date = fromYmd(ymd);
        date.setDate(date.getDate() + days);
        return toYmd(date);
    }

    function nightsBetween(from, to) {
        return Math.round((Date.UTC(+to.slice(0, 4), +to.slice(5, 7) - 1, +to.slice(8, 10))
            - Date.UTC(+from.slice(0, 4), +from.slice(5, 7) - 1, +from.slice(8, 10))) / 86400000);
    }

    function isYmd(value) {
        return /^\d{4}-\d{2}-\d{2}$/.test(value || '');
    }

    function option(value, label, selected) {
        var element = document.createElement('option');
        element.value = String(value);
        element.textContent = label;
        element.selected = !!selected;
        return element;
    }

    function ageSelect(name, maxAge, placeholder, yearsText, value) {
        var select = document.createElement('select');
        if (name) {
            select.name = name;
        }
        select.required = true;
        select.appendChild(option('', placeholder, value === null));
        for (var age = 0; age <= maxAge; age++) {
            var tpl = (age === 1 && /%d\s+years$/i.test(yearsText || ''))
                ? yearsText.replace(/years$/i, 'year')
                : yearsText;
            select.appendChild(option(age, format(tpl, age), value === age));
        }
        return select;
    }

    /* Stay dates: one field with a range calendar ------------------------ */

    function initDates(block) {
        var arrival = block.querySelector('[data-mr-arrival]');
        var departure = block.querySelector('[data-mr-departure]');
        var pair = block.querySelector('.mr-field__pair');
        if (!window.flatpickr || !arrival || !departure || !pair) {
            return;
        }
        var language = (block.getAttribute('data-locale') || 'en').slice(0, 2).toLowerCase();
        var dateFormat;
        try {
            dateFormat = new Intl.DateTimeFormat(block.getAttribute('data-locale') || undefined, { weekday: 'short', day: 'numeric', month: 'short' });
        } catch (error) {
            dateFormat = new Intl.DateTimeFormat(undefined, { weekday: 'short', day: 'numeric', month: 'short' });
        }
        var display = document.createElement('input');
        display.type = 'text';
        display.readOnly = true;
        display.className = 'mr-field__range';
        display.placeholder = block.getAttribute('data-placeholder') || '';
        display.id = arrival.id;
        arrival.removeAttribute('id');
        arrival.type = 'hidden';
        departure.type = 'hidden';
        pair.hidden = true;
        pair.parentNode.insertBefore(display, pair.nextSibling);
        block.classList.add('is-enhanced');

        function describe(dates) {
            if (dates.length === 0) {
                return '';
            }
            var start = toYmd(dates[0]);
            if (dates.length === 1) {
                return dateFormat.format(dates[0]) + ' → …';
            }
            var end = toYmd(dates[1]);
            if (end <= start) {
                end = addDays(start, 1);
            }
            var nights = nightsBetween(start, end);
            return dateFormat.format(fromYmd(start)) + ' → ' + dateFormat.format(fromYmd(end)) + ' · '
                + format(nights > 1 ? block.getAttribute('data-nights') : block.getAttribute('data-night'), nights);
        }

        function current() {
            return isYmd(arrival.value) && isYmd(departure.value) ? [arrival.value, departure.value] : [];
        }

        // Nights of the hotel that cannot be booked (hotel page): marked, not disabled, since a guest may leave that day.
        var marked = {};
        [['data-full-nights', 'is-full', 'data-full'], ['data-closed-nights', 'is-closed', 'data-closed']].forEach(function (kind) {
            var nights = [];
            try {
                nights = JSON.parse(block.getAttribute(kind[0]) || '[]');
            } catch (error) {
            }
            nights.forEach(function (night) {
                marked[night] = [kind[1], block.getAttribute(kind[2]) || ''];
            });
        });
        // Discounted seasonal/holiday nights highlighted in red to encourage booking.
        var discounts = {};
        try {
            discounts = JSON.parse(block.getAttribute('data-discount-nights') || '{}') || {};
        } catch (error) {
            discounts = {};
        }
        var hasDiscounts = Object.keys(discounts).length > 0;
        var hasMarks = Object.keys(marked).length > 0 || hasDiscounts;

        var picker = window.flatpickr(display, {
            mode: 'range',
            onDayCreate: function (selected, value, instance, day) {
                if (!day.dateObj) return;
                var ymd = toYmd(day.dateObj);
                var mark = marked[ymd] || null;
                if (mark) {
                    day.classList.add('mr-night', mark[0]);
                    day.title = mark[1];
                } else if (discounts[ymd]) {
                    day.classList.add('mr-night', 'is-discount');
                    day.title = discounts[ymd].label || (discounts[ymd].percent + '% Holiday Discount');
                }
            },
            onReady: function (selected, value, instance) {
                if (hasMarks && block.getAttribute('data-legend')) {
                    var legend = document.createElement('p');
                    legend.className = 'mr-calendar-legend';
                    if (hasDiscounts) {
                        var disc = document.createElement('span');
                        disc.className = 'mr-calendar-legend__discount';
                        disc.textContent = block.getAttribute('data-discount') || 'Holiday / Promo Discount';
                        legend.appendChild(disc);
                    }
                    var full = document.createElement('span');
                    full.className = 'mr-calendar-legend__full';
                    full.textContent = block.getAttribute('data-full') || '';
                    var closed = document.createElement('span');
                    closed.className = 'mr-calendar-legend__closed';
                    closed.textContent = block.getAttribute('data-closed') || '';
                    var note = document.createElement('small');
                    note.textContent = block.getAttribute('data-legend');
                    legend.appendChild(full);
                    legend.appendChild(closed);
                    legend.appendChild(note);
                    instance.calendarContainer.appendChild(legend);
                }
                var syncMonths = function () {
                    var want = window.innerWidth >= 720 ? 2 : 1;
                    if (instance.config.showMonths !== want) {
                        instance.set('showMonths', want);
                    }
                };
                window.addEventListener('resize', syncMonths);
            },
            minDate: isYmd(arrival.min) ? arrival.min : 'today',
            defaultDate: current(),
            showMonths: window.innerWidth >= 720 ? 2 : 1,
            locale: window.flatpickr.l10ns && window.flatpickr.l10ns[language] ? language : 'default',
            disableMobile: true,
            onValueUpdate: function (dates) {
                display.value = describe(dates);
            },
            onChange: function (dates) {
                if (dates.length === 2) {
                    var start = toYmd(dates[0]);
                    var end = toYmd(dates[1]);
                    arrival.value = start;
                    departure.value = end > start ? end : addDays(start, 1);
                }
            },
            onClose: function (dates) {
                // A half-chosen range keeps the previous stay.
                if (dates.length < 2) {
                    picker.setDate(current(), false);
                }
                display.value = describe(picker.selectedDates);
            }
        });
        display.value = describe(picker.selectedDates);

        // The rooms of a hotel shown without dates (its page, or the Rooms page of Panda Resort): the dates come
        // first. The field stays lit until the visitor opens it or chooses the dates, and pulses when it comes into
        // view. Reached from a link to choose a stay ("Check availability", #rooms), it also takes the focus, which
        // opens the calendar; on a phone, where the calendar would cover the page, it is only lit.
        var asked = askedHere(block);
        if (current().length === 0 && (asked || block.closest('.mr-availability') !== null)) {
            block.classList.add('is-asked');
            var stop = function () {
                block.classList.remove('is-asked', 'is-pulsing');
            };
            display.addEventListener('click', stop);
            picker.config.onChange.push(stop);
            if ('IntersectionObserver' in window) {
                var seen = new IntersectionObserver(function (entries) {
                    if (entries.some(function (entry) { return entry.isIntersecting; })) {
                        seen.disconnect();
                        if (block.classList.contains('is-asked')) {
                            block.classList.add('is-pulsing');
                        }
                    }
                }, { threshold: 0.9 });
                seen.observe(display);
            } else {
                block.classList.add('is-pulsing');
            }
        }
        if (current().length === 0 && asked) {
            if (window.matchMedia('(min-width: 768px)').matches) {
                window.setTimeout(function () {
                    display.focus({ preventScroll: true });
                    picker.open();
                }, 400);
            }
        }
    }

    // Whether the visitor came for the form of these dates: the address points at the section that holds it
    // (#rooms), or asks for a stay whose dates are still empty (?arrival=).
    function askedHere(block) {
        var hash = window.location.hash.replace(/^#/, '');
        var target = hash !== '' && /^[A-Za-z][\w-]*$/.test(hash) ? document.getElementById(hash) : null;
        if (target && target.contains(block)) {
            return true;
        }
        return /(^\?|&)arrival=(&|$)/.test(window.location.search) && block.closest('#rooms, [data-mr-search]') !== null
            && document.querySelectorAll('[data-mr-dates]').length === 1;
    }

    /* Video (hotel, destination) ------------------------------------- */

    // The player of the provider only once the visitor plays the video.
    function initVideo(figure) {
        var button = figure.querySelector('[data-mr-video-play]');
        var embed = figure.getAttribute('data-mr-video') || '';
        if (!button || !/^https:\/\/(www\.youtube-nocookie\.com|player\.vimeo\.com)\//.test(embed)) {
            return;
        }
        button.addEventListener('click', function () {
            var frame = document.createElement('iframe');
            frame.src = embed + (embed.indexOf('?') >= 0 ? '&' : '?') + 'autoplay=1';
            frame.title = figure.getAttribute('data-title') || '';
            frame.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
            frame.allowFullscreen = true;
            frame.referrerPolicy = 'strict-origin-when-cross-origin';
            frame.className = 'mr-video__frame';
            button.replaceWith(frame);
            figure.classList.add('is-playing');
        });
    }

    /* Search form ------------------------------------------------------ */

    function initSearch(form) {
        var children = form.querySelector('[data-mr-children]');
        var ages = form.querySelector('[data-mr-ages]');
        var arrival = form.querySelector('[data-mr-arrival]');
        var departure = form.querySelector('[data-mr-departure]');

        // Without the calendar, the departure follows the arrival.
        if (arrival && departure) {
            arrival.addEventListener('change', function () {
                if (!isYmd(arrival.value)) {
                    return;
                }
                var next = addDays(arrival.value, 1);
                departure.min = next;
                if (!isYmd(departure.value) || departure.value < next) {
                    departure.value = next;
                }
            });
        }

        if (children && ages) {
            children.addEventListener('change', function () {
                var count = parseInt(children.value, 10) || 0;
                var fields = ages.querySelectorAll('.mr-search__age');
                for (var index = fields.length; index < count; index++) {
                    var label = document.createElement('label');
                    label.className = 'mr-search__age';
                    var text = document.createElement('span');
                    text.className = 'visually-hidden';
                    text.textContent = format(ages.getAttribute('data-label'), index + 1);
                    label.appendChild(text);
                    label.appendChild(ageSelect('ages[]', parseInt(ages.getAttribute('data-max-age'), 10), ages.getAttribute('data-placeholder'), ages.getAttribute('data-years') || '%d', null));
                    ages.appendChild(label);
                }
                for (var extra = fields.length - 1; extra >= count; extra--) {
                    fields[extra].remove();
                }
                ages.classList.toggle('d-none', count === 0);
                if (window.mrSyncAgePickers) {
                    window.mrSyncAgePickers(ages);
                }
                var first = ages.querySelector('select:invalid');
                if (first && count > fields.length) {
                    first.focus();
                }
            });
        }

        form.querySelectorAll('[data-mr-autosubmit]').forEach(function (field) {
            field.addEventListener('change', function () {
                if (form.requestSubmit) {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        });
    }

    /* Rows of cards scrolled sideways (widgets) ---------------------------- */

    function initTrack(track) {
        var nav = document.querySelector('[data-mr-track-nav="' + track.id + '"]');
        if (!nav) {
            return;
        }
        var previous = nav.querySelector('[data-mr-track-prev]');
        var next = nav.querySelector('[data-mr-track-next]');
        var smooth = !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

        // As many whole cards as the row shows.
        function step() {
            var item = track.firstElementChild;
            var gap = parseFloat(window.getComputedStyle(track).columnGap) || 0;
            var width = item ? item.getBoundingClientRect().width + gap : track.clientWidth;
            return Math.max(1, Math.floor((track.clientWidth + gap) / width)) * width;
        }

        function update() {
            var end = track.scrollWidth - track.clientWidth;
            nav.hidden = end <= 2;
            // A row that does not scroll is centred.
            track.classList.toggle('is-static', end <= 2);
            previous.disabled = track.scrollLeft <= 2;
            next.disabled = track.scrollLeft >= end - 2;
        }

        previous.addEventListener('click', function () {
            track.scrollBy({left: -step(), behavior: smooth ? 'smooth' : 'auto'});
        });
        next.addEventListener('click', function () {
            track.scrollBy({left: step(), behavior: smooth ? 'smooth' : 'auto'});
        });
        track.addEventListener('scroll', update, {passive: true});
        window.addEventListener('resize', update);
        track.classList.add('is-ready');
        update();
    }

    /* Photo galleries ----------------------------------------------------- */

    function initGalleries() {
        var $ = window.jQuery;
        if (!$ || !$.fn || !$.fn.magnificPopup) {
            return;
        }
        $('[data-mr-gallery]').each(function () {
            $(this).magnificPopup({
                delegate: 'a',
                type: 'image',
                gallery: { enabled: true, preload: [0, 1] },
                image: { titleSrc: 'title' },
                mainClass: 'mfp-fade'
            });
        });
    }

    /* Room choice on a hotel page -------------------------------------- */

    function Selection(form) {
        this.form = form;
        this.url = form.getAttribute('data-url');
        this.csrf = form.getAttribute('data-csrf');
        this.texts = JSON.parse(form.getAttribute('data-texts') || '{}');
        this.maxAge = parseInt(form.getAttribute('data-max-age'), 10) || 17;
        this.partyAges = JSON.parse(form.getAttribute('data-ages') || '[]');
        this.sequence = 0;
        this.timer = null;
        this.loading = false;
        this.failed = false;
        this.bookable = !form.querySelector('[data-mr-book][disabled]');

        var self = this;
        form.addEventListener('change', function (event) {
            var target = event.target;
            if (target.matches('[data-mr-qty]')) {
                self.setQuantity(target);
            } else if (target.matches('[data-mr-children]')) {
                self.setChildren(target.closest('[data-mr-unit]'), parseInt(target.value, 10) || 0);
            } else if (!target.matches('[data-mr-adults], [data-mr-age]')) {
                return;
            }
            self.limit();
            self.schedule();
        });
        form.addEventListener('submit', function (event) {
            if (self.missingAges()) {
                event.preventDefault();
                var first = form.querySelector('[data-mr-age]:invalid');
                if (first) {
                    first.focus();
                }
            }
        });
        document.body.classList.add('has-mr-bar');
        this.limit();
    }

    Selection.prototype.units = function () {
        return Array.prototype.slice.call(this.form.querySelectorAll('[data-mr-unit]'));
    };

    Selection.prototype.room = function (element) {
        var card = element.closest('[data-mr-room]');
        return {
            units: parseInt(card.getAttribute('data-units'), 10) || 0,
            maxAdults: parseInt(card.getAttribute('data-max-adults'), 10) || 1,
            maxChildren: parseInt(card.getAttribute('data-max-children'), 10) || 0,
            maxPeople: parseInt(card.getAttribute('data-max-people'), 10) || 1
        };
    };

    // Rooms added or removed from the end of the rooms of an offer. The new
    // ones get their guests from the server.
    Selection.prototype.setQuantity = function (select) {
        var offer = select.closest('[data-mr-offer]');
        var container = offer.querySelector('[data-mr-units]');
        var units = container.querySelectorAll('[data-mr-unit]');
        var wanted = parseInt(select.value, 10) || 0;
        for (var index = units.length; index < wanted; index++) {
            container.appendChild(this.pendingUnit(offer));
        }
        for (var extra = units.length - 1; extra >= wanted; extra--) {
            units[extra].remove();
        }
        this.renumber();
    };

    Selection.prototype.pendingUnit = function (offer) {
        var unit = document.createElement('div');
        unit.className = 'mr-unit is-pending';
        unit.setAttribute('data-mr-unit', '');
        unit.setAttribute('data-auto', '1');
        unit.innerHTML = '<input type="hidden" data-field="room"><input type="hidden" data-field="plan">'
            + '<span class="mr-unit__label"><i class="fa-light fa-bed" aria-hidden="true"></i> </span>'
            + '<span class="mr-unit__loading" aria-hidden="true"><i class="fa-light fa-spinner-third fa-spin"></i></span>';
        unit.querySelector('[data-field="room"]').value = offer.getAttribute('data-room');
        unit.querySelector('[data-field="plan"]').value = offer.getAttribute('data-plan');
        return unit;
    };

    // Room numbers and field names follow the order of the page.
    Selection.prototype.renumber = function () {
        var self = this;
        this.units().forEach(function (unit, index) {
            var name = 'units[' + index + ']';
            var label = unit.querySelector('.mr-unit__label');
            if (label && label.lastChild && label.lastChild.nodeType === 3) {
                label.lastChild.nodeValue = ' ' + format(self.texts.room, index + 1);
            }
            unit.querySelectorAll('input[type="hidden"]').forEach(function (input) {
                var field = input.getAttribute('data-field') || (input.name.match(/\[(room|plan)\]$/) || [])[1];
                if (field) {
                    input.setAttribute('data-field', field);
                    input.name = name + '[' + field + ']';
                }
            });
            var adults = unit.querySelector('[data-mr-adults]');
            if (adults) {
                adults.name = name + '[adults]';
            }
            unit.querySelectorAll('[data-mr-age]').forEach(function (select) {
                select.name = name + '[ages][]';
            });
        });
    };

    Selection.prototype.setChildren = function (unit, count) {
        var ages = unit.querySelector('[data-mr-ages]');
        var selects = ages.querySelectorAll('[data-mr-age]');
        var free = this.freeAges();
        for (var index = selects.length; index < count; index++) {
            // A child of the search without a room keeps the age given.
            var select = ageSelect('', this.maxAge, this.texts.age, this.texts.ageYears, free.length ? free.shift() : null);
            select.setAttribute('data-mr-age', '');
            select.setAttribute('aria-label', this.texts.age);
            ages.appendChild(select);
        }
        for (var extra = selects.length - 1; extra >= count; extra--) {
            var ageWrapper = selects[extra].closest ? selects[extra].closest('.mr-age-picker') : null;
            (ageWrapper || selects[extra]).remove();
        }
        this.renumber();
        if (window.mrSyncAgePickers) {
            window.mrSyncAgePickers(ages);
        }
        var empty = ages.querySelector('[data-mr-age]:invalid');
        if (empty) {
            empty.focus();
        }
    };

    // Ages of the searched children not given to a room yet.
    Selection.prototype.freeAges = function () {
        var free = this.partyAges.slice();
        this.form.querySelectorAll('[data-mr-age]').forEach(function (select) {
            var position = select.value === '' ? -1 : free.indexOf(parseInt(select.value, 10));
            if (position >= 0) {
                free.splice(position, 1);
            }
        });
        return free;
    };

    Selection.prototype.missingAges = function () {
        return !!this.form.querySelector('[data-mr-age]:invalid');
    };

    // A room type cannot be chosen more times than it has rooms left, and a
    // room cannot host more guests than it allows.
    Selection.prototype.limit = function () {
        var self = this;
        this.form.querySelectorAll('[data-mr-room]').forEach(function (card) {
            var selects = card.querySelectorAll('[data-mr-qty]');
            var available = parseInt(card.getAttribute('data-units'), 10) || 0;
            var total = 0;
            selects.forEach(function (select) {
                total += parseInt(select.value, 10) || 0;
            });
            selects.forEach(function (select) {
                var allowed = available - (total - (parseInt(select.value, 10) || 0));
                Array.prototype.forEach.call(select.options, function (item) {
                    item.disabled = parseInt(item.value, 10) > allowed;
                });
            });
        });
        this.units().forEach(function (unit) {
            var adults = unit.querySelector('[data-mr-adults]');
            var children = unit.querySelector('[data-mr-children]');
            if (!adults || !children) {
                return;
            }
            var room = self.room(unit);
            Array.prototype.forEach.call(adults.options, function (item) {
                item.disabled = parseInt(item.value, 10) + (parseInt(children.value, 10) || 0) > room.maxPeople;
            });
            Array.prototype.forEach.call(children.options, function (item) {
                item.disabled = parseInt(item.value, 10) + (parseInt(adults.value, 10) || 0) > room.maxPeople;
            });
        });
        if (window.mrSyncSteppers) {
            window.mrSyncSteppers(this.form);
        }
        if (window.mrSyncAgePickers) {
            window.mrSyncAgePickers(this.form);
        }
    };

    Selection.prototype.payload = function () {
        return {
            hotel: parseInt(this.form.getAttribute('data-hotel'), 10),
            arrival: this.form.getAttribute('data-arrival'),
            departure: this.form.getAttribute('data-departure'),
            adults: parseInt(this.form.getAttribute('data-adults'), 10),
            ages: this.partyAges,
            units: this.units().map(function (unit) {
                var auto = unit.hasAttribute('data-auto');
                return {
                    room: parseInt(unit.querySelector('[data-field="room"], input[name$="[room]"]').value, 10),
                    plan: parseInt(unit.querySelector('[data-field="plan"], input[name$="[plan]"]').value, 10),
                    adults: auto ? null : parseInt(unit.querySelector('[data-mr-adults]').value, 10),
                    ages: auto ? null : Array.prototype.map.call(unit.querySelectorAll('[data-mr-age]'), function (select) {
                        return parseInt(select.value, 10);
                    })
                };
            })
        };
    };

    Selection.prototype.schedule = function () {
        var self = this;
        window.clearTimeout(this.timer);
        this.setLoading(true);
        this.timer = window.setTimeout(function () {
            self.send();
        }, 200);
    };

    Selection.prototype.send = function () {
        var self = this;
        if (this.missingAges()) {
            // Prices depend on the age of each child: nothing to price yet.
            this.setLoading(false);
            this.refreshState();
            return;
        }
        var sequence = ++this.sequence;
        window.fetch(this.url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': this.csrf
            },
            body: JSON.stringify(this.payload())
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || !data || !Array.isArray(data.units)) {
                    throw new Error(data && data.error ? data.error : 'error');
                }
                return data;
            });
        }).then(function (data) {
            if (sequence === self.sequence) {
                self.failed = false;
                self.render(data);
                self.setLoading(false);
            }
        }).catch(function () {
            if (sequence === self.sequence) {
                // The booking page prices the rooms again anyway.
                self.failed = true;
                self.setLoading(false);
                self.refreshState();
            }
        });
    };

    Selection.prototype.setLoading = function (loading) {
        this.loading = loading;
        this.form.classList.toggle('is-loading', loading);
        this.refreshState();
    };

    Selection.prototype.refreshState = function () {
        var count = this.units().length;
        var missing = this.missingAges();
        var warning = this.form.querySelector('[data-mr-summary-unplaced]');
        var disabled = this.loading || missing || count === 0 || (!this.failed && !this.bookable);
        this.form.querySelectorAll('[data-mr-book]').forEach(function (button) {
            button.disabled = disabled;
        });
        if (warning && (missing || this.failed)) {
            warning.querySelector('span').textContent = missing ? this.texts.agesMissing : this.texts.error;
            warning.hidden = false;
        } else if (warning && this.unplaced !== undefined) {
            warning.querySelector('span').textContent = this.unplaced;
            warning.hidden = this.unplaced === '';
        }
    };

    Selection.prototype.render = function (data) {
        var self = this;
        var units = this.units();
        var same = units.length === data.units.length && data.units.every(function (unit, index) {
            var element = units[index];
            return +element.querySelector('[data-field="room"], input[name$="[room]"]').value === unit.room
                && +element.querySelector('[data-field="plan"], input[name$="[plan]"]').value === unit.plan;
        });

        if (same) {
            data.units.forEach(function (unit, index) {
                var element = units[index];
                if (element.hasAttribute('data-auto')) {
                    element.replaceWith(self.buildUnit(unit, element));
                } else {
                    self.fillUnit(element, unit);
                }
            });
        } else {
            // The server dropped rooms: the page shows what it priced.
            this.form.querySelectorAll('[data-mr-units]').forEach(function (container) {
                container.innerHTML = '';
            });
            data.units.forEach(function (unit) {
                var offer = self.form.querySelector('[data-mr-offer="' + unit.room + ':' + unit.plan + '"]');
                if (offer) {
                    offer.querySelector('[data-mr-units]').appendChild(self.buildUnit(unit, offer));
                }
            });
            this.form.querySelectorAll('[data-mr-offer]').forEach(function (offer) {
                offer.querySelector('[data-mr-qty]').value = String(offer.querySelectorAll('[data-mr-unit]').length);
            });
        }
        this.renumber();
        this.limit();

        this.form.querySelectorAll('[data-mr-summary-total]').forEach(function (element) {
            element.innerHTML = data.count > 0 ? data.total : '–';
        });
        this.form.querySelectorAll('[data-mr-summary-rooms]').forEach(function (element) {
            element.textContent = data.count > 0 ? data.rooms + ' · ' + data.guests : self.texts.noRoom;
        });
        var taxes = this.form.querySelector('[data-mr-summary-taxes]');
        if (taxes) {
            taxes.innerHTML = '';
            data.taxes.forEach(function (tax) {
                var item = document.createElement('li');
                var label = document.createElement('span');
                label.textContent = tax.label;
                var amount = document.createElement('span');
                amount.innerHTML = tax.amount;
                item.appendChild(label);
                item.appendChild(document.createTextNode(' '));
                item.appendChild(amount);
                taxes.appendChild(item);
            });
        }
        this.unplaced = data.unplaced;
        this.bookable = !!data.bookable;
    };

    // Guests, price and error of a room, from the server.
    Selection.prototype.fillUnit = function (element, unit) {
        element.querySelector('[data-mr-price]').innerHTML = unit.price;
        var error = element.querySelector('[data-mr-error]');
        error.textContent = unit.error || '';
        error.hidden = !unit.error;
        element.classList.toggle('has-error', !!unit.error);
    };

    Selection.prototype.buildUnit = function (unit, reference) {
        var room = this.room(reference);
        var texts = this.texts;
        var element = document.createElement('div');
        element.className = 'mr-unit';
        element.setAttribute('data-mr-unit', '');

        var roomInput = document.createElement('input');
        roomInput.type = 'hidden';
        roomInput.setAttribute('data-field', 'room');
        roomInput.value = unit.room;
        var planInput = document.createElement('input');
        planInput.type = 'hidden';
        planInput.setAttribute('data-field', 'plan');
        planInput.value = unit.plan;
        element.appendChild(roomInput);
        element.appendChild(planInput);

        var label = document.createElement('span');
        label.className = 'mr-unit__label';
        label.innerHTML = '<i class="fa-light fa-bed" aria-hidden="true"></i> ';
        label.appendChild(document.createTextNode(''));
        element.appendChild(label);

        var adultsField = document.createElement('label');
        adultsField.className = 'mr-unit__field';
        var adults = document.createElement('select');
        adults.setAttribute('data-mr-adults', '');
        for (var count = 1; count <= Math.max(1, room.maxAdults); count++) {
            adults.appendChild(option(count, String(count), count === unit.adults));
        }
        adultsField.appendChild(adults);
        adultsField.appendChild(document.createTextNode(' '));
        adultsField.appendChild(Object.assign(document.createElement('span'), { textContent: texts.adults }));
        element.appendChild(adultsField);

        var childrenField = document.createElement('label');
        childrenField.className = 'mr-unit__field';
        var children = document.createElement('select');
        children.setAttribute('data-mr-children', '');
        for (var number = 0; number <= Math.max(0, room.maxChildren); number++) {
            children.appendChild(option(number, String(number), number === unit.ages.length));
        }
        childrenField.appendChild(children);
        childrenField.appendChild(document.createTextNode(' '));
        childrenField.appendChild(Object.assign(document.createElement('span'), { textContent: texts.children }));
        element.appendChild(childrenField);

        var ages = document.createElement('span');
        ages.className = 'mr-unit__ages';
        ages.setAttribute('data-mr-ages', '');
        unit.ages.forEach(function (age) {
            var select = ageSelect('', this.maxAge, texts.age, texts.ageYears, age);
            select.setAttribute('data-mr-age', '');
            select.setAttribute('aria-label', texts.age);
            ages.appendChild(select);
        }, this);
        element.appendChild(ages);

        var price = document.createElement('strong');
        price.className = 'mr-unit__price';
        price.setAttribute('data-mr-price', '');
        element.appendChild(price);
        var error = document.createElement('span');
        error.className = 'mr-unit__error';
        error.setAttribute('data-mr-error', '');
        element.appendChild(error);

        this.fillUnit(element, unit);
        return element;
    };

    /* Booking form: services and payment method ------------------------ */

    // Sri Lanka as a guest types it: its cards pay PayHere in rupees.
    function isSriLanka(country) {
        var name = String(country || '').toLowerCase().trim();
        var letters = name.replace(/[\s.\-_,']+/g, '');
        return name === 'lk' || name === 'lka' || ['srilanka', 'ceylon', 'ලංකා', 'இலங்கை'].some(function (word) {
            return letters.indexOf(word) !== -1;
        });
    }

    // The chosen payment option is highlighted and the button says what happens.
    function syncPayment(form) {
        var checked = form.querySelector('input[name="payment"]:checked');
        form.querySelectorAll('.mr-payment-option').forEach(function (option) {
            option.classList.toggle('is-selected', !!checked && option.contains(checked));
        });
        // The payment in rupees is offered with PayHere only.
        var rupees = form.querySelector('[data-mr-rupees]');
        var box = rupees ? rupees.querySelector('input[name="pay_rupees"]') : null;
        var payhere = !!checked && checked.value === 'payhere';
        if (rupees) {
            rupees.hidden = !payhere;
        }
        var label = form.querySelector('[data-mr-submit] span');
        if (label && payhere && box && box.checked && box.getAttribute('data-button')) {
            label.textContent = box.getAttribute('data-button');
        } else if (label && checked && checked.getAttribute('data-button')) {
            label.textContent = checked.getAttribute('data-button');
        }
    }

    function initPayment(form) {
        // The box of the rupee follows the country typed, until the guest decides.
        var decided = false;
        form.addEventListener('change', function (event) {
            if (event.target.matches('input[name="pay_rupees"]')) {
                decided = true;
                syncPayment(form);
            } else if (event.target.matches('input[name="payment"]')) {
                syncPayment(form);
            }
        });
        form.addEventListener('input', function (event) {
            var box = form.querySelector('[data-mr-rupees] input[name="pay_rupees"]');
            if (box && !decided && event.target.matches('input[name="country"]')) {
                box.checked = isSriLanka(event.target.value);
                syncPayment(form);
            }
        });
        syncPayment(form);
    }

    // The page of a booking: the button of PayHere says what is paid, in rupees once the box is ticked.
    function initPayForm(form) {
        var box = form.querySelector('input[name="pay_rupees"]');
        var label = form.querySelector('button[value="payhere"] [data-button]');
        if (!box || !label) {
            return;
        }
        box.addEventListener('change', function () {
            label.textContent = box.checked && box.getAttribute('data-button') ? box.getAttribute('data-button') : label.getAttribute('data-button');
        });
    }

    // The form that takes the guest to a payment provider is sent by itself, once.
    function initPaymentForm(form) {
        if (form.hasAttribute('data-mr-send') && !form.hasAttribute('data-mr-sent')) {
            form.setAttribute('data-mr-sent', '');
            form.submit();
        }
    }

    // Services, activities and promo code are sent at once; the activities,
    // the summary and the payment amounts are rendered again. Without script,
    // their forms reload the page.
    function initCheckout(summary) {
        var booking = document.querySelector('.mr-guest-form');
        var payment = document.querySelector('[data-mr-checkout-payment]');
        var extras = document.querySelector('[data-mr-extras]');
        var activities = document.querySelector('[data-mr-activities]');
        var total = document.querySelector('[data-mr-expected-total]');
        var timer = null;
        var sequence = 0;
        if (!window.fetch || !booking || !payment) {
            return;
        }

        function send(payload, fallback) {
            var chosen = booking.querySelector('input[name="payment"]:checked');
            var rupees = booking.querySelector('input[name="pay_rupees"]');
            var current = ++sequence;
            payload.payment = chosen ? chosen.value : '';
            payload.pay_rupees = !!rupees && rupees.checked;
            summary.classList.add('is-loading');
            window.fetch(summary.getAttribute('data-url'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': summary.getAttribute('data-csrf')
                },
                body: JSON.stringify(payload)
            }).then(function (response) {
                return response.ok ? response.json() : Promise.reject(response.status);
            }).then(function (data) {
                if (current !== sequence) {
                    return;
                }
                summary.innerHTML = data.summary;
                payment.innerHTML = data.payment;
                if (activities && typeof data.activities === 'string') {
                    activities.innerHTML = data.activities;
                    if (data.error) {
                        var message = document.createElement('p');
                        message.className = 'mr-activities__error';
                        message.setAttribute('role', 'alert');
                        message.textContent = data.error;
                        activities.insertBefore(message, activities.querySelector('.mr-activities-list'));
                    }
                }
                if (total) {
                    total.value = String(data.total);
                }
                syncPayment(booking);
                if (window.mrSyncDropdowns && activities) {
                    window.mrSyncDropdowns(activities);
                }
                summary.classList.remove('is-loading');
                var error = summary.querySelector('.mr-coupon__error');
                if (error && payload.coupon !== undefined) {
                    summary.querySelector('#mr-coupon-code').focus();
                }
            }).catch(function () {
                fallback.submit();
            });
        }

        if (extras) {
            extras.addEventListener('change', function (event) {
                var field = event.target.closest('[data-mr-extra]');
                if (!field) {
                    return;
                }
                var item = field.closest('.mr-extra');
                if (item) {
                    item.classList.toggle('is-chosen', field.type === 'checkbox' ? field.checked : parseInt(field.value, 10) > 0);
                }
                window.clearTimeout(timer);
                timer = window.setTimeout(function () {
                    var quantities = {};
                    extras.querySelectorAll('[data-mr-extra]').forEach(function (input) {
                        quantities[input.getAttribute('data-mr-extra')] = input.type === 'checkbox' ? (input.checked ? 1 : 0) : (parseInt(input.value, 10) || 0);
                    });
                    send({ extras: quantities }, extras);
                }, 150);
            });
        }

        if (activities) {
            activities.addEventListener('submit', function (event) {
                var form = event.target;
                if (form.matches('[data-mr-activity-form]')) {
                    event.preventDefault();
                    send({
                        activity_add: {
                            activity: form.querySelector('[name="activity"]').value,
                            slot: form.querySelector('[name="slot"]').value,
                            adults: form.querySelector('[name="adults"]') ? form.querySelector('[name="adults"]').value : 0,
                            children: form.querySelector('[name="children"]') ? form.querySelector('[name="children"]').value : 0
                        }
                    }, form);
                } else if (form.matches('[data-mr-activity-remove]')) {
                    event.preventDefault();
                    send({ activity_remove: form.querySelector('[name="key"]').value }, form);
                }
            });
        }

        summary.addEventListener('submit', function (event) {
            var form = event.target;
            if (!form.matches('[data-mr-coupon], [data-mr-coupon-remove]')) {
                return;
            }
            event.preventDefault();
            var input = form.querySelector('[name="coupon"]');
            send({ coupon: input ? input.value : '' }, form);
        });
    }

    // reCAPTCHA v3: the token is asked for when the form is sent, and the form
    // then sent again. Without an answer within a few seconds (script blocked,
    // slow network), it is sent without one and the server says why.
    var recaptchaLoading = false;

    function loadRecaptcha(key) {
        if (recaptchaLoading || window.grecaptcha) {
            return;
        }
        recaptchaLoading = true;
        var script = document.createElement('script');
        script.src = 'https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(key);
        script.async = true;
        document.head.appendChild(script);
    }

    function whenRecaptcha(callback, attempts) {
        if (window.grecaptcha && typeof window.grecaptcha.ready === 'function') {
            window.grecaptcha.ready(callback);
        } else if (attempts > 0) {
            window.setTimeout(function () {
                whenRecaptcha(callback, attempts - 1);
            }, 100);
        }
    }

    function initRecaptcha(form) {
        var key = form.getAttribute('data-mr-recaptcha-key') || '';
        var action = form.getAttribute('data-mr-recaptcha') || '';
        var field = form.querySelector('input[name="mr_recaptcha"]');
        if (key === '' || !field) {
            return;
        }
        // Loaded at the first interaction, not on every page view.
        ['focusin', 'pointerdown'].forEach(function (type) {
            form.addEventListener(type, function () {
                loadRecaptcha(key);
            }, { once: true });
        });
        form.addEventListener('submit', function (event) {
            if (form.getAttribute('data-mr-recaptcha-done') === '1') {
                return;
            }
            event.preventDefault();
            loadRecaptcha(key);
            var submitter = event.submitter && event.submitter.form === form ? event.submitter : null;
            var sent = false;
            var send = function (token) {
                if (sent) {
                    return;
                }
                sent = true;
                field.value = typeof token === 'string' ? token : '';
                form.setAttribute('data-mr-recaptcha-done', '1');
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit(submitter || undefined);
                } else {
                    form.submit();
                }
            };
            window.setTimeout(send, 8000);
            whenRecaptcha(function () {
                window.grecaptcha.execute(key, { action: action }).then(send, function () {
                    send('');
                });
            }, 60);
        });
    }

    // A booking or a payment is sent once: sent again (double click, slow
    // network), it would find the cart already emptied by the booking.
    function sendOnce(form) {
        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented) {
                return;
            }
            if (form.getAttribute('data-mr-sent') === '1') {
                event.preventDefault();
                return;
            }
            form.setAttribute('data-mr-sent', '1');
            form.setAttribute('aria-busy', 'true');
        });
    }

    // The places left of the session chosen on the booking form of an activity page.
    function initActivitySlot(select) {
        var hint = select.form ? select.form.querySelector('[data-mr-slot-left]') : null;
        if (!hint) {
            return;
        }
        var update = function () {
            var option = select.options[select.selectedIndex];
            var left = option ? parseInt(option.getAttribute('data-left') || '', 10) : NaN;
            hint.textContent = isNaN(left) || left < 1 ? '' : (hint.getAttribute('data-format') || '%d').replace('%d', String(left));
        };
        select.addEventListener('change', update);
        update();
    }

    // Back from the payment page, the page may come from the cache of the browser: its forms can be sent again.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            document.querySelectorAll('[data-mr-sent]').forEach(function (form) {
                form.removeAttribute('data-mr-sent');
                form.removeAttribute('aria-busy');
            });
            // A token is valid two minutes and once: a form sent again asks for another.
            document.querySelectorAll('[data-mr-recaptcha-done]').forEach(function (form) {
                form.removeAttribute('data-mr-recaptcha-done');
            });
        }
    });

    function init() {
        // Before sendOnce: the token is asked for first, then the form sent once.
        document.querySelectorAll('form[data-mr-recaptcha]').forEach(initRecaptcha);
        document.querySelectorAll('.mr-guest-form, .mr-pay-form').forEach(sendOnce);
        document.querySelectorAll('.mr-guest-form').forEach(initPayment);
        document.querySelectorAll('.mr-pay-form').forEach(initPayForm);
        document.querySelectorAll('form[data-mr-payment-form]').forEach(initPaymentForm);
        document.querySelectorAll('[data-mr-checkout-summary]').forEach(initCheckout);
        document.querySelectorAll('[data-mr-dates]').forEach(initDates);
        document.querySelectorAll('[data-mr-search]').forEach(initSearch);
        document.querySelectorAll('[data-mr-video]').forEach(initVideo);
        document.querySelectorAll('[data-mr-track]').forEach(initTrack);
        document.querySelectorAll('[data-mr-book-slot]').forEach(initActivitySlot);
        document.querySelectorAll('.mr-activity-book').forEach(sendOnce);
        document.querySelectorAll('[data-mr-selection]').forEach(function (form) {
            if (window.fetch && window.JSON) {
                new Selection(form);
            }
        });
        initGalleries();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

/* Luxury count steppers (−  2  +) replacing native OS select dropdowns */
(function () {
    'use strict';

    var STEPPER_SELECTOR = [
        '.mr-search select[name="adults"]',
        '.mr-search select[name="children"]',
        '.mr-offer__qty select[data-mr-qty]',
        '.mr-unit__field select[data-mr-adults]',
        '.mr-unit__field select[data-mr-children]'
    ].join(', ');

    function getEnabledValues(select) {
        var values = [];
        Array.prototype.forEach.call(select.options, function (opt) {
            if (!opt.disabled) {
                var parsed = parseInt(opt.value, 10);
                if (!isNaN(parsed)) {
                    values.push(parsed);
                }
            }
        });
        values.sort(function (a, b) { return a - b; });
        return values;
    }

    function getCurrentValue(select, fallback) {
        var parsed = parseInt(select.value, 10);
        return isNaN(parsed) ? fallback : parsed;
    }

    function enhanceStepper(select) {
        if (!select) {
            return;
        }
        if (select.dataset.mrStepper === '1') {
            if (typeof select._mrSyncStepper === 'function') {
                select._mrSyncStepper();
            }
            return;
        }

        var allValues = Array.prototype.map.call(select.options, function (opt) {
            return parseInt(opt.value, 10);
        }).filter(function (v) { return !isNaN(v); });
        if (!allValues.length) {
            return;
        }
        select.dataset.mrStepper = '1';

        var isQty = select.hasAttribute('data-mr-qty');
        var isUnit = !!select.closest('.mr-unit__field');

        var wrap = document.createElement('div');
        wrap.className = 'mr-stepper'
            + (isQty ? ' mr-stepper--qty' : '')
            + (isUnit ? ' mr-stepper--unit' : '');

        var minus = document.createElement('button');
        minus.type = 'button';
        minus.className = 'mr-stepper__btn';
        minus.setAttribute('aria-label', 'Decrease');
        minus.textContent = '−';

        var valueEl = document.createElement('span');
        valueEl.className = 'mr-stepper__value';
        valueEl.setAttribute('aria-live', 'polite');

        var plus = document.createElement('button');
        plus.type = 'button';
        plus.className = 'mr-stepper__btn';
        plus.setAttribute('aria-label', 'Increase');
        plus.textContent = '+';

        select.classList.add('mr-stepper__native');
        select.setAttribute('tabindex', '-1');
        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        wrap.appendChild(minus);
        wrap.appendChild(valueEl);
        wrap.appendChild(plus);

        function findNeighbor(cur, dir) {
            var enabled = getEnabledValues(select);
            var i;
            if (dir < 0) {
                for (i = enabled.length - 1; i >= 0; i--) {
                    if (enabled[i] < cur) {
                        return enabled[i];
                    }
                }
                return null;
            }
            for (i = 0; i < enabled.length; i++) {
                if (enabled[i] > cur) {
                    return enabled[i];
                }
            }
            return null;
        }

        function sync() {
            var cur = getCurrentValue(select, allValues[0]);
            valueEl.textContent = String(cur);
            minus.disabled = findNeighbor(cur, -1) === null;
            plus.disabled = findNeighbor(cur, 1) === null;
            if (isQty) {
                wrap.dataset.active = cur > 0 ? '1' : '0';
            }
        }

        function step(dir, event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            var cur = getCurrentValue(select, allValues[0]);
            var next = findNeighbor(cur, dir);
            if (next !== null && String(next) !== select.value) {
                select.value = String(next);
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
            sync();
        }

        minus.addEventListener('click', function (event) { step(-1, event); });
        plus.addEventListener('click', function (event) { step(1, event); });
        select.addEventListener('change', sync);
        select._mrSyncStepper = sync;
        sync();
    }

    function syncSteppers(root) {
        var scope = root && root.querySelectorAll ? root : document;
        scope.querySelectorAll(STEPPER_SELECTOR).forEach(enhanceStepper);
    }

    window.mrSyncSteppers = syncSteppers;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { syncSteppers(document); });
    } else {
        syncSteppers(document);
    }
})();

/* Custom Child Age Grid Popover replacing native OS age select dropdowns */
(function () {
    'use strict';

    var AGE_SELECTOR = '.mr-search__ages select[name="ages[]"], .mr-unit__ages select[data-mr-age]';
    var popover = null;
    var activeState = null;

    function formatAgeButton(select) {
        if (select.value === '') {
            var firstOpt = select.options[0];
            return firstOpt ? firstOpt.textContent.trim() : 'Age';
        }
        var age = parseInt(select.value, 10);
        if (isNaN(age)) {
            return 'Age';
        }
        if (age === 0) {
            return 'Under 1';
        }
        return age === 1 ? '1 yr' : age + ' yrs';
    }

    function ensurePopover() {
        if (popover) {
            return popover;
        }
        popover = document.createElement('div');
        popover.className = 'mr-age-popover';
        popover.setAttribute('role', 'dialog');
        popover.setAttribute('aria-label', 'Select child age');
        popover.hidden = true;

        var head = document.createElement('div');
        head.className = 'mr-age-popover__head';
        var title = document.createElement('span');
        title.className = 'mr-age-popover__title';
        title.textContent = 'Child age (years)';
        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'mr-age-popover__close';
        closeBtn.setAttribute('aria-label', 'Close');
        closeBtn.innerHTML = '&times;';
        closeBtn.addEventListener('click', closePopover);
        head.appendChild(title);
        head.appendChild(closeBtn);

        var grid = document.createElement('div');
        grid.className = 'mr-age-popover__grid';
        grid.setAttribute('role', 'listbox');

        var hint = document.createElement('div');
        hint.className = 'mr-age-popover__hint';
        hint.textContent = '0 = under 1 year old';

        popover.appendChild(head);
        popover.appendChild(grid);
        popover.appendChild(hint);
        document.body.appendChild(popover);

        document.addEventListener('pointerdown', function (event) {
            if (!popover || popover.hidden) {
                return;
            }
            if (popover.contains(event.target)) {
                return;
            }
            if (activeState && activeState.btn.contains(event.target)) {
                return;
            }
            closePopover();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && popover && !popover.hidden) {
                var btn = activeState ? activeState.btn : null;
                closePopover();
                if (btn) {
                    btn.focus();
                }
            }
        });

        window.addEventListener('resize', function () {
            if (popover && !popover.hidden) {
                positionPopover();
            }
        });

        window.addEventListener('scroll', function () {
            if (popover && !popover.hidden) {
                positionPopover();
            }
        }, true);

        return popover;
    }

    function positionPopover() {
        if (!popover || !activeState || popover.hidden) {
            return;
        }
        var rect = activeState.btn.getBoundingClientRect();
        if (rect.width === 0 && rect.height === 0) {
            closePopover();
            return;
        }
        var popRect = popover.getBoundingClientRect();
        var margin = 12;
        var gap = 8;

        var top = rect.bottom + gap;
        if (top + popRect.height > window.innerHeight - margin && rect.top - gap - popRect.height > margin) {
            top = rect.top - gap - popRect.height;
        }
        top = Math.max(margin, Math.min(top, window.innerHeight - popRect.height - margin));

        var left = rect.left;
        if (left + popRect.width > window.innerWidth - margin) {
            left = window.innerWidth - popRect.width - margin;
        }
        left = Math.max(margin, left);

        popover.style.top = Math.round(top) + 'px';
        popover.style.left = Math.round(left) + 'px';
    }

    function closePopover() {
        if (!popover) {
            return;
        }
        popover.hidden = true;
        popover.classList.remove('is-open');
        if (activeState) {
            activeState.btn.setAttribute('aria-expanded', 'false');
            activeState.wrap.classList.remove('is-open');
            activeState = null;
        }
    }

    function openPopover(state) {
        var pop = ensurePopover();
        if (activeState && activeState.select === state.select && !pop.hidden) {
            closePopover();
            return;
        }
        if (activeState) {
            closePopover();
        }
        activeState = state;
        state.btn.setAttribute('aria-expanded', 'true');
        state.wrap.classList.add('is-open');
        pop.dataset.theme = state.isSearch ? 'search' : 'unit';

        var grid = pop.querySelector('.mr-age-popover__grid');
        grid.innerHTML = '';

        var hasZero = false;
        Array.prototype.forEach.call(state.select.options, function (opt) {
            if (opt.value === '') {
                return;
            }
            if (opt.value === '0') {
                hasZero = true;
            }
            var chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'mr-age-popover__opt';
            chip.setAttribute('role', 'option');
            var selected = state.select.value === opt.value;
            chip.setAttribute('aria-selected', selected ? 'true' : 'false');
            if (selected) {
                chip.classList.add('is-selected');
            }
            chip.textContent = opt.value;
            chip.title = opt.textContent.trim();
            chip.disabled = !!opt.disabled;
            chip.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                if (state.select.value !== opt.value) {
                    state.select.value = opt.value;
                    state.select.dispatchEvent(new Event('input', { bubbles: true }));
                    state.select.dispatchEvent(new Event('change', { bubbles: true }));
                }
                state.sync();
                var btn = state.btn;
                closePopover();
                btn.focus();
            });
            grid.appendChild(chip);
        });

        pop.querySelector('.mr-age-popover__hint').hidden = !hasZero;
        pop.hidden = false;
        positionPopover();
        requestAnimationFrame(function () {
            if (activeState === state) {
                pop.classList.add('is-open');
            }
        });
    }

    function enhanceAgePicker(select) {
        if (!select) {
            return;
        }
        if (select.dataset.mrAgePicker === '1') {
            if (typeof select._mrSyncAge === 'function') {
                select._mrSyncAge();
            }
            return;
        }
        select.dataset.mrAgePicker = '1';

        var isSearch = !!select.closest('.mr-search__ages');
        var wrap = document.createElement('span');
        wrap.className = 'mr-age-picker ' + (isSearch ? 'mr-age-picker--search' : 'mr-age-picker--unit');

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'mr-age-picker__btn';
        btn.setAttribute('aria-haspopup', 'listbox');
        btn.setAttribute('aria-expanded', 'false');
        if (select.getAttribute('aria-label')) {
            btn.setAttribute('aria-label', select.getAttribute('aria-label'));
        }

        var textEl = document.createElement('span');
        textEl.className = 'mr-age-picker__text';

        var chevron = document.createElement('span');
        chevron.className = 'mr-age-picker__chev';
        chevron.setAttribute('aria-hidden', 'true');
        chevron.innerHTML = '<svg viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 6 4.5 4.5L12.5 6"/></svg>';

        btn.appendChild(textEl);
        btn.appendChild(chevron);

        select.classList.add('mr-stepper__native');
        select.setAttribute('tabindex', '-1');
        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        wrap.appendChild(btn);

        function sync() {
            var empty = select.value === '';
            textEl.textContent = formatAgeButton(select);
            wrap.classList.toggle('is-empty', empty);
            wrap.classList.toggle('is-invalid', empty && select.required);
        }

        var state = {
            select: select,
            wrap: wrap,
            btn: btn,
            isSearch: isSearch,
            sync: sync
        };

        btn.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            openPopover(state);
        });

        select.addEventListener('change', sync);
        select.addEventListener('focus', function () {
            btn.focus();
        });
        select._mrSyncAge = sync;
        sync();
    }

    function syncAgePickers(root) {
        var scope = root && root.querySelectorAll ? root : document;
        scope.querySelectorAll('.mr-age-picker').forEach(function (wrap) {
            if (!wrap.querySelector('select')) {
                wrap.remove();
            }
        });
        scope.querySelectorAll(AGE_SELECTOR).forEach(enhanceAgePicker);
    }

    window.mrSyncAgePickers = syncAgePickers;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { syncAgePickers(document); });
    } else {
        syncAgePickers(document);
    }
})();

/* Global Custom Select Dropdowns replacing native OS menus everywhere */
(function () {
    'use strict';

    var EXCLUDE_SELECTOR = [
        '.mr-search select[name="adults"]',
        '.mr-search select[name="children"]',
        '.mr-offer__qty select[data-mr-qty]',
        '.mr-unit__field select[data-mr-adults]',
        '.mr-unit__field select[data-mr-children]',
        '.mr-search__ages select[name="ages[]"]',
        '.mr-unit__ages select[data-mr-age]',
        '.flatpickr-monthDropdown-months',
        '[data-mr-no-custom-select]'
    ].join(', ');

    var popover = null;
    var activeState = null;

    function getSelectedOption(select) {
        if (select.selectedIndex >= 0 && select.options[select.selectedIndex]) {
            return select.options[select.selectedIndex];
        }
        return select.options[0] || null;
    }

    function ensurePopover() {
        if (popover) {
            return popover;
        }
        popover = document.createElement('div');
        popover.className = 'mr-select-popover';
        popover.setAttribute('role', 'listbox');
        popover.hidden = true;
        document.body.appendChild(popover);

        document.addEventListener('pointerdown', function (event) {
            if (!popover || popover.hidden) {
                return;
            }
            if (popover.contains(event.target)) {
                return;
            }
            if (activeState && activeState.btn.contains(event.target)) {
                return;
            }
            closePopover();
        });

        document.addEventListener('keydown', function (event) {
            if (!popover || popover.hidden || !activeState) {
                return;
            }
            if (event.key === 'Escape') {
                event.preventDefault();
                var btn = activeState.btn;
                closePopover();
                btn.focus();
                return;
            }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                var items = Array.prototype.slice.call(popover.querySelectorAll('.mr-select-popover__opt:not([hidden]):not(:disabled)'));
                if (!items.length) {
                    return;
                }
                var idx = items.indexOf(document.activeElement);
                if (idx === -1) {
                    var selected = popover.querySelector('.mr-select-popover__opt.is-selected:not(:disabled)');
                    idx = selected ? items.indexOf(selected) : -1;
                }
                var nextIdx = event.key === 'ArrowDown'
                    ? (idx + 1) % items.length
                    : (idx - 1 + items.length) % items.length;
                items[nextIdx].focus();
            }
        });

        window.addEventListener('resize', function () {
            if (popover && !popover.hidden) {
                positionPopover();
            }
        });

        window.addEventListener('scroll', function (event) {
            if (!popover || popover.hidden) {
                return;
            }
            if (popover.contains(event.target)) {
                return;
            }
            positionPopover();
        }, true);

        return popover;
    }

    function positionPopover() {
        if (!popover || !activeState || popover.hidden) {
            return;
        }
        var rect = activeState.btn.getBoundingClientRect();
        if (rect.width === 0 && rect.height === 0) {
            closePopover();
            return;
        }
        var minWidth = Math.max(rect.width, 136);
        popover.style.minWidth = Math.round(minWidth) + 'px';
        popover.style.maxWidth = Math.max(220, Math.min(340, window.innerWidth - 24)) + 'px';

        var popRect = popover.getBoundingClientRect();
        var margin = 12;
        var gap = 6;

        var top = rect.bottom + gap;
        if (top + popRect.height > window.innerHeight - margin && rect.top - gap - popRect.height > margin) {
            top = rect.top - gap - popRect.height;
        }
        top = Math.max(margin, Math.min(top, window.innerHeight - popRect.height - margin));

        var left = rect.left;
        if (activeState.alignRight) {
            left = rect.right - popRect.width;
        }
        if (left + popRect.width > window.innerWidth - margin) {
            left = window.innerWidth - popRect.width - margin;
        }
        left = Math.max(margin, left);

        popover.style.top = Math.round(top) + 'px';
        popover.style.left = Math.round(left) + 'px';
    }

    function closePopover() {
        if (!popover) {
            return;
        }
        popover.hidden = true;
        popover.classList.remove('is-open');
        if (activeState) {
            activeState.btn.setAttribute('aria-expanded', 'false');
            activeState.wrap.classList.remove('is-open');
            activeState = null;
        }
    }

    function appendOption(container, opt, state) {
        var item = document.createElement('button');
        item.type = 'button';
        item.className = 'mr-select-popover__opt';
        item.setAttribute('role', 'option');
        var selected = opt.selected && state.select.value === opt.value;
        item.setAttribute('aria-selected', selected ? 'true' : 'false');
        if (selected) {
            item.classList.add('is-selected');
        }
        item.disabled = !!opt.disabled;

        var label = document.createElement('span');
        label.className = 'mr-select-popover__label';
        label.textContent = opt.textContent.trim();
        item.appendChild(label);

        var check = document.createElement('span');
        check.className = 'mr-select-popover__check';
        check.setAttribute('aria-hidden', 'true');
        if (selected) {
            check.innerHTML = '<svg viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 8.5 3.2 3.2L13 4.8"/></svg>';
        }
        item.appendChild(check);

        item.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            if (state.select.value !== opt.value) {
                state.select.value = opt.value;
                state.select.dispatchEvent(new Event('input', { bubbles: true }));
                state.select.dispatchEvent(new Event('change', { bubbles: true }));
            }
            state.sync();
            var btn = state.btn;
            closePopover();
            btn.focus();
        });

        container.appendChild(item);
    }

    function openPopover(state) {
        var pop = ensurePopover();
        if (activeState && activeState.select === state.select && !pop.hidden) {
            closePopover();
            return;
        }
        if (activeState) {
            closePopover();
        }
        activeState = state;
        state.btn.setAttribute('aria-expanded', 'true');
        state.wrap.classList.add('is-open');
        pop.dataset.theme = state.isSearch ? 'search' : 'default';
        pop.innerHTML = '';

        var totalOpts = state.select.options.length;
        var searchInput = null;
        var listWrap = pop;
        if (totalOpts > 12) {
            var searchBox = document.createElement('div');
            searchBox.className = 'mr-select-popover__search';
            searchInput = document.createElement('input');
            searchInput.type = 'search';
            searchInput.className = 'mr-select-popover__search-input';
            searchInput.placeholder = 'Search...';
            searchInput.setAttribute('aria-label', 'Search options');
            searchBox.appendChild(searchInput);
            pop.appendChild(searchBox);

            listWrap = document.createElement('div');
            listWrap.className = 'mr-select-popover__list';
            pop.appendChild(listWrap);
        }

        Array.prototype.forEach.call(state.select.children, function (node) {
            if (node.tagName === 'OPTGROUP') {
                var groupLabel = document.createElement('div');
                groupLabel.className = 'mr-select-popover__group';
                groupLabel.textContent = node.label || '';
                listWrap.appendChild(groupLabel);
                Array.prototype.forEach.call(node.children, function (opt) {
                    if (opt.tagName === 'OPTION') {
                        appendOption(listWrap, opt, state);
                    }
                });
            } else if (node.tagName === 'OPTION') {
                appendOption(listWrap, node, state);
            }
        });

        if (searchInput) {
            var emptyMsg = document.createElement('div');
            emptyMsg.className = 'mr-select-popover__empty';
            emptyMsg.textContent = 'No match found';
            emptyMsg.hidden = true;
            listWrap.appendChild(emptyMsg);

            searchInput.addEventListener('input', function () {
                var q = searchInput.value.trim().toLowerCase();
                var visible = 0;
                listWrap.querySelectorAll('.mr-select-popover__opt').forEach(function (optBtn) {
                    var match = !q || optBtn.textContent.toLowerCase().indexOf(q) !== -1;
                    optBtn.hidden = !match;
                    if (match) {
                        visible++;
                    }
                });
                emptyMsg.hidden = visible > 0;
            });
            searchInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    var firstVisible = listWrap.querySelector('.mr-select-popover__opt:not([hidden]):not(:disabled)');
                    if (firstVisible) {
                        firstVisible.click();
                    }
                }
            });
        }

        pop.hidden = false;
        positionPopover();
        requestAnimationFrame(function () {
            if (activeState === state) {
                pop.classList.add('is-open');
                if (searchInput) {
                    searchInput.focus();
                }
                var selected = listWrap.querySelector('.mr-select-popover__opt.is-selected:not(:disabled)');
                if (selected) {
                    selected.scrollIntoView({ block: 'nearest' });
                }
            }
        });
    }

    function enhanceDropdown(select) {
        if (!select || select.multiple || select.size > 1) {
            return;
        }
        if (select.dataset.mrStepper === '1' || select.dataset.mrAgePicker === '1') {
            return;
        }
        if (select.matches(EXCLUDE_SELECTOR)) {
            return;
        }
        if (select.closest('.flatpickr-calendar')) {
            return;
        }
        if (select.dataset.mrSelect === '1') {
            if (typeof select._mrSyncSelect === 'function') {
                select._mrSyncSelect();
            }
            return;
        }
        select.dataset.mrSelect = '1';

        var isExtra = select.hasAttribute('data-mr-extra');
        var isSearch = !!select.closest('.mr-search');
        var isCompact = !!select.closest('.mr-activities-list, .mr-unit');
        var isFullWidth = !isExtra && !isCompact && (select.classList.contains('form-select') || isSearch);

        var wrap = document.createElement('span');
        wrap.className = 'mr-select'
            + (isExtra ? ' mr-select--extra' : '')
            + (isSearch ? ' mr-select--search' : '')
            + (isCompact ? ' mr-select--compact' : '')
            + (isFullWidth ? ' mr-select--full' : '');

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'mr-select__btn';
        btn.setAttribute('aria-haspopup', 'listbox');
        btn.setAttribute('aria-expanded', 'false');
        btn.disabled = !!select.disabled;
        if (select.getAttribute('aria-label')) {
            btn.setAttribute('aria-label', select.getAttribute('aria-label'));
        }

        var textEl = document.createElement('span');
        textEl.className = 'mr-select__text';

        var chevron = document.createElement('span');
        chevron.className = 'mr-select__chev';
        chevron.setAttribute('aria-hidden', 'true');
        chevron.innerHTML = '<svg viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 6 4.5 4.5L12.5 6"/></svg>';

        btn.appendChild(textEl);
        btn.appendChild(chevron);

        select.classList.add('mr-stepper__native');
        select.setAttribute('tabindex', '-1');
        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        wrap.appendChild(btn);

        function sync() {
            var opt = getSelectedOption(select);
            textEl.textContent = opt ? opt.textContent.trim() : '';
            btn.disabled = !!select.disabled;
            var valNum = parseInt(select.value, 10);
            var isEmpty = select.value === '';
            wrap.classList.toggle('is-empty', isEmpty);
            wrap.classList.toggle('is-invalid', isEmpty && select.required);
            if (isExtra) {
                wrap.dataset.active = (!isNaN(valNum) && valNum > 0) ? '1' : '0';
            }
        }

        var state = {
            select: select,
            wrap: wrap,
            btn: btn,
            isSearch: isSearch,
            alignRight: isExtra,
            sync: sync
        };

        btn.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            if (!btn.disabled) {
                openPopover(state);
            }
        });

        select.addEventListener('change', sync);
        select.addEventListener('focus', function () {
            btn.focus();
        });
        select._mrSyncSelect = sync;
        sync();
    }

    function syncDropdowns(root) {
        var scope = root && root.querySelectorAll ? root : document;
        scope.querySelectorAll('select').forEach(enhanceDropdown);
    }

    window.mrSyncDropdowns = syncDropdowns;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { syncDropdowns(document); });
    } else {
        syncDropdowns(document);
    }
})();

/* Room Quick-View Modal (opens when clicking any room card) */
(function () {
    'use strict';

    var overlay = null;
    var activePhotos = [];
    var activeIndex = 0;

    function ensureModal() {
        if (overlay) {
            return overlay;
        }
        overlay = document.createElement('div');
        overlay.id = 'mr-room-modal';
        overlay.className = 'mr-room-modal';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-labelledby', 'mr-room-modal-title');
        overlay.hidden = true;

        overlay.innerHTML = ''
            + '<div class="mr-room-modal__dialog">'
            + '  <button type="button" class="mr-room-modal__close" data-mr-modal-close aria-label="Close">&times;</button>'
            + '  <div class="mr-room-modal__media" data-mr-modal-media>'
            + '    <img class="mr-room-modal__img" data-mr-modal-img alt="">'
            + '    <button type="button" class="mr-room-modal__nav mr-room-modal__nav--prev" data-mr-modal-prev aria-label="Previous photo">&#8249;</button>'
            + '    <button type="button" class="mr-room-modal__nav mr-room-modal__nav--next" data-mr-modal-next aria-label="Next photo">&#8250;</button>'
            + '    <div class="mr-room-modal__thumbs" data-mr-modal-thumbs></div>'
            + '  </div>'
            + '  <div class="mr-room-modal__body">'
            + '    <h2 class="mr-room-modal__title" id="mr-room-modal-title" data-mr-modal-title></h2>'
            + '    <p class="mr-room-modal__subtitle" data-mr-modal-subtitle></p>'
            + '    <div class="mr-room-modal__chips" data-mr-modal-chips></div>'
            + '    <div class="mr-room-modal__desc" data-mr-modal-desc></div>'
            + '    <div class="mr-room-modal__amenities" data-mr-modal-amenities-wrap>'
            + '      <h3 class="mr-room-modal__sec-title">Amenities &amp; Facilities</h3>'
            + '      <ul class="mr-room-modal__facilities" data-mr-modal-facilities></ul>'
            + '    </div>'
            + '    <div class="mr-room-modal__footer">'
            + '      <div class="mr-room-modal__price" data-mr-modal-price-wrap>'
            + '        <small>From</small>'
            + '        <strong data-mr-modal-price></strong>'
            + '        <small>per night</small>'
            + '      </div>'
            + '      <button type="button" class="mr-room-modal__cta" data-mr-modal-cta>Select dates to book</button>'
            + '    </div>'
            + '  </div>'
            + '</div>';

        document.body.appendChild(overlay);

        overlay.addEventListener('click', function (event) {
            if (event.target === overlay || event.target.closest('[data-mr-modal-close]')) {
                closeModal();
            }
        });
        overlay.querySelector('[data-mr-modal-prev]').addEventListener('click', function () {
            showPhoto(activeIndex - 1);
        });
        overlay.querySelector('[data-mr-modal-next]').addEventListener('click', function () {
            showPhoto(activeIndex + 1);
        });
        overlay.querySelector('[data-mr-modal-cta]').addEventListener('click', function () {
            closeModal();
            var searchBar = document.querySelector('[data-mr-search]');
            if (searchBar) {
                searchBar.scrollIntoView({ behavior: 'smooth', block: 'center' });
                var dateInput = searchBar.querySelector('.mr-field__range, [data-mr-arrival]');
                if (dateInput) {
                    window.setTimeout(function () {
                        dateInput.focus();
                    }, 350);
                }
            }
        });

        document.addEventListener('keydown', function (event) {
            if (!overlay || overlay.hidden) {
                return;
            }
            if (event.key === 'Escape') {
                closeModal();
            } else if (event.key === 'ArrowLeft' && activePhotos.length > 1) {
                showPhoto(activeIndex - 1);
            } else if (event.key === 'ArrowRight' && activePhotos.length > 1) {
                showPhoto(activeIndex + 1);
            }
        });

        return overlay;
    }

    function showPhoto(idx) {
        if (!overlay || !activePhotos.length) {
            return;
        }
        activeIndex = (idx + activePhotos.length) % activePhotos.length;
        var img = overlay.querySelector('[data-mr-modal-img]');
        img.src = activePhotos[activeIndex];
        overlay.querySelectorAll('.mr-room-modal__thumb').forEach(function (thumb, i) {
            thumb.classList.toggle('is-active', i === activeIndex);
        });
    }

    function openModal(data) {
        var modal = ensureModal();
        modal.querySelector('[data-mr-modal-title]').textContent = data.title || '';

        var sub = modal.querySelector('[data-mr-modal-subtitle]');
        sub.textContent = data.subtitle || '';
        sub.hidden = !data.subtitle;

        var chips = modal.querySelector('[data-mr-modal-chips]');
        chips.innerHTML = '';
        if (data.maxPeople > 0) {
            var c1 = document.createElement('span');
            c1.className = 'mr-room-modal__chip';
            c1.innerHTML = '<i class="fa-light fa-user-group" aria-hidden="true"></i> Up to ' + parseInt(data.maxPeople, 10) + ' guests';
            chips.appendChild(c1);
        }
        if (data.size) {
            var c2 = document.createElement('span');
            c2.className = 'mr-room-modal__chip';
            c2.innerHTML = '<i class="fa-light fa-ruler-combined" aria-hidden="true"></i> ' + parseInt(data.size, 10) + ' m²';
            chips.appendChild(c2);
        }

        var desc = modal.querySelector('[data-mr-modal-desc]');
        desc.innerHTML = data.description || '';
        desc.hidden = !data.description;

        var facWrap = modal.querySelector('[data-mr-modal-amenities-wrap]');
        var facList = modal.querySelector('[data-mr-modal-facilities]');
        facList.innerHTML = '';
        var facs = Array.isArray(data.facilities) ? data.facilities : [];
        facs.forEach(function (f) {
            var li = document.createElement('li');
            li.className = 'mr-room-modal__facility';
            var iconSpan = document.createElement('span');
            iconSpan.className = 'mr-room-modal__facility-icon';
            iconSpan.innerHTML = '<i class="fa-light fa-fw fa-' + String(f.icon || 'check').replace(/[^a-z0-9_-]/gi, '') + '" aria-hidden="true"></i>';
            var labelSpan = document.createElement('span');
            labelSpan.textContent = f.name || '';
            li.appendChild(iconSpan);
            li.appendChild(labelSpan);
            facList.appendChild(li);
        });
        facWrap.hidden = facs.length === 0;

        var media = modal.querySelector('[data-mr-modal-media]');
        var thumbs = modal.querySelector('[data-mr-modal-thumbs]');
        activePhotos = Array.isArray(data.photos) ? data.photos.filter(Boolean) : [];
        media.hidden = activePhotos.length === 0;
        thumbs.innerHTML = '';
        if (activePhotos.length > 0) {
            modal.querySelector('[data-mr-modal-img]').alt = data.title || '';
            modal.querySelector('[data-mr-modal-prev]').hidden = activePhotos.length < 2;
            modal.querySelector('[data-mr-modal-next]').hidden = activePhotos.length < 2;
            if (activePhotos.length > 1) {
                activePhotos.forEach(function (src, idx) {
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'mr-room-modal__thumb';
                    btn.setAttribute('aria-label', 'Photo ' + (idx + 1));
                    var tImg = document.createElement('img');
                    tImg.src = src;
                    tImg.alt = '';
                    btn.appendChild(tImg);
                    btn.addEventListener('click', function () { showPhoto(idx); });
                    thumbs.appendChild(btn);
                });
            }
            showPhoto(0);
        }

        var priceWrap = modal.querySelector('[data-mr-modal-price-wrap]');
        priceWrap.hidden = !data.price;
        modal.querySelector('[data-mr-modal-price]').textContent = data.price || '';

        var cta = modal.querySelector('[data-mr-modal-cta]');
        cta.textContent = data.hasDates ? 'Close & choose rate' : 'Select dates to book';

        document.body.style.overflow = 'hidden';
        modal.hidden = false;
        window.requestAnimationFrame(function () {
            modal.classList.add('is-open');
        });
    }

    function closeModal() {
        if (!overlay || overlay.hidden) {
            return;
        }
        overlay.classList.remove('is-open');
        document.body.style.overflow = '';
        window.setTimeout(function () {
            overlay.hidden = true;
        }, 180);
    }

    function openCardModal(card) {
        var dataEl = card ? card.querySelector('script[data-mr-room-data]') : null;
        if (!dataEl) {
            return;
        }
        try {
            var data = JSON.parse(dataEl.textContent || '{}');
            openModal(data);
        } catch (e) {}
    }

    document.addEventListener('click', function (event) {
        var target = event.target;
        if (!target || !target.closest) {
            return;
        }
        var trigger = target.closest('[data-mr-room-open]');
        if (!trigger) {
            return;
        }
        if (window.getSelection && String(window.getSelection()).length > 0) {
            return;
        }
        if (target.closest('a, button, input, select, textarea, label, summary, details, .mr-offers, .mr-select, .mr-stepper, .mr-age-picker')) {
            return;
        }
        var card = trigger.closest('[data-mr-room]');
        if (!card) {
            return;
        }
        event.preventDefault();
        openCardModal(card);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }
        var target = event.target;
        if (!target || !target.matches || !target.matches('[data-mr-room-open]')) {
            return;
        }
        var card = target.closest('[data-mr-room]');
        if (!card) {
            return;
        }
        event.preventDefault();
        openCardModal(card);
    });
})();
