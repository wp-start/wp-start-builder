# ADR-0001: Foundation for WP-Start Builder

- Status: Accepted (2026-12-03), amended 2026-12-03 (GPL compatibility wording, prefixes)
- Deciders: WP-Start (owner), engineering agent
- Evidence: `research/open-builder-audit.md`, `research/candidates.md`

## Context

We need a free, GPL-2.0-or-later visual builder that can be published on WordPress.org. The site must stay usable after the plugin is deactivated, and the plugin must cover theme building, WooCommerce, marketing and animation. The owner asked us to evaluate Open Builder first as a fork base.

## Options considered

| Option | License vs GPL-2+ | Working builder today | Lock-in | Verdict |
|---|---|---|---|---|
| **A. Fork Open Builder** | GPL-2.0-or-later: compatible | Yes: editor, 35 widgets, theme builder, popups, forms, dynamic data, query loop | JSON in post meta (lock-in), **fixable** | **Chosen, with a storage re-architecture** |
| B. Gutenberg-native suite from scratch (GenerateBlocks style) | Same license | No: months before parity | None | Kept as the **output format**, not as the editing surface |
| C. GrapesJS + WP integration | BSD-3 (compatible) | Canvas only; all WP/Woo/dynamic work is new | Needs a custom serializer | Rejected |
| D. Fork Elementor Core | **GPL-3.0-only/or-later**: combining it is possible, but only if the combined product is distributed under GPLv3. Our code (and Open Builder's) is GPL-2.0-or-later, which *can* be used under GPLv3, so this is a licensing-strategy choice, not a hard incompatibility. We keep GPL-2.0-or-later to stay compatible with GPLv2-only code and the WordPress.org default. Also: trademark issues, >1 GB repo, 4k open issues | Yes | Strong (`_elementor_data`) | Rejected |
| E. Other builders (SiteOrigin, Brizy, VC, Zion, Stackable, Live Composer, Qubely, Kubio) | GPL-3 or unclear | Varies | Mostly proprietary meta | Rejected |
| F. Fork a block suite (Kadence, Otter) | GPL-2+ | Blocks, not a full-page visual builder | None | Rejected as a fork (we would not be a distinct product); OK to study the patterns |

## Decision

1. **Fork `shaksphere/open-builder` → `wp-start/wp-start-builder`**, keeping its full git history, its copyright notices, and `upstream` as a remote. Our changes are credited as ours; Open Builder is credited in README, readme.txt and the LICENSE preamble.
2. **Storage re-architecture (the main differentiator, done in Phase 2):**
   - The editing source of truth stays a JSON node tree in post meta. It is versioned, with a schema version and migrations.
   - On every save we also **serialize to native block markup in `post_content`**:
     - Nodes that map onto core blocks become core blocks: section/columns → `core/group`/`core/columns`, heading, paragraph, image, button, list, spacer, separator, video, gallery, query loop.
     - All other nodes become `core/html` blocks containing the static rendered HTML, plus a small scoped inline style.
   - Result: after deactivation, the page still renders with its content and a reasonable layout through core blocks. Before saving, our editor shows a "static fallback" preview of this.
   - Covered by a deactivation test in the e2e suite.
3. **Frontend animation engine:** CSS transitions, keyframes and scroll-driven animations first, then the Web Animations API, then **Motion (MIT)** as an optional script module. Motion is loaded only on pages that use timelines or springs. The animation layer is modular behind an engine interface so other adapters can be added later. **GSAP is not bundled** until ADR-0003 (license) decides otherwise.
4. **Editor code modernization:** the 3k-line `editor.js` is split into ES modules with a build step (`@wordpress/scripts`). Build sources are committed, and the build output is reproducible from `package-lock.json`.
5. **Prefix/namespace:** rename `OpenBuilder\`/`openb_`/`open-builder` to `WPStart\Builder\`/`wpstart_`/`wp-start-builder`. WordPress.org asks for a unique prefix longer than 2–3 letters. A migration routine reads old `_openb_*` meta, so existing Open Builder sites can switch.

## Consequences

- We inherit roughly 11k lines with no tests. Phase 1 adds PHPUnit, PHPCS, a Plugin Check run and Playwright smoke tests before any large refactor.
- Known upstream issues to fix early: SSRF in the form webhook (`wp_remote_post` → `wp_safe_remote_post`), the missing CodeMirror LICENSE, the viewer-capability check in Custom HTML rendering, and `error_log` calls.
- WooCommerce, sliders, galleries and the animation builder are all new work.
- The upstream author is single and the repo has been inactive for about 4 months. We do not depend on upstream merges, but we keep the `upstream` remote for attribution and cherry-picks.

## Amendment (2026-12-03): license compatibility wording

The first version of this ADR described GPL-3.0 code as "not compatible" with our product. That was imprecise.
- GPL-2.0-**or-later** code (ours, Open Builder's) may be redistributed under GPLv3. Combining it with GPL-3 code is therefore allowed, but the combination as a whole must then be distributed under GPLv3.
- What is genuinely incompatible is GPL-3 code combined with GPL-2.0-**only** code.
- Rejecting Elementor and the other GPL-3 builders therefore rests on the other criteria: lock-in, size and technical debt, trademark, and our choice to keep the product GPL-2.0-or-later. It does not rest on legal impossibility.
- The decision to build on Open Builder is unchanged.

## Amendment (2026-12-03): final identifiers

Namespace `WPStart\Builder`. Function and option prefix `wpstart_builder_`. Text domain and slug `wp-start-builder`. REST namespace `wp-start-builder/v1`. CPTs `wpstart_tpl` / `wpstart_popup` / `wpstart_block` (WordPress limits CPT keys to 20 characters). CSS: `wpsb-` (front end), `wpstart-` (editor/admin), `--wpsb-*` variables. Full table: `docs/migration/identifier-map.md`.
