/* Cascading Country -> Province/State -> City/Municipality -> Barangay/District
 * Uses bundled locations.json (offline-ready) + optional live PSGC API enrichment
 * for all 82 Philippine provinces, 1,634 cities/municipalities, and 42,046 barangays.
 */
(function () {
    'use strict';

    var DATA_URL = '/extensions/multiresorts/data/locations.json';
    var PSGC_API = 'https://psgc.gitlab.io/api';
    var locationsData = null;
    var dataPromise = null;
    var psgcProvincesCache = null;
    var psgcCitiesCache = {};
    var psgcBarangaysCache = {};

    function loadLocations() {
        if (locationsData) {
            return Promise.resolve(locationsData);
        }
        if (dataPromise) {
            return dataPromise;
        }
        dataPromise = window.fetch(DATA_URL, { credentials: 'same-origin' })
            .then(function (res) { return res.ok ? res.json() : {}; })
            .then(function (json) {
                locationsData = json || {};
                return locationsData;
            })
            .catch(function () {
                locationsData = {};
                return locationsData;
            });
        return dataPromise;
    }

    function fetchJsonTimeout(url, ms) {
        if (!window.fetch) {
            return Promise.reject(new Error('no fetch'));
        }
        return new Promise(function (resolve, reject) {
            var done = false;
            var timer = window.setTimeout(function () {
                if (!done) {
                    done = true;
                    reject(new Error('timeout'));
                }
            }, ms || 4000);
            window.fetch(url)
                .then(function (res) {
                    if (!res.ok) {
                        throw new Error('HTTP ' + res.status);
                    }
                    return res.json();
                })
                .then(function (data) {
                    if (!done) {
                        done = true;
                        window.clearTimeout(timer);
                        resolve(data);
                    }
                })
                .catch(function (err) {
                    if (!done) {
                        done = true;
                        window.clearTimeout(timer);
                        reject(err);
                    }
                });
        });
    }

    function loadPsgcProvinces() {
        if (psgcProvincesCache) {
            return Promise.resolve(psgcProvincesCache);
        }
        try {
            var stored = window.sessionStorage.getItem('mr_psgc_provinces');
            if (stored) {
                psgcProvincesCache = JSON.parse(stored);
                return Promise.resolve(psgcProvincesCache);
            }
        } catch (e) {}

        return fetchJsonTimeout(PSGC_API + '/provinces/', 4000)
            .then(function (list) {
                if (!Array.isArray(list)) {
                    return null;
                }
                var map = {};
                list.forEach(function (item) {
                    if (item && item.name && item.code) {
                        map[item.name.trim()] = item.code;
                    }
                });
                map['Metro Manila (NCR)'] = 'NCR';
                psgcProvincesCache = map;
                try { window.sessionStorage.setItem('mr_psgc_provinces', JSON.stringify(map)); } catch (e) {}
                return map;
            })
            .catch(function () { return null; });
    }

    function normName(s) {
        return String(s || '')
            .toLowerCase()
            .replace(/\([^)]*\)/g, ' ')
            .replace(/\bcity of\s+/i, '')
            .replace(/\s+city\b/i, '')
            .replace(/[^a-z0-9]/g, '');
    }

    function findBundledBarangays(countryData, cityName) {
        if (!countryData || !countryData.barangays || !cityName) {
            return null;
        }
        if (countryData.barangays[cityName]) {
            return countryData.barangays[cityName];
        }
        var target = normName(cityName);
        var keys = Object.keys(countryData.barangays);
        for (var i = 0; i < keys.length; i++) {
            if (normName(keys[i]) === target) {
                return countryData.barangays[keys[i]];
            }
        }
        return null;
    }

    function loadPsgcCities(provinceName) {
        if (psgcCitiesCache[provinceName]) {
            return Promise.resolve(psgcCitiesCache[provinceName]);
        }
        return loadPsgcProvinces().then(function (provMap) {
            if (!provMap) {
                return null;
            }
            var code = provMap[provinceName];
            if (!code) {
                var target = normName(provinceName);
                Object.keys(provMap).some(function (k) {
                    if (normName(k) === target) {
                        code = provMap[k];
                        return true;
                    }
                    return false;
                });
            }
            if (!code) {
                return null;
            }
            var endpoint = code === 'NCR'
                ? PSGC_API + '/regions/130000000/cities-municipalities/'
                : PSGC_API + '/provinces/' + encodeURIComponent(code) + '/cities-municipalities/';
            return fetchJsonTimeout(endpoint, 4000).then(function (list) {
                if (!Array.isArray(list)) {
                    return null;
                }
                var result = list.map(function (item) {
                    return { name: String(item.name || '').trim(), rawName: item.name, code: item.code };
                }).sort(function (a, b) {
                    return a.name.localeCompare(b.name);
                });
                psgcCitiesCache[provinceName] = result;
                return result;
            }).catch(function () { return null; });
        });
    }

    function loadPsgcBarangays(cityCode) {
        if (!cityCode) {
            return Promise.resolve(null);
        }
        if (psgcBarangaysCache[cityCode]) {
            return Promise.resolve(psgcBarangaysCache[cityCode]);
        }
        return fetchJsonTimeout(PSGC_API + '/cities-municipalities/' + encodeURIComponent(cityCode) + '/barangays/', 4500)
            .then(function (list) {
                if (!Array.isArray(list)) {
                    return null;
                }
                var names = list.map(function (item) { return String(item.name || '').trim(); })
                    .filter(Boolean)
                    .sort(function (a, b) { return a.localeCompare(b); });
                psgcBarangaysCache[cityCode] = names;
                return names;
            })
            .catch(function () { return null; });
    }

    function getFieldWrapper(el) {
        return el ? el.closest('[data-mr-loc-field]') : null;
    }

    function setLabelText(fieldEl, text) {
        var wrap = getFieldWrapper(fieldEl);
        if (!wrap) {
            return;
        }
        var label = wrap.querySelector('label.form-label');
        if (label) {
            var star = label.querySelector('.text-danger');
            label.textContent = text;
            if (star) {
                label.appendChild(document.createTextNode(' '));
                label.appendChild(star);
            }
        }
    }

    function showAsSelect(fieldWrap, options, placeholder, selectedValue, onChange) {
        var textInput = fieldWrap.querySelector('input[data-mr-loc-input]');
        var selectEl = fieldWrap.querySelector('select[data-mr-loc-select]');
        var name = textInput ? textInput.name : (selectEl ? selectEl.name : '');
        var id = textInput ? textInput.id : (selectEl ? selectEl.id : '');

        if (textInput) {
            textInput.removeAttribute('name');
            textInput.hidden = true;
            textInput.disabled = true;
        }

        if (!selectEl) {
            selectEl = document.createElement('select');
            selectEl.className = 'form-select';
            selectEl.setAttribute('data-mr-loc-select', '');
            if (id) {
                selectEl.id = id + '-select';
            }
            fieldWrap.appendChild(selectEl);
        }
        selectEl.name = name;
        selectEl.hidden = false;
        selectEl.disabled = false;

        var customWrap = selectEl.closest('.mr-select, .gl-select');
        if (customWrap) {
            customWrap.hidden = false;
        }

        var prevVal = selectedValue !== undefined ? selectedValue : selectEl.value;
        selectEl.innerHTML = '';

        var emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.textContent = placeholder;
        selectEl.appendChild(emptyOpt);

        var matched = false;
        options.forEach(function (item) {
            var val = typeof item === 'string' ? item : item.name;
            var opt = document.createElement('option');
            opt.value = val;
            opt.textContent = val;
            if (typeof item === 'object' && item.code) {
                opt.dataset.code = item.code;
            }
            if (prevVal && (val.toLowerCase() === prevVal.toLowerCase() || normName(val) === normName(prevVal))) {
                opt.selected = true;
                opt.defaultSelected = true;
                matched = true;
            }
            selectEl.appendChild(opt);
        });

        if (!matched && prevVal) {
            emptyOpt.selected = true;
            emptyOpt.defaultSelected = true;
        }

        selectEl.onchange = onChange || null;

        // Explicitly notify custom dropdown enhancers (e.g. greenleaf-select.js) cleanly
        try {
            selectEl.dispatchEvent(new Event('gl:sync'));
        } catch (e) {}

        if (window.mrSyncDropdowns) {
            window.mrSyncDropdowns(fieldWrap);
        }
        return selectEl;
    }

    function showAsInput(fieldWrap, placeholder, value) {
        var selectEl = fieldWrap.querySelector('select[data-mr-loc-select]');
        var textInput = fieldWrap.querySelector('input[data-mr-loc-input]');
        var name = (textInput && textInput.dataset.mrOrigName) || (selectEl ? selectEl.name : '');

        if (selectEl) {
            selectEl.removeAttribute('name');
            selectEl.hidden = true;
            selectEl.disabled = true;
            var customWrap = selectEl.closest('.mr-select, .gl-select');
            if (customWrap) {
                customWrap.hidden = true;
            }
        }
        if (textInput) {
            textInput.name = name;
            textInput.hidden = false;
            textInput.disabled = false;
            textInput.placeholder = placeholder || '';
            if (value !== undefined && textInput.value === '') {
                textInput.value = value;
            }
        }
        return textInput;
    }

    function initGroup(group) {
        var countrySel = group.querySelector('select[name="country"]');
        var provWrap = group.querySelector('[data-mr-loc-field="province"]');
        var cityWrap = group.querySelector('[data-mr-loc-field="city"]');
        var brgyWrap = group.querySelector('[data-mr-loc-field="barangay"]');
        if (!countrySel || !provWrap || !cityWrap) {
            return;
        }

        var cityInput = cityWrap.querySelector('input[data-mr-loc-input]');
        var provInput = provWrap.querySelector('input[data-mr-loc-input]');
        var brgyInput = brgyWrap ? brgyWrap.querySelector('input[data-mr-loc-input]') : null;
        var zipInput = group.querySelector('input[name="postcode"]');
        var addrInput = group.querySelector('input[name="address"], textarea[name="address"]');
        var lastAutoZip = '';

        // If city came pre-filled as "City, Province" and province is blank, split them for the dropdowns.
        if (cityInput && provInput && !provInput.value.trim() && cityInput.value.indexOf(',') !== -1) {
            var splitParts = cityInput.value.split(',');
            cityInput.value = (splitParts.shift() || '').trim();
            provInput.value = splitParts.join(',').trim();
        }

        function maybeFillZip(countryName, provinceName, cityName) {
            if (!zipInput || !window.PHLocations || !window.PHLocations.lookupZip) {
                return;
            }
            if (String(countryName || '').toLowerCase() !== 'philippines') {
                return;
            }
            var zip = window.PHLocations.lookupZip(provinceName, cityName);
            if (zip && (!zipInput.value.trim() || zipInput.value.trim() === lastAutoZip)) {
                zipInput.value = zip;
                lastAutoZip = zip;
                zipInput.dispatchEvent(new Event('input', { bubbles: true }));
                zipInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        [provInput, cityInput, brgyInput].forEach(function (inp) {
            if (inp && inp.name) {
                inp.dataset.mrOrigName = inp.name;
            }
        });

        var currentCityCodeMap = {};

        function getActiveValue(wrap) {
            var sel = wrap.querySelector('select[data-mr-loc-select]');
            if (sel && !sel.disabled && !sel.hidden) {
                return sel.value || '';
            }
            var inp = wrap.querySelector('input[data-mr-loc-input]');
            return inp ? (inp.value || '') : '';
        }

        function setLabels(countryName, countryData) {
            var labels = (countryData && countryData.labels) || {
                province: 'Province / State',
                city: 'City',
                barangay: 'Barangay / District'
            };
            setLabelText(provWrap.querySelector('label'), labels.province);
            setLabelText(cityWrap.querySelector('label'), labels.city);
            if (brgyWrap) {
                setLabelText(brgyWrap.querySelector('label'), labels.barangay);
            }
        }

        function setHint(wrap, text) {
            if (!wrap) {
                return;
            }
            var hint = wrap.querySelector('.mr-loc-hint');
            if (!text) {
                if (hint) {
                    hint.remove();
                }
                return;
            }
            if (!hint) {
                hint = document.createElement('small');
                hint.className = 'mr-loc-hint text-muted d-block mt-1';
                wrap.appendChild(hint);
            }
            hint.textContent = text;
        }

        function handleBarangays(countryName, countryData, cityName, initialVal) {
            if (!brgyWrap) {
                return;
            }
            var isPH = countryName.toLowerCase() === 'philippines';
            var bundled = findBundledBarangays(countryData, cityName);
            if (!cityName) {
                if (isPH) {
                    showAsSelect(brgyWrap, [], 'Select city first', '', null);
                } else {
                    showAsInput(brgyWrap, 'District / suburb (optional)');
                }
                setHint(brgyWrap, '');
                return;
            }

            if (bundled && bundled.length) {
                showAsSelect(brgyWrap, bundled, 'Select barangay', initialVal);
                setHint(brgyWrap, '');
            } else if (!isPH) {
                showAsInput(brgyWrap, 'District / suburb (optional)');
                setHint(brgyWrap, '');
                return;
            } else {
                showAsInput(brgyWrap, 'Loading barangays...');
            }

            if (isPH) {
                var code = currentCityCodeMap[normName(cityName)] || '';
                if (!code) {
                    if (!bundled) {
                        showAsInput(brgyWrap, 'Enter barangay');
                    }
                    return;
                }
                loadPsgcBarangays(code).then(function (liveList) {
                    if (getActiveValue(cityWrap) !== cityName) {
                        return;
                    }
                    if (liveList && liveList.length) {
                        var keep = initialVal || getActiveValue(brgyWrap);
                        showAsSelect(brgyWrap, liveList, 'Select barangay', keep);
                        setHint(brgyWrap, '');
                    } else if (!bundled) {
                        showAsInput(brgyWrap, 'Enter barangay');
                    }
                });
            }
        }

        function handleCities(countryName, countryData, provinceName, initialCity, initialBrgy) {
            var isPH = countryName.toLowerCase() === 'philippines';
            var bundled = (countryData && countryData.provinces && countryData.provinces[provinceName]) || null;
            currentCityCodeMap = {};

            if (!provinceName) {
                if (countryData && countryData.provinces) {
                    showAsSelect(cityWrap, [], isPH ? 'Select province first' : 'Select state/province first', '', null);
                } else {
                    showAsInput(cityWrap, 'City');
                }
                handleBarangays(countryName, countryData, '', '');
                return;
            }

            if (bundled && bundled.length) {
                var initialCitySel = showAsSelect(cityWrap, bundled, isPH ? 'Select city / municipality' : 'Select city', initialCity, function () {
                    maybeFillZip(countryName, provinceName, this.value);
                    handleBarangays(countryName, countryData, this.value, '');
                });
                if (initialCitySel && initialCitySel.value) {
                    maybeFillZip(countryName, provinceName, initialCitySel.value);
                    handleBarangays(countryName, countryData, initialCitySel.value, initialBrgy);
                } else if (initialCity) {
                    maybeFillZip(countryName, provinceName, initialCity);
                }
            } else {
                showAsInput(cityWrap, 'City');
            }

            if (isPH) {
                loadPsgcCities(provinceName).then(function (liveCities) {
                    if (getActiveValue(provWrap) !== provinceName) {
                        return;
                    }
                    if (liveCities && liveCities.length) {
                        liveCities.forEach(function (c) {
                            currentCityCodeMap[normName(c.name)] = c.code;
                            currentCityCodeMap[normName(c.rawName)] = c.code;
                        });
                        var keepCity = initialCity || getActiveValue(cityWrap);
                        var citySelect = showAsSelect(cityWrap, liveCities, 'Select city / municipality', keepCity, function () {
                            maybeFillZip(countryName, provinceName, this.value);
                            handleBarangays(countryName, countryData, this.value, '');
                        });
                        if (citySelect && citySelect.value) {
                            maybeFillZip(countryName, provinceName, citySelect.value);
                            handleBarangays(countryName, countryData, citySelect.value, initialBrgy);
                        } else {
                            handleBarangays(countryName, countryData, '', '');
                        }
                    } else if (bundled && initialCity) {
                        handleBarangays(countryName, countryData, initialCity, initialBrgy);
                    }
                });
            } else {
                handleBarangays(countryName, countryData, initialCity || '', initialBrgy || '');
            }
        }

        function applyCountry(initialLoad) {
            var countryName = (countrySel.value || '').trim();
            loadLocations().then(function (all) {
                var countryData = all[countryName] || null;
                setLabels(countryName, countryData);

                var initProv = initialLoad ? getActiveValue(provWrap) : '';
                var initCity = initialLoad ? getActiveValue(cityWrap) : '';
                var initBrgy = (initialLoad && brgyWrap) ? getActiveValue(brgyWrap) : '';

                // Recover saved province & barangay merged into the address field (e.g. "..., Brgy. Apopong, South Cotabato")
                if (initialLoad && countryData && countryData.provinces && addrInput && addrInput.value.trim()) {
                    var addrParts = addrInput.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
                    var provKeys = Object.keys(countryData.provinces);
                    if (!initProv) {
                        for (var pi = addrParts.length - 1; pi >= 0; pi--) {
                            var segNorm = normName(addrParts[pi]);
                            var matchedProv = provKeys.find(function (pk) { return normName(pk) === segNorm; });
                            if (matchedProv) {
                                initProv = matchedProv;
                                break;
                            }
                        }
                    }
                    if (!initBrgy) {
                        for (var bi = addrParts.length - 1; bi >= 0; bi--) {
                            var brgyMatch = /^(?:brgy\.?|barangay)\s+(.+)$/i.exec(addrParts[bi]);
                            if (brgyMatch && brgyMatch[1]) {
                                initBrgy = brgyMatch[1].trim();
                                break;
                            }
                        }
                    }
                }

                // Fallback: if city is saved (e.g. "General Santos City") and province is still empty, infer province from bundled map
                if (initialLoad && !initProv && initCity && countryData && countryData.provinces) {
                    var targetCityNorm = normName(initCity);
                    var allProvs = Object.keys(countryData.provinces);
                    for (var k = 0; k < allProvs.length; k++) {
                        var pName = allProvs[k];
                        var pCities = countryData.provinces[pName] || [];
                        var hasCity = pCities.some(function (cn) {
                            var cStr = typeof cn === 'string' ? cn : (cn && cn.name) || '';
                            return normName(cStr) === targetCityNorm;
                        });
                        if (hasCity) {
                            initProv = pName;
                            break;
                        }
                    }
                }

                // Fallback: if city is empty while barangay / postcode / address are saved, infer city inside the province
                if (initialLoad && !initCity && initProv && countryData && countryData.provinces) {
                    var provCityList = countryData.provinces[initProv] || [];

                    // 1. Match saved barangay against bundled barangays map (e.g. "Apopong" -> "General Santos City")
                    if (!initCity && initBrgy && countryData.barangays) {
                        var brgyTarget = normName(initBrgy);
                        for (var bi2 = 0; bi2 < provCityList.length; bi2++) {
                            var cCand = provCityList[bi2];
                            var cName = typeof cCand === 'string' ? cCand : (cCand && cCand.name) || '';
                            var cBrgys = findBundledBarangays(countryData, cName) || [];
                            if (cBrgys.some(function (b) { return normName(b) === brgyTarget; })) {
                                initCity = cName;
                                break;
                            }
                        }
                    }

                    // 2. Match saved postcode (e.g. "9500" -> "General Santos City")
                    if (!initCity && zipInput && zipInput.value.trim() && window.PHLocations && window.PHLocations.lookupZip) {
                        var savedZip = zipInput.value.trim();
                        for (var zi = 0; zi < provCityList.length; zi++) {
                            var zCand = provCityList[zi];
                            var zCity = typeof zCand === 'string' ? zCand : (zCand && zCand.name) || '';
                            if (String(window.PHLocations.lookupZip(initProv, zCity) || '') === savedZip) {
                                initCity = zCity;
                                break;
                            }
                        }
                    }

                    // 3. Match any comma-separated segment of address against city list
                    if (!initCity && addrInput && addrInput.value.trim()) {
                        var aSegs = addrInput.value.split(',').map(function (s) { return normName(s); }).filter(Boolean);
                        for (var ci = 0; ci < provCityList.length; ci++) {
                            var aCand = provCityList[ci];
                            var aCity = typeof aCand === 'string' ? aCand : (aCand && aCand.name) || '';
                            if (aSegs.indexOf(normName(aCity)) !== -1) {
                                initCity = aCity;
                                break;
                            }
                        }
                    }
                }

                if (countryData && countryData.provinces) {
                    var provinces = Object.keys(countryData.provinces).sort(function (a, b) {
                        return a.localeCompare(b);
                    });
                    var placeholder = countryName.toLowerCase() === 'philippines'
                        ? 'Select province'
                        : 'Select ' + ((countryData.labels && countryData.labels.province) || 'province / state').toLowerCase();
                    var provSelect = showAsSelect(provWrap, provinces, placeholder, initProv, function () {
                        handleCities(countryName, countryData, this.value, '', '');
                    });
                    handleCities(countryName, countryData, provSelect.value, initCity, initBrgy);
                } else {
                    showAsInput(provWrap, 'Province / State', initProv);
                    showAsInput(cityWrap, 'City', initCity);
                    if (brgyWrap) {
                        showAsInput(brgyWrap, 'Barangay / District (optional)', initBrgy);
                        setHint(brgyWrap, '');
                    }
                }
            });
        }

        countrySel.addEventListener('change', function () {
            applyCountry(false);
        });

        applyCountry(true);
    }

    function boot() {
        document.querySelectorAll('[data-mr-location-group]').forEach(initGroup);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
