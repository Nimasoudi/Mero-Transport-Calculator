=== Mero Transport Cost Calculator ===
Contributors: nimasoudi
Tags: transport, moving, estimate, calculator, elementor
Requires at least: 6.4
Requires PHP: 7.4
Stable tag: 1.2.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A single-page transport estimate calculator with an Elementor widget, configurable rates, and editable move-type and space-size options.

== Description ==

Mero Transport Cost Calculator adds a responsive transport estimate calculator to WordPress. Use the Elementor widget or the [mero_transport_calculator] shortcode.

Version 1.1.0 adds configurable customer-request retention, scheduled deletion or anonymization, WordPress personal-data export/erasure integration, per-request admin deletion, versioned consent records and privacy disclosures. Version 1.0.2 adds a locale-aware date picker with Jalali dates for Persian and localized Gregorian dates for German and English. Version 1.0.0 adds built-in Persian and German translations for plugin administration, customer requests, PDFs and email notifications. Version 0.8.0 adds visual per-profile move-type and space-size option management. Version 0.2.0 introduced configurable pricing profiles and server-side pricing rules, plus customer estimate requests stored with unique request numbers and quote snapshots.

English is the source language. Built-in Persian and German catalogs cover the calculator interface and the plugin's WordPress administration, request inbox, PDF and email strings without requiring WPML. WPML String Translation remains optional for administrator-defined labels and company details.

This is an early developer MVP. Google Maps routing, a Persian Jalali date picker, customer/admin email notifications, estimate and optional pro-forma PDF documents, multilingual English/German/Persian UI, WPML language detection, and per-widget Elementor design controls are included. WPML String Translation optionally registers custom move/space/add-on labels and company details. Configurable data retention, customer data export/erasure and request anonymization controls are included.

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

= 1.2.2 =
* Add an accessible, localized collapsible price breakdown to the sticky mobile estimate panel.

= 1.2.3 =
* Add localized, accessible increment/decrement controls for pickup and drop-off floors.
* Show the current manual distance slider value and improve add-on card selected/focus states.

= 1.2.4 =
* Make choice-card arrow navigation follow the visual direction in RTL layouts.
* Add Home/End keyboard shortcuts to move to and select the first or last choice.

== Changelog ==

= 1.2.4 =
* Improve RTL keyboard navigation for move-type and space-size choice cards.
* Support Home/End navigation while preserving selected-state and native select synchronization.

= 1.2.3 =
* Add localized, accessible increment/decrement controls for pickup and drop-off floors.
* Show the current manual distance slider value and improve add-on card selected/focus states.

= 1.2.2 =
* Add an accessible, localized collapsible price breakdown to the sticky mobile estimate panel.

= 1.2.1 =
* Improve the live estimate panel with a live summary of distance, movers, stairs and selected additional services.
* Add keyboard arrow-key navigation and state synchronization for selectable move and space cards.
* Debounce quote recalculation while adjusting the distance slider and expose its current value accessibly.
* Improve reduced-motion support and distance-slider focus styling.
* Correct the Stable tag metadata.

= 1.2.0 =
* Restore the approved reference calculator visual system with a warm canvas, white form, orange accent and dark estimate panel.
* Add selectable move-type and space-size cards and localized three-stage headings.
* Restyle additional services and improve responsive layout and form controls.

= 1.1.0 =
* Add configurable request retention with daily deletion or anonymization; automatic cleanup is disabled by default.
* Integrate customer requests with WordPress personal data export and erasure tools.
* Add secure per-request deletion in the admin inbox and record the privacy notice version with consent.
* Link the site's privacy policy and disclose Google Maps address processing when map features are enabled.

= 1.0.2 =
* Use a locale-aware date picker: Jalali for Persian, Gregorian for German and English.
* Format and parse localized dates while submitting canonical Gregorian ISO dates.
* Improve responsive calendar sizing, keyboard support and automated date validation tests.

= 1.0.1 =
* Complete built-in Persian and German translations for Google Maps validation and Elementor styling controls.
* Translate dynamic pricing labels in default settings and named pricing profiles.
* Add automated coverage for built-in move-type/add-on labels and translation fallback without WPML.

= 1.0.0 =
* Add built-in Persian and German translations for plugin gettext strings.
* Cover administration settings, Elementor controls, request inbox, PDF documents and customer/admin email notifications.
* Apply built-in translations without requiring WPML.

== Upgrade Notice ==

= 1.2.4 =
Choice-card keyboard navigation now follows RTL direction and supports Home/End shortcuts.