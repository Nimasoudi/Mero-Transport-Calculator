=== Mero Transport Cost Calculator ===
Contributors: nimasoudi
Tags: transport, moving, estimate, calculator, elementor
Requires at least: 6.4
Requires PHP: 7.4
Stable tag: 1.5.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A single-page transport estimate calculator with an Elementor widget, configurable rates, and editable move-type and space-size options.

== Description ==

Mero Transport Cost Calculator adds a responsive transport estimate calculator to WordPress. Use the Elementor widget or the [mero_transport_calculator] shortcode. The refreshed WordPress admin screens include pricing management and a searchable customer-request inbox. The Elementor Style tab provides per-widget controls for typography, colors, panels, inputs, choice cards, buttons, borders, shadows and responsive spacing.

Version 1.3.1 completes Persian and German translations for the refreshed administration screens and Elementor Style controls. Version 1.3.0 refreshes the admin experience, adds request inbox metrics and search, and expands Elementor styling controls. Earlier releases introduced configurable request retention and WordPress data-rights integration, Jalali and localized Gregorian date handling, built-in multilingual UI, Google Maps routing, customer notifications, PDF estimates, configurable pricing profiles and server-side quote calculation.

English is the source language. Built-in Persian and German catalogs cover the calculator interface and the plugin's WordPress administration, request inbox, PDF and email strings without requiring WPML. WPML String Translation remains optional for administrator-defined labels and company details.

This is an early developer MVP. Google Maps routing, a Persian Jalali date picker, customer/admin email notifications, estimate and optional pro-forma PDF documents, multilingual English/German/Persian UI, WPML language detection, and per-widget Elementor design controls are included. WPML String Translation optionally registers custom move/space/add-on labels and company details. Configurable data retention, customer data export/erasure and request anonymization controls are included.

== Installation ==

1. Upload the plugin folder to /wp-content/plugins/.
2. Activate the plugin.
3. Configure rates under Transport Calculator.
4. Add the Mero Transport Calculator widget in Elementor or use [mero_transport_calculator].

== Frequently Asked Questions ==

= 1.3.1 =
* Complete Persian and German translations for the refreshed admin screens and Elementor Style controls.
* Add regression coverage for translation catalog entries and widget-scoped style selectors.

= 1.3.0 =
* Refresh the WordPress settings screen and customer-request inbox with metrics, search and status badges.
* Expand Elementor Style controls and keep the LIVE estimate badge green by default.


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

== Changelog ==

= 1.5.5 =
* Increase the desktop sticky estimate offset to 144px and tablet offset to 120px to clear the site header; keep the panel static on mobile.
* Preserve currency direction, responsive form button, pricing, AJAX and routing behavior.

= 1.5.4 =
* Add a server-side setting to choose Jalali or Gregorian calendar for Persian date pickers; store submitted dates canonically as Gregorian ISO dates.

= 1.5.3 =
* Use brand-colored checkbox backgrounds with white checkmarks across the calculator.
* Use DANA Bold (700) for add-on service labels instead of DANA Black, preserving inherited font family and existing sizing/layout.

= 1.5.2 =
* Inherit the host website's primary brand color across calculator accents, selections and controls, with one fallback color when no theme primary color is available.
* Update Persian, German and English translations for the OpenStreetMap and multi-provider routing interface.
* Reduce the sticky estimate offset by 16px, halve horizontal section padding and set the total amount to 32px bold.
* Reduce selected-service icons on mobile screens.
* Use smaller, regular-weight typography for add-on labels and prices on mobile.

= 1.5.1 =
* Fix euro currency symbol alignment in left-to-right layouts.
* Offset the sticky estimate panel below the site header and improve submit button responsiveness.

= 1.5.0 =
* Add multi-provider international routing with OSRM, HeiGIT/openrouteservice, GraphHopper and Valhalla.
* Add service enable/disable, preferred provider, fallback order, endpoint configuration and administrator connection tests.
* Keep provider credentials server-side and preserve manual distance as the final fallback.
* Keep Leaflet map selection and existing pricing behavior.


= 1.4.1 =
* Replace Google Maps dependency with Leaflet map selection and server-side HeiGIT driving routes.
* Keep manual distance entry available as a fallback.
* Add configurable map tile URL and server-only routing API key.

= 1.3.1 =
* Add Persian and German translations for new admin and Elementor Style interface labels.
* Add POT catalog and widget-scoped CSS regression coverage.

= 1.3.0 =
* Refresh WordPress settings and request inbox interfaces.
* Add request overview metrics, searchable filters and responsive status presentation.
* Expand Elementor Style controls for panels, typography, inputs, cards, buttons, shadows and responsive spacing.
* Set the LIVE estimate badge to green by default and keep its colors customizable.

= 1.2.4 =
* Improve RTL keyboard navigation for move-type and space-size choice cards.
* Support Home/End navigation while preserving selected-state and native select synchronization.

= 1.2.3 =
* Add localized floor steppers, manual distance output and add-on card interaction states.

= 1.2.2 =
* Add the localized collapsible mobile price breakdown.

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
* Apply translations using the active WordPress locale; leave other text domains unchanged.
* Add automated translation fallback tests that run without WPML.

= 0.9.0 =
* Register custom move-type, space-size, add-on and company labels with WPML String Translation when available.
* Save the calculator language with each customer request and use it for PDF documents and notification emails.
* Translate custom labels and company details in the request inbox, generated PDFs and emails.
* Add automated WPML registration, lookup and locale-switching tests.

= 0.8.0 =
* Add visual management of move types and space sizes per default settings and pricing profile.
* Add custom options, labels, enabled state, ordering, multipliers, fixed fees and recommended mover counts.
* Validate selected options and pricing values on the server; preserve legacy JSON pricing settings.
* Add PHP pricing behavior tests and check the admin JavaScript in CI.

= 0.7.1 =
* Add automated Jalali/Gregorian conversion tests and stricter Jalali input validation.
* Add per-widget Elementor content and design controls.
* Add full English, German and Persian calculator UI with WPML language detection.

= 0.7.0 =
* Add per-widget Elementor content and design controls.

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
