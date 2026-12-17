# Feature matrix / ماتریس وضعیت امکانات

This document audits the current development branch, based on the 1.1.0 privacy and data-rights implementation. It distinguishes visible form fields from features that are connected to the pricing engine or persist data.

این سند کد واقعی نسخه **1.1.0** را بررسی می‌کند و بین فیلدهای قابل‌مشاهده در فرم و قابلیت‌هایی که واقعاً در محاسبه قیمت یا ذخیره اطلاعات دخیل هستند تفاوت می‌گذارد.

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
| Request administration | Admin inbox with status filtering, move details, estimate amount, status updates and secure per-request deletion | صندوق درخواست‌ها در پیشخوان با فیلتر وضعیت، جزئیات جابه‌جایی، مبلغ برآورد، تغییر وضعیت و حذف امن هر درخواست |
| Privacy and data rights | Configurable retention, scheduled deletion/anonymization, WordPress personal-data export/erasure, consent notice versioning and map-provider disclosure | تنظیم مدت نگهداری، حذف/ناشناس‌سازی زمان‌بندی‌شده، اتصال به ابزار خروجی/حذف اطلاعات شخصی وردپرس، ثبت نسخه اطلاعیه رضایت و افشای پردازش نشانی توسط نقشه |
| Google Maps | Optional map with click-to-select origin/destination, Places autocomplete and server-verified Google Routes driving distance; manual km mode remains available | نقشه اختیاری با انتخاب نقطه مبدأ و مقصد، تکمیل خودکار آدرس و محاسبه و اعتبارسنجی مسافت جاده‌ای با Routes API در سرور؛ حالت دستی کیلومتر نیز در دسترس است |
| Localization | Built-in English, German and Persian translations for calculator UI, admin settings, request inbox, PDFs, emails, Google Maps validation and Elementor styling; standard default option labels translate without WPML, while custom admin-authored labels use optional WPML | رابط کامل ماشین‌حساب به انگلیسی، آلمانی و فارسی؛ انتخاب زبان مستقل برای هر ویجت؛ تشخیص زبان صفحه با WPML و بازگشت به locale وردپرس؛ ثبت و ترجمه اختیاری برچسب‌های سفارشی مدیر؛ ذخیره زبان درخواست برای تولید PDF و ایمیل؛ راست‌چین فارسی و تقویم جلالی |
| Repository | Bilingual documentation, PHP/JS syntax workflows, Jalali Node.js tests and PHP pricing-option behavior tests | مستندات دوزبانه، گردش‌کار بررسی نحوی PHP/JS، تست‌های Node.js تقویم جلالی و تست‌های PHP منطق گزینه‌های قیمت‌گذاری |

## Visible but not connected to pricing / نمایشی اما خارج از فرمول قیمت

- **From/to addresses / آدرس مبدأ و مقصد:** can be selected on the map or entered with Places autocomplete; road distance is re-queried by the server before quote calculation and request storage.
- **Preferred date / تاریخ جابه‌جایی:** Persian uses a Jalali calendar and Persian numerals; German and English use a custom Gregorian calendar with locale-specific date formatting. All three submit canonical Gregorian ISO dates. The selected date can trigger the configured early-booking discount.
- **Message / توضیحات:** saved with the request record. Customer/admin email notifications are implemented; successful delivery still depends on the destination site's mail/SMTP configuration.
- **Update estimate / به‌روزرسانی برآورد:** recalculates only. **Send estimate request** separately submits the form and creates a request record.

## Not implemented yet / هنوز پیاده‌سازی نشده

- Currency catalog, per-calculator currency selection, custom unit catalog or currency conversion.
- Legal review and publication of a complete site-specific privacy notice, selection of an appropriate lawful basis and retention schedule, and real-site verification of privacy/export/erasure workflows. The plugin supplies technical controls but does not certify GDPR compliance.
- Sticky bottom mobile estimate panel; on mobile the summary is moved above the form and is not sticky.

## Release interpretation / تفسیر نسخه

The plugin remains an early developer MVP, not the complete calculator specification. The implemented option editor is connected to server-side pricing; remaining privacy and live WordPress/Elementor integration work must not be represented as delivered.

افزونه همچنان یک MVP اولیه برای توسعه‌دهندگان است، نه نسخه کامل مشخصات ماشین‌حساب. گزینه‌های نوع جابه‌جایی و اندازه محل اکنون به موتور محاسبه سمت سرور متصل‌اند؛ موارد باقی‌مانده مربوط به حریم خصوصی و آزمون یکپارچه وردپرس/المنتور هستند.


## 1.3.0 admin and style experience
- [x] Responsive WordPress settings and customer-request screens.
- [x] Request inbox metrics and search across request number, customer name, email and phone.
- [x] Elementor style controls for canvas, typography, panels, inputs, buttons, choice-card states, add-on states, borders, shadows and responsive spacing.
- [x] Green default LIVE estimate badge with editable Elementor colors.
- [ ] Verify the visual design inside the customer's live WordPress/Elementor staging site at desktop, tablet and mobile breakpoints.


## 1.3.1 localization and regression audit
- [x] Persian and German translations for refreshed admin dashboard and request inbox copy.
- [x] Persian and German translations for all expanded Elementor Style section and control labels.
- [x] Integration test verifies new labels resolve to localized strings.
- [x] Integration test verifies Elementor style selectors are scoped to each widget wrapper.
- [ ] Verify language presentation and Elementor editor preview on the live staging website.
