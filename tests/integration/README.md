# WordPress integration tests

These tests run against the official WordPress PHPUnit test library and a disposable MySQL database in GitHub Actions. They are separate from the lightweight standalone behavior tests under `tests/php/`.

Run locally after installing the WordPress test library:

```bash
WP_TESTS_DIR=/tmp/wordpress-tests-lib phpunit -c phpunit.xml.dist
```

The suite verifies plugin bootstrap hooks, request-table migration compatibility, consent-version persistence, locale direction, and the opt-in retention default. External services such as Google Maps, SMTP, and PDF rendering require separate staging verification.
