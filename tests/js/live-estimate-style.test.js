'use strict';

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const css = fs.readFileSync(path.join(__dirname, '../../assets/css/calculator.css'), 'utf8');
const core = fs.readFileSync(path.join(__dirname, '../../includes/class-mero-tc-core.php'), 'utf8');

test('estimate panel renders an accessible green live status indicator', () => {
    assert.match(core, /class="mero-tc__live-status"/);
    assert.match(core, /class="mero-tc__live-dot" aria-hidden="true"/);
    assert.match(core, /<span>LIVE<\/span>/);
    assert.match(css, /\.mero-tc__live-status[\s\S]*?background:rgba\(34,197,94/);
    assert.match(css, /@keyframes mero-tc-live-pulse/);
});

test('sticky estimate offset stays clear of the site header across breakpoints', () => {
    assert.match(css, /\.mero-tc__summary\{top:112px\}/);
    assert.match(css, /@media\(max-width:900px\)\{\.mero-tc__summary\{top:104px\}\}/);
    assert.match(css, /@media\(max-width:767px\)\{\.mero-tc__summary\{top:92px\}\}/);
    assert.match(css, /@media\(max-width:420px\)\{\.mero-tc__summary\{top:88px\}\}/);
});

test('live pulse respects reduced-motion preferences', () => {
    assert.match(css, /@media\(prefers-reduced-motion:reduce\)\{\.mero-tc__live-dot\{animation:none/);
});
