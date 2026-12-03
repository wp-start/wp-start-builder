# ADR-0002: Content portability (no vendor lock-in)

- Status: Accepted (2026-12-03)
- Implements: ADR-0001 §2
- Code: `includes/class-block-serializer.php`, `includes/class-portability.php`
- Tests: `tests/phpunit/PortabilityTest.php`, `tests/e2e/portability.spec.js`

## Problem

Open Builder stores a design only as JSON in post meta and leaves `post_content` untouched. After deactivation, visitors see the old content, or nothing. That is lock-in.

## Decision

1. **Two representations, one source of truth.**
   - The JSON tree stays the editing source and the full-fidelity front-end render while the plugin is active.
   - On every save, a **portable snapshot** is written to `post_content` as native block markup.
2. **Serializer (schema v1).** Markup is produced with core's `serialize_block()`.

   | Builder widget | Block |
   |---|---|
   | section | `core/group` (`tagName: section`, constrained layout) |
   | column (outside columns) | `core/group` |
   | columns → column | `core/columns` → `core/column` |
   | heading | `core/heading` (level from tag, optional link) |
   | text (inline markup only) | `core/paragraph` |
   | button | `core/buttons` → `core/button` |
   | image | `core/image` (id, alt, link) |
   | list | `core/list` → `core/list-item` |
   | spacer / divider | `core/spacer` / `core/separator` |
   | video (YouTube/Vimeo) | `core/embed` |
   | shortcode | `core/shortcode` |
   | global block | Its tree is inlined |
   | everything else | `core/html` static snapshot of the rendered HTML (kses-filtered unless the saving user has `unfiltered_html`; scripts always removed) |
   | form, ofb_form | Omitted (they cannot work without the plugin) |

3. **Sync stamp.** `_wpstart_builder_sync` stores `{schema, hash(post_content as stored), time, stats}`.
4. **Conflict detection.** If the current `post_content` hash differs from the stamp, the post is *diverged* (edited in the block editor, via REST or by another plugin). Then:
   - the front end shows `post_content` (the newer edit wins);
   - autosave pauses;
   - a manual builder save returns **HTTP 409** until the user confirms. On confirmation the block-editor version is kept as a revision.
5. **History.**
   - First conversion: the original `post_content` is copied to `_wpstart_builder_original_content` and stored as a WordPress revision.
   - Manual saves create revisions; autosaves do not (prevents revision floods).

## What survives deactivation

| Preserved | Lost (needs the plugin) |
|---|---|
| Headings, text, buttons and links, images, lists, columns layout (core CSS), spacing blocks, separators, video embeds, shortcodes (if their provider is active), static snapshots of other widgets (pricing tables, icon boxes, testimonials, tabs content, …) | Per-element styling (colors, typography, custom CSS, responsive rules), animations, popups, forms, live query loops and dynamic data (frozen at save time), theme-builder templates, interactive behaviour (tabs, accordion and lightbox JS) |

## Consequences / next steps

- Style mapping to core block supports (colors, spacing, typography) is the next increment, schema v2. It is limited to values that pass block validation.
- Templates, popups and global blocks (CPTs) are not serialized: they are not public content.
- Changing the mapping requires bumping `SCHEMA_VERSION`. A bulk "re-sync all pages" tool is planned for schema upgrades.
