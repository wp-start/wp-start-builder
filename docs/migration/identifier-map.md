# Identifier map: Open Builder → WP-Start Builder

Applied by `tools/rebrand.py` (ordered, category-specific regex rules, run once on 2026-12-03). The manual follow-ups are listed at the end of that file. Persistent data is migrated by `includes/class-migration.php`.

| Category | Open Builder | WP-Start Builder | Persistent? | Migration |
|---|---|---|---|---|
| Plugin main file / slug | `open-builder.php` / `open-builder` | `wp-start-builder.php` / `wp-start-builder` | — | — |
| PHP namespace | `OpenBuilder\` | `WPStart\Builder\` | — | — |
| Constants / JS globals | `OPENB_*` | `WPSTART_BUILDER_*` | — | — |
| Text domain | `open-builder` | `wp-start-builder` | — | — |
| REST namespace | `openb/v1` | `wp-start-builder/v1` | — | Old namespace is not registered, so there are no conflicts when both plugins are active |
| Post meta | `_openb_*` (tree, enabled, compiled_css, page_settings, revisions, popup_*, template_type, conditions) | `_wpstart_builder_*` | yes | **Copied**; originals kept |
| Post types | `openb_template`, `openb_popup`, `openb_block` | `wpstart_tpl`, `wpstart_popup`, `wpstart_block` | yes | **Re-typed in place** (stable IDs). IDs are recorded in `wpstart_builder_ob_moved_posts` |
| Options | `openb_global_styles`, `openb_custom_css`, `openb_breakpoints`, `openb_templates_site_wide` | `wpstart_builder_*` | yes | Copied if the new option does not exist yet |
| User meta | `openb_content_only` | `wpstart_builder_content_only` | yes | Copied |
| DB table | `{prefix}openb_form_entries` | `{prefix}wpstart_builder_form_entries` | yes | Rows copied if the new table is empty |
| Upload dir (CSS cache) | `uploads/open-builder/` | `uploads/wp-start-builder/` | cache | Regenerated lazily |
| Hooks | `open_builder_*`, `openb_*` | `wpstart_builder_*` | — | Third-party code must update hook names |
| Nonce actions, query vars, admin-post actions | `openb_*` | `wpstart_builder_*` | — | — |
| Script/style handles, editor CSS classes | `openb-*` | `wpstart-*` | — | — |
| Front-end CSS classes | `ob-*` | `wpsb-*` | in stored CSS | `.ob-` → `.wpsb-` rewritten in stored trees/options |
| CSS custom properties | `--ob-*` | `--wpsb-*` | in stored values | Rewritten in stored trees/options |
| Data attributes | `data-ob-*`, `data-openb-*` | `data-wpsb-*`, `data-wpstart-*` | in stored CSS | `[data-ob-` rewritten |
| Request params | `ob_hp`, `ob_page` | `wpsb_hp`, `wpsb_page` | — | — |
| localStorage | `openb_*` | `wpstart_builder_*` | browser | Not migrated (UI preferences and clipboard only) |
| Widget type IDs (`heading`, `ofb_form`, …) | unchanged | unchanged | yes | Stored data; never renamed |

## Coexistence with Open Builder
- Every identifier differs, so both plugins can be installed at the same time without fatal errors or key collisions.
- Migration **waits while Open Builder is active** and shows an admin notice. It never runs while both plugins could write the same records.

## Known limitations
- Class names inside raw Custom HTML or rich text (`class="ob-…"`) are not rewritten.
- Custom HTML created by an admin in Open Builder has no trust marker yet, so it is filtered with `wp_kses_post` until it is re-saved in WP-Start Builder.
- Third-party code that used Open Builder hooks must switch to the `wpstart_builder_*` hooks.
