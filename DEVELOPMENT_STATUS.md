# WP-Start Builder: development status

_Last updated: 2026-12-03. Branch `phase-1/foundation`. Version 0.1.0 (pre-release)._

This is the single place for current state. History and reasoning: [docs/DEVLOG.md](docs/DEVLOG.md). Decisions: [docs/adr](docs/adr). Work items: [GitHub issues and milestones](https://github.com/wp-start/wp-start-builder/milestones).

**Rule:** "Done" only with a recorded passing test or CI run. Anything else is "In progress" or "Not started".

## Milestones

| Milestone | Status | Evidence |
|---|---|---|
| **M1 Foundation** | **Done**, except PHPCS as a blocking gate ([#1](https://github.com/wp-start/wp-start-builder/issues/1)) | CI run [47214679923](https://github.com/wp-start/wp-start-builder/actions/runs/47214679923): all 14 jobs green |
| **M2 Content portability** | **Core done**, styling in snapshots open ([#3](https://github.com/wp-start/wp-start-builder/issues/3)) | Same run: Playwright 7/7 incl. the deactivation flow; PHPUnit `PortabilityTest` |
| M3 Visual editor | Not started ([#7](https://github.com/wp-start/wp-start-builder/issues/7), [#2](https://github.com/wp-start/wp-start-builder/issues/2)) | — |
| M4 Design & Animation | Not started ([#8](https://github.com/wp-start/wp-start-builder/issues/8), [#9](https://github.com/wp-start/wp-start-builder/issues/9)) | — |
| M5 Release candidate | Not started ([#10](https://github.com/wp-start/wp-start-builder/issues/10), [#5](https://github.com/wp-start/wp-start-builder/issues/5)) | — |

## Quality gates (CI, GitHub-hosted runners)

| Gate | Blocking | Latest result (run 47214679923) |
|---|---|---|
| PHP lint 8.0 / 8.1 / 8.2 / 8.3 / 8.4 / 8.5 | yes | pass |
| JS syntax | yes | pass |
| PHPUnit, WP 7.1.5 + PHP 8.4 + WooCommerce 11.3.1 | yes | **OK (73 tests, 164 assertions)** |
| PHPUnit, WP 7.0.9 + PHP 8.3 + WooCommerce 11.3.1 | yes | **OK (73 tests, 164 assertions)** |
| PHPUnit, WP 6.8.13 + PHP 8.0 (no WooCommerce: 11.x needs WP 7.0) | yes | **OK (73 tests, 164 assertions)** |
| Playwright e2e (Chromium, wp-env, WP 7.1.5) | yes | **7 passed** |
| WordPress Plugin Check 2.2.0 (action v1.1.9) | yes (errors) | **0 errors** (warnings remain) |
| PHPCS, WPCS + PHPCompatibilityWP | **no (report only)** | 1985 errors / 383 warnings, mostly formatting inherited from upstream (short arrays, spacing); 8 errors in security sniffs |
| Installable ZIP + sha256 | yes | 80 files, 571,076 bytes uncompressed. sha256 `46b7a250…cb867e` (for that commit) |

Versions were verified on 2026-12-03 against api.wordpress.org: WordPress 7.1.5 (security branches 7.0.9 and 6.8.13), WooCommerce 11.3.1 (requires WP 7.0, PHP 7.4), Plugin Check 2.2.0.
The plugin supports WordPress 6.8 or later and PHP 8.0 or later.

## Done and verified

| Item | Verified by |
|---|---|
| CI running on the fork; tag-pinned actions → SHA-pinned; read-only token; no secrets, no deploys | workflow review + runs |
| Assets enqueued (no raw `<script>`/`<link>`), core CodeMirror via `wp_enqueue_code_editor` | Plugin Check 0 errors; e2e "editor boots" with no console errors |
| Webhook SSRF: 19 unsafe URL cases incl. localhost (core's same-host exception), RFC1918, metadata IP, IPv6, unsafe schemes; no redirects | `FormWebhookTest` (39 cases) |
| Custom HTML: trust follows the **saving** user; forged trust ignored; dynamic HTML always filtered | `CustomHtmlTrustTest` |
| Forms on cached pages: uncached `/form-token`, stale nonce rejected and fresh token accepted, rate limiting (429) | `FormTokenTest` |
| Safe uninstall: keeps data by default; opt-in deletion; never touches Open Builder data | `UninstallTest` |
| Identity: `WPStart\Builder`, `wpstart_builder_`, `wp-start-builder`, REST `wp-start-builder/v1` | e2e plugin row; Plugin Check text-domain errors gone |
| Open Builder → WP-Start Builder data migration (copy meta and options, re-type CPTs, rewrite CSS refs, idempotent) | `MigrationTest` |
| Portability: tree → core blocks in `post_content`; revisions; conflict detection (409); front end shows newer block-editor content | `PortabilityTest`; e2e `portability.spec.js` |
| Deactivation: headings, text, button link, columns side by side, list survive; **all blocks valid in the block editor**; reactivate and edit again | e2e `portability.spec.js` (5 steps) |

## Not verified / known limitations
- **No manual browser review of the editor UI yet.** The e2e test checks that it boots and saves, not usability.
- The snapshot carries no per-element styling: no colors, typography or responsive rules ([#3](https://github.com/wp-start/wp-start-builder/issues/3)).
- Forms inside global blocks, templates or popups cannot be submitted ([#4](https://github.com/wp-start/wp-start-builder/issues/4); pre-existing upstream limitation).
- Webhook DNS: IPv4-only resolution, plus a TOCTOU window ([#5](https://github.com/wp-start/wp-start-builder/issues/5)).
- Dev-only npm advisories in the wp-env toolchain; not shipped ([#6](https://github.com/wp-start/wp-start-builder/issues/6)).
- Reproducible ZIP: CI now builds twice and compares hashes. That check had not run yet when this was written.
- HawkScan (DAST) not run: there is no API key, and no publicly reachable test instance.
- No Lighthouse, axe or Elementor benchmarks yet (M3/M5).

## Next steps (in order)
1. M3 prerequisite: split `editor.js` (≈3.1k lines) into modules with a reproducible build. Add ESLint and axe ([#2](https://github.com/wp-start/wp-start-builder/issues/2)).
2. Portability schema v2: styles mapped to block supports, plus a bulk re-sync tool ([#3](https://github.com/wp-start/wp-start-builder/issues/3)).
3. PHPCS baseline: `phpcbf` for formatting, then fix the security sniffs, then make it blocking ([#1](https://github.com/wp-start/wp-start-builder/issues/1)).
4. M3 editor UX, then M4 galleries and Animation Studio, then M5 WooCommerce.

## Owner actions (nothing blocking right now)
- Nothing is published to WordPress.org. Submission waits for your approval of a release candidate.
- No application password needed now.
