# WP-Start Builder — Development Log

Persistent handover log. Newest entries on top. Every entry lists what was done, the evidence for it, and open blockers.
Rule: nothing is marked "working" without a test run that is recorded here.

## Status board

| Phase | Status |
|---|---|
| 1 Foundation | In progress |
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

### 2026-12-03 — Session 1: research and fork selection
- Inspected Open Builder read-only → `research/open-builder-audit.md`.
- Started parallel research: WordPress.org guidelines + GSAP license, and the comparison of candidate bases.
- Blockers: none yet. Forking under `wp-start` needs owner approval (outward-facing action).
