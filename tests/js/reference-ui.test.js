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
    assert.match(js, /select\[name="move_type"\]/);
    assert.match(js, /select\[name="space_size"\]/);
    assert.match(js, /role', 'radiogroup'/);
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
