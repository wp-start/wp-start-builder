# WordPress.org compliance research (checked 2026-12-03)

Sources:
- https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/ (updated Mar 11, 2026)
- https://developer.wordpress.org/plugins/wordpress-org/common-issues/
- https://wordpress.org/plugins/developers/
- https://developer.wordpress.org/plugins/wordpress-org/using-the-mcp-server/
- https://wordpress.org/plugins/plugin-check/
- https://gsap.com/standard-license/

## Compliance matrix (seed; columns get filled in as evidence comes in)

| Guideline | Requirement | Implementation in WP-Start Builder | Evidence | Test result |
|---|---|---|---|---|
| G1/G2 GPL | All code, data, images and fonts GPL-compatible; licenses verified | CREDITS.md inventory; vendored CodeMirror removed; no GSAP; LICENSE keeps upstream notice | CREDITS.md, LICENSE | Plugin Check 0 errors (run 47214679923) |
| G3 | Stable version in the directory | SVN tags | — | — |
| G4 | Human-readable code; source for builds | No minified/vendored JS shipped; readme links GitHub source | readme.txt | Plugin Check `minified_files` pass |
| G5/G6 | No trialware; services must have substance | 100% free, no license server | — | — |
| G7 | No external calls without opt-in | No telemetry; embeds only when the user adds a widget; webhooks only to user-set public URLs | readme.txt "External services" | FormWebhookTest |
| G8 | No remote code; JS/CSS local; no CDN | All assets local; canvas webfonts are the site's own enqueued styles (no hardcoded hosts) | class-editor.php | Plugin Check offloading check pass |
| G9 | Honest: credit the original authors | Header, LICENSE, readme, CREDITS.md, changelog-upstream.md; full git history | fork | — |
| G10 | No public credits by default | No "powered by" | — | — |
| G11 | Notices dismissible, no ads | — | — | — |
| G12 | Max 5 tags, no competitor names | 5 tags, no competitor names | readme.txt | Plugin Check readme checks pass |
| G13 | Use core libraries | Core CodeMirror, jQuery, wp_mail, WP HTTP API, WP_Filesystem | — | Plugin Check pass |
| G14/G15 | SVN for releases; bump versions | Release workflow | — | — |
| G16 | Complete plugin, zip < 10 MB | `.distignore`; ZIP 80 files, ~182 KB compressed | CI artifact | package job |
| G17 | No trademark at start of slug | "WP" is allowed but must not confuse. `wp-start-builder` is free (API: not found). "Start" trademark not yet checked | — | — |
| Common issues | Sanitize/escape/nonce/caps/prepare/ABSPATH/enqueue/unique prefix/i18n | Prefix `wpstart_builder_`; text domain `wp-start-builder`; escaping fixed or justified | Plugin Check | 0 errors; PHPCS full gate pending (#1) |

## GSAP verdict: do NOT bundle

- The Standard License (Webflow, effective 2025-04-30) is proprietary and terminable, and it restricts use to "Permitted Uses".
- "Prohibited Uses" explicitly covers tools that let users build visual animations without code. That is exactly our Animation Builder.
- It is not GPL-compatible, so it violates G1. Loading it from a CDN violates G8.
- Some plugins on WordPress.org do ship GSAP (seen in SVN). Enforcement is inconsistent, so that is not a precedent we can rely on.
- Alternatives: CSS, the Web Animations API, Motion (MIT), anime.js (MIT, verify the license).

## Current versions
- WordPress 7.1.5 (security branches: 7.0.9, 6.9.12, 6.8.13). WooCommerce 11.3.1 (requires WP 7.0, PHP 7.4).
- WP 7.x supports PHP 7.4–8.5; 8.3+ is recommended.
- Planned header: `Requires at least: 6.8`, `Requires PHP: 7.4` (upstream requires 8.0; to be decided in the PHP matrix), `Tested up to: 7.1`.

## Submission
- Zip < 10 MB uploaded at /plugins/developers/add/, then manual review (2–4+ weeks), then SVN `trunk/`, `tags/x.y.z/`, `/assets/`.
- Assets: banner 772×250 and 1544×500; icon 128 and 256, or SVG; `screenshot-N`.
- Plugin Check 2.2.0: `wp plugin check wp-start-builder`. All "Plugin repo" category checks must pass.

## WordPress.org MCP server
- Endpoint `https://wordpress.org/wp-json/mcp/wporg`. Setup: `npx -y @wporg/mcp`, or `.mcp.json` with `@automattic/mcp-wordpress-remote`.
- Needs a WordPress.org **application password** for the `wpstart` account. Only the owner can create it.
- Tools: Validate Readme, Get Plugin Status, Submit Plugin. Submit is a real submission, so it is gated behind owner approval of the release candidate.
