# Open Builder — baseline audit (2026-12-03)

Source: https://github.com/shaksphere/open-builder @ `c26cec9` (v1.22.1, 2026-07-25). Cloned read-only, nothing executed.

## Facts (verified from the repo)

| Item | Finding |
|---|---|
| License | GPL-2.0-or-later (LICENSE + plugin header). GitHub shows `NOASSERTION` only because the LICENSE file has a custom preamble. Compatible with our target license. |
| History | 34 commits, 1 author (shaksphere), Jun–Jul 2026. Last push 2026-07-25 (≈4 months idle). 2 stars. |
| Size | ~11.3k lines PHP+JS (excluding vendor). Editor = one 3,082-line vanilla JS file (`editor/js/editor.js`), no build step, no npm/composer manifests. |
| Tests / CI | None. No PHPUnit, no PHPCS config, no GitHub Actions, no e2e. |
| Vendored code | CodeMirror 5 (MIT) in `assets/vendor/codemirror/` — **its LICENSE file is not shipped** (must be added). |
| Storage | Sanitized JSON node tree in post meta (`update_post_meta`, `class-post-types.php:116`), compiled CSS in meta, revisions in a meta array. `post_content` is left untouched. |
| Deactivation | Builder output disappears and the original `post_content` comes back. Safe for the site, but **the designed page is lost to visitors** = content lock-in. |
| Features present | 35 widgets, theme builder (header/footer/single/archive/search/404 + conditions), popups (exit intent, scroll, frequency), forms (DB storage, email, honeypot, webhook, uploads), dynamic tags + ACF, query loop, global blocks, site kits, breakpoints, revisions, content-only mode, import/export JSON. |
| Missing vs. our spec | WooCommerce (explicitly parked), Gutenberg/native block output, static fallback, animation builder/timelines, sliders, design-library galleries, i18n tooling (`languages/` absent), tests, CI. |

## Security observations (manual, not exhaustive)

1. **REST**: all editor routes have `permission_callback` (edit_post / manage). Public `/form` route is `__return_true` + per-form nonce: acceptable pattern, needs rate limiting and a full review.
2. **SSRF (medium)**: form webhook uses `wp_remote_post()` with a user-configured URL (`class-forms.php:273`). Should be `wp_safe_remote_post()` (blocks internal/private hosts).
3. **Custom HTML**: save time filtering matches core (`unfiltered_html` or `wp_kses_post`) — fine. But render time (`class-widget-html.php:32`) checks the **viewer's** capability, so an admin's legitimate markup is re-filtered for visitors. Not XSS. It is a functional bug, and it is inconsistent.
4. `error_log()` usage in production code paths (flagged by Plugin Check).
5. Plugin header `Plugin URI: https://example.com/...` and `Tested up to: 6.7` are stale.

## Assessment

Strengths: a working, self-contained, GPL-2+ visual editor with most of the "Elementor Pro" feature surface (theme builder, popups, forms, dynamic data). It is small enough to understand fully, and the author has explicitly positioned it as free, not freemium.

Weaknesses: single maintainer, no tests or CI, monolithic editor JS with no build/module system, and proprietary-JSON storage that conflicts with our "no lock-in" requirement.
