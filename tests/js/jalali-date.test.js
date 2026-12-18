'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const dates = require('../../assets/js/jalali-date.js');

test('converts Nowruz 1403 to Gregorian ISO date', () => {
    assert.equal(dates.toGregorian(1403, 1, 1), '2024-03-20');
    assert.equal(dates.parse('۱۴۰۳/۰۱/۰۱', 'fa'), '2024-03-20');
});

test('converts Gregorian strings and Date objects to Jalali display parts', () => {
    assert.deepEqual(dates.fromGregorian('2025-03-21'), { year: 1404, month: 1, day: 1 });
    assert.deepEqual(dates.fromGregorian(new Date('2025-03-21T12:00:00Z')), { year: 1404, month: 1, day: 1 });
});

test('formats date per selected language', () => {
    assert.equal(dates.format('2024-03-20', 'fa'), '۱۴۰۳/۰۱/۰۱');
    assert.equal(dates.format('2024-03-20', 'de'), '20.03.2024');
    assert.equal(dates.format('2024-03-20', 'en'), '03/20/2024');
});

test('parses localized Persian, German and English dates into ISO', () => {
    assert.equal(dates.parse('۱۴۰۳/۰۱/۰۱', 'fa'), '2024-03-20');
    assert.equal(dates.parse('20.03.2024', 'de'), '2024-03-20');
    assert.equal(dates.parse('03/20/2024', 'en'), '2024-03-20');
});

test('accepts ISO date input for all locales', () => {
    ['fa','de','en'].forEach(language => assert.equal(dates.parse('2024-03-20', language), '2024-03-20'));
});

test('rejects invalid Gregorian dates and impossible Jalali dates', () => {
    assert.equal(dates.parse('1402/12/30', 'fa'), null);
    assert.equal(dates.parse('31.02.2024', 'de'), null);
    assert.equal(dates.parse('02/30/2024', 'en'), null);
    assert.equal(dates.parse('2024-02-30', 'fa'), null);
    assert.equal(dates.parse('not a date', 'en'), null);
});

test('validates Jalali leap-year end dates', () => {
    assert.equal(dates.toGregorian(1399, 12, 30), '2021-03-20');
    assert.equal(dates.toGregorian(1400, 12, 30), null);
    assert.equal(dates.toGregorian(1403, 12, 30), '2025-03-20');
});

test('enforces minimum date after converting localized input to Gregorian ISO', () => {
    assert.equal(dates.parse('۱۴۰۲/۱۲/۲۹', 'fa', '2024-03-20'), null);
    assert.equal(dates.parse('۱۴۰۳/۰۱/۰۱', 'fa', '2024-03-20'), '2024-03-20');
    assert.equal(dates.parse('19.03.2024', 'de', '2024-03-20'), null);
    assert.equal(dates.parse('20.03.2024', 'de', '2024-03-20'), '2024-03-20');
    assert.equal(dates.parse('03/19/2024', 'en', '2024-03-20'), null);
    assert.equal(dates.parse('03/20/2024', 'en', '2024-03-20'), '2024-03-20');
});

test('normalizes Persian and Arabic numerals', () => {
    assert.equal(dates.normalizeDigits('۱۴۰۳/١٢/۳۰'), '1403/12/30');
    assert.equal(dates.parse('۱۴۰۳/۰۱/۰۱', 'fa'), '2024-03-20');
});

test('rejects malformed ISO and unsupported locale-specific formats', () => {
    assert.equal(dates.parse('2024-2-03', 'en'), null);
    assert.equal(dates.parse('20.03.24', 'de'), null);
    assert.equal(dates.parse('03/20/2024', 'fa'), null);
    assert.equal(dates.format('2024-02-30', 'en'), '');
});

test('date picker submission contract emits Gregorian ISO for all display locales', () => {
    const cases = [
        ['۱۴۰۶/۰۱/۰۱', 'fa', '2027-03-21'],
        ['21.03.2027', 'de', '2027-03-21'],
        ['03/21/2027', 'en', '2027-03-21']
    ];
    cases.forEach(([display, language, expected]) => {
        const submitted = dates.parse(display, language, '2027-03-20');
        assert.equal(submitted, expected);
        assert.match(submitted, /^\d{4}-\d{2}-\d{2}$/);
    });
});

test('date picker rejects past dates consistently in Persian, German and English', () => {
    assert.equal(dates.parse('۱۴۰۵/۰۹/۲۳', 'fa', '2026-12-16'), null);
    assert.equal(dates.parse('15.12.2026', 'de', '2026-12-16'), null);
    assert.equal(dates.parse('12/15/2026', 'en', '2026-12-16'), null);
});


test('supports Gregorian calendar with Persian labels and Persian numerals', () => {
    assert.equal(dates.format('2024-03-20', 'fa-gregorian'), '۲۰۲۴/۰۳/۲۰');
    assert.equal(dates.parse('۲۰۲۴/۰۳/۲۰', 'fa-gregorian'), '2024-03-20');
    assert.equal(dates.parse('2024/03/20', 'fa-gregorian'), '2024-03-20');
    assert.equal(dates.parse('2024/02/30', 'fa-gregorian'), null);
});
