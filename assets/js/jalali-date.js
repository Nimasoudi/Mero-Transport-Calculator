(function () {
    'use strict';
    var DAY = 86400000;
    var faFormatter = new Intl.DateTimeFormat('en-u-ca-persian-nu-latn', { year: 'numeric', month: 'numeric', day: 'numeric', timeZone: 'UTC' });
    var faMonth = new Intl.DateTimeFormat('fa-IR-u-ca-persian', { year: 'numeric', month: 'long', timeZone: 'UTC' });
    var faGregorianMonth = new Intl.DateTimeFormat('fa-IR-u-ca-gregory', { year: 'numeric', month: 'long', timeZone: 'UTC' });
    var digitFa = new Intl.NumberFormat('fa-IR', { useGrouping: false });
    function faDigits(value) { return String(value).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[Number(d)]; }); }
    function iso(date) {
        return date.getUTCFullYear() + '-' + String(date.getUTCMonth() + 1).padStart(2, '0') + '-' + String(date.getUTCDate()).padStart(2, '0');
    }
    function dateFromIso(value) {
        var m = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (!m) return null;
        var d = new Date(Date.UTC(Number(m[1]), Number(m[2]) - 1, Number(m[3]), 12));
        return iso(d) === value ? d : null;
    }
    function jalaliParts(date) {
        var out = {};
        faFormatter.formatToParts(date).forEach(function (p) {
            if (p.type === 'year' || p.type === 'month' || p.type === 'day') out[p.type] = Number(p.value);
        });
        return out;
    }
    function jalaliToDate(year, month, day) {
        if (!Number.isInteger(year) || !Number.isInteger(month) || !Number.isInteger(day) || month < 1 || month > 12 || day < 1 || day > 31) return null;
        var start = Date.UTC(year + 621, 0, 1, 12);
        var end = Date.UTC(year + 623, 0, 1, 12);
        for (var stamp = start; stamp < end; stamp += DAY) {
            var date = new Date(stamp);
            var p = jalaliParts(date);
            if (p.year === year && p.month === month && p.day === day) return date;
        }
        return null;
    }
    function normalizeDigits(value) {
        return String(value).replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
            .replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); });
    }
    function localTodayIso() {
        var d = new Date();
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
    function parse(value, language, minimumIso) {
        var normalized = normalizeDigits(value).trim();
        var m;
        if ((m = normalized.match(/^(\d{4})-(\d{2})-(\d{2})$/))) {
            var direct = dateFromIso(normalized);
            return direct && (!minimumIso || normalized >= minimumIso) ? normalized : null;
        }
        if (language === 'fa-gregorian') {
            m = normalized.match(/^(\d{4})[\/-](\d{1,2})[\/-](\d{1,2})$/);
            if (!m) return null;
            var faGregorian = m[1] + '-' + String(m[2]).padStart(2, '0') + '-' + String(m[3]).padStart(2, '0');
            return dateFromIso(faGregorian) && (!minimumIso || faGregorian >= minimumIso) ? faGregorian : null;
        }
        if (language === 'fa') {
            m = normalized.match(/^(\d{4})[\/-](\d{1,2})[\/-](\d{1,2})$/);
            if (!m) return null;
            var jalali = jalaliToDate(Number(m[1]), Number(m[2]), Number(m[3]));
            if (!jalali) return null;
            var jalaliIso = iso(jalali);
            return !minimumIso || jalaliIso >= minimumIso ? jalaliIso : null;
        }
        if (language === 'de') {
            m = normalized.match(/^(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{4})$/);
            if (!m) return null;
            var de = m[3] + '-' + String(m[2]).padStart(2, '0') + '-' + String(m[1]).padStart(2, '0');
            return dateFromIso(de) && (!minimumIso || de >= minimumIso) ? de : null;
        }
        m = normalized.match(/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})$/);
        if (!m) return null;
        var en = m[3] + '-' + String(m[1]).padStart(2, '0') + '-' + String(m[2]).padStart(2, '0');
        return dateFromIso(en) && (!minimumIso || en >= minimumIso) ? en : null;
    }
    function fromGregorian(value) {
        var date = value instanceof Date ? value : new Date(String(value) + (String(value).length === 10 ? 'T12:00:00Z' : ''));
        return isNaN(date.getTime()) ? null : jalaliParts(date);
    }
    function format(value, language) {
        var date = dateFromIso(value);
        if (!date) return '';
        if (language === 'fa' || language === 'fa-gregorian') {
            var p = language === 'fa' ? jalaliParts(date) : { year: date.getUTCFullYear(), month: date.getUTCMonth() + 1, day: date.getUTCDate() };
            return faDigits([p.year, String(p.month).padStart(2, '0'), String(p.day).padStart(2, '0')].join('/'));
        }
        return new Intl.DateTimeFormat(language === 'de' ? 'de-DE' : 'en-US', { year: 'numeric', month: '2-digit', day: '2-digit', timeZone: 'UTC' }).format(date);
    }
    function monthParts(date, language) {
        if (language === 'fa') return jalaliParts(date);
        return { year: date.getUTCFullYear(), month: date.getUTCMonth() + 1, day: date.getUTCDate() };
    }
    function monthDate(year, month, language) {
        if (language === 'fa') return jalaliToDate(year, month, 1);
        return new Date(Date.UTC(year, month - 1, 1, 12));
    }
    function monthTitle(date, language) {
        if (language === 'fa') return faMonth.format(date);
        if (language === 'fa-gregorian') return faGregorianMonth.format(date);
        return new Intl.DateTimeFormat(language === 'de' ? 'de-DE' : 'en-US', { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(date);
    }
    function weekdayLabels(language) {
        var isPersian = language === 'fa' || language === 'fa-gregorian';
        var locale = isPersian ? 'fa-IR' : (language === 'de' ? 'de-DE' : 'en-US');
        var fmt = new Intl.DateTimeFormat(locale, { weekday: 'short', timeZone: 'UTC' });
        var sunday = Date.UTC(2023, 0, 1, 12);
        var days = [];
        for (var i = 0; i < 7; i++) days.push(fmt.format(new Date(sunday + i * DAY)));
        if (isPersian) return days.slice(6).concat(days.slice(0, 6));
        if (language === 'de') return days.slice(1).concat(days.slice(0, 1));
        return days;
    }
    function firstWeekday(date, language) {
        var day = date.getUTCDay();
        return (language === 'fa' || language === 'fa-gregorian') ? (day + 1) % 7 : (language === 'de' ? (day + 6) % 7 : day);
    }
    function init(root) {
        if (root.dataset.initialized === '1') return;
        var input = root.querySelector('[data-mero-date-input]');
        var hidden = root.querySelector('[data-mero-date-value]');
        var calendar = root.querySelector('[data-mero-calendar]');
        var toggle = root.querySelector('[data-mero-calendar-toggle]');
        if (!input || !hidden || !calendar || !toggle) return;
        root.dataset.initialized = '1';
        var language = root.dataset.language || 'en';
        var calendarLanguage = language === 'fa' && root.dataset.calendarSystem === 'gregorian' ? 'fa-gregorian' : language;
        var minimum = root.dataset.minimumDate || localTodayIso();
        var today = dateFromIso(minimum) || dateFromIso(localTodayIso());
        var current = hidden.value && dateFromIso(hidden.value) ? dateFromIso(hidden.value) : today;
        var currentParts = monthParts(current, calendarLanguage);
        var state = { year: currentParts.year, month: currentParts.month };
        function close() { calendar.hidden = true; input.setAttribute('aria-expanded', 'false'); toggle.setAttribute('aria-expanded', 'false'); }
        function render() {
            var first = monthDate(state.year, state.month, calendarLanguage);
            if (!first) return;
            var next = calendarLanguage === 'fa' ? monthDate(state.month === 12 ? state.year + 1 : state.year, state.month === 12 ? 1 : state.month + 1, calendarLanguage) : new Date(Date.UTC(state.year, state.month, 1, 12));
            var count = Math.round((next.getTime() - first.getTime()) / DAY);
            var offset = firstWeekday(first, calendarLanguage);
            var html = '<div class="mero-tc__calendar-head"><button type="button" data-month-prev aria-label="' + root.dataset.prevLabel + '">‹</button><strong>' + monthTitle(first, calendarLanguage) + '</strong><button type="button" data-month-next aria-label="' + root.dataset.nextLabel + '">›</button></div><div class="mero-tc__calendar-grid">';
            weekdayLabels(language).forEach(function (day) { html += '<span class="mero-tc__calendar-weekday">' + day + '</span>'; });
            for (var blank = 0; blank < offset; blank++) html += '<span class="mero-tc__calendar-empty"></span>';
            for (var day = 1; day <= count; day++) {
                var date = new Date(first.getTime() + (day - 1) * DAY);
                var value = iso(date);
                var parts = calendarLanguage === 'fa' ? jalaliParts(date) : { day: day };
                var disabled = value < minimum ? ' disabled' : '';
                var selected = value === hidden.value ? ' aria-pressed="true"' : '';
                var number = (language === 'fa') ? digitFa.format(day) : String(day);
                html += '<button type="button" class="mero-tc__calendar-day" data-day="' + day + '"' + disabled + selected + '>' + number + '</button>';
            }
            calendar.innerHTML = html + '</div>';
        }
        function open() {
            var selected = hidden.value && dateFromIso(hidden.value);
            if (selected) { var p = monthParts(selected, calendarLanguage); state.year = p.year; state.month = p.month; }
            render(); calendar.hidden = false; input.setAttribute('aria-expanded', 'true'); toggle.setAttribute('aria-expanded', 'true');
        }
        function choose(date) {
            if (!date || iso(date) < minimum) return;
            hidden.value = iso(date);
            input.value = format(hidden.value, calendarLanguage);
            input.setCustomValidity('');
            input.dispatchEvent(new Event('change', { bubbles: true }));
            close();
        }
        toggle.addEventListener('click', function () { calendar.hidden ? open() : close(); });
        input.addEventListener('focus', open);
        input.addEventListener('keydown', function (event) { if (event.key === 'Escape') close(); if (event.key === 'ArrowDown' && calendar.hidden) open(); });
        input.addEventListener('change', function () {
            var parsed = parse(input.value, calendarLanguage, minimum);
            if (!parsed) {
                hidden.value = '';
                input.setCustomValidity(root.dataset.invalidMessage || 'Please enter a valid date that is not in the past.');
                return;
            }
            hidden.value = parsed;
            input.value = format(parsed, calendarLanguage);
            input.setCustomValidity('');
        });
        calendar.addEventListener('click', function (event) {
            var button = event.target.closest('button');
            if (!button) return;
            if (button.hasAttribute('data-month-prev')) {
                state.month--;
                if (state.month < 1) { state.month = 12; state.year--; }
                render(); return;
            }
            if (button.hasAttribute('data-month-next')) {
                state.month++;
                if (state.month > 12) { state.month = 1; state.year++; }
                render(); return;
            }
            if (button.hasAttribute('data-day')) {
                var first = monthDate(state.year, state.month, language);
                choose(new Date(first.getTime() + (Number(button.dataset.day) - 1) * DAY));
            }
        });
        document.addEventListener('click', function (event) { if (!root.contains(event.target)) close(); });
        document.addEventListener('keydown', function (event) { if (event.key === 'Escape') close(); });
        if (hidden.value) input.value = format(hidden.value, language);
    }
    function boot() { document.querySelectorAll('[data-mero-date-picker]').forEach(init); }
    var api = { toGregorian: function (year, month, day) { var d = jalaliToDate(Number(year), Number(month), Number(day)); return d ? iso(d) : null; }, fromGregorian: fromGregorian, parse: parse, format: format, normalizeDigits: normalizeDigits };
    if (typeof window !== 'undefined') window.MeroTCDatePicker = api;
    if (typeof module !== 'undefined' && module.exports) module.exports = api;
    if (typeof document !== 'undefined') {
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
        else boot();
    }
}());