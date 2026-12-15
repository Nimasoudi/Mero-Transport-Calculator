'use strict';

const test = require('node:test');
const assert = require('node:assert/strict');
const jalali = require('../../assets/js/jalali-date.js');

test('converts Nowruz 1403 to its Gregorian date', () => {
    assert.equal(jalali.toGregorian(1403, 1, 1), '2024-03-20');
});

test('converts the last day of leap year 1403', () => {
    assert.equal(jalali.toGregorian(1403, 12, 30), '2025-03-20');
});

test('converts Nowruz 1404 and Gregorian dates back to Jalali', () => {
    assert.deepEqual(jalali.fromGregorian('2025-03-21'), { year: 1404, month: 1, day: 1 });
});

test('rejects invalid month and day combinations', () => {
    assert.equal(jalali.toGregorian(1403, 13, 1), null);
    assert.equal(jalali.toGregorian(1403, 7, 31), null);
    assert.equal(jalali.toGregorian(1402, 12, 30), null);
});

test('parses Persian and Arabic numerals and returns canonical ISO dates', () => {
    assert.equal(jalali.parse('۱۴۰۳/۰۱/۰۱'), '2024-03-20');
    assert.equal(jalali.parse('١٤٠٣/١٢/٣٠'), '2025-03-20');
});

test('accepts a slash or hyphen separator but rejects malformed input', () => {
    assert.equal(jalali.parse('1403-01-01'), '2024-03-20');
    assert.equal(jalali.parse('1403/1'), null);
    assert.equal(jalali.parse('۱۴۰۳/۰۱/xx'), null);
    assert.equal(jalali.parse('۱۴۰۳/۱۳/۰۱'), null);
});

test('rejects dates earlier than the supplied minimum ISO date', () => {
    assert.equal(jalali.parse('1403/01/01', '2024-03-21'), null);
    assert.equal(jalali.parse('1403/01/02', '2024-03-21'), '2024-03-21');
});

test('normalizes Persian and Arabic digits', () => {
    assert.equal(jalali.normalizeDigits('۱۴۰۳/١٢/۳۰'), '1403/12/30');
});
