# Upstream strategy (Open Builder)

- Remote: `upstream` → https://github.com/shaksphere/open-builder (fork point `c26cec9`, v1.22.1).
- Our tree has diverged heavily (identifier migration, portability, security fixes). Upstream commits are **cherry-picked by hand**, never merged wholesale.

## Monthly check (or on any upstream security advisory)

```bash
git fetch upstream
git log --oneline c26cec9..upstream/master   # new upstream commits
```

For each upstream commit:
1. Classify it as security fix, bug fix, feature, or not relevant.
2. Cherry-pick security and bug fixes onto a `upstream/<sha>` branch: `git cherry-pick -x <sha>`. The `-x` records the origin in the commit message.
3. Re-apply the identifier map (`docs/migration/identifier-map.md`) to the cherry-picked hunks. Run `python3 tools/rebrand.py`; it is idempotent on already-migrated code.
4. Add or extend a regression test. Open a PR; CI must be green.
5. Log the result in `docs/DEVLOG.md` and in the "Upstream sync" table below.

## Reporting our fixes upstream
Security fixes that also affect Open Builder are reported privately to the upstream maintainer before public disclosure. Examples: the webhook SSRF, Custom HTML trust, and dynamic HTML values.

## Upstream sync log

| Date | Upstream range | Result |
|---|---|---|
| 2026-12-03 | `c26cec9` (fork point) | No newer upstream commits |
