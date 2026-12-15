# Feature matrix / ماتریس وضعیت امکانات

This document audits the **actual source code in version 0.1.0**. It distinguishes visible form fields from features that are connected to the pricing engine or persist data.

این سند کد واقعی نسخه **0.1.0** را بررسی می‌کند و بین فیلدهای قابل‌مشاهده در فرم و قابلیت‌هایی که واقعاً در محاسبه قیمت یا ذخیره اطلاعات دخیل هستند تفاوت می‌گذارد.

## Implemented / پیاده‌سازی‌شده

| Area | English | فارسی |
|---|---|---|
| WordPress | Plugin bootstrap, admin settings page, shortcode | هسته افزونه، صفحه تنظیمات پیشخوان و شورت‌کد |
| Elementor | Dedicated widget in the Mero category | ویجت اختصاصی در دسته Mero |
| Form | Single-page responsive form | فرم تک‌صفحه‌ای واکنش‌گرا |
| Quote calculation | AJAX request protected by a WordPress nonce; total recalculated in PHP from saved settings | محاسبه AJAX با nonce وردپرس و محاسبه مجدد مبلغ در PHP بر اساس تنظیمات ذخیره‌شده |
| Pricing inputs | Base fee, distance in km, pickup/drop-off stair counts, mover count, selected add-ons, tax percentage | هزینه پایه، مسافت کیلومتری، طبقات مبدأ و مقصد، تعداد نیرو، خدمات جانبی انتخاب‌شده و درصد مالیات |
| Admin pricing | Default pricing plus up to 30 named visual pricing profiles; each profile has its own currency, base fee, per-km rate, stair fee, mover fee, tax and add-ons | تعرفه پیش‌فرض به‌همراه حداکثر ۳۰ پروفایل گرافیکی مستقل؛ هر پروفایل ارز، هزینه پایه، نرخ کیلومتر، طبقات، نیروی انسانی، مالیات و خدمات جانبی مستقل دارد |\n| Elementor profile assignment | Select a saved pricing profile for each widget; shortcodes accept `profile_id` | انتخاب پروفایل ذخیره‌شده برای هر ویجت؛ شورت‌کد نیز از `profile_id` پشتیبانی می‌کند |
| Estimate display | Currency-formatted breakdown and non-binding estimate disclaimer | نمایش ریزمبالغ با نماد ارز و توضیح غیرقطعی بودن برآورد |
| Localization | English source strings and a Persian (Iran) gettext catalog; RTL direction follows WordPress locale | رشته‌های مبنا به انگلیسی و فایل ترجمه فارسی ایران؛ جهت RTL از locale وردپرس پیروی می‌کند |
| Repository | Bilingual README, WordPress readme, license, changelog, roadmap, contribution/security docs, issue templates and PHP/JS syntax workflows | مستندات دوزبانه، فایل readme وردپرس، مجوز، تغییرات، نقشه راه، راهنمای مشارکت و امنیت، قالب issue و گردش‌کار بررسی نحوی PHP/JS |

## Visible but not connected to pricing / نمایشی اما خارج از فرمول قیمت

- **Move type / نوع جابه‌جایی:** the form displays Residential, Commercial, Long distance, Packing only, Storage and Specialty. The PHP quote calculation does not read or price this field.
- **Space size / اندازه محل:** the form displays preset sizes, but the selected size is not used by the PHP pricing formula.
- **From/to addresses / آدرس مبدأ و مقصد:** text inputs only. No geocoding, map routing, route distance or persistence.
- **Preferred date / تاریخ جابه‌جایی:** native browser date input only. It does not affect price or trigger an early-booking discount.
- **Message / توضیحات:** text area only. It is not submitted to a request record or email.
- **Submit button / دکمه فرم:** “Update estimate” only recalculates the quote; it does not submit a customer request.

## Not implemented yet / هنوز پیاده‌سازی نشده

- Map provider integration, address autocomplete, map point selection or road-route distance.
- Jalali date picker and locale-specific date formatting.
- Customer request records, admin request list/status management or customer details storage.
- Customer/admin emails, estimate PDF, pro-forma PDF, numbering, validity period or attachments.
- Separate pricing profiles per widget instance; current pricing settings are global.
- Pricing rules based on move type or space size; the fields are currently informational only.
- Local/long-distance threshold and configurable early-booking discount.
- Currency catalog, per-calculator currency selection, custom unit catalog or currency conversion.
- Comprehensive Elementor Content/Style controls; the widget currently exposes only the heading and accent color.
- Full WPML string registration and complete Persian/English translation coverage.
- GDPR consent workflow, marketing-consent separation, retention settings and third-party map privacy disclosure.
- Sticky bottom mobile estimate panel; on mobile the summary is moved above the form and is not sticky.

## Release interpretation / تفسیر نسخه

Version **0.1.0 is an early developer MVP**, not the complete calculator specification. The items in the first section are implemented in source; visible-but-unconnected fields must not be described as working pricing or submission features. The remaining items are roadmap work and must not be represented as delivered.

نسخه **0.1.0 یک MVP اولیه برای توسعه‌دهندگان** است، نه نسخه کامل مشخصات ماشین‌حساب. فقط موارد بخش اول در کد پیاده‌سازی شده‌اند؛ فیلدهای نمایشیِ بخش دوم نباید به‌عنوان عوامل مؤثر بر قیمت یا فرم ثبت درخواست معرفی شوند. سایر موارد در نقشه راه قرار دارند و نباید قابلیت تحویل‌شده تلقی شوند.
