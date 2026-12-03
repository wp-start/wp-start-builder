# Candidate bases: comparison (checked 2026-12-03)

Method: read-only `gh api` metadata, LICENSE files and plugin headers, `npm view`. Commit counts cover the last 13 weeks on the default branch. Storage models marked "(known)" are documented architecture; we did not verify them by reading the source.

| Project | License | GPL-2+ compatible | Activity (13 wk) | Tests/CI | Storage / lock-in | Verdict |
|---|---|---|---|---|---|---|
| **Open Builder** (shaksphere) | GPL-2.0-or-later | Yes | 0 (last push 2026-07-25), 34 commits total, 1 author | None | JSON in post meta (lock-in) | **Chosen fork base. Storage gets re-architected (ADR-0001)** |
| GrapesJS | BSD-3-Clause | Yes | 39 | jest, CI | Project JSON → HTML/CSS | Rejected: no WordPress/dynamic/Woo layer; we would need our own serializer |
| Gutenberg / @wordpress/* | GPL-2.0-or-later (newer contributions dual GPL/MPL) | Yes | 2,780 | Extensive | Block markup, no lock-in | Used as the **output format** and as dependencies |
| Elementor | **GPL-3.0** | No | 600 | Extensive | `_elementor_data`, strong lock-in | Rejected (license, trademark, 4k open issues, >1 GB repo) |
| Motion | MIT | Yes | 1,382 | — | n/a | Optional animation engine adapter |
| Kadence Blocks | GPL-2+ | Yes | 979 | jest, codeception, phpstan | Blocks | Study its patterns; do not fork |
| Otter Blocks | GPL-2+ in header, GitHub reports GPL-3 | Check per file | 273 | e2e | Blocks | Reference only |
| Spectra | GPL-2+ | Yes | 8 (legacy repo) | phpunit, e2e | Blocks | Avoid |
| Stackable, SiteOrigin, Brizy, Visual Composer, Zion, Qubely | GPL-3 | No | varies | varies | Mostly proprietary meta | Rejected |
| Kubio, Live Composer | Inconsistent GPL-2/3 | Unclear | low | none | — | Rejected |
| Blockstudio | GPL-2.0 | Yes ("or later" not confirmed) | 299 | phpstan, playwright | Native blocks | Developer framework, ideas only |
| GenerateBlocks, Greenshift, Beaver Builder Lite | GPL-2+ (on WP.org) | Yes | No usable public repo | — | — | Copy the design ideas only |
| isolated-block-editor (Automattic) | GPL-2+ | Yes | 5, pins block-editor 14.x vs 20.x | — | — | Too outdated |

## Animation strategy

Layers, in order:
1. CSS transitions, keyframes and scroll-driven animations (`animation-timeline`). No JS.
2. The Web Animations API.
3. Motion (MIT), lazy-loaded through `wp_enqueue_script_module`, only for springs, staggers, gestures and scroll fallback.

Always respect `prefers-reduced-motion`. Motion's tree-shaken sizes (about 2.3 kB for mini animate, about 17 kB hybrid, per Motion's docs) still need to be measured in our own build.

## Open questions
- Otter per-file licenses. Blockstudio "or later".
- Motion bundle size, measured in our own build.
