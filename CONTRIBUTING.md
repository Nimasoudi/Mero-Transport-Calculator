# Contributing

Thank you for considering a contribution.

## Before opening a pull request
1. Check existing issues and pull requests.
2. Keep changes focused and explain the user-facing impact.
3. Follow WordPress PHP coding conventions.
4. Prefix plugin-specific classes, functions, handles and CSS selectors with `Mero_TC`, `mero_tc` or `mero-tc`.
5. Escape output, sanitize input, verify capabilities and use nonces for state-changing requests.
6. Do not commit credentials, API keys, customer data, local WordPress files or generated archives.

## Testing
- Run PHP syntax checks on changed PHP files.
- Test with the minimum supported WordPress and PHP versions where practical.
- Test with Elementor inactive and active.
- Test keyboard interaction, RTL layout and narrow mobile widths.
- Verify calculations on the server, not only in JavaScript.

## Pull requests
Include a concise summary, testing performed, screenshots for UI changes, and any known limitations.
