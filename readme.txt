=== Mero Transport Cost Calculator ===
Contributors: nimasoudi
Tags: transport, moving, estimate, calculator, elementor
Requires at least: 6.4
Requires PHP: 7.4
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A single-page transport estimate calculator with an Elementor widget and configurable rates.

== Description ==

Mero Transport Cost Calculator adds a responsive transport estimate calculator to WordPress. Use the Elementor widget or the [mero_transport_calculator] shortcode.

Version 0.2.0 adds configurable pricing profiles and server-side pricing rules, plus customer estimate requests stored with unique request numbers and quote snapshots.

A Persian (Iran) gettext translation is included. English is the source language.

This is an early MVP. Map routing, Jalali date picker, customer/admin email workflows, estimate and pro-forma PDF documents, full WPML integration, configurable retention controls and comprehensive Elementor styling are not included yet.

== Installation ==

1. Upload the plugin folder to /wp-content/plugins/.
2. Activate the plugin.
3. Configure rates under Transport Calculator.
4. Add the Mero Transport Calculator widget in Elementor or use [mero_transport_calculator].

== Frequently Asked Questions ==

= Does it require Elementor? =
Elementor is required for the widget. The shortcode can be used without Elementor.

= Does it convert currencies? =
No. Configure one currency symbol and use that currency for all rates.

= Is the estimate a binding offer? =
No. The displayed amount is an indicative, non-binding estimate.

== Changelog ==

= 0.6.0 =
* Add English, German and Persian calculator UI.
* Add automatic WPML/WordPress language detection and per-widget language override.
* Add Jalali date picker for Persian and localized Gregorian dates for English/German.


= 0.2.0 =
* Added independent pricing profiles and configurable server-side pricing rules.
* Added customer estimate requests, unique request numbers and admin status management.
* Added required processing consent and request validation.

= 0.1.0 =
* Initial developer preview.
* Elementor widget and shortcode.
* Configurable rates, add-ons and currency display.
* Server-side quote calculation.
