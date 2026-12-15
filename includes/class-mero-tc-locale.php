<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Resolves calculator language independently from the WordPress admin locale.
 * Explicit widget language > plugin default > WPML page language > WordPress locale.
 */
final class Mero_TC_Locale {
    const LANGUAGES = array( 'en', 'de', 'fa' );

    public static function resolve( $requested = 'auto' ) {
        $requested = self::normalize( $requested );
        if ( in_array( $requested, self::LANGUAGES, true ) ) { return $requested; }

        $settings = get_option( 'mero_tc_settings', array() );
        $default  = isset( $settings['default_language'] ) ? self::normalize( $settings['default_language'] ) : 'auto';
        if ( in_array( $default, self::LANGUAGES, true ) ) { return $default; }

        $wpml_language = apply_filters( 'wpml_current_language', null );
        $language      = self::normalize( $wpml_language );
        if ( in_array( $language, self::LANGUAGES, true ) ) { return $language; }

        $locale   = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
        $language = self::normalize( $locale );
        return in_array( $language, self::LANGUAGES, true ) ? $language : 'en';
    }

    private static function normalize( $language ) {
        $language = strtolower( str_replace( '-', '_', (string) $language ) );
        if ( false !== strpos( $language, '_' ) ) { $language = strtok( $language, '_' ); }
        return in_array( $language, self::LANGUAGES, true ) ? $language : 'auto';
    }

    public static function direction( $language ) {
        return 'fa' === $language ? 'rtl' : 'ltr';
    }

    public static function html_locale( $language ) {
        $locales = array( 'en' => 'en-US', 'de' => 'de-DE', 'fa' => 'fa-IR' );
        return isset( $locales[ $language ] ) ? $locales[ $language ] : 'en-US';
    }

    public static function translate( $source, $language = 'en' ) {
        $language = self::resolve( $language );
        if ( 'en' === $language ) { return $source; }
        $catalog = self::catalog();
        return isset( $catalog[ $language ][ $source ] ) ? $catalog[ $language ][ $source ] : $source;
    }

    /** Translate strings from this plugin's gettext domain using the built-in catalogs. */
    public static function filter_gettext( $translation, $source, $domain ) {
        if ( 'mero-transport-calculator' !== $domain || ! is_string( $source ) ) { return $translation; }
        $locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
        $language = self::normalize( $locale );
        if ( ! in_array( $language, self::LANGUAGES, true ) ) { $language = self::resolve(); }
        $translated = self::translate( $source, $language );
        return $translated !== $source ? $translated : $translation;
    }

    /**
     * Custom admin-entered labels can be translated with WPML String Translation
     * when that optional component is active. Without it, the saved label is used.
     */
    public static function register_custom_string( $source, $name = 'Custom calculator label' ) {
        $source = trim( (string) $source );
        if ( '' === $source || ! has_filter( 'wpml_translate_single_string' ) ) { return false; }
        do_action( 'wpml_register_single_string', 'Mero Transport Calculator', $name . ': ' . $source, $source );
        return true;
    }

    public static function translate_custom( $source, $language, $name = 'Custom calculator label' ) {
        $source = (string) $source;
        if ( '' === $source ) { return $source; }
        self::register_custom_string( $source, $name );
        $language = self::resolve( $language );
        if ( 'en' === $language ) { return $source; }
        $translated = self::translate( $source, $language );
        if ( $translated !== $source ) { return $translated; }
        if ( has_filter( 'wpml_translate_single_string' ) ) {
            $translated = apply_filters( 'wpml_translate_single_string', $source, 'Mero Transport Calculator', $name . ': ' . $source );
            if ( is_string( $translated ) && '' !== $translated ) { return $translated; }
        }
        return $source;
    }

    public static function switch_language( $language ) {
        $state = array(
            'wpml_language' => apply_filters( 'wpml_current_language', null ),
            'locale_switched' => false,
        );
        $locales = array( 'en' => 'en_US', 'de' => 'de_DE', 'fa' => 'fa_IR' );
        $language = self::resolve( $language );
        if ( isset( $locales[ $language ] ) && function_exists( 'switch_to_locale' ) ) {
            $state['locale_switched'] = switch_to_locale( $locales[ $language ] );
        }
        if ( has_action( 'wpml_switch_language' ) ) {
            do_action( 'wpml_switch_language', $language );
        }
        return $state;
    }

    public static function restore_language( $state ) {
        if ( ! is_array( $state ) ) { return; }
        if ( has_action( 'wpml_switch_language' ) && ! empty( $state['wpml_language'] ) ) {
            do_action( 'wpml_switch_language', $state['wpml_language'] );
        }
        if ( ! empty( $state['locale_switched'] ) && function_exists( 'restore_previous_locale' ) ) {
            restore_previous_locale();
        }
    }

    public static function js_strings( $language ) {
        $keys = array(
            'calculating' => 'Calculating…',
            'error' => 'Unable to calculate this estimate. Please try again.',
            'requestError' => 'Unable to send your request. Please try again.',
            'sending' => 'Sending request…',
            'routeCalculating' => 'Calculating road route…',
            'routeError' => 'Unable to calculate route. Please check both addresses and try again.',
        );
        foreach ( $keys as $key => $source ) { $keys[ $key ] = self::translate( $source, $language ); }
        return $keys;
    }

    private static function catalog() {
        return array(
            'fa' => array(
                'LIVE ESTIMATE' => 'برآورد زنده هزینه',
                'Adjust your move details to see an indicative estimate.' => 'جزئیات جابه‌جایی را تغییر دهید تا برآورد تقریبی هزینه را مشاهده کنید.',
                'Move type' => 'نوع جابه‌جایی',
                'Residential' => 'مسکونی',
                'Commercial' => 'تجاری',
                'Long distance' => 'مسافت طولانی',
                'Packing only' => 'فقط بسته‌بندی',
                'Storage' => 'انبارداری',
                'Specialty' => 'وسایل خاص',
                'Home / space size' => 'اندازه خانه / محل',
                'Studio' => 'استودیو',
                '1 Bedroom' => 'یک‌خوابه',
                '2 Bedroom' => 'دوخوابه',
                '3 Bedroom' => 'سه‌خوابه',
                '4+ Bedroom / Office' => 'چهارخوابه به بالا / دفتر کار',
                'Distance input' => 'روش تعیین مسافت',
                'Choose route on map' => 'انتخاب مسیر روی نقشه',
                'Enter distance manually' => 'واردکردن دستی مسافت',
                'Select moving route on Google Map' => 'مسیر جابه‌جایی را روی نقشه گوگل انتخاب کنید',
                'Calculate road distance' => 'محاسبه مسافت جاده‌ای',
                'Enter both addresses, select suggestions, then calculate the route.' => 'هر دو آدرس را وارد کنید، پیشنهادها را انتخاب کنید و سپس مسیر را محاسبه کنید.',
                'Distance (km)' => 'مسافت (کیلومتر)',
                'Distance in kilometres' => 'مسافت بر حسب کیلومتر',
                'Flights at pickup' => 'تعداد طبقات مبدأ',
                'Flights at drop-off' => 'تعداد طبقات مقصد',
                'Moving from' => 'مبدأ جابه‌جایی',
                'Moving to' => 'مقصد جابه‌جایی',
                'Additional services' => 'خدمات جانبی',
                'Preferred move date' => 'تاریخ پیشنهادی جابه‌جایی',
                'Open calendar' => 'بازکردن تقویم',
                'Choose move date' => 'انتخاب تاریخ جابه‌جایی',
                'Number of movers' => 'تعداد نیروی جابه‌جایی',
                'Anything else we should know? (max. 500 characters)' => 'نکته دیگری هست که باید بدانیم؟ (حداکثر ۵۰۰ نویسه)',
                'Your contact details' => 'اطلاعات تماس شما',
                'First name' => 'نام',
                'Last name' => 'نام خانوادگی',
                'Email address' => 'نشانی ایمیل',
                'Phone number' => 'شماره تلفن',
                'I agree that my details may be used to process and respond to this estimate request. This is not marketing consent.' => 'موافقم اطلاعات من برای پردازش و پاسخ‌گویی به درخواست برآورد استفاده شود. این رضایت شامل پیام‌های بازاریابی نیست.',
                'I would also like to receive a non-tax pro forma estimate.' => 'مایلم یک پیش‌فاکتور غیرمالیاتی نیز دریافت کنم.',
                'Update estimate' => 'به‌روزرسانی برآورد',
                'Send estimate request' => 'ارسال درخواست برآورد',
                'This is a non-binding estimate and not a final offer.' => 'این برآورد تعهدآور نیست و پیشنهاد نهایی محسوب نمی‌شود.',
                'YOUR LIVE ESTIMATE' => 'برآورد زنده شما',
                'Base fee' => 'هزینه پایه',
                'Distance & services' => 'مسافت و خدمات',
                'Service adjustment' => 'تعدیل هزینه خدمات',
                'Discount' => 'تخفیف',
                'Tax' => 'مالیات',
                'Estimated total' => 'مبلغ کل تخمینی',
                'Calculating…' => 'در حال محاسبه…',
                'Unable to calculate this estimate. Please try again.' => 'محاسبه این برآورد انجام نشد. لطفاً دوباره تلاش کنید.',
                'Unable to send your request. Please try again.' => 'ارسال درخواست انجام نشد. لطفاً دوباره تلاش کنید.',
                'Sending request…' => 'در حال ارسال درخواست…',
                'Calculating road route…' => 'در حال محاسبه مسیر جاده‌ای…',
                'Unable to calculate route. Please check both addresses and try again.' => 'محاسبه مسیر انجام نشد. لطفاً هر دو آدرس را بررسی و دوباره تلاش کنید.',
                'Full packing' => 'بسته‌بندی کامل',
                'Unpacking' => 'بازکردن بسته‌بندی',
                'One month storage' => 'یک ماه انبارداری',
                'Piano / specialty item' => 'پیانو / وسیله خاص',
                'Furniture disassembly' => 'بازکردن قطعات مبلمان',
                'The selected calculator profile is unavailable.' => 'پروفایل انتخاب‌شده ماشین‌حساب در دسترس نیست.',
                'Invalid calculator profile token.' => 'شناسه امنیتی پروفایل ماشین‌حساب معتبر نیست.',
                'Invalid calculator profile.' => 'پروفایل ماشین‌حساب معتبر نیست.',
                'Please complete your name, valid email, phone number and processing consent.' => 'لطفاً نام، ایمیل معتبر، شماره تلفن و رضایت پردازش اطلاعات را تکمیل کنید.',
                'Please enter a valid phone number.' => 'لطفاً شماره تلفن معتبر وارد کنید.',
                'Please select a valid move date that is not in the past.' => 'لطفاً تاریخ معتبری انتخاب کنید که در گذشته نباشد.',
                'Your request %s has been received. We will contact you soon.' => 'درخواست شما با شماره %s دریافت شد. به‌زودی با شما تماس می‌گیریم.',
                'Default calculator language' => 'زبان پیش‌فرض ماشین‌حساب',
                'Automatically follow the current page language (WPML when available)' => 'تشخیص خودکار زبان صفحه (در صورت وجود، با WPML)',
                'English' => 'انگلیسی',
                'German' => 'آلمانی',
                'Persian' => 'فارسی',
                'Calculator language' => 'زبان ماشین‌حساب',
                'Follow page / global setting' => 'پیروی از زبان صفحه / تنظیم عمومی',
                'Choose a language for this calculator only, or follow the page and global language setting.' => 'زبان این ماشین‌حساب را مستقل انتخاب کنید یا از زبان صفحه و تنظیم عمومی پیروی کنید.',
                'Language settings' => 'تنظیمات زبان',
                'Use the automatic option to follow WPML’s current page language. Without WPML, the WordPress site locale is used.' => 'برای پیروی از زبان صفحه در WPML گزینه خودکار را انتخاب کنید. بدون WPML زبان تنظیم‌شده وردپرس استفاده می‌شود.',
                'Default settings' => 'تنظیمات پیش‌فرض',
                'Remove this pricing profile?' => 'این پروفایل قیمت‌گذاری حذف شود؟',
                'Key' => 'کلید',
                'Label' => 'عنوان',
                'Price' => 'قیمت',
                'Remove' => 'حذف',
                'Size key (numeric)' => 'کلید اندازه (عددی)',
                'Multiplier' => 'ضریب',
                'Fixed fee' => 'هزینه ثابت',
                'Recommended movers' => 'تعداد نیروی پیشنهادی',
                'Order' => 'ترتیب نمایش',
                'Enabled' => 'فعال',
                'Configure default rates and create independent pricing profiles for calculator widgets.' => 'تعرفه‌های پیش‌فرض را تنظیم کنید و برای ابزارک‌های ماشین‌حساب، پروفایل‌های قیمت‌گذاری مستقل بسازید.',
                'Default pricing' => 'قیمت‌گذاری پیش‌فرض',
                'Fallback rates for existing widgets and shortcodes without a selected profile.' => 'تعرفه جایگزین برای ابزارک‌ها و کدهای کوتاه قدیمی که پروفایل مشخصی ندارند.',
                'Currency symbol' => 'نماد ارز',
                'Currency position' => 'محل نمایش نماد ارز',
                'After amount' => 'بعد از مبلغ',
                'Before amount' => 'قبل از مبلغ',
                'Default add-ons (one per line: key|label|price)' => 'خدمات جانبی پیش‌فرض (هر مورد در یک خط با قالب key|label|price)',
                'With WPML String Translation active, add-on and pricing option labels are registered automatically when you save these settings.' => 'در صورت فعال بودن WPML String Translation، عنوان خدمات جانبی و گزینه‌های قیمت‌گذاری هنگام ذخیره این تنظیمات به‌طور خودکار ثبت می‌شوند.',
                'Pricing profiles' => 'پروفایل‌های قیمت‌گذاری',
                'Create up to 30 profiles. Assign each profile to an Elementor widget or shortcode.' => 'می‌توانید تا ۳۰ پروفایل بسازید و هرکدام را به یک ابزارک المنتور یا کد کوتاه اختصاص دهید.',
                'Add profile' => 'افزودن پروفایل',
                'Profile IDs must be unique. Use lowercase letters, numbers, hyphens or underscores.' => 'شناسه پروفایل باید یکتا باشد. از حروف کوچک انگلیسی، عدد، خط تیره یا زیرخط استفاده کنید.',
                'Google Maps and route distance' => 'گوگل مپ و مسافت مسیر',
                'Enable Google Maps' => 'فعال‌سازی گوگل مپ',
                'Use map selection and Google road routes in the calculator' => 'استفاده از انتخاب روی نقشه و مسیرهای جاده‌ای گوگل در ماشین‌حساب',
                'Maps JavaScript / Places browser key' => 'کلید مرورگر Maps JavaScript / Places',
                'Restrict this key by HTTP referrer to your website. Enable Maps JavaScript API and Places API.' => 'این کلید را با HTTP Referrer به دامنه سایت خود محدود کنید و APIهای Maps JavaScript و Places را فعال کنید.',
                'Routes API server key' => 'کلید سرور Routes API',
                'Keep this key server-side. Restrict it by server IP where possible and enable Routes API only.' => 'این کلید را فقط در سمت سرور نگه دارید. در صورت امکان آن را به IP سرور محدود کنید و فقط Routes API را فعال کنید.',
                'Google Maps Platform billing must be enabled. Route distance is requested and verified on the server; manual distance remains available.' => 'صورتحساب Google Maps Platform باید فعال باشد. مسافت مسیر در سرور درخواست و اعتبارسنجی می‌شود؛ ورود دستی مسافت نیز همچنان در دسترس است.',
                'Email and PDF documents' => 'ایمیل‌ها و اسناد PDF',
                'PDF support is not loaded. Install the Composer dependencies (composer install --no-dev) to enable PDF attachments and downloads.' => 'پشتیبانی PDF بارگذاری نشده است. برای فعال‌کردن پیوست و دانلود PDF، وابستگی‌های Composer را نصب کنید (composer install --no-dev).',
                'Admin notification recipient' => 'نشانی دریافت‌کننده اعلان مدیر',
                'Defaults to the WordPress administration email address.' => 'در حالت پیش‌فرض از ایمیل مدیریت وردپرس استفاده می‌شود.',
                'Email notifications' => 'اعلان‌های ایمیلی',
                'Send confirmation to customer' => 'ارسال تأییدیه برای مشتری',
                'Notify administrator' => 'اطلاع‌رسانی به مدیر',
                'Company email' => 'ایمیل شرکت',
                'Company phone' => 'تلفن شرکت',
                'Company website' => 'وب‌سایت شرکت',
                'Company logo attachment ID' => 'شناسه پیوست لوگوی شرکت',
                'Enter the Media Library attachment ID. PNG, JPG and GIF are supported.' => 'شناسه پیوست تصویر را از کتابخانه رسانه وارد کنید. فرمت‌های PNG، JPG و GIF پشتیبانی می‌شوند.',
                'Pro forma number prefix' => 'پیشوند شماره پیش‌فاکتور',
                'Pro forma validity (days)' => 'مدت اعتبار پیش‌فاکتور (روز)',
                'Pro forma PDFs are generated and sent only when the customer explicitly selects the request option. They are non-tax documents, not official tax invoices.' => 'فایل PDF پیش‌فاکتور فقط زمانی تولید و ارسال می‌شود که مشتری این گزینه را صریحاً انتخاب کند. این سند غیرمالیاتی است و فاکتور رسمی مالیاتی محسوب نمی‌شود.',
                'Company name and address are also registered with WPML String Translation when settings are saved. Translate them under the Mero Transport Calculator text domain.' => 'نام و نشانی شرکت نیز هنگام ذخیره تنظیمات در WPML String Translation ثبت می‌شوند. ترجمه آن‌ها را در متن Mero Transport Calculator انجام دهید.',
                'Move types' => 'انواع جابه‌جایی',
                'Add move type' => 'افزودن نوع جابه‌جایی',
                'Space sizes' => 'اندازه فضا',
                'Add space size' => 'افزودن اندازه فضا',
                'Other pricing rules' => 'سایر قوانین قیمت‌گذاری',
                'Long-distance threshold (km)' => 'آستانه مسافت طولانی (کیلومتر)',
                'Long-distance rate per km' => 'هزینه هر کیلومتر در مسافت طولانی',
                'Enable early-booking discount' => 'فعال‌سازی تخفیف رزرو زودهنگام',
                'Minimum weeks in advance' => 'حداقل فاصله رزرو (هفته)',
                'Discount type' => 'نوع تخفیف',
                'Percentage' => 'درصدی',
                'Fixed amount' => 'مبلغ ثابت',
                'Discount value' => 'مقدار تخفیف',
                'Apply tax' => 'اعمال مالیات',
                'Pricing profile' => 'پروفایل قیمت‌گذاری',
                'Profile name' => 'نام پروفایل',
                'Profile ID' => 'شناسه پروفایل',
                'Unique identifier used by Elementor and shortcode.' => 'شناسه یکتایی که در المنتور و کد کوتاه استفاده می‌شود.',
                'These options and pricing rules apply only to this profile.' => 'این گزینه‌ها و قوانین قیمت‌گذاری فقط برای همین پروفایل اعمال می‌شوند.',
                'Add-on services' => 'خدمات جانبی',
                'Add service' => 'افزودن خدمت',
                'The saved request data is incomplete.' => 'اطلاعات ذخیره‌شده درخواست ناقص است.',
                'A pro forma document was not requested by the customer.' => 'مشتری درخواست صدور پیش‌فاکتور نداده است.',
                'Pro forma estimate' => 'پیش‌فاکتور غیرمالیاتی',
                'Transport estimate' => 'برآورد هزینه جابه‌جایی',
                'Distance and services' => 'مسافت و خدمات',
                'Subtotal' => 'جمع جزء',
                'Tax (%s%%)' => 'مالیات (%s٪)',
                'Selected services' => 'خدمات انتخاب‌شده',
                'This is a non-tax pro forma estimate only. It is not a tax invoice, does not create a tax liability and is subject to final confirmation.' => 'این سند صرفاً یک پیش‌فاکتور غیرمالیاتی است؛ فاکتور مالیاتی رسمی نیست، تعهد مالیاتی ایجاد نمی‌کند و نهایی‌شدن آن منوط به تأیید نهایی است.',
                'Pro forma number:' => 'شماره پیش‌فاکتور:',
                'Valid until:' => 'معتبر تا:',
                'This is a non-binding estimate, not a final offer. Final pricing is subject to review and confirmation.' => 'این مبلغ یک برآورد غیرقطعی است و پیشنهاد نهایی محسوب نمی‌شود. قیمت نهایی پس از بررسی و تأیید اعلام خواهد شد.',
                'Prepared for' => 'صادرشده برای',
                'Request reference' => 'شماره پیگیری درخواست',
                'Move date' => 'تاریخ جابه‌جایی',
                'Space size' => 'اندازه فضا',
                'Description' => 'شرح',
                'Amount' => 'مبلغ',
                'Moving from:' => 'مبدأ:',
                'Moving to:' => 'مقصد:',
                'Distance:' => 'مسافت:',
                'Movers:' => 'تعداد نیروها:',
                'Generated by Mero Transport Calculator.' => 'تولیدشده با ماشین‌حساب هزینه حمل‌ونقل مرو.',
                'PDF generation is unavailable. Install the plugin Composer dependencies first.' => 'امکان تولید PDF وجود ندارد. ابتدا وابستگی‌های Composer افزونه را نصب کنید.',
                'The requested estimate could not be found.' => 'برآورد درخواستی پیدا نشد.',
                'Could not create a temporary PDF file.' => 'ایجاد فایل موقت PDF ممکن نشد.',
                'Could not write the PDF document.' => 'نوشتن فایل PDF انجام نشد.',
                'Your transport estimate %s' => 'برآورد هزینه جابه‌جایی شما %s',
                'Move details' => 'جزئیات جابه‌جایی',
                'Move type:' => 'نوع جابه‌جایی:',
                'Space size:' => 'اندازه فضا:',
                'Move date:' => 'تاریخ جابه‌جایی:',
                'Phone:' => 'تلفن:',
                'Customer message:' => 'پیام مشتری:',
                'Hello %s,' => 'سلام %s،',
                'We have received your transport estimate request. This is a non-binding estimate, subject to review and confirmation.' => 'درخواست برآورد هزینه جابه‌جایی شما دریافت شد. این برآورد قطعی نیست و پس از بررسی و تأیید نهایی خواهد شد.',
                'Request reference:' => 'شماره پیگیری درخواست:',
                'Estimate breakdown' => 'جزئیات برآورد هزینه',
                'We will contact you to review the details.' => 'برای بررسی جزئیات با شما تماس خواهیم گرفت.',
                'A new transport estimate request has been submitted.' => 'درخواست جدیدی برای برآورد هزینه جابه‌جایی ثبت شده است.',
                'Open customer requests' => 'مشاهده درخواست‌های مشتریان',
                'New estimate request %s' => 'درخواست جدید برآورد هزینه %s',
                'You are not allowed to download this document.' => 'اجازه دانلود این سند را ندارید.',
                'The request could not be saved. Please try again.' => 'ذخیره درخواست انجام نشد. لطفاً دوباره تلاش کنید.',
                'The request number could not be generated. Please try again.' => 'شماره درخواست تولید نشد. لطفاً دوباره تلاش کنید.',
                'Customer requests' => 'درخواست‌های مشتریان',
                'You are not allowed to manage requests.' => 'اجازه مدیریت درخواست‌ها را ندارید.',
                'New' => 'جدید',
                'Contacted' => 'تماس گرفته شد',
                'Accepted' => 'پذیرفته‌شده',
                'Rejected' => 'ردشده',
                'Completed' => 'تکمیل‌شده',
                'Request status updated.' => 'وضعیت درخواست به‌روزرسانی شد.',
                'The latest 100 requests are shown. Select a status to filter the list.' => '۱۰۰ درخواست اخیر نمایش داده شده‌اند. برای فیلترکردن فهرست، یک وضعیت انتخاب کنید.',
                'All statuses' => 'همه وضعیت‌ها',
                'Filter' => 'فیلتر',
                'Request number' => 'شماره درخواست',
                'Customer' => 'مشتری',
                'Contact' => 'اطلاعات تماس',
                'Estimate' => 'برآورد',
                'Created' => 'تاریخ ثبت',
                'Status' => 'وضعیت',
                'Update' => 'به‌روزرسانی',
                'No requests found.' => 'درخواستی پیدا نشد.',
                'Download estimate PDF' => 'دانلود PDF برآورد',
                'Download pro forma PDF' => 'دانلود PDF پیش‌فاکتور',
                'movers' => 'نیروی جابه‌جایی',
                'From:' => 'از:',
                'To:' => 'به:',
                'Save' => 'ذخیره',
                'Calculator content' => 'محتوای ماشین‌حساب',
                'Heading' => 'عنوان',
                'Show' => 'نمایش',
                'Hide' => 'مخفی‌کردن',
                'The calculator continues to calculate and submit requests when the visual summary is hidden.' => 'حتی در صورت مخفی‌بودن خلاصه نمایشی، محاسبه و ثبت درخواست همچنان انجام می‌شود.',
                'This only controls the optional checkbox; it does not generate a document automatically.' => 'این گزینه فقط چک‌باکس اختیاری را کنترل می‌کند و به‌صورت خودکار سندی تولید نمی‌کند.',
                'Choose which saved pricing profile this calculator instance uses.' => 'مشخص کنید این نمونه از ماشین‌حساب از کدام پروفایل قیمت‌گذاری ذخیره‌شده استفاده کند.',
                'Layout and spacing' => 'چیدمان و فاصله‌گذاری',
                'Form and summary gap' => 'فاصله فرم و خلاصه',
                'Panel padding' => 'فاصله داخلی پنل',
                'Spacing between fields' => 'فاصله بین فیلدها',
                'Two-column field gap' => 'فاصله فیلدهای دو ستونه',
                'Typography' => 'تایپوگرافی',
                'Colors' => 'رنگ‌ها',
                'Borders and corners' => 'کادرها و گوشه‌ها',
                'Interactive states' => 'حالت‌های تعاملی',
                'Transport Calculator' => 'ماشین‌حساب حمل‌ونقل',
                'Company name' => 'نام شرکت',
                'Company address' => 'نشانی شرکت',
            ),
            'de' => array(
                'LIVE ESTIMATE' => 'Kostenschätzung in Echtzeit',
                'Adjust your move details to see an indicative estimate.' => 'Passen Sie die Angaben zu Ihrem Umzug an, um eine unverbindliche Kostenschätzung zu erhalten.',
                'Move type' => 'Art des Umzugs',
                'Residential' => 'Privatumzug',
                'Commercial' => 'Firmenumzug',
                'Long distance' => 'Fernumzug',
                'Packing only' => 'Nur Verpackungsservice',
                'Storage' => 'Einlagerung',
                'Specialty' => 'Sondertransport',
                'Home / space size' => 'Größe der Wohnung / Räumlichkeit',
                'Studio' => 'Einzimmerwohnung',
                '1 Bedroom' => '1 Zimmer',
                '2 Bedroom' => '2 Zimmer',
                '3 Bedroom' => '3 Zimmer',
                '4+ Bedroom / Office' => '4 oder mehr Zimmer / Büro',
                'Distance input' => 'Entfernung angeben',
                'Choose route on map' => 'Route auf der Karte auswählen',
                'Enter distance manually' => 'Entfernung manuell eingeben',
                'Select moving route on Google Map' => 'Wählen Sie die Umzugsroute auf Google Maps aus',
                'Calculate road distance' => 'Fahrstrecke berechnen',
                'Enter both addresses, select suggestions, then calculate the route.' => 'Geben Sie Start- und Zieladresse ein, wählen Sie einen Vorschlag aus und berechnen Sie anschließend die Route.',
                'Distance (km)' => 'Entfernung (km)',
                'Distance in kilometres' => 'Entfernung in Kilometern',
                'Flights at pickup' => 'Etagen am Abholort',
                'Flights at drop-off' => 'Etagen am Zielort',
                'Moving from' => 'Abholadresse',
                'Moving to' => 'Zieladresse',
                'Additional services' => 'Zusatzleistungen',
                'Preferred move date' => 'Gewünschter Umzugstermin',
                'Open calendar' => 'Kalender öffnen',
                'Choose move date' => 'Umzugstermin auswählen',
                'Number of movers' => 'Anzahl der Umzugshelfer',
                'Anything else we should know? (max. 500 characters)' => 'Gibt es noch etwas, das wir wissen sollten? (max. 500 Zeichen)',
                'Your contact details' => 'Ihre Kontaktdaten',
                'First name' => 'Vorname',
                'Last name' => 'Nachname',
                'Email address' => 'E-Mail-Adresse',
                'Phone number' => 'Telefonnummer',
                'I agree that my details may be used to process and respond to this estimate request. This is not marketing consent.' => 'Ich bin damit einverstanden, dass meine Angaben zur Bearbeitung und Beantwortung meiner Kostenschätzungsanfrage verwendet werden. Dies ist keine Einwilligung in Werbung.',
                'I would also like to receive a non-tax pro forma estimate.' => 'Ich möchte zusätzlich eine unverbindliche Pro-forma-Kostenschätzung ohne Steuerangaben erhalten.',
                'Update estimate' => 'Kostenschätzung aktualisieren',
                'Send estimate request' => 'Kostenschätzung anfragen',
                'This is a non-binding estimate and not a final offer.' => 'Diese Schätzung ist unverbindlich und stellt kein verbindliches Angebot dar.',
                'YOUR LIVE ESTIMATE' => 'IHRE AKTUELLE KOSTENSCHÄTZUNG',
                'Base fee' => 'Grundpreis',
                'Distance & services' => 'Entfernung und Leistungen',
                'Service adjustment' => 'Anpassung für Zusatzleistungen',
                'Discount' => 'Rabatt',
                'Tax' => 'Steuern',
                'Estimated total' => 'Geschätzter Gesamtpreis',
                'Calculating…' => 'Wird berechnet …',
                'Unable to calculate this estimate. Please try again.' => 'Die Kostenschätzung konnte nicht berechnet werden. Bitte versuchen Sie es erneut.',
                'Unable to send your request. Please try again.' => 'Ihre Anfrage konnte nicht gesendet werden. Bitte versuchen Sie es erneut.',
                'Sending request…' => 'Anfrage wird gesendet …',
                'Calculating road route…' => 'Fahrstrecke wird berechnet …',
                'Unable to calculate route. Please check both addresses and try again.' => 'Die Route konnte nicht berechnet werden. Bitte überprüfen Sie beide Adressen und versuchen Sie es erneut.',
                'Full packing' => 'Kompletter Verpackungsservice',
                'Unpacking' => 'Auspackservice',
                'One month storage' => 'Einlagerung für einen Monat',
                'Piano / specialty item' => 'Klavier / Spezialgegenstand',
                'Furniture disassembly' => 'Möbelmontage und -demontage',
                'The selected calculator profile is unavailable.' => 'Das ausgewählte Rechnerprofil ist nicht verfügbar.',
                'Invalid calculator profile token.' => 'Das Sicherheitstoken des Rechnerprofils ist ungültig.',
                'Invalid calculator profile.' => 'Das Rechnerprofil ist ungültig.',
                'Please complete your name, valid email, phone number and processing consent.' => 'Bitte geben Sie Ihren Vor- und Nachnamen, eine gültige E-Mail-Adresse und Telefonnummer ein und stimmen Sie der Verarbeitung Ihrer Angaben zu.',
                'Please enter a valid phone number.' => 'Bitte geben Sie eine gültige Telefonnummer ein.',
                'Please select a valid move date that is not in the past.' => 'Bitte wählen Sie einen gültigen Umzugstermin in der Zukunft.',
                'Your request %s has been received. We will contact you soon.' => 'Ihre Anfrage %s ist bei uns eingegangen. Wir werden uns in Kürze bei Ihnen melden.',
                'Default calculator language' => 'Standardsprache des Umzugsrechners',
                'Automatically follow the current page language (WPML when available)' => 'Sprache der aktuellen Seite automatisch übernehmen (WPML, falls verfügbar)',
                'English' => 'Englisch',
                'German' => 'Deutsch',
                'Persian' => 'Persisch',
                'Calculator language' => 'Sprache des Rechners',
                'Follow page / global setting' => 'Seitensprache / globale Einstellung übernehmen',
                'Choose a language for this calculator only, or follow the page and global language setting.' => 'Legen Sie die Sprache nur für diesen Rechner fest oder übernehmen Sie die Seiten- und globale Spracheinstellung.',
                'Language settings' => 'Spracheinstellungen',
                'Use the automatic option to follow WPML’s current page language. Without WPML, the WordPress site locale is used.' => 'Mit der automatischen Einstellung wird die aktuelle WPML-Seitensprache übernommen. Ohne WPML wird die WordPress-Spracheinstellung verwendet.',
                'Default settings' => 'Standardeinstellungen',
                'Remove this pricing profile?' => 'Dieses Preisprofil wirklich entfernen?',
                'Key' => 'Schlüssel',
                'Label' => 'Bezeichnung',
                'Price' => 'Preis',
                'Remove' => 'Entfernen',
                'Size key (numeric)' => 'Größenschlüssel (Zahl)',
                'Multiplier' => 'Multiplikator',
                'Fixed fee' => 'Festpreis',
                'Recommended movers' => 'Empfohlene Anzahl der Umzugshelfer',
                'Order' => 'Reihenfolge',
                'Enabled' => 'Aktiv',
                'Configure default rates and create independent pricing profiles for calculator widgets.' => 'Legen Sie die Standardpreise fest und erstellen Sie separate Preisprofile für die Rechner-Widgets.',
                'Default pricing' => 'Standardpreise',
                'Fallback rates for existing widgets and shortcodes without a selected profile.' => 'Ersatzpreise für bestehende Widgets und Shortcodes ohne ausgewähltes Profil.',
                'Currency symbol' => 'Währungssymbol',
                'Currency position' => 'Position des Währungssymbols',
                'After amount' => 'Nach dem Betrag',
                'Before amount' => 'Vor dem Betrag',
                'Default add-ons (one per line: key|label|price)' => 'Standard-Zusatzleistungen (eine pro Zeile: key|label|price)',
                'With WPML String Translation active, add-on and pricing option labels are registered automatically when you save these settings.' => 'Wenn WPML String Translation aktiv ist, werden Bezeichnungen für Zusatzleistungen und Preisoptionen beim Speichern dieser Einstellungen automatisch registriert.',
                'Pricing profiles' => 'Preisprofile',
                'Create up to 30 profiles. Assign each profile to an Elementor widget or shortcode.' => 'Sie können bis zu 30 Profile erstellen und jedem Elementor-Widget oder Shortcode ein Profil zuweisen.',
                'Add profile' => 'Profil hinzufügen',
                'Profile IDs must be unique. Use lowercase letters, numbers, hyphens or underscores.' => 'Profil-IDs müssen eindeutig sein. Verwenden Sie Kleinbuchstaben, Zahlen, Bindestriche oder Unterstriche.',
                'Google Maps and route distance' => 'Google Maps und Routenentfernung',
                'Enable Google Maps' => 'Google Maps aktivieren',
                'Use map selection and Google road routes in the calculator' => 'Kartenauswahl und Google-Routenberechnung im Rechner verwenden',
                'Maps JavaScript / Places browser key' => 'Browser-Schlüssel für Maps JavaScript / Places',
                'Restrict this key by HTTP referrer to your website. Enable Maps JavaScript API and Places API.' => 'Beschränken Sie diesen Schlüssel per HTTP-Referrer auf Ihre Website und aktivieren Sie die APIs Maps JavaScript und Places.',
                'Routes API server key' => 'Server-Schlüssel für die Routes API',
                'Keep this key server-side. Restrict it by server IP where possible and enable Routes API only.' => 'Speichern Sie diesen Schlüssel ausschließlich serverseitig. Beschränken Sie ihn nach Möglichkeit auf die Server-IP und aktivieren Sie nur die Routes API.',
                'Google Maps Platform billing must be enabled. Route distance is requested and verified on the server; manual distance remains available.' => 'Die Abrechnung für die Google Maps Platform muss aktiviert sein. Die Routenentfernung wird serverseitig abgefragt und geprüft; die manuelle Eingabe bleibt weiterhin verfügbar.',
                'Email and PDF documents' => 'E-Mails und PDF-Dokumente',
                'PDF support is not loaded. Install the Composer dependencies (composer install --no-dev) to enable PDF attachments and downloads.' => 'Die PDF-Unterstützung ist nicht geladen. Installieren Sie die Composer-Abhängigkeiten (composer install --no-dev), um PDF-Anhänge und Downloads zu aktivieren.',
                'Admin notification recipient' => 'E-Mail-Adresse für Admin-Benachrichtigungen',
                'Defaults to the WordPress administration email address.' => 'Standardmäßig wird die WordPress-Administratoradresse verwendet.',
                'Email notifications' => 'E-Mail-Benachrichtigungen',
                'Send confirmation to customer' => 'Bestätigung an Kunden senden',
                'Notify administrator' => 'Administrator benachrichtigen',
                'Company email' => 'Unternehmens-E-Mail',
                'Company phone' => 'Unternehmenstelefon',
                'Company website' => 'Unternehmenswebsite',
                'Company logo attachment ID' => 'Anhang-ID des Firmenlogos',
                'Enter the Media Library attachment ID. PNG, JPG and GIF are supported.' => 'Geben Sie die Anhang-ID aus der Mediathek ein. PNG, JPG und GIF werden unterstützt.',
                'Pro forma number prefix' => 'Präfix der Pro-forma-Nummer',
                'Pro forma validity (days)' => 'Gültigkeit der Pro-forma-Schätzung (Tage)',
                'Pro forma PDFs are generated and sent only when the customer explicitly selects the request option. They are non-tax documents, not official tax invoices.' => 'Pro-forma-PDFs werden nur erstellt und versendet, wenn der Kunde diese Option ausdrücklich auswählt. Es handelt sich nicht um Steuerdokumente oder offizielle Rechnungen.',
                'Company name and address are also registered with WPML String Translation when settings are saved. Translate them under the Mero Transport Calculator text domain.' => 'Firmenname und Anschrift werden beim Speichern ebenfalls in WPML String Translation registriert. Sie finden die Einträge im Textkontext Mero Transport Calculator.',
                'Move types' => 'Umzugsarten',
                'Add move type' => 'Umzugsart hinzufügen',
                'Space sizes' => 'Wohnungs- und Raumgrößen',
                'Add space size' => 'Raumgröße hinzufügen',
                'Other pricing rules' => 'Weitere Preisregeln',
                'Long-distance threshold (km)' => 'Grenze für Fernumzüge (km)',
                'Long-distance rate per km' => 'Preis pro Kilometer bei Fernumzügen',
                'Enable early-booking discount' => 'Frühbucherrabatt aktivieren',
                'Minimum weeks in advance' => 'Mindestvorlaufzeit (Wochen)',
                'Discount type' => 'Rabattart',
                'Percentage' => 'Prozent',
                'Fixed amount' => 'Fester Betrag',
                'Discount value' => 'Rabattwert',
                'Apply tax' => 'Steuer berechnen',
                'Pricing profile' => 'Preisprofil',
                'Profile name' => 'Profilname',
                'Profile ID' => 'Profil-ID',
                'Unique identifier used by Elementor and shortcode.' => 'Eindeutige Kennung für Elementor und Shortcode.',
                'These options and pricing rules apply only to this profile.' => 'Diese Optionen und Preisregeln gelten nur für dieses Profil.',
                'Add-on services' => 'Zusatzleistungen',
                'Add service' => 'Leistung hinzufügen',
                'The saved request data is incomplete.' => 'Die gespeicherten Anfragedaten sind unvollständig.',
                'A pro forma document was not requested by the customer.' => 'Der Kunde hat keine Pro-forma-Schätzung angefordert.',
                'Pro forma estimate' => 'Pro-forma-Kostenschätzung',
                'Transport estimate' => 'Transportkostenschätzung',
                'Base fee' => 'Grundpreis',
                'Distance and services' => 'Entfernung und Leistungen',
                'Service adjustment' => 'Anpassung für Zusatzleistungen',
                'Discount' => 'Rabatt',
                'Subtotal' => 'Zwischensumme',
                'Tax (%s%%)' => 'Steuer (%s%%)',
                'Selected services' => 'Ausgewählte Leistungen',
                'This is a non-tax pro forma estimate only. It is not a tax invoice, does not create a tax liability and is subject to final confirmation.' => 'Dies ist eine unverbindliche Pro-forma-Schätzung ohne Steuerausweis. Sie ist keine Steuerrechnung, begründet keine Steuerschuld und bedarf der abschließenden Bestätigung.',
                'Pro forma number:' => 'Pro-forma-Nummer:',
                'Valid until:' => 'Gültig bis:',
                'This is a non-binding estimate, not a final offer. Final pricing is subject to review and confirmation.' => 'Diese Kostenschätzung ist unverbindlich und kein endgültiges Angebot. Der endgültige Preis wird nach Prüfung und Bestätigung mitgeteilt.',
                'Prepared for' => 'Erstellt für',
                'Request reference' => 'Referenznummer',
                'Move date' => 'Umzugstermin',
                'Move type' => 'Umzugsart',
                'Space size' => 'Wohnungs-/Raumgröße',
                'Description' => 'Beschreibung',
                'Amount' => 'Betrag',
                'Estimated total' => 'Geschätzter Gesamtbetrag',
                'Moving from:' => 'Abholadresse:',
                'Moving to:' => 'Zieladresse:',
                'Distance:' => 'Entfernung:',
                'Movers:' => 'Umzugshelfer:',
                'Generated by Mero Transport Calculator.' => 'Erstellt mit dem Mero Transportkostenrechner.',
                'PDF generation is unavailable. Install the plugin Composer dependencies first.' => 'Die PDF-Erstellung ist nicht verfügbar. Installieren Sie zuerst die Composer-Abhängigkeiten des Plugins.',
                'The requested estimate could not be found.' => 'Die angeforderte Kostenschätzung wurde nicht gefunden.',
                'Could not create a temporary PDF file.' => 'Die temporäre PDF-Datei konnte nicht erstellt werden.',
                'Could not write the PDF document.' => 'Das PDF-Dokument konnte nicht geschrieben werden.',
                'Your transport estimate %s' => 'Ihre Transportkostenschätzung %s',
                'Move details' => 'Angaben zum Umzug',
                'Move type:' => 'Umzugsart:',
                'Space size:' => 'Wohnungs-/Raumgröße:',
                'Move date:' => 'Umzugstermin:',
                'Phone:' => 'Telefon:',
                'Customer message:' => 'Nachricht des Kunden:',
                'Hello %s,' => 'Guten Tag %s,',
                'We have received your transport estimate request. This is a non-binding estimate, subject to review and confirmation.' => 'Wir haben Ihre Anfrage zur Transportkostenschätzung erhalten. Die Schätzung ist unverbindlich und wird noch geprüft und bestätigt.',
                'Request reference:' => 'Anfragenummer:',
                'Estimate breakdown' => 'Aufschlüsselung der Kostenschätzung',
                'We will contact you to review the details.' => 'Wir werden uns mit Ihnen in Verbindung setzen, um die Einzelheiten zu besprechen.',
                'A new transport estimate request has been submitted.' => 'Eine neue Anfrage zur Transportkostenschätzung ist eingegangen.',
                'Open customer requests' => 'Kundenanfragen öffnen',
                'New estimate request %s' => 'Neue Kostenschätzungsanfrage %s',
                'You are not allowed to download this document.' => 'Sie sind nicht berechtigt, dieses Dokument herunterzuladen.',
                'The request could not be saved. Please try again.' => 'Die Anfrage konnte nicht gespeichert werden. Bitte versuchen Sie es erneut.',
                'The request number could not be generated. Please try again.' => 'Die Anfragenummer konnte nicht erstellt werden. Bitte versuchen Sie es erneut.',
                'Customer requests' => 'Kundenanfragen',
                'You are not allowed to manage requests.' => 'Sie sind nicht berechtigt, Anfragen zu verwalten.',
                'New' => 'Neu',
                'Contacted' => 'Kontaktiert',
                'Accepted' => 'Angenommen',
                'Rejected' => 'Abgelehnt',
                'Completed' => 'Abgeschlossen',
                'Request status updated.' => 'Der Anfragestatus wurde aktualisiert.',
                'The latest 100 requests are shown. Select a status to filter the list.' => 'Die letzten 100 Anfragen werden angezeigt. Wählen Sie einen Status, um die Liste zu filtern.',
                'All statuses' => 'Alle Status',
                'Filter' => 'Filtern',
                'Request number' => 'Anfragenummer',
                'Customer' => 'Kunde',
                'Contact' => 'Kontakt',
                'Estimate' => 'Kostenschätzung',
                'Created' => 'Erstellt am',
                'Status' => 'Status',
                'Update' => 'Aktualisieren',
                'No requests found.' => 'Keine Anfragen gefunden.',
                'Download estimate PDF' => 'Kostenschätzung als PDF herunterladen',
                'Download pro forma PDF' => 'Pro-forma-PDF herunterladen',
                'movers' => 'Umzugshelfer',
                'From:' => 'Von:',
                'To:' => 'Nach:',
                'Save' => 'Speichern',
                'Calculator content' => 'Rechnerinhalt',
                'Heading' => 'Überschrift',
                'Show' => 'Anzeigen',
                'Hide' => 'Ausblenden',
                'The calculator continues to calculate and submit requests when the visual summary is hidden.' => 'Auch bei ausgeblendeter Zusammenfassung berechnet der Rechner weiterhin Preise und nimmt Anfragen entgegen.',
                'This only controls the optional checkbox; it does not generate a document automatically.' => 'Diese Einstellung steuert nur das optionale Kontrollkästchen. Ein Dokument wird dadurch nicht automatisch erstellt.',
                'Choose which saved pricing profile this calculator instance uses.' => 'Wählen Sie das gespeicherte Preisprofil aus, das diese Rechnerinstanz verwenden soll.',
                'Layout and spacing' => 'Layout und Abstände',
                'Form and summary gap' => 'Abstand zwischen Formular und Zusammenfassung',
                'Panel padding' => 'Innenabstand des Bereichs',
                'Spacing between fields' => 'Abstand zwischen Feldern',
                'Two-column field gap' => 'Abstand zwischen zweispaltigen Feldern',
                'Typography' => 'Typografie',
                'Colors' => 'Farben',
                'Borders and corners' => 'Rahmen und Ecken',
                'Interactive states' => 'Interaktive Zustände',
                'Transport Calculator' => 'Transportkostenrechner',
                'Company name' => 'Firmenname',
                'Company address' => 'Firmenanschrift',
            ),
        );
    }
}
