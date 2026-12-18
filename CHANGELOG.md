## 1.5.5 — Sticky estimate header clearance

- Increase the desktop live-estimate column offset to 144px and the tablet offset to 120px so the dark estimate panel remains below the site header while scrolling.
- Keep the estimate panel non-sticky on mobile.
- Preserve the existing currency direction, responsive request button, pricing, AJAX, map and OSRM behavior.
- Add Chromium regression coverage for desktop, tablet and mobile sticky positioning.

## 1.5.4 — Configurable Persian calendar

- Add a server-side admin setting to choose Jalali (Solar Hijri) or Gregorian date display when the calculator language is Persian.
- Keep Jalali as the default to preserve existing behavior; English and German date pickers are unaffected.
- Keep submitted and stored dates canonical as Gregorian `YYYY-MM-DD` for server validation and request records.
- Add regression tests for Persian-labeled Gregorian date parsing and formatting.

## 1.5.3 — Brand checkboxes and DANA Bold add-on labels

- Replace native checkbox rendering with consistent custom checkboxes: selected backgrounds inherit the calculator's brand color and the checkmark is white.
- Apply DANA's bold weight (700) to add-on service labels instead of the heavier black weight; retain inherited theme font family and existing sizing/layout.
- Keep pricing, AJAX recalculation, routing and the confirmed OSRM map workflow unchanged.

## 1.5.2 — Mobile service, add-on typography and brand color inheritance

- Inherit the host website's primary brand color across calculator accents, selection states, buttons and related controls; use one fallback color only when no supported theme primary color is defined.
- Update Persian, German and English routing/map interface translations for OpenStreetMap and multi-provider routing.
- Reduce the sticky estimate panel offset by 16px, halve the calculator section's horizontal padding, and set the total amount to 32px bold.

- Reduce selected-service card check icons and any service-card SVG icons on mobile.
- Use smaller, regular-weight add-on labels, headings and prices on mobile for a lighter visual hierarchy.
- Keep desktop styling and calculator behavior unchanged.

## 1.5.0 — Multi-provider international routing

- Add OSRM, HeiGIT/openrouteservice, GraphHopper and Valhalla routing adapters.
- Add provider enable/disable controls, preferred provider, configurable fallback order and endpoint URLs.
- Keep API keys server-side and preserve saved keys when password fields are left blank.
- Add an administrator-only routing connectivity test using a sample Berlin route.
- Automatically fall back to the next configured provider when a routing request fails; preserve manual distance entry as the final fallback.
- Keep Leaflet map selection, OpenStreetMap tiles, calculator layout and pricing behavior.
- Neshan and Balad are deferred to a later release.

## 1.4.1 — Google-free map routing

- Replace Google Maps JavaScript and Routes API dependencies with Leaflet and the HeiGIT Directions API.
- Keep the routing API key server-side and add map tile URL configuration.
- Add click-to-select pickup and destination points, route geometry rendering, and manual-distance fallback.
- Note: the public OpenStreetMap tile endpoint is best-effort and must be replaced with a commercial tile provider for production traffic.

## 1.3.3 — Add-on details and live quote UX

- Add optional captions/descriptions to add-on services in the frontend and profile editor, preserving legacy three-part add-on records.
- Display add-on cards in two columns and compact native radio controls.
- Add a circular accent-filled white checkmark to selected Home / Space option cards.
- Recalculate the black live estimate panel through AJAX as selections and field values change, without a page refresh; ignore stale quote responses.
- Bump asset version to 1.3.3.

## 1.3.2 — Live estimate visibility and sticky header offset

- Invalidate stale frontend CSS/JavaScript caches by bumping the plugin asset version.
- Strengthen the green animated LIVE badge styles so the summary's generic span typography cannot override the badge.
- Calculate sticky summary offsets using the WordPress admin-bar height plus responsive site-header clearance.
- Preserve reduced-motion support and existing calculator behavior.

## 1.3.1 — Admin and Elementor translation audit

- Add complete Persian and German translations for the refreshed admin settings header, request inbox metrics/search/filter actions, and the expanded Elementor Style tab.
- Add integration coverage ensuring new interface labels are translated, POT entries are complete, and Elementor-generated selectors remain scoped to each widget instance.
- Bump the plugin version to 1.3.1.

## 1.3.0 — Admin experience and Elementor style customization

- Refresh the WordPress calculator settings screen with a responsive management layout while preserving all existing settings, pricing profiles and saved data.
- Upgrade the customer request inbox with status overview metrics, search by request number/customer/email/phone, responsive table presentation and clear status badges.
- Expand Elementor Style controls for canvas, heading and intro typography, LIVE badge, form and estimate panels, inputs, choice cards, selected states, add-on cards, buttons, borders, radii, shadows and responsive spacing.
- Style the LIVE estimate eyebrow as a green badge by default, with Elementor controls to customize its background and text colors.
- Add WordPress/Elementor integration coverage and Chromium verification for the green LIVE badge.
- Bump the plugin version to 1.3.0.

## 1.2.4 — RTL choice-card keyboard accessibility

- Make horizontal arrow-key navigation follow the visual direction in RTL layouts while preserving standard LTR behavior.
- Add Home/End shortcuts to focus and select the first/last available move-type or space-size choice.
- Keep the native select controls, selected values and submitted field names unchanged.
- Add source-level UI regression coverage and bump the plugin version to 1.2.4.

## 1.2.3 — Add-on and move-detail controls

- Add localized, accessible increment/decrement buttons to pickup and drop-off floor inputs, respecting each field's minimum and maximum values.
- Keep the existing numeric inputs and submitted field names unchanged; synchronize controls after manual edits and form reset.
- Display the current manual distance slider value in kilometres.
- Improve add-on card hover, selected, keyboard-focus and price-badge styling.
- Add source-level UI regression tests and bump the plugin version to 1.2.3.

## 1.2.2 — Compact mobile estimate panel

- Keep the live estimate total visible in the sticky mobile panel while allowing customers to expand or collapse the detailed price breakdown.
- Localize the toggle labels for English, German and Persian and expose its state through `aria-expanded`.
- Preserve the full price breakdown on desktop and leave quote calculations and submitted data unchanged.
- Add regression coverage for the mobile disclosure behavior and bump the plugin version to 1.2.2.

## 1.2.1 — Calculator interaction and estimate-summary polish

- Add a live, localized move-details summary for distance, mover count, pickup/drop-off stairs and selected add-on count.
- Add keyboard arrow navigation and synchronized selected state for move-type and space-size choice cards.
- Debounce distance-slider quote recalculation to avoid sending a request for every pointer movement.
- Expose the slider's current value through its accessible value text and improve focus/reduced-motion styling.
- Correct the WordPress readme Stable tag metadata and update its feature description.
- Bump the plugin version to 1.2.1.

## 1.2.0 — Reference calculator UI restoration

- Restore the warm cream, white form and dark live-estimate visual system from the approved design reference.
- Present move-type and space-size choices as accessible selectable cards while retaining the original select fields as submitted values.
- Add localized three-stage headings for English, German and Persian.
- Restyle optional add-ons as selectable cards and improve form controls, live estimate hierarchy and responsive spacing.
- Keep existing server-side quote calculation, route, request submission, privacy, document and notification behavior unchanged.
- Add source-level UI regression tests; real browser visual checks remain part of staging verification.

## 1.1.0 — Privacy and data rights

- Add configurable request retention (30/90/180/365/730 days) with daily permanent deletion or anonymization; automatic cleanup remains disabled by default.
- Add WordPress personal-data exporter and eraser callbacks for customer request records.
- Add secure per-request deletion to the admin request inbox.
- Record a configurable privacy-notice version with each request consent.
- Link the configured WordPress Privacy Policy and show Google Maps address-processing disclosure when map features are enabled.
- Add automated PHP tests for privacy hook registration, export, erasure, retention and anonymization.

## 1.0.2

- Use one locale-aware date picker for Persian (Jalali), German and English (Gregorian).
- Keep the submitted move date in canonical Gregorian `YYYY-MM-DD` format for server validation and storage.
- Localize calendar month/day labels, date display and parsing; support Persian and Arabic digits and ISO input.
- Improve keyboard access, focus states, scoped multi-instance initialization and responsive calendar sizing.
- Add automated coverage for locale formatting, parsing, invalid dates and minimum-date validation.

# Changelog

## Unreleased
- Add WordPress integration coverage for request persistence, Dompdf estimate/pro forma PDF rendering, customer/admin email notifications, PDF attachment lifecycle and disabled-notification behavior.
- Add WordPress integration coverage for server-side quote calculations, including distance tiers, configurable options, add-ons, discounts, tax and named pricing profiles.
- Verify quote endpoints reject invalid profile tokens and unknown profiles, and ignore client-supplied price overrides.
- Add WordPress integration coverage for privacy export pagination, email-scoped erasure, default-disabled retention, expired-record deletion and anonymization while preserving non-personal quote data.

## 1.0.1 — Translation coverage audit
- Complete Persian and German translations for Google Maps validation messages and Elementor style-control labels.
- Translate dynamic pricing field labels in default settings and named pricing profiles.
- Add automated tests for standard move-type and add-on labels without WPML, and verify custom labels retain their source text when no translation is configured.

## 1.0.0 — Built-in Persian and German translation coverage
- Extend the internal translation catalogs to cover WordPress administration, Elementor controls, customer request inbox, PDF estimates and email notifications.
- Apply built-in translations through the plugin-specific WordPress gettext filter, using the active WordPress locale and leaving other text domains untouched.
- Keep English as the source language and retain optional WPML String Translation only for administrator-authored custom labels and company details.
- Add automated tests for German/Persian translation fallback without WPML.

## 0.9.0 — WPML custom string coverage
- Register administrator-authored move-type, space-size and add-on labels with WPML String Translation when available.
- Register company name and address for translation and render translated values in PDFs and notification emails.
- Persist the calculator language with each request and use it when rendering documents and email notifications later.
- Translate saved custom labels in the request inbox, PDFs and emails; preserve fallback behavior when WPML is unavailable.
- Switch and restore WordPress/WPML locale around generated customer documents and notification content.
- Add automated PHP tests for custom string registration, translation lookup and locale switching.

## 0.8.0 — Configurable move and space options
- Add visual move-type and space-size editors to default pricing and every named pricing profile.
- Allow administrators to add, edit, remove, enable/disable and order options with custom labels.
- Connect move-type multipliers/fixed fees and space-size fixed fees/recommended mover counts to server-side quote calculation.
- Replace the advanced JSON-only editor with structured controls for option and advanced pricing rules.
- Preserve legacy JSON pricing rules and keep at least one active option in each group.
- Add PHP behavior tests for custom options, disabled options, pricing calculations and legacy compatibility; extend CI checks for admin JavaScript.

## 0.7.1 — Jalali date reliability and tests
- Expose reusable Jalali/Gregorian conversion helpers for browser use and automated Node.js tests.
- Validate manually entered Jalali dates with strict month/day checks and canonical ISO Gregorian output.
- Accept Persian and Arabic-Indic numerals and slash or hyphen date separators.
- Add automated tests for Nowruz boundaries, leap-year dates, invalid dates, numeral normalization and minimum-date validation.
- Run Jalali conversion tests as part of GitHub Actions.

## 0.7.0 — Elementor design controls
- Add per-widget visibility controls for the introduction, live estimate summary, optional message field and optional pro forma checkbox.
- Keep required pricing, date, contact and consent inputs available so hiding optional presentation elements cannot bypass request validation.
- Add per-widget typography, colors, panel backgrounds, borders, corner radii, spacing and input/button styling controls.
- Add responsive controls for panel padding, layout gap, field spacing, two-column field gap and corner radii.
- Add configurable button hover and input focus-visible states.
- Scope generated styles to the current Elementor widget instance; preserve existing front-end defaults when controls are unchanged.

## 0.6.0 — Multilingual calculator interface
- Add a global calculator language setting with automatic page-language detection, English, German and Persian options.
- Detect the current WPML page language when WPML is active; fall back to the WordPress site locale when it is not.
- Add an independent language override to each Elementor calculator widget and a `language` shortcode attribute.
- Translate the customer-facing calculator form, labels, validation feedback and route/request status messages into Persian and natural German.
- Apply RTL direction and scoped RTL styles to Persian calculator instances without affecting other widgets on the page.
- Add a Persian Jalali date picker while retaining canonical ISO Gregorian dates for server-side validation, pricing and storage; use localized Gregorian date inputs for English and German.
- Add optional WPML String Translation registration for administrator-defined add-on labels.
- Keep WPML optional; the three built-in calculator languages work without it.

## 0.4.0 — Google Maps routing
- Add optional Google Maps JavaScript map with click-to-select pickup and destination points.
- Add Places autocomplete for both address fields.
- Add server-side Google Routes API driving-distance calculation and revalidation during quote updates and request submission.
- Keep a manual kilometre slider as an alternative, hidden by default when Google Maps is configured.
- Store browser and server API keys separately; the Routes key is never exposed to front-end scripts.
- Add short-lived route caching and per-IP request throttling to limit unnecessary API usage.
- Add admin controls and setup guidance for enabling Google Maps and configuring restricted API keys.
- Add customer/admin email notifications with attached estimate PDF.
- Add customer opt-in for a non-tax pro forma PDF; no pro forma is generated unless explicitly requested.
- Add company identity/logo, admin recipient, notification toggles, pro forma numbering prefix and validity settings.
- Add secure, capability- and nonce-protected admin PDF downloads.
- Add Dompdf as a Composer dependency and a GitHub Actions workflow to package the installable plugin ZIP with production dependencies.

## 0.3.0 — Email and PDF documents
- Add a dedicated WordPress database table for customer estimate requests, with unique request numbers and saved server-calculated quote snapshots.
- Add customer contact fields, required processing consent, server-side validation and a separate request submission action.
- Add an admin request inbox with status filters, move details, estimate totals and status updates.
- Keep request storage plugin-owned and independent of JetEngine/CPT registrations.
- Add a server-side pricing engine with per-profile move-type multipliers/fixed fees and space-size fees/recommended mover settings.
- Add configurable local/long-distance threshold and long-distance kilometre rate.
- Add configurable early-booking discount (fixed amount or percentage) with a minimum advance-booking window.
- Add a per-profile tax enable/disable rule and show the discount line in the live estimate breakdown.
- Validate and normalize pricing rules on save; quote totals continue to be calculated from trusted server-side settings.
- Add a visual admin editor to create, edit and remove up to 30 named pricing profiles without editing JSON.
- Add per-profile fields for currency, currency position, base fee, kilometre rate, stair fee, mover fee, tax and repeatable add-on service rows.
- Preserve the previous JSON profile payload as a backward-compatible settings migration input.
- Add named pricing profiles that can be assigned per Elementor widget or shortcode; legacy global settings remain the default.
- Validate profile IDs and resolve all profile pricing from saved server-side settings during quote requests.


## 0.1.0 — Initial developer preview

- Added WordPress plugin bootstrap, shortcode, and Elementor widget.
- Added responsive single-page calculator UI with live AJAX quote recalculation.
- Added admin settings for currency display, base fee, kilometre rate, stairs, movers, tax, and editable add-ons.
- Added bilingual Persian/English repository documentation.
- Added Persian gettext source (.po), template (.pot), and compiled catalog (.mo).
- Added repository standards, issue/PR templates, security policy, roadmap, and GitHub Actions checks.
- Added translation loading and localized default property-size and add-on labels.
- Documented features that remain outside this early MVP.
