/**
 * Global pill-tab layout for all PH Hotelier / DevCarl CMS admin forms.
 * Turns stacked section cards inside the left col-xl-8 column (plus any
 * media gallery) into clean clickable tabs matching "My property", while
 * keeping every input live in the <form> so saving, CSRF, autosave, uploads,
 * maps, editors, and validation all work identically.
 */
(function () {
    'use strict';

    function iconForTitle(title) {
        var t = String(title || '').toLowerCase();
        if (t.indexOf('media') !== -1 || t.indexOf('photo') !== -1 || t.indexOf('image') !== -1) return 'fa-images';
        if (t.indexOf('price') !== -1 || t.indexOf('pricing') !== -1 || t.indexOf('billing') !== -1 || t.indexOf('discount') !== -1) return 'fa-tags';
        if (t.indexOf('room') !== -1 || t.indexOf('availability') !== -1 || t.indexOf('stay') !== -1) return 'fa-bed';
        if (t.indexOf('contact') !== -1 || t.indexOf('location') !== -1 || t.indexOf('map') !== -1 || t.indexOf('coord') !== -1) return 'fa-location-dot';
        if (t.indexOf('facility') !== -1 || t.indexOf('facilities') !== -1 || t.indexOf('amenit') !== -1) return 'fa-sparkles';
        if (t.indexOf('schedule') !== -1 || t.indexOf('session') !== -1 || t.indexOf('time') !== -1) return 'fa-clock';
        if (t.indexOf('rule') !== -1 || t.indexOf('setting') !== -1 || t.indexOf('override') !== -1 || t.indexOf('option') !== -1) return 'fa-sliders';
        if (t.indexOf('promo') !== -1 || t.indexOf('coupon') !== -1) return 'fa-ticket';
        if (t.indexOf('activity') !== -1) return 'fa-person-hiking';
        return 'fa-pen-to-square';
    }

    function cardTitle(card, index) {
        var headSpan = card.querySelector('.gogo-form-card__head > span, .mr-svc-card__head > span, .card-header strong, .card-header h2, .card-header h3');
        if (headSpan && headSpan.textContent.trim()) {
            return headSpan.textContent.trim();
        }
        return index === 0 ? 'Overview' : ('Section ' + (index + 1));
    }

    function init() {
        var main = document.querySelector('main.gogo-modern-form, main.mr-svc-form');
        if (!main) return;
        // Skip forms that already render explicit Bootstrap pill tabs (e.g. My property).
        if (main.querySelector('.mr-hotel-tabs, .gogo-form-tabs')) return;

        var form = main.querySelector('form#form');
        if (!form) return;

        var leftCol = form.querySelector('.row > .col-xl-8');
        if (!leftCol) return;

        // Lift a single-language <fieldset class="medias-gallery"> into its own clean Media tab card.
        var galleries = leftCol.querySelectorAll('fieldset.medias-gallery');
        if (galleries.length === 1) {
            var gallery = galleries[0];
            // Only extract if it isn't already the sole element of a card (like hotel_activity's Media card).
            var parentCard = gallery.closest('.card');
            var parentTitle = parentCard ? cardTitle(parentCard, -1).toLowerCase() : '';
            var alreadyMediaCard = parentTitle.indexOf('media') !== -1
                || parentTitle.indexOf('photo') !== -1
                || parentTitle.indexOf('image') !== -1
                || parentTitle.indexOf('gallery') !== -1;
            var hasOtherFields = !alreadyMediaCard && parentCard && parentCard.querySelectorAll('input:not([type="file"]):not([type="hidden"]):not([name="multiple_file[]"]):not([name$="_label"]), textarea, select:not([name="multiple_actions_file"])').length > 0;
            if (hasOtherFields) {
                var mediaCard = document.createElement('div');
                mediaCard.className = 'card admin-panel-card gogo-form-card mb-3';
                var mediaHead = document.createElement('div');
                mediaHead.className = 'gogo-form-card__head';
                mediaHead.innerHTML = '<i class="fa-light fa-fw fa-images" aria-hidden="true"></i><span>Media</span>';
                var mediaBody = document.createElement('div');
                mediaBody.className = 'card-body gogo-form-card__body';
                mediaCard.appendChild(mediaHead);
                mediaCard.appendChild(mediaBody);
                gallery.classList.remove('mt-5');
                mediaBody.appendChild(gallery);
                leftCol.appendChild(mediaCard);
            }
        }

        // Gather direct child cards in the left workspace.
        var cards = Array.prototype.filter.call(leftCol.children, function (el) {
            return el.classList && el.classList.contains('card');
        });
        if (cards.length < 2) return;

        var tabBar = document.createElement('ul');
        tabBar.className = 'nav gogo-form-tabs';
        tabBar.setAttribute('role', 'tablist');

        var moduleKey = (new URLSearchParams(window.location.search)).get('module')
            || (window.location.pathname.match(/module=([a-z0-9_]+)/i) || [])[1]
            || 'default';
        var storageKey = 'gogo-form-tab:' + moduleKey;
        var buttons = [];
        var firstErrorIdx = -1;

        function activate(idx, persist) {
            buttons.forEach(function (btn, i) {
                var active = i === idx;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-selected', active ? 'true' : 'false');
                cards[i].classList.toggle('gogo-tab-pane-hidden', !active);
            });
            if (persist) {
                try { window.sessionStorage.setItem(storageKey, String(idx)); } catch (e) {}
            }
            window.dispatchEvent(new Event('resize'));
        }

        cards.forEach(function (card, idx) {
            var title = cardTitle(card, idx);
            var hasError = !!card.querySelector('[data-field-error], .has-error, .is-invalid');
            if (hasError && firstErrorIdx === -1) {
                firstErrorIdx = idx;
            }

            var li = document.createElement('li');
            li.className = 'nav-item';
            li.setAttribute('role', 'presentation');

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'gogo-form-tabs__btn';
            btn.setAttribute('role', 'tab');

            var icon = document.createElement('i');
            icon.className = 'fa-light fa-fw ' + iconForTitle(title);
            icon.setAttribute('aria-hidden', 'true');
            btn.appendChild(icon);

            var label = document.createElement('span');
            label.textContent = title;
            btn.appendChild(label);

            if (hasError) {
                var dot = document.createElement('span');
                dot.className = 'gogo-tab-dot';
                dot.title = 'Contains validation error';
                btn.appendChild(dot);
            }

            btn.addEventListener('click', function () {
                activate(idx, true);
            });

            li.appendChild(btn);
            tabBar.appendChild(li);
            buttons.push(btn);
        });

        leftCol.insertBefore(tabBar, cards[0]);

        var initialIdx = 0;
        if (firstErrorIdx !== -1) {
            initialIdx = firstErrorIdx;
        } else {
            try {
                var saved = parseInt(window.sessionStorage.getItem(storageKey), 10);
                if (!isNaN(saved) && saved >= 0 && saved < cards.length) {
                    initialIdx = saved;
                }
            } catch (e) {}
        }
        activate(initialIdx, false);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    document.addEventListener('admin:content-updated', init);
})();
