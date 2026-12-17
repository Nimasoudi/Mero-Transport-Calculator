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
    assert.match(css, /\.mero-tc \.mero-tc__summary > \.mero-tc__live-status[\s\S]*?background:#244b2c/);
    assert.match(css, /@keyframes mero-tc-live-pulse/);
});

test('sticky estimate offset accounts for the WordPress admin bar and site header', () => {
    assert.match(css, /\.mero-tc \.mero-tc__summary\{top:calc\(var\(--wp-admin--admin-bar--height, 0px\) \+ 96px\)\}/);
    assert.match(css, /@media\(max-width:767px\)[\s\S]*?top:calc\(var\(--wp-admin--admin-bar--height, 0px\) \+ 80px\)/);
    assert.match(css, /@media\(max-width:420px\)[\s\S]*?top:calc\(var\(--wp-admin--admin-bar--height, 0px\) \+ 72px\)/);
});

test('plugin asset version is bumped to invalidate cached frontend CSS and JS', () => {
    const plugin = fs.readFileSync(path.join(__dirname, '../../mero-transport-cost-calculator.php'), 'utf8');
    assert.match(plugin, /Version: 1\.3\.2/);
    assert.match(plugin, /define\( 'MERO_TC_VERSION', '1\.3\.2' \)/);
});

test('live pulse respects reduced-motion preferences', () => {
    assert.match(css, /@media\(prefers-reduced-motion:reduce\)\{\.mero-tc__live-dot\{animation:none/);
});
