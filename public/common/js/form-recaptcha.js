/*
 * reCAPTCHA v3 for the forms of the form builder ([form id="..."]). The core adds this script after the first such
 * form of a page when the site has its reCAPTCHA keys, with the public key in data-site-key. A form being sent
 * waits for a token, put in a hidden g-recaptcha-response field, then leaves. The forms are found by their hidden
 * _pms_form field, whatever the markup of the template (a copy of forms/form.php in a child theme) and whatever
 * the scripts of the theme do.
 */
(function () {
    'use strict';
    var script = document.currentScript;
    var siteKey = script ? script.getAttribute('data-site-key') : '';
    if (!siteKey || window.pmsFormRecaptcha) {
        return;
    }
    window.pmsFormRecaptcha = true;

    // Loaded with the page, unless the theme has loaded it already (a contact form on the same page).
    var load = function () {
        if (!document.querySelector('script[src*="/recaptcha/api.js"]')) {
            var api = document.createElement('script');
            api.src = 'https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(siteKey);
            document.head.appendChild(api);
        }
    };
    if (document.readyState === 'complete') {
        load();
    } else {
        window.addEventListener('load', load);
    }

    var send = function (form, token) {
        var field = form.querySelector('input[name="g-recaptcha-response"]');
        if (!field) {
            field = document.createElement('input');
            field.type = 'hidden';
            field.name = 'g-recaptcha-response';
            form.appendChild(field);
        }
        field.value = token || '';
        HTMLFormElement.prototype.submit.call(form);
    };

    // In the capture phase, before the scripts of the theme, which may stop the event.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.querySelector('input[name="_pms_form"]')) {
            return;
        }
        event.preventDefault();
        if (form.getAttribute('data-pms-recaptcha') === 'waiting') {
            return;
        }
        form.setAttribute('data-pms-recaptcha', 'waiting');

        // Without an answer of reCAPTCHA (blocked, offline), the form leaves without a token after 10 seconds:
        // the site then refuses it with its message, rather than the button doing nothing.
        var done = false;
        var finish = function (token) {
            if (!done) {
                done = true;
                send(form, token);
            }
        };
        window.setTimeout(function () { finish(''); }, 10000);
        var ask = function () {
            if (window.grecaptcha && typeof window.grecaptcha.ready === 'function') {
                window.grecaptcha.ready(function () {
                    window.grecaptcha.execute(siteKey, { action: 'homepage' }).then(finish, function () { finish(''); });
                });
            } else if (!done) {
                load();
                window.setTimeout(ask, 200);
            }
        };
        ask();
    }, true);

    // A page shown again by the Back button asks for a new token: a token serves only once.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            document.querySelectorAll('form[data-pms-recaptcha]').forEach(function (form) {
                form.removeAttribute('data-pms-recaptcha');
            });
        }
    });
})();
