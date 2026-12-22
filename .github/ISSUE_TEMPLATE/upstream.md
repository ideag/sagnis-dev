---
name: Upstream WordPress issue candidate
about: Report a WordPress core issue found in Sagnis that should be forwarded to WordPress Trac
title: "[Upstream] "
labels: upstream
---

## Summary

<!-- What is the upstream WordPress bug or inconsistency? -->

## Affected baseline

- WordPress version observed: `7.2.0` (or later commit/tag)
- Component on Trac: <!-- e.g. Feeds, General, REST API, Plugins -->
- Type on Trac: <!-- defect (bug) / enhancement -->

## Reproduction

```php
// Minimal standalone PHP snippet using WP hooks/actions (not Sagnis-specific code).
```

## Expected vs actual behavior

- **Expected:**
- **Actual:**

## Upstream history and duplicate check

<!-- Trac/GitHub tickets or changesets related to this code, and confirmation that Trac search found no existing report. Include dates/URLs checked. -->

## Suggested upstream fix

<!-- Short patch or approach that upstream could accept. Prefer minimal changes and back-compat safety. -->

## Sagnis workaround

<!-- How Sagnis handles it locally (hook/patch reference), so we know what workaround to keep or remove once upstream changes it. -->

## Forwarding checklist

- [ ] Checked Sagnis `upstream` issues for duplicates
- [ ] Searched WordPress Trac for existing tickets
- [ ] Prepared Trac-ready description and verified patch
- [ ] Filed on WordPress Trac: <!-- paste Trac URL here once submitted -->
- [ ] Linked Trac ticket here and tracked for closing after upstream fix ships
