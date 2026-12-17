# Mero Transport Cost Calculator

**A WordPress transport-estimate calculator with an Elementor widget.**  
**ماشین‌حساب برآورد هزینه حمل‌ونقل وردپرس با ویجت اختصاصی المنتور**

[English](#english) · [فارسی](#فارسی) · [Feature audit / ماتریس امکانات](FEATURE-MATRIX.md)

---

## English

### Overview
Mero Transport Cost Calculator adds a single-page transport estimate form to WordPress. It can be embedded with the Elementor widget or the `[mero_transport_calculator]` shortcode.

### Release status
- Version: **1.3.1**
- Status: **Early MVP / developer preview**
- Requirements: WordPress 6.4+, PHP 7.4+
- Elementor is needed for the widget; the shortcode works without Elementor.

### Included
- Complete Persian and German translations for the refreshed admin screens and Elementor Style controls
- Elementor widget: **Mero Transport Calculator**
- Shortcode: `[mero_transport_calculator]`
- Responsive single-page form and live estimate panel
- Admin-configurable currency symbol and position
- Configurable base fee, per-kilometre rate, stair fee, mover fee and tax percentage
- Editable add-on list
- Visual move-type and space-size option management for default pricing and each pricing profile: add, edit, remove, enable/disable, order and configure pricing values
- Refined WordPress admin settings and customer-request screens with responsive cards, request overview metrics, searchable inbox and status badges
- Green LIVE estimate badge matching the approved reference direction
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
- WordPress admin request inbox with status filters, customer search, workflow metrics and workflow updates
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

The calculator has a separate **Send estimate request** action. It validates the required customer name, email, phone, move date and processing-consent checkbox on the server, recalculates the estimate from the selected saved pricing profile, and stores the request and quote snapshot in a dedicated WordPress database table. Each saved request receives an `MTC-YYYYMMDD-000001`-style reference number. Manage requests under **Transport Calculator → Customer requests**; administrators can filter by status and update a request to New, Contacted, Accepted, Rejected or Completed. This table is owned by the plugin and does not create a CPT or depend on JetEngine. Email notifications and PDF estimate/pro-forma documents are included from version 0.3.0. Google Maps routing is available from version 0.4.0 when the two API keys are configured.

### Add-on format
Enter one add-on per line using `key|Label|Price`:

```text
packing|Full packing|80
unpacking|Unpacking|45
```

All configured amounts must use the same currency. Currency conversion is not provided.

### Remaining work in 1.1.0
This is an early MVP, not the complete feature set originally planned. The following are not included yet:
- Customer/admin email delivery still depends on the WordPress site's configured mail transport and deliverability.
- Legal review and publication of a complete site-specific privacy notice and retention schedule; plugin controls are technical tools and do not determine the lawful basis or statutory retention period for a particular business.

Default rates are sample values only. Configure and verify all rates before production use.

### Privacy, retention and data rights

Open **Transport Calculator → Privacy and data retention** to choose how long requests are kept (30, 90, 180, 365 or 730 days), then choose permanent deletion or anonymization after expiry. Automatic cleanup is disabled by default; enabling it schedules a daily WordPress cron task. Anonymization removes customer contact details, move date, addresses and free-text message while retaining the quote record and non-identifying request details.

The plugin registers a customer-request exporter and eraser with **Tools → Export Personal Data** and **Tools → Erase Personal Data**. These tools match request records by the supplied email address. Administrators can also permanently delete an individual request from **Customer requests**. Each new request records the configured privacy-notice version alongside the consent timestamp. Set a WordPress Privacy Policy page to show its link beside the consent checkbox. If Google Maps is enabled, the form displays a disclosure and link to Google's privacy policy.

These controls are technical support only. Choose a retention period and privacy-notice wording appropriate to your business, jurisdiction and legal obligations; the plugin does not provide legal advice or automatically create a compliant privacy policy.

### Security notes
- Settings require the `manage_options` capability and are sanitized.
- Quote requests are protected by a WordPress nonce.
- Totals are recalculated server-side; browser-submitted totals are not trusted.

### WPML String Translation for custom content

When WPML String Translation is active, saving the plugin settings registers administrator-authored strings automatically:

- Move-type and space-size labels in the default pricing setup and each named pricing profile.
- Add-on service labels in the default setup and pricing profiles.
- Company name and address used in customer PDFs and notification emails.
- Pricing profile names shown in the Elementor editor.

Each customer request stores the calculator language used at submission. Custom labels, company details and built-in PDF/email text are rendered in that language, including when a PDF is downloaded later from the admin inbox. Existing requests without a saved language use the current site/WPML language.

Find registered custom strings under **WPML → String Translation**, in the **Mero Transport Calculator** text context. Without WPML String Translation, saved source labels and normal WordPress text-domain translations continue to work. WPML is optional.

### Translation files
The Persian (Iran) gettext catalog is available in `languages/mero-transport-calculator-fa_IR.po` and the compiled `.mo` file. The `.pot` file is the source template. English is the default source language.

### Development
The plugin uses native WordPress hooks and Dompdf as its PDF rendering dependency. Jalali/Gregorian conversion helpers are covered by automated Node.js tests in GitHub Actions. Install production dependencies with `composer update --no-dev --prefer-dist --optimize-autoloader`; the GitHub Actions packaging workflow builds an installable ZIP that includes `vendor/`. Keep plugin classes and front-end selectors prefixed with `Mero_TC` / `mero-tc`.

### License and author
GPL-2.0-or-later. See [LICENSE](LICENSE).  
Nima Masoudi — [nimawebonline.ir](https://nimawebonline.ir/)

---

## فارسی

### معرفی
افزونه **Mero Transport Cost Calculator** یک فرم تک‌صفحه‌ای برای نمایش برآورد اولیه هزینه حمل‌ونقل در وردپرس است. می‌توانید آن را با ویجت اختصاصی المنتور یا شورت‌کد `[mero_transport_calculator]` در صفحه قرار دهید.

### وضعیت انتشار
- نسخه: **1.3.1**
- وضعیت: **نسخه اولیه و پیش‌نمایش توسعه‌دهنده**
- نیازمندی‌ها: وردپرس 6.4 به بالا و PHP 7.4 به بالا
- برای استفاده از ویجت، Elementor لازم است؛ شورت‌کد بدون المنتور نیز کار می‌کند.

### امکانات موجود
- تقویم جلالی برای فارسی با تبدیل تاریخ به ISO میلادی؛ آزمون خودکار تبدیل، سال کبیسه، ارقام فارسی/عربی و اعتبارسنجی تاریخ در CI اجرا می‌شود.
- ویجت اختصاصی **Mero Transport Calculator** برای المنتور
- شورت‌کد: `[mero_transport_calculator]`
- فرم تک‌صفحه‌ای واکنش‌گرا و پنل برآورد زنده
- تنظیم نماد ارز و محل نمایش آن از پیشخوان
- تنظیم هزینه پایه، نرخ هر کیلومتر، هزینه طبقات، هزینه نیروی انسانی و درصد مالیات
- مدیریت گرافیکی نوع جابه‌جایی و اندازه محل برای تعرفه پیش‌فرض و هر پروفایل؛ افزودن، حذف، فعال/غیرفعال‌سازی، ترتیب نمایش، برچسب و تنظیمات قیمت مستقل
- مدیریت فهرست خدمات جانبی
- محاسبه با AJAX و محاسبه مجدد مبلغ در سمت سرور
- استفاده از کیلومتر برای مسافت
- ارسال ایمیل تأیید برای مشتری و اعلان برای مدیر پس از ثبت درخواست
- تولید PDF برآورد با مشخصات شرکت و ریزهزینه‌ها
- تولید PDF پیش‌فاکتور غیرمالیاتی فقط در صورت درخواست صریح مشتری
- تنظیم گیرنده ایمیل مدیر، مشخصات شرکت، لوگو، پیشوند و اعتبار پیش‌فاکتور
- نمایش توضیح غیرقطعی بودن برآورد

### نصب
1. از بخش Code گزینه Download ZIP را انتخاب کنید.
2. فایل را استخراج و پوشه افزونه را در مسیر `wp-content/plugins/mero-transport-cost-calculator/` بارگذاری کنید.
3. افزونه **Mero Transport Cost Calculator** را در وردپرس فعال کنید.
4. تعرفه‌ها را از منوی **Transport Calculator** تنظیم کنید.
5. در المنتور ویجت **Mero Transport Calculator** را جست‌وجو و به صفحه اضافه کنید؛ یا از شورت‌کد استفاده کنید.

### مدیریت پروفایل‌های تعرفه

از بخش **Pricing profiles** در پیشخوان می‌توانید تا ۳۰ پروفایل بسازید. برای هر پروفایل نام، شناسه یکتا، ارز، محل نمایش نماد، هزینه پایه، نرخ هر کیلومتر، هزینه طبقات، نیروی انسانی و مالیات را تعیین کنید. خدمات جانبی نیز به‌صورت ردیف‌های جداگانه قابل افزودن و حذف هستند.

### قالب خدمات جانبی
هر خدمت را در یک خط و با قالب `key|عنوان|قیمت` وارد کنید:

```text
packing|بسته‌بندی کامل|80
unpacking|بازکردن بسته‌بندی|45
```

تمام مبالغ باید از یک ارز واحد باشند. تبدیل ارز در این نسخه وجود ندارد.

### مواردی که هنوز کامل نشده‌اند
این نسخه همچنان MVP توسعه‌دهندگان است و همه امکانات برنامه‌ریزی‌شده را پوشش نمی‌دهد. موارد زیر در نسخه فعلی باقی مانده‌اند:
- تحویل ایمیل به پیکربندی SMTP/ایمیل هاست وردپرس وابسته است؛ ارسال واقعی باید در محیط مقصد آزمایش شود.
- ابزارهای فنی نگهداری و حذف/ناشناس‌سازی خودکار درخواست‌ها، خروجی و حذف داده‌های شخصی وردپرس، ثبت نسخه اطلاعیه حریم خصوصی و نمایش افشای پردازش نشانی‌ها توسط Google Maps اضافه شده‌اند؛ انتخاب مدت نگهداری و متن سیاست متناسب با قوانین کسب‌وکار همچنان بر عهده مدیر سایت است.
- تحویل واقعی ایمیل همچنان به تنظیمات SMTP/هاست وابسته است و باید در محیط مقصد آزمایش شود.

تعرفه‌های پیش‌فرض صرفاً نمونه هستند و قیمت واقعی خدمات محسوب نمی‌شوند. پیش از استفاده عملی، تمام تعرفه‌ها را تنظیم و بررسی کنید.

### نکات امنیتی
- دسترسی تنظیمات به کاربران دارای قابلیت `manage_options` محدود شده و ورودی‌ها پاک‌سازی می‌شوند.
- درخواست محاسبه با nonce وردپرس اعتبارسنجی می‌شود.
- مبلغ در سمت سرور از روی تعرفه‌های ذخیره‌شده دوباره محاسبه می‌شود.

### زبان و بومی‌سازی ماشین‌حساب

در تنظیمات افزونه، مقدار **Default calculator language** را روی حالت خودکار یا یکی از زبان‌های انگلیسی، آلمانی و فارسی قرار دهید. حالت خودکار ابتدا زبان جاری صفحه را از WPML می‌خواند و در نبود WPML از locale وردپرس استفاده می‌کند. در ویجت المنتور نیز کنترل **Calculator language** وجود دارد؛ مقدار آن می‌تواند از تنظیم عمومی پیروی کند یا فقط برای همان نمونه ماشین‌حساب زبان مستقلی تعیین کند.

- فارسی: رابط راست‌چین، تاریخ‌نگار جلالی و تبدیل تاریخ انتخاب‌شده به تاریخ میلادی استاندارد برای ذخیره‌سازی و محاسبات.
- آلمانی: رابط آلمانی با جهت چپ‌به‌راست و ورودی تاریخ میلادی با locale آلمانی.
- انگلیسی: زبان پایه با جهت چپ‌به‌راست و تاریخ میلادی.
- WPML اجباری نیست. در صورت فعال بودن WPML String Translation، برچسب انواع جابه‌جایی، اندازه محل، خدمات جانبی و نام/نشانی شرکت هنگام ذخیره تنظیمات ثبت می‌شوند و قابل ترجمه هستند.
- زبان انتخاب‌شده هنگام ثبت هر درخواست ذخیره می‌شود تا PDF و ایمیل‌ها، حتی هنگام دانلود مجدد سند از پیشخوان، به همان زبان تولید شوند.

رشته‌های ثبت‌شده را در مسیر **WPML → String Translation** و در context با نام **Mero Transport Calculator** پیدا کنید. بدون WPML، برچسب‌های اصلی ذخیره‌شده و ترجمه‌های معمول text-domain وردپرس حفظ می‌شوند.

فایل‌های gettext فارسی در مسیر `languages/` برای رشته‌های وردپرس/المنتور نگهداری می‌شوند؛ کاتالوگ رابط عمومی ماشین‌حساب نیز از resolver داخلی سه‌زبانه استفاده می‌کند.

### توسعه و مجوز
افزونه بر پایه هوک‌های استاندارد وردپرس است و برای تولید PDF از Dompdf استفاده می‌کند. فایل ZIP نصب‌پذیر باید از artifact گردش‌کار GitHub Actions دریافت شود تا پوشه `vendor` نیز همراه افزونه باشد. برای کلاس‌ها و انتخابگرهای رابط کاربری از پیشوندهای `Mero_TC` و `mero-tc` استفاده کنید.

مجوز GPL-2.0-or-later؛ جزئیات در [LICENSE](LICENSE).  
توسعه‌دهنده: نیما مسعودی — [nimawebonline.ir](https://nimawebonline.ir/)

## Configurable move types and space sizes

The **Default pricing** editor and each named pricing profile include visual option managers for move types and space sizes. Add or remove options, change their keys and labels, enable or disable them, and set their display order.

- Move types: multiplier and fixed fee.
- Space sizes: fixed fee and recommended mover count.
- Other pricing rules: long-distance threshold/rate, early-booking discount and tax enablement.
- At least one active move type and one active space size are kept available.
- Each pricing profile stores its own option list. The default profile remains the fallback for existing widgets and shortcodes.

Option keys are validated and prices are resolved from saved server-side settings. Values submitted by the browser are treated only as selections; they cannot override configured prices. Existing installations with previously saved JSON pricing rules retain their built-in options and numeric rules.

## Elementor widget design controls (0.7.0)

The Elementor widget now exposes per-instance controls without changing the calculator's default appearance:

- Content: show or hide the introduction, live estimate summary, optional message field and optional pro forma checkbox. Required pricing inputs, move date, customer contact fields and processing consent remain available to preserve valid quote and request processing.
- Typography: heading, field labels, inputs, estimate total and estimate breakdown.
- Colors: accent, primary and secondary text, form and summary backgrounds, input background/text and button background/text.
- Layout and spacing: responsive panel padding, form/summary gap, field spacing and two-column field gap.
- Borders: panel border and responsive panel, input and button corner radii.
- Interactive states: button hover colors and input focus border color.

All generated Elementor selectors target the widget wrapper and its own calculator instance, allowing different calculator widgets on the same page to use independent presentation settings. Unset controls retain the stylesheet defaults.
