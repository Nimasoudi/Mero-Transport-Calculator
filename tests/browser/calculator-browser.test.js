'use strict';

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const root = path.join(__dirname, '../..');
const calculatorScript = fs.readFileSync(path.join(root, 'assets/js/calculator.js'), 'utf8');
const calculatorCss = fs.readFileSync(path.join(root, 'assets/css/calculator.css'), 'utf8');

function fixture(language) {
    const rtl = language === 'fa';
    return [
        '<!doctype html><html lang="' + language + '"><head><meta charset="utf-8">',
        '<style>html,body{margin:0;padding:0}body{font-family:Arial,sans-serif}.mero-tc{max-width:1100px;margin:0 auto;padding:16px}.mero-tc__layout{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(260px,1fr);gap:24px;align-items:start}</style>',
        '<style>' + calculatorCss + '</style></head><body>',
        '<div class="mero-tc" dir="' + (rtl ? 'rtl' : 'ltr') + '" data-language="' + language + '">',
        ' <div class="mero-tc__intro"><span class="mero-tc__eyebrow">LIVE ESTIMATE</span><h2>Transport estimate</h2><p>Estimate your move</p></div>',
        ' <div class="mero-tc__layout">',
        '  <form class="mero-tc__form">',
        '   <label>Move type<select name="move_type"><option value="van" selected>Van</option><option value="truck">Truck</option><option value="large">Large vehicle</option></select></label>',
        '   <label>Space size<select name="space_size"><option value="small" selected>Small</option><option value="large">Large</option></select></label>',
        '   <label>Pickup floors<input type="number" name="stairs_from" min="0" max="4" value="0"></label>',
        '   <label>Drop-off floors<input type="number" name="stairs_to" min="0" max="4" value="1"></label>',
        '   <label>Distance<input type="hidden" name="distance" value="12"></label>',
        '   <div class="mero-tc__range"><input type="range" data-distance-range min="0" max="100" value="12"></div>',
        '   <fieldset><legend>Add-ons</legend><label class="mero-tc__addon"><input type="checkbox" name="addons[]" value="packing">Packing</label></fieldset>',
        '   <fieldset class="mero-tc__customer"><legend>Contact</legend><label>Email<input type="email" name="email"></label></fieldset>',
        '  </form>',
        '  <div class="mero-tc__estimate-column"><aside class="mero-tc__summary"><strong data-mero-total>€ 120</strong>',
        '   <div class="mero-tc__line">Base <span data-mero-base>€ 120</span></div>',
        '   <div class="mero-tc__line mero-tc__grand">Total <span data-mero-total-line>€ 120</span></div>',
        '   <div data-mero-status></div>',
        '  </aside></div>',
        ' </div></div></body></html>'
    ].join('');
}

async function openCalculator(language, width) {
    const browser = await chromium.launch({ headless: true, timeout: 15000 });
    try {
        const page = await browser.newPage({ viewport: { width, height: 900 } });
        page.setDefaultTimeout(5000);
        page.setDefaultNavigationTimeout(5000);
        await page.setContent(fixture(language), { waitUntil: 'domcontentloaded', timeout: 5000 });
    await page.evaluate(() => {
        window.MeroTC = {
            ajaxUrl: '/wp-admin/admin-ajax.php',
            nonce: 'browser-test',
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
                data: { total: '€ 200', base: '€ 120', extra: '€ 80', adjustment: '€ 0', discount: '€ 0', tax: '€ 0' }
            })
        });
    });
    await page.addScriptTag({ content: calculatorScript });
    await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded', { bubbles: true })));
        return { browser, page };
    } catch (error) {
        await browser.close().catch(() => {});
        throw error;
    }
}

test('Chromium: RTL and LTR choice-card keyboard navigation works', { timeout: 45000 }, async () => {
    for (const language of ['fa', 'en']) {
        const { browser, page } = await openCalculator(language, 1280);
        try {
            const cards = page.locator('[name="move_type"]').locator('xpath=..').locator('[role="radiogroup"] [role="radio"]');
            await cards.first().focus();
            await page.keyboard.press('ArrowRight');
            const expected = language === 'fa' ? 'large' : 'truck';
            assert.equal(await page.locator('select[name="move_type"]').inputValue(), expected);
        } finally {
            await browser.close();
        }
    }
});

test('Chromium: mobile estimate disclosure is visible and updates its accessible state', { timeout: 30000 }, async () => {
    const { browser, page } = await openCalculator('fa', 390);
    try {
        const toggle = page.locator('[data-mero-summary-toggle]');
        assert.equal(await toggle.isVisible(), true);
        assert.equal(await toggle.getAttribute('aria-expanded'), 'false');
        await toggle.click();
        assert.equal(await toggle.getAttribute('aria-expanded'), 'true');
        assert.equal(await page.locator('.mero-tc__summary').evaluate(el => el.classList.contains('mero-tc__summary--expanded')), true);
    } finally {
        await browser.close();
    }
});

test('Chromium: mobile RTL layout has no horizontal page overflow at 360px', { timeout: 30000 }, async () => {
    const { browser, page } = await openCalculator('fa', 360);
    try {
        const dimensions = await page.evaluate(() => ({
            viewport: document.documentElement.clientWidth,
            page: document.documentElement.scrollWidth,
            direction: getComputedStyle(document.querySelector('.mero-tc')).direction,
            toggleDisplay: getComputedStyle(document.querySelector('[data-mero-summary-toggle]')).display
        }));
        assert.equal(dimensions.direction, 'rtl');
        assert.ok(dimensions.page <= dimensions.viewport, 'page should not overflow horizontally: ' + JSON.stringify(dimensions));
        assert.notEqual(dimensions.toggleDisplay, 'none');
    } finally {
        await browser.close();
    }
});

test('Chromium: live estimate clears the sticky header on desktop/tablet and stays static on mobile', { timeout: 45000 }, async () => {
    const cases = [
        { width: 1280, position: 'sticky', top: '144px' },
        { width: 900, position: 'sticky', top: '120px' },
        { width: 390, position: 'static', top: 'auto' }
    ];
    for (const item of cases) {
        const { browser, page } = await openCalculator('en', item.width);
        try {
            const style = await page.locator('.mero-tc__estimate-column').evaluate(el => ({
                position: getComputedStyle(el).position,
                top: getComputedStyle(el).top
            }));
            assert.equal(style.position, item.position, 'unexpected sticky mode at ' + item.width + 'px');
            assert.equal(style.top, item.top, 'unexpected header offset at ' + item.width + 'px');
        } finally {
            await browser.close();
        }
    }
});

test('Chromium: LIVE estimate badge uses the green reference treatment', { timeout: 30000 }, async () => {
    const { browser, page } = await openCalculator('en', 1280);
    try {
        const badge = page.locator('.mero-tc__intro .mero-tc__eyebrow');
        const colors = await badge.evaluate(el => ({
            background: getComputedStyle(el).backgroundColor,
            color: getComputedStyle(el).color,
            radius: getComputedStyle(el).borderRadius
        }));
        assert.equal(colors.background, 'rgb(97, 206, 112)');
        assert.equal(colors.color, 'rgb(22, 59, 34)');
        assert.notEqual(colors.radius, '0px');
    } finally {
        await browser.close();
    }
});
