(function () {
    'use strict';
    var locale = 'en-u-ca-persian-nu-latn';
    var partsFormatter = new Intl.DateTimeFormat(locale, { year: 'numeric', month: 'numeric', day: 'numeric', timeZone: 'UTC' });
    var monthFormatter = new Intl.DateTimeFormat('fa-IR-u-ca-persian', { year: 'numeric', month: 'long', timeZone: 'UTC' });
    var digitFormatter = new Intl.NumberFormat('fa-IR', { useGrouping: false });
    var weekdays = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];
    function parts(date) {
        var result = {};
        partsFormatter.formatToParts(date).forEach(function (part) { if ( 'year' === part.type || 'month' === part.type || 'day' === part.type ) result[part.type] = Number(part.value); });
        return result;
    }
    function jalaliToDate(year, month, day) {
        var start = Date.UTC(year + 621, 0, 1, 12);
        var end = Date.UTC(year + 623, 0, 1, 12);
        for (var stamp = start; stamp < end; stamp += 86400000) {
            var date = new Date(stamp);
            var p = parts(date);
            if (p.year === year && p.month === month && p.day === day) return date;
        }
        return null;
    }
    function iso(date) {
        return date.getUTCFullYear() + '-' + String(date.getUTCMonth() + 1).padStart(2, '0') + '-' + String(date.getUTCDate()).padStart(2, '0');
    }
    function normalizeDigits(value) {
        return String(value).replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); }).replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); });
    }
    function todayIso() {
        var now = new Date();
        return now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
    }
    function parseJalali(value, minimumIso) {
        var normalized = normalizeDigits(value).trim().replace(/-/g, '/');
        var match = normalized.match(/^([0-9]{4})\/([0-9]{1,2})\/([0-9]{1,2})$/);
        if (!match) return null;
        var date = jalaliToDate(Number(match[1]), Number(match[2]), Number(match[3]));
        if (!date) return null;
        var valueIso = iso(date);
        if (minimumIso && valueIso < minimumIso) return null;
        return valueIso;
    }
    function fromGregorian(value) {
        var date = value instanceof Date ? value : new Date(String(value) + (String(value).length === 10 ? 'T12:00:00Z' : ''));
        if (isNaN(date.getTime())) return null;
        return parts(date);
    }
    var api = {
        toGregorian: function (year, month, day) {
            var date = jalaliToDate(Number(year), Number(month), Number(day));
            return date ? iso(date) : null;
        },
        fromGregorian: fromGregorian,
        parse: parseJalali,
        normalizeDigits: normalizeDigits
    };
    if (typeof window !== 'undefined') window.MeroTCJalaliDate = api;
    if (typeof module !== 'undefined' && module.exports) module.exports = api;
    function init(root) {
        var input = root.querySelector('[data-mero-jalali-input]');
        var hidden = root.querySelector('[data-mero-date-value]');
        var calendar = root.querySelector('[data-mero-calendar]');
        var toggle = root.querySelector('[data-mero-calendar-toggle]');
        if (!input || !hidden || !calendar || root.dataset.initialized === '1') return;
        root.dataset.initialized = '1';
        var now = new Date();
        var nowParts = parts(new Date(Date.UTC(now.getFullYear(), now.getMonth(), now.getDate(), 12)));
        var state = { year: nowParts.year, month: nowParts.month };
        function close() { calendar.hidden = true; input.setAttribute('aria-expanded', 'false'); }
        function choose(date) {
            if (!date || iso(date) < todayIso()) return;
            var p = parts(date);
            hidden.value = iso(date);
            input.value = [p.year, String(p.month).padStart(2, '0'), String(p.day).padStart(2, '0')].map(function (v) { return digitFormatter.format(Number(v)); }).join('/');
            input.setCustomValidity('');
            input.dispatchEvent(new Event('change', { bubbles: true }));
            close();
        }
        function render() {
            var first = jalaliToDate(state.year, state.month, 1);
            if (!first) return;
            var nextMonth = state.month === 12 ? 1 : state.month + 1;
            var nextYear = state.month === 12 ? state.year + 1 : state.year;
            var next = jalaliToDate(nextYear, nextMonth, 1);
            var count = Math.round((next.getTime() - first.getTime()) / 86400000);
            var offset = (first.getUTCDay() + 1) % 7;
            var title = monthFormatter.format(first);
            var html = '<div class="mero-tc__calendar-head"><button type="button" data-month-prev aria-label="ماه قبل">‹</button><strong>' + title + '</strong><button type="button" data-month-next aria-label="ماه بعد">›</button></div><div class="mero-tc__calendar-grid">';
            weekdays.forEach(function (day) { html += '<span class="mero-tc__calendar-weekday">' + day + '</span>'; });
            for (var blank = 0; blank < offset; blank++) html += '<span class="mero-tc__calendar-empty"></span>';
            for (var day = 1; day <= count; day++) {
                var date = new Date(first.getTime() + (day - 1) * 86400000);
                var value = iso(date);
                var disabled = value < todayIso() ? ' disabled' : '';
                var selected = value === hidden.value ? ' aria-pressed="true"' : '';
                html += '<button type="button" class="mero-tc__calendar-day" data-day="' + day + '"' + disabled + selected + '>' + digitFormatter.format(day) + '</button>';
            }
            calendar.innerHTML = html + '</div>';
        }
        function open() { render(); calendar.hidden = false; input.setAttribute('aria-expanded', 'true'); }
        toggle.addEventListener('click', function () { calendar.hidden ? open() : close(); });
        input.addEventListener('focus', open);
        calendar.addEventListener('click', function (event) {
            var button = event.target.closest('button');
            if (!button) return;
            if (button.hasAttribute('data-month-prev')) {
                state.month--; if (state.month < 1) { state.month = 12; state.year--; } render(); return;
            }
            if (button.hasAttribute('data-month-next')) {
                state.month++; if (state.month > 12) { state.month = 1; state.year++; } render(); return;
            }
            if (button.hasAttribute('data-day')) choose(jalaliToDate(state.year, state.month, Number(button.getAttribute('data-day'))));
        });
        input.addEventListener('change', function () {
            var parsed = parseJalali(input.value, todayIso());
            if (!parsed) {
                hidden.value = ''; input.setCustomValidity('تاریخ را به‌صورت معتبر و نه در گذشته وارد کنید.'); return;
            }
            hidden.value = parsed; input.setCustomValidity('');
        });
        document.addEventListener('click', function (event) { if (!root.contains(event.target)) close(); });
        document.addEventListener('keydown', function (event) { if (event.key === 'Escape') close(); });
    }
    function boot() { document.querySelectorAll('[data-mero-jalali-picker]').forEach(init); }
    if (typeof document !== 'undefined') {
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
    }
}());
