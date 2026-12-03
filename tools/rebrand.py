#!/usr/bin/env python3
"""Controlled identifier migration Open Builder -> WP-Start Builder.

Applies an explicit, ordered mapping (see docs/migration/identifier-map.md) to
tracked PHP/JS/CSS source files. Excludes tests/, docs/, tools/ and license
files so upstream attribution is untouched. Run once; idempotent afterwards.
"""
import re, subprocess, sys

RULES = [
    # (category, regex, replacement)
    ("namespace",   r"\bOpenBuilder\b", r"WPStart\\Builder"),
    ("constants/JS globals", r"\bOPENB_", "WPSTART_BUILDER_"),
    ("CPT slugs (<=20 chars)", r"\bopenb_template\b(?!_)", "wpstart_tpl"),
    ("CPT slugs (<=20 chars)", r"\bopenb_popup\b(?!_)", "wpstart_popup"),
    ("CPT slugs (<=20 chars)", r"\bopenb_block\b(?!_)", "wpstart_block"),
    ("post meta keys", r"\b_openb_", "_wpstart_builder_"),
    ("options/hooks/nonces/query vars/user meta/table/storage keys", r"\bopenb_", "wpstart_builder_"),
    ("hooks", r"\bopen_builder_", "wpstart_builder_"),
    ("text domain / upload subdir", r"\bopen-builder\b", "wp-start-builder"),
    ("CSS custom properties", r"--ob-", "--wpsb-"),
    ("data attributes", r"\bdata-ob-", "data-wpsb-"),
    ("JS dataset camelCase", r"\bdataset\.ob([A-Z])", r"dataset.wpsb\1"),
    ("admin/editor CSS classes, handles, ids", r"(?<![A-Za-z0-9_-])openb-", "wpstart-"),
    ("frontend CSS classes", r"(?<![A-Za-z0-9_-])ob-", "wpsb-"),
    ("form/request params", r"\bob_hp\b", "wpsb_hp"),
    ("form/request params", r"\bob_page\b", "wpsb_page"),
    ("product name (UI strings)", r"\bOpen Builder\b", "WP-Start Builder"),
]

EXCLUDE_PREFIX = ("tests/", "docs/", "tools/", ".github/")
EXCLUDE_FILES = {"LICENSE", "CREDITS.md", "README.md", "readme.txt"}

def main():
    files = subprocess.check_output(["git", "ls-files"]).decode().split("\n")
    files = [f for f in files if f.endswith((".php", ".js", ".css"))
             and not f.startswith(EXCLUDE_PREFIX) and f not in EXCLUDE_FILES]
    totals = {}
    for f in files:
        src = open(f, encoding="utf-8").read()
        out = src
        for cat, pat, rep in RULES:
            out, n = re.subn(pat, rep, out)
            if n:
                totals[(cat, pat)] = totals.get((cat, pat), 0) + n
        if out != src:
            open(f, "w", encoding="utf-8").write(out)
    for (cat, pat), n in totals.items():
        print(f"{n:5d}  {cat:55s} {pat}")

if __name__ == "__main__":
    sys.exit(main())
# Manual follow-ups applied after the scripted pass (residual scan):
#   data-openb-*            -> data-wpstart-*        (popups.js, class-popups.php)
#   admin_post_openb_*      -> admin_post_wpstart_builder_*
#   REST namespace openb/v1 -> wp-start-builder/v1
