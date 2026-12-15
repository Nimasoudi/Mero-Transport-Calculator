# Feature matrix / ماتریس وضعیت امکانات

This document audits the current development branch, based on the 0.4.0 developer preview. It distinguishes visible form fields from features that are connected to the pricing engine or persist data.

این سند کد واقعی نسخه **0.4.0** را بررسی می‌کند و بین فیلدهای قابل‌مشاهده در فرم و قابلیت‌هایی که واقعاً در محاسبه قیمت یا ذخیره اطلاعات دخیل هستند تفاوت می‌گذارد.

## Implemented / پیاده‌سازی‌شده

| Area | English | فارسی |
|---|---|---|
| WordPress | Plugin bootstrap, admin settings page, shortcode | هسته افزونه، صفحه تنظیمات پیشخوان و شورت‌کد |
| Elementor | Dedicated widget in the Mero category | ویجت اختصاصی در دسته Mero |
| Form | Single-page responsive form | فرم تک‌صفحه‌ای واکنش‌گرا |
| Quote calculation | AJAX request protected by a WordPress nonce; total recalculated in PHP from saved settings | محاسبه AJAX با nonce وردپرس و محاسبه مجدد مبلغ در PHP بر اساس تنظیمات ذخیره‌شده |
| Pricing inputs | Base fee, distance in km, pickup/drop-off stairs, movers, selected add-ons, configurable move-type multipliers/fixed fees, space-size fees, long-distance rate, early-booking discount and optional tax | هزینه پایه، مسافت کیلومتری، طبقات، نیرو، خدمات جانبی، ضرایب و هزینه ثابت نوع جابه‌جایی، هزینه اندازه محل، نرخ مسافت طولانی، تخفیف رزرو زودهنگام و مالیات اختیاری |
| Admin pricing | Default pricing plus up to 30 named visual pricing profiles; each profile has its own currency, base fee, per-km rate, stair fee, mover fee, tax and add-ons | تعرفه پیش‌فرض به‌همراه حداکثر ۳۰ پروفایل گرافیکی مستقل؛ هر پروفایل ارز، هزینه پایه، نرخ کیلومتر، طبقات، نیروی انسانی، مالیات و خدمات جانبی مستقل دارد |
| Elementor profile assignment | Select a saved pricing profile for each widget; shortcodes accept `profile_id` | انتخاب پروفایل ذخیره‌شده برای هر ویجت؛ شورت‌کد نیز از `profile_id` پشتیبانی می‌کند |
| Estimate display | Currency-formatted base, extra, discount, tax and total breakdown; non-binding estimate disclaimer | نمایش هزینه پایه، هزینه‌های افزوده، تخفیف، مالیات و مبلغ نهایی با ارز انتخابی؛ همراه با توضیح غیرقطعی بودن برآورد |
| Customer requests | Required customer contact form and processing consent; server-side validation; persistent request number and quote snapshot in a plugin-owned database table | فرم اطلاعات تماس و رضایت پردازش؛ اعتبارسنجی سمت سرور؛ ذخیره درخواست با شماره اختصاصی و snapshot برآورد در جدول اختصاصی افزونه |
| Request administration | Admin inbox with status filtering, move details, estimate amount and status updates | صندوق درخواست‌ها در پیشخوان با فیلتر وضعیت، جزئیات جابه‌جایی، مبلغ برآورد و امکان تغییر وضعیت |
| Date input | Persian WordPress locales receive a Jalali calendar UI; the submitted date remains ISO Gregorian for server validation and storage. Other locales retain the native date input with locale hint. | Optional map with click-to-select origin/destination, Places autocomplete and server-verified Google Routes driving distance; manual km mode remains available | نقشه اختیاری با انتخاب نقطه مبدأ و مقصد، تکمیل خودکار آدرس و محاسبه و اعتبارسنجی مسافت جاده‌ای با Routes API در سرور؛ حالت دستی کیلومتر نیز در دسترس است |
| Localization | English source strings and a Persian (Iran) gettext catalog; RTL direction follows WordPress locale | رشته‌های مبنا به انگلیسی و فایل ترجمه فارسی ایران؛ جهت RTL از locale وردپرس پیروی می‌کند |
| Repository | Bilingual README, WordPress readme, license, changelog, roadmap, contribution/security docs, issue templates and PHP/JS syntax workflows | مستندات دوزبانه، فایل readme وردپرس، مجوز، تغییرات، نقشه راه، راهنمای مشارکت و امنیت، قالب issue و گردش‌کار بررسی نحوی PHP/JS |

## Visible but not connected to pricing / نمایشی اما خارج از فرمول قیمت

- **Move type / نوع جابه‌جایی:** supported values are priced through configurable multipliers and fixed fees. The available option labels/keys remain code-defined in this iteration.
- **Space size / اندازه محل:** preset size keys can apply a configurable fixed fee and define a recommended mover count; the current form still uses a fixed preset list.
- **From/to addresses / آدرس مبدأ و مقصد:** can be selected on the map or entered with Places autocomplete; road distance is re-queried by the server before quote calculation and request storage.
- **Preferred date / تاریخ جابه‌جایی:** native browser date input; it can trigger the configured early-booking discount. Jalali selection/locale formatting is still pending.
- **Message / توضیحات:** saved with the request record; email delivery is not implemented yet.
- **Update estimate / به‌روزرسانی برآورد:** recalculates only. **Send estimate request** separately submits the form and creates a request record.

## Not implemented yet / هنوز پیاده‌سازی نشده

- Advanced locale-specific formatting and broader calendar localization beyond the Persian Jalali picker.
- Visual form controls for editing every advanced pricing-rule field (the current advanced rule editor uses validated JSON per profile).
- Configurable labels and custom add/remove options for move types and space sizes; current option keys are code-defined.
- Currency catalog, per-calculator currency selection, custom unit catalog or currency conversion.
- Comprehensive Elementor Content/Style controls; the widget currently exposes only the heading and accent color.
- Full WPML string registration and complete Persian/English translation coverage.
- Configurable GDPR data-retention and deletion controls, privacy-policy link/versioning, and third-party map privacy disclosure. The current required checkbox records processing consent only; marketing consent is not collected.
- Sticky bottom mobile estimate panel; on mobile the summary is moved above the form and is not sticky.

## Release interpretation / تفسیر نسخه

The plugin remains an early developer MVP, not the complete calculator specification. The items in the first section are implemented in source; visible-but-unconnected fields must not be described as working pricing or submission features. The remaining items are roadmap work and must not be represented as delivered.

افزونه همچنان یک MVP اولیه برای توسعه‌دهندگان است، نه نسخه کامل مشخصات ماشین‌حساب. فقط موارد بخش اول در کد پیاده‌سازی شده‌اند؛ فیلدهای نمایشیِ بخش دوم نباید به‌عنوان عوامل مؤثر بر قیمت یا فرم ثبت درخواست معرفی شوند. سایر موارد در نقشه راه قرار دارند و نباید قابلیت تحویل‌شده تلقی شوند.
