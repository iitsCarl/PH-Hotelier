/**
 * PH Hotelier — Offline Philippine Address Autocomplete
 * Complete list of 82 Philippine provinces + Metro Manila (NCR),
 * major cities/municipalities mapped by province, and common PH ZIP codes.
 * Zero external API calls; works cleanly in Light & Dark mode.
 */
(function (window) {
    'use strict';

    var PH_PROVINCES = {
        'Metro Manila (NCR)': [
            ['Manila', '1000'], ['Quezon City', '1100'], ['Makati', '1200'], ['Taguig (BGC)', '1634'],
            ['Pasig', '1600'], ['Mandaluyong', '1550'], ['Pasay', '1300'], ['Parañaque', '1700'],
            ['Las Piñas', '1740'], ['Muntinlupa (Alabang)', '1780'], ['Marikina', '1800'],
            ['Caloocan', '1400'], ['Malabon', '1470'], ['Navotas', '1485'], ['Valenzuela', '1440'],
            ['San Juan', '1500'], ['Pateros', '1620']
        ],
        'Abra': [['Bangued', '2800'], ['Bucay', '2805'], ['Dolores', '2801'], ['Tayum', '2803']],
        'Agusan del Norte': [['Butuan City', '8600'], ['Cabadbaran', '8605'], ['Buenavista', '8601'], ['Nasipit', '8602']],
        'Agusan del Sur': [['Prosperidad', '8500'], ['Bayugan', '8502'], ['San Francisco', '8501'], ['Trento', '8505']],
        'Aklan': [['Kalibo', '5600'], ['Malay (Boracay)', '5608'], ['Caticlan', '5608'], ['Ibajay', '5613'], ['New Washington', '5610']],
        'Albay': [['Legazpi City', '4500'], ['Daraga', '4501'], ['Tabaco', '4511'], ['Ligao', '4504'], ['Camalig', '4502']],
        'Antique': [['San Jose de Buenavista', '5700'], ['Sibalom', '5713'], ['Culasi', '5708'], ['Tibiao', '5707']],
        'Apayao': [['Kabugao', '3809'], ['Luna', '3813'], ['Conner', '3807']],
        'Aurora': [['Baler', '3200'], ['Maria Aurora', '3202'], ['Casiguran', '3204'], ['Dingalan', '3207']],
        'Basilan': [['Isabela City', '7300'], ['Lamitan', '7302']],
        'Bataan': [['Balanga', '2100'], ['Mariveles', '2105'], ['Dinalupihan', '2110'], ['Orani', '2112'], ['Morong', '2108']],
        'Batanes': [['Basco', '3900'], ['Ivana', '3902'], ['Mahatao', '3901'], ['Sabtang', '3904']],
        'Batangas': [['Batangas City', '4200'], ['Lipa City', '4217'], ['Tanauan', '4232'], ['Nasugbu', '4231'], ['Talisay', '4220'], ['Santo Tomas', '4234'], ['Bauan', '4201'], ['Calatagan', '4215'], ['Mabini (Anilao)', '4202'], ['San Juan (Laiya)', '4226']],
        'Benguet': [['Baguio City', '2600'], ['La Trinidad', '2601'], ['Itogon', '2604'], ['Tuba', '2603']],
        'Biliran': [['Naval', '6560'], ['Caibiran', '6558'], ['Almeria', '6544']],
        'Bohol': [['Tagbilaran City', '6300'], ['Panglao', '6340'], ['Dauis', '6339'], ['Carmen (Chocolate Hills)', '6319'], ['Anda', '6311'], ['Loboc', '6316']],
        'Bukidnon': [['Malaybalay', '8700'], ['Valencia', '8709'], ['Manolo Fortich', '8703'], ['Maramag', '8714']],
        'Bulacan': [['Malolos', '3000'], ['Meycauayan', '3020'], ['San Jose del Monte', '3023'], ['Marilao', '3019'], ['Santa Maria', '3022'], ['Bocaue', '3018'], ['Baliwag', '3006'], ['Plaridel', '3004']],
        'Cagayan': [['Tuguegarao', '3500'], ['Aparri', '3515'], ['Santa Ana', '3514'], ['Lal-lo', '3509']],
        'Camarines Norte': [['Daet', '4600'], ['Mercedes', '4601'], ['Labo', '4604'], ['Jose Panganiban', '4606']],
        'Camarines Sur': [['Naga City', '4400'], ['Pili', '4418'], ['Iriga', '4431'], ['Caramoan', '4429'], ['Libmanan', '4407']],
        'Camiguin': [['Mambajao', '9100'], ['Catarman', '9104'], ['Mahinog', '9101']],
        'Capiz': [['Roxas City', '5800'], ['Panay', '5801'], ['Pontevedra', '5802']],
        'Catanduanes': [['Virac', '4800'], ['Baras', '4803'], ['Pandan', '4809']],
        'Cavite': [['Tagaytay City', '4120'], ['Bacoor', '4102'], ['Imus', '4103'], ['Dasmariñas', '4114'], ['Cavite City', '4100'], ['General Trias', '4107'], ['Silang', '4118'], ['Trece Martires', '4109'], ['Tanza', '4108'], ['Kawit', '4104']],
        'Cebu': [['Cebu City', '6000'], ['Lapu-Lapu (Mactan)', '6015'], ['Mandaue', '6014'], ['Talisay', '6045'], ['Moalboal', '6032'], ['Oslob', '6025'], ['Bantayan', '6052'], ['Danao', '6004'], ['Carcar', '6019']],
        'Cotabato': [['Kidapawan', '9400'], ['Midsayap', '9410'], ['Kabacan', '9407']],
        'Davao de Oro': [['Nabunturan', '8800'], ['Compostela', '8803'], ['Monkayo', '8805']],
        'Davao del Norte': [['Tagum City', '8100'], ['Panabo', '8105'], ['Samal Island (IGACOS)', '8119']],
        'Davao del Sur': [['Davao City', '8000'], ['Digos', '8002'], ['Santa Cruz', '8001']],
        'Davao Occidental': [['Malita', '8012'], ['Santa Maria', '8011']],
        'Davao Oriental': [['Mati City', '8200'], ['Baganga', '8204'], ['Governor Generoso', '8210']],
        'Dinagat Islands': [['San Jose', '8427'], ['Basilisa', '8413']],
        'Eastern Samar': [['Borongan', '6800'], ['Guiuan', '6809']],
        'Guimaras': [['Jordan', '5045'], ['Nueva Valencia', '5046'], ['Buenavista', '5044']],
        'Ifugao': [['Lagawe', '3600'], ['Banaue', '3601'], ['Kiangan', '3604']],
        'Ilocos Norte': [['Laoag City', '2900'], ['Batac', '2906'], ['Pagudpud', '2919'], ['Paoay', '2902']],
        'Ilocos Sur': [['Vigan City', '2700'], ['Candon', '2710'], ['Narvacan', '2704'], ['Bantay', '2727']],
        'Iloilo': [['Iloilo City', '5000'], ['Oton', '5020'], ['Passi', '5037'], ['Miagao', '5023'], ['Carles (Gigantes)', '5019']],
        'Isabela': [['Ilagan', '3300'], ['Cauayan', '3305'], ['Santiago', '3311'], ['Roxas', '3320']],
        'Kalinga': [['Tabuk', '3800'], ['Tinglayan', '3804']],
        'La Union': [['San Fernando', '2500'], ['San Juan (Elyu)', '2514'], ['Bauang', '2501'], ['Agoo', '2504']],
        'Laguna': [['Calamba', '4027'], ['Santa Rosa', '4026'], ['Biñan', '4024'], ['San Pedro', '4023'], ['Los Baños', '4030'], ['San Pablo', '4000'], ['Cabuyao', '4025'], ['Pagsanjan', '4008']],
        'Lanao del Norte': [['Iligan City', '9200'], ['Tubod', '9209']],
        'Lanao del Sur': [['Marawi City', '9700']],
        'Leyte': [['Tacloban City', '6500'], ['Ormoc', '6541'], ['Palo', '6501'], ['Baybay', '6521']],
        'Maguindanao del Norte': [['Cotabato City', '9600'], ['Datu Odin Sinsuat', '9601']],
        'Maguindanao del Sur': [['Buluan', '9616'], ['Shariff Aguak', '9608']],
        'Marinduque': [['Boac', '4900'], ['Santa Cruz', '4902'], ['Gasan', '4905']],
        'Masbate': [['Masbate City', '5400'], ['Aroroy', '5414']],
        'Misamis Occidental': [['Ozamiz', '7200'], ['Oroquieta', '7207'], ['Tangub', '7214']],
        'Misamis Oriental': [['Cagayan de Oro', '9000'], ['El Salvador', '9017'], ['Gingoog', '9014'], ['Opol', '9016']],
        'Mountain Province': [['Bontoc', '2616'], ['Sagada', '2619']],
        'Negros Occidental': [['Bacolod City', '6100'], ['Silay', '6116'], ['Talisay', '6115'], ['Sipalay', '6113'], ['Bago', '6101'], ['Kabankalan', '6111']],
        'Negros Oriental': [['Dumaguete City', '6200'], ['Bais', '6206'], ['Dauin', '6217'], ['Sibulan', '6201'], ['Valencia', '6215']],
        'Northern Samar': [['Catarman', '6400'], ['Laoang', '6411']],
        'Nueva Ecija': [['Cabanatuan', '3100'], ['San Jose City', '3121'], ['Palayan', '3132'], ['Gapan', '3105'], ['Science City of Muñoz', '3119']],
        'Nueva Vizcaya': [['Bayombong', '3700'], ['Solano', '3709']],
        'Occidental Mindoro': [['San Jose', '5100'], ['Mamburao', '5106'], ['Sablayan', '5104']],
        'Oriental Mindoro': [['Calapan', '5200'], ['Puerto Galera', '5203'], ['Pinamalayan', '5208']],
        'Palawan': [['Puerto Princesa', '5300'], ['El Nido', '5313'], ['Coron', '5316'], ['San Vicente (Port Barton)', '5309'], ['Busuanga', '5317']],
        'Pampanga': [['San Fernando', '2000'], ['Angeles City (Clark)', '2009'], ['Mabalacat', '2010'], ['Porac', '2008'], ['Guagua', '2003']],
        'Pangasinan': [['Dagupan City', '2400'], ['Alaminos (Hundred Islands)', '2404'], ['Urdaneta', '2428'], ['Lingayen', '2401'], ['Bolinao', '2406'], ['San Carlos', '2420']],
        'Quezon': [['Lucena City', '4301'], ['Tayabas', '4327'], ['Sariaya', '4322'], ['Candelaria', '4323'], ['Infanta', '4336'], ['Real', '4335']],
        'Quirino': [['Cabarroguis', '3400'], ['Diffun', '3401']],
        'Rizal': [['Antipolo', '1870'], ['Cainta', '1900'], ['Taytay', '1920'], ['Binangonan', '1940'], ['Angono', '1930'], ['Rodriguez (Montalban)', '1860'], ['San Mateo', '1850'], ['Tanay', '1980']],
        'Romblon': [['Romblon', '5500'], ['Odiongan', '5505'], ['San Agustin', '5501']],
        'Samar': [['Catbalogan', '6700'], ['Calbayog', '6710']],
        'Sarangani': [['Alabel', '9501'], ['Glan', '9517']],
        'Siquijor': [['Siquijor', '6225'], ['San Juan', '6227'], ['Larena', '6226']],
        'Sorsogon': [['Sorsogon City', '4700'], ['Donsol', '4715'], ['Matnog', '4708'], ['Bulusan', '4704']],
        'South Cotabato': [['General Santos City', '9500'], ['Koronadal', '9506'], ['Polomolok', '9504']],
        'Southern Leyte': [['Maasin', '6600'], ['Sogod', '6606']],
        'Sultan Kudarat': [['Isulan', '9805'], ['Tacurong', '9800']],
        'Sulu': [['Jolo', '7400']],
        'Surigao del Norte': [['Surigao City', '8400'], ['General Luna (Siargao)', '8419'], ['Dapa (Siargao)', '8417'], ['Del Carmen (Siargao)', '8418']],
        'Surigao del Sur': [['Tandag', '8300'], ['Bislig', '8311'], ['Hinatuan', '8310']],
        'Tarlac': [['Tarlac City', '2300'], ['Capas', '2315'], ['Concepcion', '2316']],
        'Tawi-Tawi': [['Bongao', '7500']],
        'Zambales': [['Olongapo', '2200'], ['Subic', '2209'], ['Iba', '2201'], ['San Antonio (Pundaquit)', '2206'], ['San Narciso (Liwliwa)', '2205'], ['Botolan', '2202']],
        'Zamboanga del Norte': [['Dipolog', '7100'], ['Dapitan', '7101']],
        'Zamboanga del Sur': [['Zamboanga City', '7000'], ['Pagadian', '7016']],
        'Zamboanga Sibugay': [['Ipil', '7001']]
    };

    var PROVINCE_LIST = Object.keys(PH_PROVINCES);

    function cssOnce() {
        if (document.getElementById('mr-ac-styles')) return;
        var st = document.createElement('style');
        st.id = 'mr-ac-styles';
        st.textContent =
            '.mr-ac-wrap{position:relative}' +
            '.mr-ac-menu{position:absolute;top:calc(100% + 4px);left:0;right:0;z-index:1065;' +
            'max-height:220px;overflow-y:auto;border-radius:.65rem;padding:.3rem;' +
            'background:var(--bs-body-bg,#1f2430);color:var(--bs-body-color,#f1f5f9);' +
            'border:1px solid var(--bs-border-color,rgba(148,163,184,.28));' +
            'box-shadow:0 12px 28px rgba(0,0,0,.32);display:none}' +
            '.mr-ac-menu.is-open{display:block}' +
            '.mr-ac-item{display:flex;align-items:center;justify-content:space-between;gap:.5rem;' +
            'padding:.45rem .65rem;border-radius:.45rem;font-size:.84rem;cursor:pointer}' +
            '.mr-ac-item:hover,.mr-ac-item.is-active{background:rgba(245,158,45,.18);color:#f59e2d}' +
            '.mr-ac-sub{font-size:.72rem;opacity:.68;font-family:ui-monospace,monospace}';
        document.head.appendChild(st);
    }

    function attachAutocomplete(input, getItems, onSelect) {
        if (!input || input.getAttribute('data-mr-ac') === '1') return;
        cssOnce();
        input.setAttribute('data-mr-ac', '1');
        input.setAttribute('autocomplete', 'off');

        var wrap = document.createElement('div');
        wrap.className = 'mr-ac-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var menu = document.createElement('div');
        menu.className = 'mr-ac-menu';
        menu.setAttribute('role', 'listbox');
        wrap.appendChild(menu);

        var items = [];
        var activeIdx = -1;

        function close() {
            menu.classList.remove('is-open');
            activeIdx = -1;
        }
        function choose(item) {
            input.value = item.value;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            close();
            if (typeof onSelect === 'function') onSelect(item);
        }
        function render() {
            var q = (input.value || '').trim().toLowerCase();
            var all = getItems() || [];
            items = q === '' ? all.slice(0, 30) : all.filter(function (it) {
                return it.label.toLowerCase().indexOf(q) !== -1;
            }).slice(0, 30);
            if (!items.length) {
                close();
                return;
            }
            menu.innerHTML = '';
            activeIdx = -1;
            items.forEach(function (it, idx) {
                var row = document.createElement('div');
                row.className = 'mr-ac-item';
                row.setAttribute('role', 'option');
                var lbl = document.createElement('span');
                lbl.textContent = it.label;
                row.appendChild(lbl);
                if (it.meta) {
                    var sub = document.createElement('span');
                    sub.className = 'mr-ac-sub';
                    sub.textContent = it.meta;
                    row.appendChild(sub);
                }
                row.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    choose(it);
                });
                row.addEventListener('mouseenter', function () {
                    activeIdx = idx;
                    paintActive();
                });
                menu.appendChild(row);
            });
            menu.classList.add('is-open');
        }
        function paintActive() {
            var children = menu.children;
            for (var i = 0; i < children.length; i++) {
                children[i].classList.toggle('is-active', i === activeIdx);
            }
            if (activeIdx >= 0 && children[activeIdx]) {
                children[activeIdx].scrollIntoView({ block: 'nearest' });
            }
        }

        input.addEventListener('focus', render);
        input.addEventListener('input', render);
        input.addEventListener('blur', function () { setTimeout(close, 120); });
        input.addEventListener('keydown', function (e) {
            if (!menu.classList.contains('is-open')) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeIdx = (activeIdx + 1) % items.length;
                paintActive();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeIdx = (activeIdx - 1 + items.length) % items.length;
                paintActive();
            } else if (e.key === 'Enter' && activeIdx >= 0 && items[activeIdx]) {
                e.preventDefault();
                choose(items[activeIdx]);
            } else if (e.key === 'Escape') {
                close();
            }
        });
    }

    function isPhilippines(val) {
        var v = (val || '').trim().toLowerCase();
        return v === 'philippines' || v === 'ph' || v === 'philippine';
    }

    function normName(s) {
        return String(s || '')
            .toLowerCase()
            .replace(/\s*\([^)]*\)/g, '')
            .replace(/^city of\s+/i, '')
            .replace(/\s+city$/i, '')
            .replace(/[^a-z0-9]/g, '');
    }

    function lookupZip(province, city) {
        var cityNorm = normName(city);
        if (!cityNorm) return '';
        var provNorm = normName(province);
        var keys = PROVINCE_LIST;
        if (provNorm) {
            var matchProv = PROVINCE_LIST.find(function (p) {
                return normName(p) === provNorm || p.toLowerCase() === String(province || '').trim().toLowerCase();
            });
            if (matchProv) keys = [matchProv];
        }
        for (var i = 0; i < keys.length; i++) {
            var list = PH_PROVINCES[keys[i]] || [];
            for (var j = 0; j < list.length; j++) {
                if (normName(list[j][0]) === cityNorm) {
                    return list[j][1] || '';
                }
            }
        }
        return '';
    }

    window.PHLocations = {
        provinces: PH_PROVINCES,
        provinceList: PROVINCE_LIST,
        isPhilippines: isPhilippines,
        lookupZip: lookupZip,
        attach: function (opts) {
            var countryEl = opts.country;
            var provinceEl = opts.province;
            var cityEl = opts.city;
            var zipEl = opts.postcode;
            var countries = opts.countries || ['Philippines'];
            var lastAutoZip = '';

            // Move Philippines to top of suggestions for fast reception entry.
            var sortedCountries = countries.slice();
            var phIdx = sortedCountries.findIndex(function (c) { return c.toLowerCase() === 'philippines'; });
            if (phIdx > 0) sortedCountries.splice(phIdx, 1);
            if (phIdx !== 0) sortedCountries.unshift('Philippines');

            function updateHints() {
                if (isPhilippines(countryEl.value)) {
                    provinceEl.placeholder = 'Search PH province (e.g. Metro Manila, Cebu)…';
                    cityEl.placeholder = provinceEl.value.trim() ? 'City in ' + provinceEl.value.trim() + '…' : 'Search PH city / municipality…';
                } else {
                    provinceEl.placeholder = 'Province / State';
                    cityEl.placeholder = 'City';
                }
            }

            attachAutocomplete(countryEl, function () {
                return sortedCountries.map(function (c) {
                    return { label: c, value: c, meta: c.toLowerCase() === 'philippines' ? 'PH' : '' };
                });
            }, function () {
                updateHints();
                if (isPhilippines(countryEl.value)) {
                    provinceEl.focus();
                }
            });

            attachAutocomplete(provinceEl, function () {
                if (!isPhilippines(countryEl.value)) return [];
                return PROVINCE_LIST.map(function (p) {
                    return { label: p, value: p, meta: PH_PROVINCES[p].length + ' cities' };
                });
            }, function () {
                updateHints();
                cityEl.focus();
            });

            attachAutocomplete(cityEl, function () {
                if (!isPhilippines(countryEl.value)) return [];
                var prov = (provinceEl.value || '').trim();
                var matchKey = PROVINCE_LIST.find(function (p) { return p.toLowerCase() === prov.toLowerCase(); });
                if (matchKey) {
                    return PH_PROVINCES[matchKey].map(function (pair) {
                        return { label: pair[0], value: pair[0], meta: pair[1], zip: pair[1], province: matchKey };
                    });
                }
                // No province picked yet -> search across all PH cities and auto-fill province too!
                var out = [];
                PROVINCE_LIST.forEach(function (p) {
                    PH_PROVINCES[p].forEach(function (pair) {
                        out.push({ label: pair[0], value: pair[0], meta: p + ' · ' + pair[1], zip: pair[1], province: p });
                    });
                });
                return out;
            }, function (item) {
                if (item.province && !provinceEl.value.trim()) {
                    provinceEl.value = item.province;
                }
                if (zipEl && item.zip && (!zipEl.value.trim() || zipEl.value.trim() === lastAutoZip)) {
                    zipEl.value = item.zip;
                    lastAutoZip = item.zip;
                }
                updateHints();
            });

            countryEl.addEventListener('change', updateHints);
            provinceEl.addEventListener('change', updateHints);
            updateHints();
        }
    };
})(window);
