# Mero Transport Cost Calculator

**A WordPress transport-estimate calculator with an Elementor widget.**  
**ماشین‌حساب برآورد هزینه حمل‌ونقل وردپرس با ویجت اختصاصی المنتور**

[English](#english) · [فارسی](#فارسی) · [Feature audit / ماتریس امکانات](FEATURE-MATRIX.md)

---

## English

### Overview
Mero Transport Cost Calculator adds a single-page transport estimate form to WordPress. It can be embedded with the Elementor widget or the `[mero_transport_calculator]` shortcode.

### Release status
- Version: **1.2.4**
- Status: **Early MVP / developer preview**
- Requirements: WordPress 6.4+, PHP 7.4+
- Elementor is needed for the widget; the shortcode works without Elementor.

### Included
- Elementor widget: **Mero Transport Calculator**
- Shortcode: `[mero_transport_calculator]`
- Responsive single-page form and live estimate panel
- Admin-configurable currency symbol and position
- Configurable base fee, per-kilometre rate, stair fee, mover fee and tax percentage
- Editable add-on list
- Visual move-type and space-size option management for default pricing and each pricing profile: add, edit, remove, enable/disable, order and configure pricing values
- Nonce-protected AJAX quote calculation; the server recalculates totals from saved rates
- Kilometres as the distance unit
- Optional Google Maps with click-to-select origin/destination and Places address autocomplete
- Server-side Google Routes API driving distance; route is revalidated before quote and request storage
- Manual distance mode remains available; its slider is hidden by default when map mode is configured
- Separate restricted browser and server API keys; server key is never sent to the browser
- Separate customer request submission with first/last name, email, phone, move date, addresses and message
- Required processing-consent checkbox (separate from marketing consent); optionally links to the site's WordPress Privacy Policy and records the configured notice version with each request.
- Persistent request records with unique request numbers and server-calculated quote snapshots
- Configurable retention period (30/90/180/365/730 days) with automatic daily deletion or anonymization; disabled by default
- WordPress personal-data export and erasure integration for request records, plus secure per-request deletion in the admin inbox
- Optional Google Maps privacy disclosure when map features are enabled
- WordPress admin request inbox with status filters and workflow updates
- Customer and administrator email notifications with request details and quote breakdown
- Branded A4 estimate PDF attachment and secure admin-side PDF download
- Optional non-tax pro forma PDF, generated only after explicit customer opt-in
- Configurable admin recipient, company details/logo, pro forma prefix and validity period
- Non-binding estimate disclaimer
- Locale-aware date picker: Jalali calendar and Persian numerals in Persian; Gregorian calendar with German day-month-year and English month-day-year formatting; all locales submit canonical Gregorian ISO dates.
- Built-in English, German and Persian catalogs for calculator UI, WordPress admin screens, request inbox, PDF documents, email notifications, Google Maps validation messages and Elementor style controls; WPML is not required for these standard translations.
- Optional WPML String Translation remains available for administrator-defined labels and company details.

### Recent UI accessibility refinements (1.2.4)
- Move-type and space-size choice cards use RTL-aware horizontal arrow-key navigation.
- Home and End move focus to and select the first or last available choice.
- Existing native select values and submitted field names remain unchanged.

### Installation
1. Download the installable ZIP from the **Build installable plugin ZIP** GitHub Actions artifact (the source-code ZIP does not include Composer dependencies).
2. Extract it and upload the plugin directory to `wp-content/plugins/mero-transport-cost-calculator/`.
3. Activate **Mero Transport Cost Calculator** in WordPress.
4. Configure rates under **Transport Calculator**.
5. In Elementor, search for **Mero Transport Calculator** and add the widget to a page. Or use the shortcode.

### Independent calculator profiles

The global settings remain the **Default settings** profile for backward compatibility. To create named profiles, open **Transport Calculator** in WordPress and use the visual **Pricing profiles** editor. Add a profile, enter its display name and unique ID, then configure its currency, base fee, per-kilometre rate, stair fee, mover fee, tax, add-on services, move types and space sizes. Move and space options can be added, edited, removed, enabled/disabled and ordered; their labels and pricing values are saved independently per profile. Up to 30 profiles are supported.

Select the saved profile in the Elementor widget's **Pricing profile** control. Shortcodes can select the same profile with `[mero_transport_calculator profile_id="hamburg-standard"]`. The server resolves the ID against saved profiles and rejects unknown IDs; browser-submitted prices or profile settings are never accepted. Existing pages that omit `profile_id` continue using the original global settings.

### Customer estimate requests

The calculator stores a server-calculated, non-binding estimate snapshot with each submitted customer request. Request handling, retention and privacy controls are documented in the feature matrix and the WordPress administration settings.

## فارسی

### معرفی
افزونه Mero Transport Cost Calculator فرم برآورد هزینه جابه‌جایی را به وردپرس اضافه می‌کند و از طریق ویجت المنتور یا شورت‌کد قابل استفاده است.

### وضعیت انتشار
- نسخه: **1.2.4**
- وضعیت: **پیش‌نمایش توسعه‌دهنده**
- نیازمندی‌ها: WordPress 6.4 و PHP 7.4 به بالا
- برای استفاده از ویجت به المنتور نیاز است؛ شورت‌کد مستقل از المنتور کار می‌کند.

### دسترس‌پذیری صفحه‌کلید
- حرکت افقی بین کارت‌های انتخابی در رابط فارسی با جهت RTL هماهنگ شده است.
- کلیدهای Home و End امکان رفتن به اولین و آخرین گزینه را فراهم می‌کنند.
- مقادیر اصلی select و داده‌های ارسالی فرم بدون تغییر باقی می‌مانند.
