/*
 * Prices in the currency of the visitor's country, on the first page of a visit (CurrencyGuess): the time zone of
 * the browser is sent once; when the server chooses another currency, a page that showed prices is shown again.
 * Browsers driven by automation keep the main currency, as robots do.
 */
(function () {
    'use strict';

    var script = document.currentScript;
    if (!script || !window.fetch || navigator.webdriver) {
        return;
    }
    var zone = '';
    try {
        zone = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
    } catch (error) {
        zone = '';
    }
    window.fetch(script.getAttribute('data-url'), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': script.getAttribute('data-csrf') || ''
        },
        body: JSON.stringify({ time_zone: zone })
    }).then(function (response) {
        return response.ok ? response.json() : null;
    }).then(function (data) {
        if (data && data.changed && script.getAttribute('data-reload') === '1') {
            window.location.reload();
        }
    }).catch(function () {
    });
})();
