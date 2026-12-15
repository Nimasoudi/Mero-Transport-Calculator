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
            ),
        );
    }
}
