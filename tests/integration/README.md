# WordPress and Elementor integration tests

These tests run against the official WordPress PHPUnit test library, a disposable MySQL database, and the official Elementor plugin downloaded from the WordPress plugin directory in GitHub Actions. They are separate from the lightweight standalone behavior tests under `tests/php/`.

Run locally after installing the WordPress test library and Elementor into the WordPress core test installation:

```bash
WP_TESTS_DIR=/tmp/wordpress-tests-lib \
WP_CORE_DIR=/tmp/wordpress \
phpunit -c phpunit.xml.dist
```

The suite verifies:

- Plugin bootstrap hooks, shortcode and privacy hooks.
- Request-table migration compatibility and consent-version persistence.
- Locale resolution and RTL direction.
- The default-disabled retention setting.
- Customer submission through the real WordPress AJAX hook, including valid ISO dates, malformed/localized dates, impossible and past dates, consent enforcement, request-number generation and database persistence.
- Saved customer requests rendered through the Composer-installed Dompdf dependency, including estimate/pro forma output, missing/corrupt request data and pro forma authorization rules.
- Customer and administrator notification emails intercepted through WordPress `pre_wp_mail`, including PDF attachment verification, temporary-file cleanup and disabled-notification behavior.
- Quote calculations through the real WordPress AJAX hook, including saved base fees, distance and long-distance rates, stairs, movers, configured add-ons, tax, move-type multipliers/fixed fees, space-size fees, early-booking discounts and named pricing profiles.
- Rejection of invalid pricing-profile tokens and unknown profiles, and confirmation that client-supplied price fields cannot override saved server settings.
- WordPress personal-data export pagination and inclusion of the recorded consent-notice version.
- WordPress personal-data erasure by normalized email without deleting another customer's records.
- Retention cleanup with the default-off setting, permanent deletion of expired records, and anonymization that removes direct identifiers and addresses while retaining non-personal quote details.
- Loading the real Elementor plugin alongside the calculator.
- Registration of the Mero calculator widget in Elementor's widget manager.
- Availability of content, language, pricing-profile and visibility controls.
- Availability of responsive layout and visual-style controls.

The standalone JavaScript date suite covers Jalali/Gregorian conversion, leap-year boundaries, localized Persian/German/English parsing and formatting, numeral normalization, invalid dates and minimum-date enforcement. The Elementor tests exercise PHP-side plugin integration and widget control registration. They do not simulate the Elementor editor in a browser, frontend rendering at multiple viewport sizes, or third-party services such as Google Maps, SMTP and PDF rendering. Those still require browser and staging verification.
