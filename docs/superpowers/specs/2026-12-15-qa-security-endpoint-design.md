# QA security endpoint — design (2026-12-15)

## Intent

The team's QA checklist has items a public crawl cannot answer (plugins, themes,
wp-config, Wordfence, PHP/WP versions, GSC verification). A program (the
page-creation QA tool, which already logs in as the testbench admin) needs them
from each site as JSON. The data is reconnaissance gold for an attacker, so it
must be admin-only and leak nothing it does not need.

Checklist items covered: WP-023 (plugins + themes), WP-026 (wp-config location,
DISALLOW_FILE_EDIT, Wordfence installed), WP-030 (PHP), WP-037 (latest WP),
WP-040 (Wordfence firewall), WP-035 (Google Search Console verification).
Already answered by `GET /wp-json/ekwa/v1/qa/snapshot` and NOT repeated here:
WP-021 page search visibility (except the new 410 flag below), Yoast settings,
WP-044 sitemap types.

## Approaches considered

1. **New endpoint, admin capability, WordPress's own authentication** (chosen).
   `permission_callback` checks a capability, so cookie + `X-WP-Nonce` (what the
   QA tool does today) and core Application Passwords (Basic auth over HTTPS,
   per-user, revocable) both work with no auth code of ours.
2. Add a section to the existing QA snapshot — rejected: the snapshot allows
   `edit_pages` (editors) and is heavy (renders the home `<head>`).
3. Custom API key / HMAC header — rejected: a secret to distribute and rotate per
   client site, and our own crypto to get wrong.

## The endpoint

`GET /wp-json/ekwa/v1/qa/security`, new file `inc/ekwa-qa-security.php`,
required from `functions.php` next to the QA snapshot require.

- **Permission:** `current_user_can( $cap )`, `$cap` = `apply_filters(
  'ekwa_qa_security_cap', 'manage_options' )`. Logged out → 401, non-admin → 403
  (the REST server decides; return a bool).
- **Response headers:** `Cache-Control: no-store, private` (and the other
  `wp_get_nocache_headers()`), so no proxy/page cache keeps a copy.
- **Read-only, no outgoing HTTP:** never call `wp_update_plugins()`,
  `wp_update_themes()`, `wp_version_check()`, or anything that fetches. "Latest"
  and "update available" come from the update transients WordPress already has
  (`update_core`, `update_plugins`, `update_themes` site transients), each
  reported with its `last_checked` as ISO-8601 GMT (or null when never checked).
  No options/transients/meta are written.
- **No server paths, no secrets** in the output: booleans and enums only for
  wp-config; no DB credentials, no ABSPATH.
- Every section is present even when empty; failures inside one section are
  caught (`Throwable`) and that section reports `null` + an entry in
  `meta.errors`, never a 500 for the whole response.

### Response (version 1)

```json
{
  "version": 1,
  "generated_gmt": "…Z",
  "wordpress": {
    "version": "6.x",
    "latest": "6.y | null",
    "update_available": true,
    "checked_gmt": "…Z | null",
    "php_version": "8.3.26",
    "php_at_least_7_4": true,
    "db_server": "MySQL 8.0.x | MariaDB … | null"
  },
  "plugins": {
    "checked_gmt": "…Z | null",
    "items": [
      { "file": "wordpress-seo/wp-seo.php", "name": "Yoast SEO", "version": "…",
        "author": "…", "status": "active | network-active | inactive",
        "update_available": false, "new_version": null, "auto_update": false }
    ],
    "must_use": [ { "file": "…", "name": "…", "version": "…" } ],
    "dropins":  [ { "file": "advanced-cache.php", "name": "…" } ],
    "counts": { "active": 0, "inactive": 0, "updates": 0 }
  },
  "themes": {
    "checked_gmt": "…Z | null",
    "items": [
      { "stylesheet": "ekwa", "name": "Ekwa", "version": "3.5.31",
        "status": "active | parent-of-active | inactive",
        "update_available": false, "new_version": null }
    ],
    "counts": { "active": 1, "inactive": 0 }
  },
  "wp_config": {
    "location": "abspath | parent | unknown",
    "moved_up": false,
    "disallow_file_edit": true,
    "disallow_file_mods": false
  },
  "wordfence": {
    "installed": true, "active": true, "version": "…",
    "firewall": {
      "status": "enabled | learning-mode | disabled | null",
      "protection": "extended | basic | null"
    }
  },
  "search_console": {
    "ekwa_token_set": true,
    "ekwa_token": "…",
    "yoast_google_verify_set": false
  },
  "meta": { "duration_ms": 12, "errors": [] }
}
```

Notes for the builder:

- `wp_config.location` follows WordPress's own lookup in `wp-load.php`:
  `ABSPATH . 'wp-config.php'` exists → `abspath`; else `dirname( ABSPATH ) .
  '/wp-config.php'` exists and `dirname( ABSPATH ) . '/wp-settings.php'` does not
  → `parent`; else `unknown`. `moved_up` = (`parent` === location).
  `disallow_file_edit` = `defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT`.
- `get_plugins()` / `get_mu_plugins()` / `get_dropins()` need
  `wp-admin/includes/plugin.php`; `get_core_updates()` needs
  `wp-admin/includes/update.php` — or read the `update_core` site transient
  directly. Plugin `auto_update` from the `auto_update_plugins` site option.
- Wordfence: installed = a plugin whose file is `wordfence/wordfence.php` in
  `get_plugins()`; firewall status read only when Wordfence's classes are loaded,
  through its own read API, inside try/catch; anything not determinable → null.
  Extended protection = the `auto_prepend_file` ini setting points at a
  `wordfence-waf.php`, or the `WFWAF_AUTO_PREPEND` constant is true. Verify the
  class/method names against the real Wordfence source (read it from a
  downloaded copy in a temp folder; do not install it in the site).
- `search_console.ekwa_token` is the `ekwa_google_verification` option (it is
  printed publicly in `<head>` anyway). Yoast's own field is `googleverify` in
  `WPSEO_Options::get()` (only when Yoast is loaded).

## 410 pages in the QA snapshot (WP-021)

Add one key to every page entry of `GET /qa/snapshot`: `"gone_page": bool` —
true when the slug matches `/(^|-)410(-|$)/` or the title contains the word
`410`. Additive only: no existing key, kind or value changes;
`ekwa_site_audit_page_kind()` is NOT changed (PageSpeed exclusions depend on
it). Add the key to `docs/qa-snapshot-example.json`.

## Constraints

- CLAUDE.md rules: backward compatible, no writes, tolerate missing
  plugins/options (`?? default`), PHP 7.4 → 8.4 syntax (no `match`, nullsafe,
  named arguments, union types, `str_contains` etc.).
- Bump `style.css` `Version` 3.5.30 → 3.5.31.
- Docs: a row for the new endpoint in CLAUDE.md's Site Audit table, and
  `docs/qa-security-example.json` with made-up data.

## Non-goals

- No admin screen, no writes, no remote "latest version" lookups.
- Not fixing anything it reports.
