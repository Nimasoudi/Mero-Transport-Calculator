'use strict';

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const css = fs.readFileSync(path.join(__dirname, '../../assets/css/calculator.css'), 'utf8');
const core = fs.readFileSync(path.join(__dirname, '../../includes/class-mero-tc-core.php'), 'utf8');
const script = fs.readFileSync(path.join(__dirname, '../../assets/js/calculator.js'), 'utf8');

test('estimate panel renders an accessible green live status indicator', () => {
    assert.match(core, /class="mero-tc__live-status"/);
    assert.match(core, /class="mero-tc__live-dot" aria-hidden="true"/);
    assert.match(core, /<span>LIVE<\/span>/);
    assert.match(css, /\.mero-tc \.mero-tc__summary > \.mero-tc__live-status[\s\S]*?background:#244b2c/);
    assert.match(css, /@keyframes mero-tc-live-pulse/);
});

test('sticky estimate offset is reduced by 16px while retaining the WordPress admin bar clearance', () => {
    assert.match(css, /\.mero-tc \.mero-tc__estimate-column\{[\s\S]*?top:calc\(var\(--wp-admin--admin-bar--height, 0px\) \+ var\(--mero-tc-sticky-offset, 104px\)\)/);
    assert.match(css, /@media\(max-width:900px\)[\s\S]*?top:calc\(var\(--wp-admin--admin-bar--height, 0px\) \+ 88px\)/);
});

test('plugin asset version is bumped to invalidate cached frontend CSS and JS', () => {
    const plugin = fs.readFileSync(path.join(__dirname, '../../mero-transport-cost-calculator.php'), 'utf8');
    assert.match(plugin, /Version: 1.5.4/);
    assert.match(plugin, /define\( 'MERO_TC_VERSION', '1.5.4' \)/);
});

test('live pulse respects reduced-motion preferences', () => {
    assert.match(css, /@media\(prefers-reduced-motion:reduce\)\{\.mero-tc__live-dot\{animation:none/);
});


test('reference selection cards show a compact circular checkmark and add-ons use two columns', () => {
    assert.match(css, /\.mero-tc__choice-card\[aria-checked="true"\]::after[\s\S]*?border-radius:100%[\s\S]*?color:#fff/);
    assert.match(css, /\.mero-tc \.mero-tc__form fieldset:has\(\.mero-tc__addon\)[\s\S]*?repeat\(2,minmax\(0,1fr\)\)/);
    assert.match(css, /\.mero-tc \.mero-tc__distance-mode input\[type="radio"\][\s\S]*?width:16px!important;height:16px!important/);
});

test('add-on captions are rendered from backwards-compatible stored values', () => {
    assert.match(core, /'caption' => isset\( \$parts\[3\] \) \? sanitize_text_field\( \$parts\[3\] \) : ''/);
    assert.match(core, /mero-tc__addon-caption/);
});

test('live estimate recalculates through AJAX on field changes without requiring a manual refresh button', () => {
    assert.match(script, /fetch\(MeroTC\.ajaxUrl/);
    assert.match(script, /var liveForm = event\.target\.closest\('\.mero-tc__form'\)/);
    assert.match(script, /scheduleUpdate\(liveForm\)/);
    assert.match(core, /data-mero-status aria-live="polite"/);
    assert.doesNotMatch(core, /data-mero-submit/);
});


test('mobile service selection icons and add-on typography are compact and regular weight', () => {
    assert.match(css, /@media\(max-width:767px\)[\s\S]*?\.mero-tc \.mero-tc__choice-card\[aria-checked="true"\]::after[\s\S]*?width:16px;height:16px[\s\S]*?font-size:9px/);
    assert.match(css, /\.mero-tc \.mero-tc__addon-copy strong,[\s\S]*?font-size:11px;font-weight:450/);
    assert.match(css, /\.mero-tc \.mero-tc__form \.mero-tc__addon small[\s\S]*?font-size:9px;font-weight:450/);
});


test('primary UI accent inherits the host brand color with a single fallback color', () => {
    assert.match(css, /--mero-tc-accent:var\(--e-global-color-primary/);
    assert.equal((css.match(/#f47716/g) || []).length, 1, 'The plugin should define only one fallback brand color.');
    assert.match(css, /\.mero-tc \.mero-tc__step-number\{\s*background:var\(--mero-tc-accent\)/);
    assert.match(css, /\.mero-tc \.mero-tc__addon:has\(input:checked\)[\s\S]*?border-color:var\(--mero-tc-accent\)/);
});


test('estimate total uses a compact 32px bold amount and the outer section has half horizontal padding', () => {
    assert.match(css, /\.mero-tc \.mero-tc__summary>\.mero-tc__estimate-total\{\s*font-size:32px;\s*font-weight:700/);
    assert.match(css, /padding-inline:calc\(clamp\(18px,3vw,42px\) \/ 2\)/);
    assert.match(css, /@media\(max-width:767px\)\{\s*\.mero-tc\{padding-inline:6px\}/);
});


test('routing interface translations are available in Persian, German and English source strings', () => {
    const locale = fs.readFileSync(path.join(__dirname, '../../includes/class-mero-tc-locale.php'), 'utf8');
    assert.match(locale, /'Routing services' => 'سرویس‌های مسیریابی'/);
    assert.match(locale, /'Routing services' => 'Routendienste'/);
    assert.match(locale, /'Select moving route on the map' => 'انتخاب مسیر جابه‌جایی روی نقشه'/);
    assert.match(locale, /'Select moving route on the map' => 'Wählen Sie die Umzugsroute auf der Karte aus'/);
    assert.match(locale, /'OpenStreetMap and multi-provider routing'/);
});


test('checkboxes use the inherited brand color with a white custom checkmark', () => {
    assert.match(css, /\.mero-tc input\[type="checkbox"\]\{[\s\S]*?appearance:none/);
    assert.match(css, /\.mero-tc input\[type="checkbox"\]:checked\{[\s\S]*?background:var\(--mero-tc-accent\)/);
    assert.match(css, /\.mero-tc input\[type="checkbox"\]::after\{[\s\S]*?border:solid #fff/);
});

test('add-on labels use the inherited DANA family at bold weight rather than black weight', () => {
    assert.match(css, /\.mero-tc \.mero-tc__addon-copy strong,[\s\S]*?font-family:inherit;font-weight:700/);
    assert.match(css, /\.mero-tc \.mero-tc__addon span\{[\s\S]*?font-weight:700/);
});
