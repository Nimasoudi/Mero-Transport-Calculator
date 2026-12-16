'use strict';

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');

const calculatorScript = fs.readFileSync(
    path.join(__dirname, '../../assets/js/calculator.js'),
    'utf8'
);

function createCalculator(language) {
    const rtl = language === 'fa';
    const html = [
        '<div class="mero-tc" dir="' + (rtl ? 'rtl' : 'ltr') + '" data-language="' + language + '">',
        ' <div class="mero-tc__summary">',
        '  <strong data-mero-total>€ 120</strong>',
        '  <div class="mero-tc__line">Base <span data-mero-base>€ 120</span></div>',
        '  <div class="mero-tc__line mero-tc__grand">Total <span data-mero-total-line>€ 120</span></div>',
        '  <div data-mero-status></div>',
        ' </div>',
        ' <form class="mero-tc__form">',
        '  <label>Move type<select name="move_type"><option value="van" selected>Van</option><option value="truck">Truck</option><option value="large">Large vehicle</option></select></label>',
        '  <label>Space size<select name="space_size"><option value="small" selected>Small</option><option value="large">Large</option></select></label>',
        '  <label>Pickup floors<input type="number" name="stairs_from" min="0" max="4" value="0"></label>',
        '  <label>Drop-off floors<input type="number" name="stairs_to" min="0" max="4" value="1"></label>',
        '  <label>Distance<input type="hidden" name="distance" value="12"></label>',
        '  <div class="mero-tc__range"><input type="range" data-distance-range min="0" max="100" value="12"></div>',
        '  <fieldset><legend>Add-ons</legend><label class="mero-tc__addon"><input type="checkbox" name="addons[]" value="packing">Packing</label></fieldset>',
        '  <fieldset class="mero-tc__customer"><legend>Contact</legend><label>Email<input type="email" name="email"></label></fieldset>',
        ' </form>',
        '</div>'
    ].join('');
    const dom = new JSDOM(html, { runScripts: 'outside-only', url: 'https://example.test/' });
    const { window } = dom;
    window.MeroTC = {
        ajaxUrl: '/wp-admin/admin-ajax.php',
        nonce: 'test-nonce',
        strings: { calculating: 'Calculating', error: 'Error' },
        languages: {
            en: { calculating: 'Calculating', error: 'Error' },
            de: { calculating: 'Berechnung', error: 'Fehler' },
            fa: { calculating: 'در حال محاسبه', error: 'خطا' }
        }
    };
    window.fetch = () => Promise.resolve({
        json: () => Promise.resolve({
            success: true,
            data: {
                total: '€ 200',
                base: '€ 120',
                extra: '€ 80',
                adjustment: '€ 0',
                discount: '€ 0',
                tax: '€ 0'
            }
        })
    });
    window.eval(calculatorScript);
    window.document.dispatchEvent(new window.Event('DOMContentLoaded', { bubbles: true }));
    return { dom, window, document: window.document };
}

function cardsFor(document, name) {
    const select = document.querySelector('select[name="' + name + '"]');
    const group = select.parentElement.querySelector('[role="radiogroup"]');
    return { select, group, cards: Array.from(group.querySelectorAll('[role="radio"]')) };
}

test('RTL choice cards reverse horizontal arrows and keep selection/focus synchronized', () => {
    const { dom, document, window } = createCalculator('fa');
    const { select, cards } = cardsFor(document, 'move_type');

    assert.equal(cards.length, 3);
    assert.equal(cards[0].getAttribute('aria-checked'), 'true');
    assert.equal(cards[0].tabIndex, 0);

    cards[0].focus();
    cards[0].dispatchEvent(new window.KeyboardEvent('keydown', {
        key: 'ArrowRight', bubbles: true, cancelable: true
    }));

    assert.equal(select.value, 'large');
    assert.equal(document.activeElement, cards[2]);
    assert.equal(cards[2].getAttribute('aria-checked'), 'true');
    assert.equal(cards[0].tabIndex, -1);

    cards[2].dispatchEvent(new window.KeyboardEvent('keydown', {
        key: 'ArrowLeft', bubbles: true, cancelable: true
    }));
    assert.equal(select.value, 'van');
    assert.equal(document.activeElement, cards[0]);

    dom.window.close();
});

test('LTR choice cards retain conventional horizontal arrow direction', () => {
    const { dom, document, window } = createCalculator('en');
    const { select, cards } = cardsFor(document, 'move_type');

    cards[0].focus();
    cards[0].dispatchEvent(new window.KeyboardEvent('keydown', {
        key: 'ArrowRight', bubbles: true, cancelable: true
    }));

    assert.equal(select.value, 'truck');
    assert.equal(document.activeElement, cards[1]);

    dom.window.close();
});

test('Home and End focus and select the first and last choice', () => {
    const { dom, document, window } = createCalculator('de');
    const { select, cards } = cardsFor(document, 'space_size');

    cards[1].focus();
    cards[1].dispatchEvent(new window.KeyboardEvent('keydown', {
        key: 'Home', bubbles: true, cancelable: true
    }));
    assert.equal(select.value, 'small');
    assert.equal(document.activeElement, cards[0]);

    cards[0].dispatchEvent(new window.KeyboardEvent('keydown', {
        key: 'End', bubbles: true, cancelable: true
    }));
    assert.equal(select.value, 'large');
    assert.equal(document.activeElement, cards[1]);

    dom.window.close();
});

test('mobile estimate disclosure synchronizes expanded state and localized label', () => {
    const { dom, document } = createCalculator('fa');
    const summary = document.querySelector('.mero-tc__summary');
    const toggle = summary.querySelector('[data-mero-summary-toggle]');

    assert.ok(toggle);
    assert.equal(toggle.textContent, 'نمایش جزئیات قیمت');
    assert.equal(toggle.getAttribute('aria-expanded'), 'false');

    toggle.click();
    assert.equal(toggle.getAttribute('aria-expanded'), 'true');
    assert.equal(toggle.textContent, 'بستن جزئیات قیمت');
    assert.equal(summary.classList.contains('mero-tc__summary--expanded'), true);

    toggle.click();
    assert.equal(toggle.getAttribute('aria-expanded'), 'false');
    assert.equal(summary.classList.contains('mero-tc__summary--expanded'), false);

    dom.window.close();
});

test('floor steppers respect min/max and dispatch native field updates', () => {
    const { dom, document, window } = createCalculator('en');
    const field = document.querySelector('[name="stairs_from"]');
    const wrapper = field.closest('.mero-tc__number-stepper');
    const decrease = wrapper.querySelector('button[aria-label="Decrease pickup floors"]');
    const increase = wrapper.querySelector('button[aria-label="Increase pickup floors"]');
    let changes = 0;
    field.addEventListener('change', () => { changes += 1; });

    assert.equal(decrease.disabled, true);
    assert.equal(increase.disabled, false);

    increase.click();
    assert.equal(field.value, '1');
    assert.equal(changes, 1);
    assert.equal(decrease.disabled, false);

    field.value = '4';
    field.dispatchEvent(new window.Event('input', { bubbles: true }));
    field.dispatchEvent(new window.Event('change', { bubbles: true }));
    assert.equal(increase.disabled, true);

    increase.click();
    assert.equal(field.value, '4');

    dom.window.close();
});

test('distance output is created from the current form value', () => {
    const { dom, document } = createCalculator('en');
    const output = document.querySelector('[data-distance-output]');

    assert.ok(output);
    assert.equal(output.textContent, '12 km');

    dom.window.close();
});
