/*
 * Anti-robot check without a third party (a proof of work, on the principle of ALTCHA). Each protected form carries a
 * hidden pms_pow field whose data-pms-pow attribute holds a challenge signed by the site: the SHA-256 of a salt
 * followed by a secret number. From the moment the visitor turns to the form, the browser tries the numbers in turn
 * (a fraction of a second, a little at a time so that the page stays responsive) and puts the answer in the field.
 * A form sent before the answer is found waits for it, then leaves. No request to anyone, no cookie, nothing to
 * tick. Added by the core (ProofOfWork::field()) when the site has the check on; works whatever the theme.
 */
(function () {
    'use strict';
    if (window.pmsProofOfWork) {
        return;
    }
    window.pmsProofOfWork = true;

    /* ---------- SHA-256 of an ASCII string (the salt and the number), as eight 32-bit words, in a buffer used
       again by the next hash ---------- */
    var K = new Int32Array([
        0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5,
        0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174,
        0xe49b69c1, 0xefbe4786, 0x0fc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da,
        0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x06ca6351, 0x14292967,
        0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85,
        0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070,
        0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3,
        0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2
    ]);
    // Buffers used again by each hash: tens of thousands of hashes would otherwise make as many arrays to collect.
    var W = new Int32Array(64);
    var M = new Int32Array(32);
    var H = new Int32Array(8);
    var sha256 = function (text) {
        var length = text.length;
        var size = (((length + 8) >> 6) + 1) * 16;
        var i, t;
        if (M.length < size) {
            M = new Int32Array(size);
        }
        M.fill(0, 0, size);
        for (i = 0; i < length; i++) {
            M[i >> 2] |= (text.charCodeAt(i) & 0xff) << (24 - (i & 3) * 8);
        }
        M[length >> 2] |= 0x80 << (24 - (length & 3) * 8);
        M[size - 1] = length * 8;

        var h0 = 0x6a09e667, h1 = 0xbb67ae85 | 0, h2 = 0x3c6ef372, h3 = 0xa54ff53a | 0;
        var h4 = 0x510e527f, h5 = 0x9b05688c | 0, h6 = 0x1f83d9ab, h7 = 0x5be0cd19;
        for (var block = 0; block < size; block += 16) {
            for (t = 0; t < 16; t++) {
                W[t] = M[block + t];
            }
            for (t = 16; t < 64; t++) {
                var x = W[t - 15], y = W[t - 2];
                W[t] = ((((x >>> 7) | (x << 25)) ^ ((x >>> 18) | (x << 14)) ^ (x >>> 3))
                    + (((y >>> 17) | (y << 15)) ^ ((y >>> 19) | (y << 13)) ^ (y >>> 10))
                    + W[t - 7] + W[t - 16]) | 0;
            }
            var a = h0, b = h1, c = h2, d = h3, e = h4, f = h5, g = h6, h = h7;
            for (t = 0; t < 64; t++) {
                var t1 = (h + (((e >>> 6) | (e << 26)) ^ ((e >>> 11) | (e << 21)) ^ ((e >>> 25) | (e << 7)))
                    + ((e & f) ^ (~e & g)) + K[t] + W[t]) | 0;
                var t2 = ((((a >>> 2) | (a << 30)) ^ ((a >>> 13) | (a << 19)) ^ ((a >>> 22) | (a << 10)))
                    + ((a & b) ^ (a & c) ^ (b & c))) | 0;
                h = g; g = f; f = e; e = (d + t1) | 0; d = c; c = b; b = a; a = (t1 + t2) | 0;
            }
            h0 = (h0 + a) | 0; h1 = (h1 + b) | 0; h2 = (h2 + c) | 0; h3 = (h3 + d) | 0;
            h4 = (h4 + e) | 0; h5 = (h5 + f) | 0; h6 = (h6 + g) | 0; h7 = (h7 + h) | 0;
        }
        H[0] = h0; H[1] = h1; H[2] = h2; H[3] = h3; H[4] = h4; H[5] = h5; H[6] = h6; H[7] = h7;
        return H;
    };

    /* ---------- Finding the number of a field ---------- */
    var now = function () {
        return window.performance && performance.now ? performance.now() : Date.now();
    };
    // The work goes on at once after the browser has handled what waits (a key typed): a message rather than
    // setTimeout(0), which browsers delay by 4 ms or more, a long time when repeated.
    var later = function (callback) {
        if (typeof MessageChannel !== 'function') {
            window.setTimeout(callback, 0);
            return;
        }
        var channel = new MessageChannel();
        channel.port1.onmessage = function () {
            callback();
        };
        channel.port2.postMessage(null);
    };

    var solve = function (field, done) {
        var state = field.pmsPow || (field.pmsPow = { done: false, started: false, waiting: [] });
        if (state.done) {
            if (done) {
                later(done);
            }
            return;
        }
        if (done) {
            state.waiting.push(done);
        }
        if (state.started) {
            return;
        }
        state.started = true;

        var data = null;
        try {
            data = JSON.parse(field.getAttribute('data-pms-pow') || 'null');
        } catch (error) {
            data = null;
        }
        var finish = function (number) {
            if (number !== null) {
                field.value = window.btoa(JSON.stringify({
                    algorithm: data.algorithm,
                    challenge: data.challenge,
                    number: number,
                    salt: data.salt,
                    signature: data.signature
                }));
            }
            state.done = true;
            var waiting = state.waiting;
            state.waiting = [];
            // Never during the click or the submit that waits (the answer can be found at once): a browser ignores
            // a click, or a submit, made while the same one is still being handled.
            waiting.forEach(function (callback) { later(callback); });
        };
        if (!data || data.algorithm !== 'SHA-256' || typeof data.salt !== 'string' || !/^[0-9a-f]{64}$/.test(data.challenge || '')) {
            // Nothing to solve: the form leaves without an answer, and the site says the check failed.
            finish(null);
            return;
        }
        var target = [];
        for (var i = 0; i < 8; i++) {
            target[i] = parseInt(data.challenge.substr(i * 8, 8), 16) | 0;
        }
        var max = parseInt(data.maxnumber, 10) || 1000000;
        var number = 0;
        // In slices of 40 ms, under the 50 ms past which a task makes a page slow to answer.
        var step = function () {
            var until = now() + 40;
            while (number <= max) {
                var hash = sha256(data.salt + number);
                if (hash[0] === target[0] && hash[1] === target[1] && hash[2] === target[2] && hash[3] === target[3]
                    && hash[4] === target[4] && hash[5] === target[5] && hash[6] === target[6] && hash[7] === target[7]) {
                    finish(number);
                    return;
                }
                number++;
                if ((number & 255) === 0 && now() > until) {
                    later(step);
                    return;
                }
            }
            finish(null);
        };
        step();
    };

    /* ---------- The forms ---------- */
    var formOf = function (node) {
        if (!(node instanceof Element)) {
            return null;
        }
        return node.form || node.closest('form');
    };
    var fieldOf = function (form) {
        if (!(form instanceof HTMLFormElement)) {
            return null;
        }
        var fields = document.querySelectorAll('input[name="pms_pow"][data-pms-pow]');
        for (var i = 0; i < fields.length; i++) {
            if (fields[i].form === form) {
                return fields[i];
            }
        }
        return null;
    };
    var ready = function (field) {
        return !!(field.pmsPow && field.pmsPow.done);
    };

    // The work starts as soon as the visitor turns to a form (a field focused, typed in, tapped).
    ['focusin', 'input', 'pointerdown'].forEach(function (type) {
        document.addEventListener(type, function (event) {
            var field = fieldOf(formOf(event.target));
            if (field) {
                solve(field);
            }
        }, true);
    });
    // A field that had the focus before this script ran (autofocus).
    var focused = fieldOf(formOf(document.activeElement));
    if (focused) {
        solve(focused);
    }

    // In the capture phase, before the scripts of the theme: a form sent before its answer is found waits for it,
    // then is sent again, with the button that sent it.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        var field = fieldOf(form);
        if (!field) {
            return;
        }
        var state = form.getAttribute('data-pms-pow-state');
        if (state === 'sent' || state === 'waiting' || !ready(field)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
        if (state === 'sent' || state === 'waiting' || ready(field)) {
            // Sent already (a double click), waiting already, or ready to go.
            return;
        }
        form.setAttribute('data-pms-pow-state', 'waiting');
        form.setAttribute('aria-busy', 'true');
        var submitter = event.submitter && event.submitter.form === form ? event.submitter : null;
        solve(field, function () {
            form.removeAttribute('data-pms-pow-state');
            form.removeAttribute('aria-busy');
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit(submitter);
                return;
            }
            // Browsers without requestSubmit(): the button that sent the form goes with it all the same.
            if (submitter && submitter.name) {
                var button = document.createElement('input');
                button.type = 'hidden';
                button.name = submitter.name;
                button.value = submitter.value;
                form.appendChild(button);
            }
            form.setAttribute('data-pms-pow-state', 'sent');
            HTMLFormElement.prototype.submit.call(form);
        });
    }, true);

    // The form has really left (no script stopped it): a second click does not send it again with the same answer,
    // which the site would refuse.
    window.addEventListener('submit', function (event) {
        if (!event.defaultPrevented && fieldOf(event.target)) {
            event.target.setAttribute('data-pms-pow-state', 'sent');
        }
    });

    // Forms sent by the scripts of the theme without a submit event (the comments of the default theme, by the
    // button .sendAjaxForm): the click waits for the answer, then is made again.
    document.addEventListener('click', function (event) {
        var button = event.target instanceof Element ? event.target.closest('.sendAjaxForm') : null;
        var field = button ? fieldOf(formOf(button)) : null;
        if (!field || ready(field)) {
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        if (button.getAttribute('data-pms-pow-state') === 'waiting') {
            return;
        }
        button.setAttribute('data-pms-pow-state', 'waiting');
        solve(field, function () {
            button.removeAttribute('data-pms-pow-state');
            button.click();
        });
    }, true);

    // A page shown again by the Back button can be sent again.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            document.querySelectorAll('[data-pms-pow-state]').forEach(function (node) {
                node.removeAttribute('data-pms-pow-state');
            });
        }
    });
})();
