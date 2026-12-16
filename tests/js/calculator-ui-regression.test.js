'use strict';

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '../..');
const css = fs.readFileSync(path.join(root, 'assets/css/calculator.css'), 'utf8');
const core = fs.readFileSync(path.join(root, 'includes/class-mero-tc-core.php'), 'utf8');
const widget = fs.readFileSync(path.join(root, 'includes/class-mero-tc-elementor-widget.php'), 'utf8');

test('frontend root exposes locale, language and direction from the resolved calculator locale', () => {
    assert.match(core, /Mero_TC_Locale::resolve\(\s*\$atts\['language'\]\s*\)/);
    assert.match(core, /Mero_TC_Locale::direction\(\s*\$language\s*\)/);
    assert.match(core, /Mero_TC_Locale::html_locale\(\s*\$language\s*\)/);
    assert.match(core, /dir="<\?php echo esc_attr\( \$direction \); \?>"/);
    assert.match(core, /lang="<\?php echo esc_attr\( \$html_locale \); \?>"/);
    assert.match(core, /data-language="<\?php echo esc_attr\( \$language \); \?>"/);
});

test('responsive layout collapses to one column on phone widths', () => {
    assert.match(css, /\.mero-tc\s*\{[^}]*width:100%/);
    assert.match(css, /\.mero-tc__layout\s*\{[^}]*grid-template-columns:minmax\(0,1\.6fr\) minmax\(260px,1fr\)/);
    assert.match(css, /@media\(max-width:767px\)\s*\{\.mero-tc__layout\s*\{grid-template-columns:1fr\}/);
    assert.match(css, /\.mero-tc__two\s*\{display:grid;grid-template-columns:repeat\(2,minmax\(0,1fr\)\)/);
    assert.match(css, /\.mero-tc__summary\s*\{position:sticky/);
    assert.match(css, /@media\(max-width:767px\)\s*\{[\s\S]*?\.mero-tc__summary\s*\{position:static/);
});

test('RTL rules are scoped to the calculator and cover form, summary, fields, add-ons and consent', () => {
    assert.match(css, /\.mero-tc\[dir=rtl\]\s+\.mero-tc__form/);
    assert.match(css, /\.mero-tc\[dir=rtl\]\s+\.mero-tc__summary/);
    assert.match(css, /\.mero-tc\[dir=rtl\]\s+\.mero-tc__form input,\s*\.mero-tc\[dir=rtl\]\s+\.mero-tc__form select,\s*\.mero-tc\[dir=rtl\]\s+\.mero-tc__form textarea\s*\{\s*text-align:right/);
    assert.match(css, /\.mero-tc\[dir=rtl\]\s+\.mero-tc__addon\s*\{\s*direction:rtl/);
    assert.match(css, /\.mero-tc\[dir=rtl\]\s+\.mero-tc__consent\s*\{\s*direction:rtl/);
    assert.match(css, /\.mero-tc\[dir=rtl\]\s+\.mero-tc__calendar\s*\{\s*direction:rtl/);
});

test('date picker keeps a bounded calendar and visible keyboard focus affordance', () => {
    assert.match(core, /role="dialog" aria-label=/);
    assert.match(core, /aria-haspopup="dialog"/);
    assert.match(core, /aria-expanded="false"/);
    assert.match(css, /width:min\(320px,calc\(100vw - 40px\)\)/);
    assert.match(css, /\.mero-tc__calendar button:focus-visible\s*\{outline:2px solid/);
    assert.match(css, /\.mero-tc__calendar-day:disabled\s*\{opacity:\.3;cursor:not-allowed\}/);
    assert.match(css, /@media\(max-width:767px\)\s*\{\.mero-tc__calendar\{width:min\(320px,calc\(100vw - 52px\)\)/);
});

test('interactive status regions and form controls retain accessible names and focus styling', () => {
    assert.match(core, /data-mero-status aria-live="polite"/);
    assert.match(core, /data-mero-map-status aria-live="polite"/);
    assert.match(core, /aria-label="<\?php echo esc_attr\( Mero_TC_Locale::translate\( 'Distance in kilometres'/);
    assert.match(core, /<input required type="email" name="customer_email"/);
    assert.match(core, /<input required type="tel" name="customer_phone"/);
    assert.match(css, /\.mero-tc__form input:focus/);
    assert.match(css, /\.mero-tc\s+\.mero-tc__form :focus-visible/);
});

test('Elementor provides responsive controls for the layout and form panels', () => {
    assert.match(widget, /add_responsive_control\(\s*'layout_gap'/);
    assert.match(widget, /add_responsive_control\(\s*'panel_padding'/);
    assert.match(widget, /add_responsive_control\(\s*'field_spacing'/);
    assert.match(widget, /add_responsive_control\(\s*'field_column_gap'/);
    assert.match(widget, /'panel_radius'\s*=>\s*array/);
    assert.match(widget, /foreach\s*\( array\([\s\S]*?'panel_radius'[\s\S]*?\)\s*as\s*\$control_id\s*=>\s*\$config \)\s*\{\s*\$this->add_responsive_control/);
});
