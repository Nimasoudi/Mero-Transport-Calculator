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
- Loading the real Elementor plugin alongside the calculator.
- Registration of the Mero calculator widget in Elementor's widget manager.
- Availability of content, language, pricing-profile and visibility controls.
- Availability of responsive layout and visual-style controls.

The standalone JavaScript date suite covers Jalali/Gregorian conversion, leap-year boundaries, localized Persian/German/English parsing and formatting, numeral normalization, invalid dates and minimum-date enforcement. The Elementor tests exercise PHP-side plugin integration and widget control registration. They do not simulate the Elementor editor in a browser, frontend rendering at multiple viewport sizes, or third-party services such as Google Maps, SMTP and PDF rendering. Those still require browser and staging verification.
