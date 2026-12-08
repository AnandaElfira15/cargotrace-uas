/* CargoTrace global display preferences */
(function () {
    'use strict';

    var COUNTRY_KEY = 'cargotrace_country';
    var CURRENCY_KEY = 'cargotrace_currency';
    var TIMEZONE_KEY = 'cargotrace_timezone';
    var LANG_KEY = 'cargotrace_lang';

    var zones = {
        GLOBAL: ['UTC', 'USD'],
        ID: ['Asia/Jakarta', 'IDR'],
        SG: ['Asia/Singapore', 'SGD'],
        MY: ['Asia/Kuala_Lumpur', 'MYR'],
        TH: ['Asia/Bangkok', 'THB'],
        JP: ['Asia/Tokyo', 'JPY'],
        CN: ['Asia/Shanghai', 'CNY'],
        KR: ['Asia/Seoul', 'KRW'],
        AE: ['Asia/Dubai', 'AED'],
        GB: ['Europe/London', 'GBP'],
        NL: ['Europe/Amsterdam', 'EUR'],
        DE: ['Europe/Berlin', 'EUR'],
        FR: ['Europe/Paris', 'EUR'],
        US: ['America/Los_Angeles', 'USD'],
        CA: ['America/Toronto', 'CAD'],
        AU: ['Australia/Sydney', 'AUD'],
        ZA: ['Africa/Johannesburg', 'ZAR'],
        BR: ['America/Sao_Paulo', 'BRL'],
        IN: ['Asia/Kolkata', 'INR'],
        MX: ['America/Mexico_City', 'MXN'],
        CL: ['America/Santiago', 'CLP']
    };

    function read(key, fallback) {
        try {
            return localStorage.getItem(key) || fallback;
        } catch (e) {
            return fallback;
        }
    }

    function write(key, value) {
        try {
            localStorage.setItem(key, value);
        } catch (e) {
            // Storage may be unavailable.
        }
    }

    function hasOption(select, value) {
        return Array.prototype.some.call(select.options, function (option) {
            return option.value === value;
        });
    }

    function init() {
        var country = document.getElementById('global-country');
        var currency = document.getElementById('global-currency');
        var clock = document.getElementById('global-clock');

        if (!country || !currency || !clock) return;

        var savedCountry = read(COUNTRY_KEY, 'GLOBAL');
        country.value = zones[savedCountry] ? savedCountry : 'GLOBAL';

        var defaults = zones[country.value];
        var savedCurrency = read(CURRENCY_KEY, defaults[1]);

        currency.value = hasOption(currency, savedCurrency)
            ? savedCurrency
            : defaults[1];

        var timezone = read(TIMEZONE_KEY, defaults[0]);

        function updateClock() {
            var lang = read(LANG_KEY, 'en') === 'id' ? 'id-ID' : 'en-GB';
            var now = new Date();

            try {
                var date = new Intl.DateTimeFormat(lang, {
                    timeZone: timezone,
                    weekday: 'short',
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                }).format(now);

                var time = new Intl.DateTimeFormat(lang, {
                    timeZone: timezone,
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                }).format(now);

                clock.textContent = date + ' | ' + time + ' | ' + timezone;
            } catch (e) {
                timezone = 'UTC';
                clock.textContent = 'UTC | ' + now.toISOString().slice(11, 19);
            }
        }

        country.addEventListener('change', function () {
            var selected = zones[country.value] || zones.GLOBAL;

            timezone = selected[0];
            currency.value = hasOption(currency, selected[1])
                ? selected[1]
                : 'USD';

            write(COUNTRY_KEY, country.value);
            write(CURRENCY_KEY, currency.value);
            write(TIMEZONE_KEY, timezone);

            window.dispatchEvent(new CustomEvent('cargotrace:country-change', {
                detail: {
                    country: country.value,
                    currency: currency.value,
                    timezone: timezone
                }
            }));

            updateClock();
        });

        currency.addEventListener('change', function () {
            write(CURRENCY_KEY, currency.value);

            window.dispatchEvent(new CustomEvent('cargotrace:currency-change', {
                detail: { currency: currency.value }
            }));
        });

        write(COUNTRY_KEY, country.value);
        write(CURRENCY_KEY, currency.value);
        write(TIMEZONE_KEY, timezone);

        updateClock();
        window.setInterval(updateClock, 1000);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();