# QA audit endpoint — design (2026-12-15)

## Intent

The QA app needs everything the **Site Audit** screens show — PageSpeed results,
pages that need content, SEO title / meta description, search visibility, broken
links, image alt text, spelling — as one stable JSON contract. The screens already
have read endpoints, but those are shaped for the screens (short keys such as `h`,
`u`, `occ`, `c`, `s`, no version) and change whenever a screen changes. The QA app
must not break when we change a screen.

## Approaches considered

1. **New versioned endpoint `GET /wp-json/ekwa/v1/qa/audit`** (chosen): one call,
   plain key names, `version: 1`, built by calling the screens' own builders so its
   verdicts always equal what the screens show. The screen endpoints stay as they
   are; when a screen changes, only the mapping in this file is adjusted.
2. Document the six screen endpoints as they are — rejected: no stable contract,
   six calls, cryptic keys.

**Read last results only** (user's decision): the endpoint never starts a
PageSpeed test, link check or spelling check. Results are as fresh as the last run
someone started in Site Audit; every section says when that was.

## The endpoint

`GET /wp-json/ekwa/v1/qa/audit`, new file `inc/ekwa-qa-audit.php`, required from
`functions.php` after the QA security require.

- **Permission:** the Site Audit dashboard capability, as the screens use:
  `current_user_can( ekwa_page_audit_dashboard_cap() )` (fallback `edit_pages`).
  Logged out → 401, without it → 403.
- **Optional query param `sections`**: comma list of `pages`, `links`, `images`,
  `spelling` (default: all). An unknown name is ignored. Sections not asked for
  are omitted from the response.
- **Read-only, no outgoing HTTP, no AI calls**: block `pre_http_request` while
  building (as `ekwa_qa_security_rest()` does); write nothing. Headers
  `Cache-Control: no-store, private`.
- **Reuse, don't re-implement:** get the data from the functions behind
  `GET /page-audit/overview` (`ekwa_page_audit_rest_overview()`),
  `GET /site-audit/content` (`ekwa_site_audit_rest_content()`),
  `GET /site-audit/links` (`ekwa_site_audit_rest_links()`),
  `GET /site-audit/images` (`ekwa_site_audit_rest_images()`),
  `GET /site-audit/spelling` (`ekwa_site_audit_rest_spelling()`), or the helpers they
  call, then reshape into the contract below. Read each callback to learn what its
  short keys mean; do not change those callbacks or their responses.
- Each section is built inside try/catch (Throwable): a failing section becomes
  `null` + an entry `{section, message}` in `meta.errors` (no server paths).
- Tolerate old stored data: PageSpeed reports saved before v2 have no `seo` /
  `best-practices` scores and no metric values → `null`; pages never tested →
  `pagespeed.mobile` / `desktop` = `null`; never-run link check → status
  `unchecked`; never-proofread source → `checked: false`.
- Missing Yoast → SEO title/description fields `null`, `yoast_active: false`.

### Response (version 1)

```json
{
  "version": 1,
  "generated_gmt": "…Z",
  "site": { "yoast_active": true, "blog_public": true, "psi_key_set": true },
  "thresholds": { "performance": 90, "accessibility": 100, "seo": 100, "fcp": 1.8, "lcp": 2.5, "cls": 0.1 },
  "pages": {
    "items": [
      {
        "id": 72, "type": "page", "title": "Home", "url": "…", "edit_url": "…",
        "front_page": true, "kind": "", "excluded_from_pagespeed": false,
        "content": { "state": "ok | empty | coming_soon", "words": 846 },
        "seo": {
          "title": "… | null", "title_set": true,
          "description": "… | null", "description_set": false,
          "shown_in_search": true, "hidden_by": "… | null"
        },
        "pagespeed": {
          "mobile": {
            "status": "PASS | FAIL", "tested_gmt": "…Z",
            "scores": { "performance": 92, "accessibility": 100, "best_practices": 96, "seo": 100 },
            "metrics": { "fcp_s": 1.2, "lcp_s": 2.1, "cls": 0.01, "tbt_ms": 120 },
            "issues": ["…"],
            "failing_audits": { "accessibility": [{ "id": "…", "title": "…" }], "seo": [], "performance": [] }
          },
          "desktop": null
        },
        "problems": { "broken_links": 0, "images_bad_alt": 1, "spelling": 2 }
      }
    ],
    "counts": { "total": 107, "pagespeed_fail": 3, "pagespeed_untested": 40, "needs_content": 5, "missing_seo_title": 2, "missing_meta_description": 9, "hidden_from_search": 12 }
  },
  "links": {
    "checked_gmt": "…Z | null",
    "items": [
      {
        "url": "…", "kind": "link | image", "internal": true,
        "status": "ok | redirect | broken | unchecked", "http_code": 404,
        "error": "… | null", "redirects_to": "… | null",
        "suggested_url": "… | null",
        "found_in": [{ "title": "…", "type": "Page", "edit_url": "…", "view_url": "…" }],
        "occurrences": 2
      }
    ],
    "counts": { "total": 54, "broken": 1, "redirect": 2, "unchecked": 30 }
  },
  "images": {
    "items": [
      { "src": "…", "alt": "… | null", "state": "missing | empty | filename",
        "found_in": [{ "title": "…", "type": "Page", "edit_url": "…", "view_url": "…" }] }
    ],
    "counts": { "missing": 1, "empty": 0, "filename": 2, "ok": 10 },
    "library_without_alt": { "total": 4, "items": [{ "id": 98, "title": "…", "url": "…", "edit_url": "…", "used_on": 2 }] }
  },
  "spelling": {
    "sources_total": 115, "sources_checked": 20, "sources_stale": 2,
    "items": [
      { "title": "…", "type": "Page", "edit_url": "…", "view_url": "…",
        "checked_gmt": "…Z | null", "stale": false,
        "words": [{ "word": "…", "suggestion": "…", "context": "…" }] }
    ],
    "ignore_list": ["…"]
  },
  "meta": { "duration_ms": 120, "errors": [] }
}
```

Field notes for the builder (adjust names only where the source data really
differs, and say so in the report):

- `images.items` lists only problem images (missing / empty / file-name alt);
  `counts.ok` still counts the good ones. `links.items` lists every URL, with its
  status, so the app sees unchecked ones too.
- `spelling.items` lists only sources with at least one reported word (after the
  ignore list is applied, as the screen does). `stale` = the source text changed
  since it was checked (the screen has a hash for that — use it).
- `suggested_url` = the address a root-relative link should have on a site in a
  subfolder (the screen flags this), else null.
- `problems` per page counts what the links / images / spelling sections found on
  that page (by post id); when a section was not requested, its count is `null`.
- Times as ISO-8601 GMT or null. Scores 0–100 integers as stored.

## Constraints

- CLAUDE.md rules: backward compatible (no change to any existing route,
  function, option or response), no writes, PHP 7.4 → 8.4 syntax, tolerate
  missing keys (`?? default`).
- Bump `style.css` `Version` 3.5.31 → 3.5.32.
- Docs: a row in CLAUDE.md's Site Audit table, `docs/qa-audit-example.json` with
  made-up data in the real output shape.

## Non-goals

- Starting PageSpeed tests, link checks or spelling checks.
- Changing the screens or their endpoints.
