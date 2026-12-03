# WP-Start Builder — Development Log

Persistent handover log. Newest entries on top. Every entry lists what was done, the evidence for it, and open blockers.
Rule: nothing is marked "working" without a test run that is recorded here.

## Status board

| Phase | Status |
|---|---|
| M1 Foundation | Done, except PHPCS gate (#1); see DEVELOPMENT_STATUS.md |
| M2 Content portability | Core done; style mapping open (#3) |
| 2 Core Editor | Not started |
| 3 Design Library | Not started |
| 4 Professional Features | Not started |
| 5 Release Candidate | Not started |

## Environment (2026-12-03)

- Local machine: git 2.56, gh 2.106 (account has **admin** on the `wp-start` org), node 26, npm 12.
- **Missing locally:** PHP, Composer, Docker, WP-CLI. Consequences:
  - `wp-env` (Docker) is not possible. Local WordPress runs via **WordPress Playground CLI** (`@wp-playground/cli` 3.1.x, PHP compiled to WASM, no Docker).
  - PHPCS / PHPUnit / Plugin Check run in **GitHub Actions** (ubuntu runners have PHP + MySQL), or locally after PHP is installed.
- `wp-start` org currently holds: `announcements` (public), `demo-repository` (private).

## Log

### 2026-12-03 — Session 2: Milestone 1 completed, Milestone 2 core

Context: the owner confirmed Open Builder as the base and asked to finish M1 and start M2. No new fork; research was not repeated.

**CI:**
- Actions was already running on the fork; my earlier "not running" was a timing mistake.
- Workflow audited: read-only token, no secrets, no `pull_request_target`, no deploys. Actions are now pinned to commit SHAs.
- Org-level Actions policy could not be read (token lacks `admin:org`). Nothing was changed there.

**CI runs and what they found:**

| Run | Result | Finding → fix |
|---|---|---|
| 47172525870 | PHPUnit OK on 7.1.5 (11 tests) | WP 6.8 job failed (WooCommerce 11 needs WP 7.0) → matrix without Woo on 6.8 |
| 47210495926 | 62/64 PHPUnit, e2e green | `http://localhost` passed `wp_http_validate_url` (core allows the site's own host) → `host_is_public()`. Plugin Check: 28 errors → fixed |
| 47211548525 | Plugin Check 0 errors | My `WP_Filesystem_Direct` switch fataled outside wp-admin (`FS_CHMOD_FILE`) → constants defined, `CssStoreTest` added |
| 47212217239 | PHPUnit all green | e2e: list missing after deactivation (`list` ≠ `icon_list`) → fixed, plus a type-guard test |
| 47212884983 / 47213521664 | — | Theme footer has columns (test scope); specs raced while (de)activating → `workers: 1` |
| **47214679923** | **all 14 jobs green** | PHPUnit 73 tests / 164 assertions × 3 WP versions; Playwright 7 passed; Plugin Check 0 errors |

**Delivered (commits `a26b479` … `c81c728`):**
- Identity migration through an explicit mapping (`tools/rebrand.py`, `docs/migration/identifier-map.md`), plus non-destructive data migration (`class-migration.php`).
- Safe uninstall; Custom HTML trust model; filtered dynamic HTML values; `/form-token` and rate limiting; webhook hardening.
- Portability: `Block_Serializer` and `Portability` (ADR-0002). Revisions, conflict detection (409), deactivation e2e including block-editor validity.
- ADR-0001 amended: the GPL-2+/GPLv3 wording is now correct; the decision is unchanged.
- `docs/UPSTREAM.md` (cherry-pick strategy; upstream has no new commits).
- GitHub: Issues enabled on the repo, milestones M1–M5, issues #1–#10, labels.

**Blockers:** none. **Open:** see DEVELOPMENT_STATUS.md → "Next steps".

### 2026-12-03 — Session 1: research, fork, Phase 1 start

Done:
- Research reports in `docs/research/`: Open Builder audit, candidate comparison, WordPress.org compliance and GSAP.
- Decision recorded in `docs/adr/0001-foundation.md`: fork Open Builder (GPL-2+). Rejected: Elementor (GPL-3, trademark), GrapesJS, and GPL-3 builders.
- **Forked** `shaksphere/open-builder` → https://github.com/wp-start/wp-start-builder (public fork, full history, `upstream` remote).
- Branch `phase-1/foundation`, commits `bc21a5a` (docs), `4c9ecc0` (CI and tests), `febd93e` (fixes):
  - Vendored minified CodeMirror removed; core `wp_enqueue_code_editor()` used instead.
  - Editor assets now load through `wp_enqueue_*` and `wp_add_inline_script`.
  - Webhook switched to `wp_safe_remote_post` (SSRF). `error_log` replaced by an action.
  - CI added: PHP lint 8.0–8.5, PHPCS (WPCS + PHPCompatibilityWP, report-only for now), PHPUnit via wp-env (WP 7.1.5 and 6.8.13), Plugin Check action, ZIP artifact.
  - PHPUnit security baseline: 9 REST/sanitizing tests and 2 webhook tests.

**Test status: NOT RUN YET.** No PHP or Docker locally. GitHub Actions has not run on the fork, because forks start with workflows disabled until the owner enables them in the Actions tab. None of the code changes above are verified until CI is green. The editor changes (core CodeMirror path) also need a manual browser check.

Blockers:
1. Owner must enable Actions on the fork (Actions tab, then "I understand my workflows, go ahead and enable them").
2. Local runtime: install PHP 8.3, Composer and Docker (or use Playground CLI) for local runs.
3. The WordPress.org MCP server needs a WordPress.org application password for `wpstart`. Only the owner can create it.

Next (Phase 1 remaining → Phase 2):
- [ ] Get CI green and record the PHPCS baseline count.
- [ ] Rename prefixes: `OpenBuilder\` → `WPStart\Builder\`, `openb_` → `wpstart_`, text domain `wp-start-builder`, main file `wp-start-builder.php`. Add a migration that reads `_openb_*` meta.
- [ ] Uninstall must not delete user designs and form entries by default (make it opt-in). Currently `uninstall.php` wipes everything.
- [ ] Form nonce on cached pages: nonces expire after 12–24h, so full-page caching breaks forms. Needs a nonce refresh endpoint or a different CSRF design.
- [ ] Custom HTML render-time `current_user_can()` check filters based on the *viewer's* capability (functional bug).
- [ ] Playwright e2e: activation, editor loads, save, frontend render, deactivation fallback.
- [ ] Phase 2 core: block-markup serializer into `post_content` (ADR-0001 §2) and its deactivation test.
- [ ] ADR-0002 animation engine (CSS/WAAPI/Motion). ADR-0003 GSAP (verdict: do not bundle).
- [ ] PHP minimum: upstream needs 8.0; WP.org reach argues for 7.4. Decide with a compatibility scan.
