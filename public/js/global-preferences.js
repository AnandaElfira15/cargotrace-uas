/* Global display preferences: country, display currency and localized clock. */
(function () {
  'use strict';
  var COUNTRY_KEY = 'cargotrace_country';
  var CURRENCY_KEY = 'cargotrace_currency';
  var TIMEZONE_KEY = 'cargotrace_timezone';
  var zones = {
    GLOBAL: ['UTC', 'USD'], ID: ['Asia/Jakarta', 'IDR'], SG: ['Asia/Singapore', 'SGD'],
    MY: ['Asia/Kuala_Lumpur', 'MYR'], TH: ['Asia/Bangkok', 'THB'], JP: ['Asia/Tokyo', 'JPY'],
    CN: ['Asia/Shanghai', 'CNY'], KR: ['Asia/Seoul', 'KRW'], AE: ['Asia/Dubai', 'AED'],
    GB: ['Europe/London', 'GBP'], NL: ['Europe/Amsterdam', 'EUR'], DE: ['Europe/Berlin', 'EUR'],
    FR: ['Europe/Paris', 'EUR'], US: ['America/Los_Angeles', 'USD'], CA: ['America/Toronto', 'CAD'],
    AU: ['Australia/Sydney', 'AUD'], ZA: ['Africa/Johannesburg', 'ZAR'], BR: ['America/Sao_Paulo', 'BRL'],
    IN: ['Asia/Kolkata', 'INR'], MX: ['America/Mexico_City', 'MXN'], CL: ['America/Santiago', 'CLP']
  };
  function read(key, fallback) { try { return localStorage.getItem(key) || fallback; } catch (e) { return fallback; } }
  function write(key, value) { try { localStorage.setItem(key, value); } catch (e) {} }
  function init() {
    var country = document.getElementById('global-country');
    var currency = document.getElementById('global-currency');
    var clock = document.getElementById('global-clock');
    if (!country || !currency || !clock) return;
    country.value = read(COUNTRY_KEY, 'GLOBAL');
    if (!zones[country.value]) country.value = 'GLOBAL';
    currency.value = read(CURRENCY_KEY, zones[country.value][1]);
    if (!Array.prototype.some.call(currency.options, function (o) { return o.value === currency.value; })) currency.value = 'USD';
    var timezone = read(TIMEZONE_KEY, zones[country.value][0]);

    function tick() {
      try {
        var now = new Date();
        var time = new Intl.DateTimeFormat('en-GB', { timeZone: timezone, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }).format(now);
        var date = new Intl.DateTimeFormat('en-GB', { timeZone: timezone, weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' }).format(now);
        clock.textContent = date + ' · ' + time + ' · ' + timezone;
      } catch (e) { clock.textContent = 'UTC · ' + new Date().toISOString().slice(11, 19); }
    }
    country.addEventListener('change', function () {
      var prefs = zones[country.value] || zones.GLOBAL;
      timezone = prefs[0];
      currency.value = Array.prototype.some.call(currency.options, function (o) { return o.value === prefs[1]; }) ? prefs[1] : 'USD';
      write(COUNTRY_KEY, country.value); write(CURRENCY_KEY, currency.value); write(TIMEZONE_KEY, timezone);
      window.dispatchEvent(new CustomEvent('cargotrace:country-change', { detail: { country: country.value } })); tick();
    });
    currency.addEventListener('change', function () { write(CURRENCY_KEY, currency.value); });
    write(COUNTRY_KEY, country.value); write(CURRENCY_KEY, currency.value); write(TIMEZONE_KEY, timezone);
    tick(); window.setInterval(tick, 1000);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
