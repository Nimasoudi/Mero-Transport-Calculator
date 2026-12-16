const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const css = fs.readFileSync(path.join(__dirname, '../../assets/css/calculator.css'), 'utf8');
const js = fs.readFileSync(path.join(__dirname, '../../assets/js/calculator.js'), 'utf8');

test('reference calculator theme defines warm canvas, orange accent and dark estimate panel', () => {
    assert.match(css, /--mero-tc-accent:#f47716/);
    assert.match(css, /--mero-tc-canvas:#f7f2e9/);
    assert.match(css, /\.mero-tc__summary[\s\S]*?background:#1c1812/);
});

test('move type and space size choices are enhanced as accessible selectable cards', () => {
    assert.match(js, /\['move_type', 'space_size'\]/);
    assert.match(js, /radiogroup/);
    assert.match(js, /aria-checked/);
    assert.match(js, /dispatchEvent\(new Event\('change'/);
});

test('the three visual form stages are localized in all built-in languages', () => {
    assert.match(js, /Tell us about your move/);
    assert.match(js, /Erzählen Sie uns von Ihrem Umzug/);
    assert.match(js, /اطلاعات جابه‌جایی شما/);
    assert.match(js, /data-mero-step/);
});

test('mobile layout keeps the estimate panel available and switches choice cards to two columns', () => {
    assert.match(css, /@media\(max-width:767px\)[\s\S]*?\.mero-tc__summary\{position:sticky/);
    assert.match(css, /\.mero-tc__choice-grid\{grid-template-columns:repeat\(2,minmax\(0,1fr\)\)/);
});

test('live estimate exposes move distance, mover count, stairs and selected add-ons', () => {
    assert.match(js, /function renderMoveDetails\(form\)/);
    assert.match(js, /data-detail-value/);
    assert.match(js, /stairsFrom \+ ' \+ ' \+ stairsTo/);
    assert.match(js, /selectedServices/);
});

test('choice cards support arrow-key navigation and synchronize with the native select', () => {
    assert.match(js, /function syncChoiceCards\(select, group\)/);
    assert.match(js, /ArrowRight/);
    assert.match(js, /ArrowLeft/);
    assert.match(js, /card\.tabIndex = option\.selected \? 0 : -1/);
});

test('distance slider updates its accessible value and debounces quote requests', () => {
    assert.match(js, /function scheduleUpdate\(form\)/);
    assert.match(js, /setTimeout\(function \(\)[\s\S]*?220/);
    assert.match(js, /aria-valuetext/);
    assert.match(css, /\.mero-tc__range input\[type=range\]:focus-visible/);
});

test('mobile estimate keeps the total visible and exposes a localized accessible breakdown toggle', () => {
    assert.match(js, /data-mero-summary-toggle/);
    assert.match(js, /Show price breakdown/);
    assert.match(js, /Preisaufschlüsselung anzeigen/);
    assert.match(js, /نمایش جزئیات قیمت/);
    assert.match(js, /aria-expanded/);
    assert.match(js, /mero-tc__summary--expanded/);
    assert.match(css, /\.mero-tc__summary:not\(\.mero-tc__summary--expanded\) \.mero-tc__line:not\(\.mero-tc__grand\)/);
    assert.match(css, /\.mero-tc__summary-toggle:focus-visible/);
});
