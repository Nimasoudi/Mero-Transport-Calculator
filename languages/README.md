# Translation files

- `mero-transport-calculator.pot` is the gettext template for the plugin UI.
- `mero-transport-calculator-fa_IR.po` contains the Persian (Iran) translation.
- `mero-transport-calculator-fa_IR.mo` is the compiled catalog loaded by WordPress.

English is the source language and does not need a separate translation catalog. Regenerate the template after adding or changing translatable strings, then compile the Persian PO file to MO before release.


The calculator's public form interface also has built-in English, German and Persian catalogs in `includes/class-mero-tc-locale.php`. This internal catalog supports per-widget language overrides and does not depend on compiled gettext files. WPML String Translation is optional and is used only for administrator-authored add-on labels.
