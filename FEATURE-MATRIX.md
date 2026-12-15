# Feature matrix / ماتریس وضعیت امکانات

This document audits the current development branch, based on the 1.0.0 built-in translation development build. It distinguishes visible form fields from features that are connected to the pricing engine or persist data.

این سند کد واقعی نسخه **0.9.0** را بررسی می‌کند و بین فیلدهای قابل‌مشاهده در فرم و قابلیت‌هایی که واقعاً در محاسبه قیمت یا ذخیره اطلاعات دخیل هستند تفاوت می‌گذارد.

## Implemented / پیاده‌سازی‌شده

| Area | English | فارسی |
|---|---|---|
| WordPress | Plugin bootstrap, admin settings page, shortcode | هسته افزونه، صفحه تنظیمات پیشخوان و شورت‌کد |
| Elementor | Dedicated widget with per-instance content visibility, typography, colors, panel/input/button styling, borders, spacing and responsive controls | ویجت اختصاصی با کنترل نمایش محتوا، تایپوگرافی، رنگ‌ها، ظاهر پنل/فیلد/دکمه، حاشیه‌ها، فاصله‌ها و تنظیمات واکنش‌گرا به‌صورت مستقل برای هر نمونه |
| Form | Single-page responsive form | فرم تک‌صفحه‌ای واکنش‌گرا |
| Quote calculation | AJAX request protected by a WordPress nonce; total recalculated in PHP from saved settings | محاسبه AJAX با nonce وردپرس و محاسبه مجدد مبلغ در PHP بر اساس تنظیمات ذخیره‌شده |
| Pricing inputs | Base fee, distance in km, pickup/drop-off stairs, movers, selected add-ons, administrator-managed move-type and space-size options with custom labels, active state and order; per-option multipliers/fixed fees and recommended mover counts; long-distance rate, early-booking discount and optional tax | هزینه پایه، مسافت کیلومتری، طبقات، نیرو، خدمات جانبی، گزینه‌های قابل‌مدیریت نوع جابه‌جایی و اندازه محل با برچسب سفارشی، وضعیت فعال و ترتیب نمایش؛ ضرایب و هزینه ثابت هر نوع جابه‌جایی، هزینه ثابت و تعداد نیروی پیشنهادی هر اندازه محل، نرخ مسافت طولانی، تخفیف رزرو زودهنگام و مالیات اختیاری |
| Admin pricing | Default pricing plus up to 30 named visual pricing profiles; each profile has its own currency, base fee, per-km rate, stair fee, mover fee, tax, add-ons, move types and space sizes | تعرفه پیش‌فرض به‌همراه حداکثر ۳۰ پروفایل گرافیکی مستقل؛ هر پروفایل ارز، هزینه پایه، نرخ کیلومتر، طبقات، نیروی انسانی، مالیات، خدمات جانبی، انواع جابه‌جایی و اندازه‌های محل مستقل دارد |
| Elementor profile assignment | Select a saved pricing profile for each widget; shortcodes accept `profile_id` | انتخاب پروفایل ذخیره‌شده برای هر ویجت؛ شورت‌کد نیز از `profile_id` پشتیبانی می‌کند |
| Estimate display | Currency-formatted base, extra, discount, tax and total breakdown; non-binding estimate disclaimer | نمایش هزینه پایه، هزینه‌های افزوده، تخفیف، مالیات و مبلغ نهایی با ارز انتخابی؛ همراه با توضیح غیرقطعی بودن برآورد |
| Customer requests | Required customer contact form and processing consent; server-side validation; persistent request number and quote snapshot in a plugin-owned database table | فرم اطلاعات تماس و رضایت پردازش؛ اعتبارسنجی سمت سرور؛ ذخیره درخواست با شماره اختصاصی و snapshot برآورد در جدول اختصاصی افزونه |
| Request administration | Admin inbox with status filtering, move details, estimate amount and status updates | صندوق درخواست‌ها در پیشخوان با فیلتر وضعیت، جزئیات جابه‌جایی، مبلغ برآورد و امکان تغییر وضعیت |
| Google Maps | Optional map with click-to-select origin/destination, Places autocomplete and server-verified Google Routes driving distance; manual km mode remains available | نقشه اختیاری با انتخاب نقطه مبدأ و مقصد، تکمیل خودکار آدرس و محاسبه و اعتبارسنجی مسافت جاده‌ای با Routes API در سرور؛ حالت دستی کیلومتر نیز در دسترس است |
| Localization | Built-in English, German and Persian translations for calculator UI, admin settings, request inbox, PDF and email strings; WPML optional for custom admin-authored labels | Full calculator form UI in English, German and Persian; per-widget language override; global Auto/EN/DE/FA setting; WPML page-language detection with WordPress locale fallback; optional WPML String Translation registration and lookup for administrator-authored move/space/add-on labels and company name/address; request-language snapshots used for PDF/email locale; scoped RTL for Persian; Jalali date picker for Persian and Gregorian dates for EN/DE | رابط فرم ماشین‌حساب به انگلیسی، آلمانی و فارسی؛ انتخاب زبان مستقل برای هر ویجت؛ تنظیم عمومی خودکار/انگلیسی/آلمانی/فارسی؛ تشخیص زبان صفحه از WPML و fallback به locale وردپرس؛ ثبت و دریافت اختیاری ترجمه برچسب‌های سفارشی نوع جابه‌جایی، اندازه محل، خدمات جانبی و مشخصات شرکت در WPML String Translation؛ ذخیره زبان درخواست برای تولید PDF و ایمیل؛ RTL محدود به ماشین‌حساب فارسی و تقویم جلالی/میلادی |
| Repository | Bilingual documentation, PHP/JS syntax workflows, Jalali Node.js tests and PHP pricing-option behavior tests | مستندات دوزبانه، گردش‌کار بررسی نحوی PHP/JS، تست‌های Node.js تقویم جلالی و تست‌های PHP منطق گزینه‌های قیمت‌گذاری |

## Visible but not connected to pricing / نمایشی اما خارج از فرمول قیمت

- **From/to addresses / آدرس مبدأ و مقصد:** can be selected on the map or entered with Places autocomplete; road distance is re-queried by the server before quote calculation and request storage.
- **Preferred date / تاریخ جابه‌جایی:** Persian uses a Jalali date picker and submits canonical ISO Gregorian dates; English and German use localized native Gregorian date inputs. The selected date can trigger the configured early-booking discount.
- **Message / توضیحات:** saved with the request record. Customer/admin email notifications are implemented; successful delivery still depends on the destination site's mail/SMTP configuration.
- **Update estimate / به‌روزرسانی برآورد:** recalculates only. **Send estimate request** separately submits the form and creates a request record.

## Not implemented yet / هنوز پیاده‌سازی نشده

- Currency catalog, per-calculator currency selection, custom unit catalog or currency conversion.
- Configurable GDPR data-retention and deletion controls, privacy-policy link/versioning, and third-party map privacy disclosure. The current required checkbox records processing consent only; marketing consent is not collected.
- Sticky bottom mobile estimate panel; on mobile the summary is moved above the form and is not sticky.

## Release interpretation / تفسیر نسخه

The plugin remains an early developer MVP, not the complete calculator specification. The implemented option editor is connected to server-side pricing; remaining privacy and live WordPress/Elementor integration work must not be represented as delivered.

افزونه همچنان یک MVP اولیه برای توسعه‌دهندگان است، نه نسخه کامل مشخصات ماشین‌حساب. گزینه‌های نوع جابه‌جایی و اندازه محل اکنون به موتور محاسبه سمت سرور متصل‌اند؛ موارد باقی‌مانده مربوط به حریم خصوصی و آزمون یکپارچه وردپرس/المنتور هستند.
