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
test('rejects invalid dates, impossible Jalali dates and malformed text', () => {
    assert.equal(dates.parse('1402/12/30', 'fa'), null);
    assert.equal(dates.parse('31.02.2024', 'de'), null);
    assert.equal(dates.parse('02/30/2024', 'en'), null);
    assert.equal(dates.parse('not a date', 'en'), null);
});
test('enforces minimum date using canonical Gregorian ISO values', () => {
    assert.equal(dates.parse('19.03.2024', 'de', '2024-03-20'), null);
    assert.equal(dates.parse('20.03.2024', 'de', '2024-03-20'), '2024-03-20');
});
test('normalizes Persian and Arabic numerals', () => {
    assert.equal(dates.normalizeDigits('۱۴۰۳/١٢/۳۰'), '1403/12/30');
});
