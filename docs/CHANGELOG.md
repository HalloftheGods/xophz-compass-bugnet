# Changelog

All notable changes to Xophz Bug-Catching Net are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2026-12-16]

### Added
- Defaulted Bug Net GitHub repository owner and default repo to `HalloftheGods` / `elysium` in `Xophz_Compass_Bugnet_CPT` (`get_configured_owner()`, `get_configured_repo()`) and exposed `default_owner`, `default_repo`, and `using_defaults` on `GET /bugnet/v1/settings`.
- Added canonical plugin-to-repo routing (`resolve_plugin_repo_target()` and `resolve_sync_target()`) and `bug_github_repo` sticky issue meta so short COMPASS route slugs (`compass`, `bazaar`, `bugnet`, etc.) resolve to their real GitHub repositories (`HalloftheGods/xophz-compass-*`) while unrecognized slugs fall back to the default repository.
- Added `resolve_dispatch_repo()` in `Xophz_Compass_Bugnet_CPT` so `POST /bugnet/v1/dispatch/{id}` (`Send to Agent`) dispatches `bugnet-agent-task` to the central workflow repository (`HalloftheGods/elysium`) while passing `target_repo` and `occurrences` in `client_payload`.

### Fixed
- Added canonical fallback constants (`compass_github_token`, `GITHUB_TOKEN`) in `Xophz_Compass_Bugnet_GitHub_Token::get()` and `migrate_legacy_token()` so GitHub token resolution succeeds even when `wp_get_connector` is unavailable.
- Returned descriptive GitHub API error messages (repository slug + HTTP status + permission hint) from `do_github_sync()` and `handle_agent_dispatch()` using HTTP `422`/`503` (avoiding proxy-intercepted HTTP `502` responses), and fixed `handle_agent_dispatch()` to persist `bug_status = 'in-progress'` (instead of `_bug_status`).

## [2026-12-15]

### Added
- Added `Xophz_Compass_Bugnet_Deduplicator` (`includes/class-xophz-compass-bugnet-deduplicator.php`) to deduplicate incoming `POST /wp/v2/compass_bug` errors by normalized SHA-256 fingerprint, logging repeat hits under the existing ticket (`bug_occurrences`, `bug_first_seen`, `bug_last_seen`, `bug_occurrence_log`), reopening resolved tickets on recurrence, and throttling GitHub issue sync updates.
- Added `POST /bugnet/v1/deduplicate` (`manage_options`) to merge existing duplicate `compass_bug` posts into canonical tickets and move redundant copies to Trash.
- Exposed `bug_fingerprint`, `bug_occurrences`, `bug_first_seen`, `bug_last_seen`, and `bug_occurrence_log` via `register_rest_fields()` and included occurrence timestamps in GitHub issue payloads in `includes/class-xophz-compass-bugnet-cpt.php`.
- Added `GET /bugnet/v1/settings` and `POST /bugnet/v1/settings` REST endpoints (`manage_options`) in `includes/class-xophz-compass-bugnet-cpt.php` to read and save `xophz_compass_bugnet_github_owner` and `xophz_compass_bugnet_github_repo`, expose token configuration status (`token_configured` boolean only), and provide the webhook and Connectors URLs.
- Extended `POST /bugnet/v1/test-github` to accept optional `owner` and `repo` request parameters with slug validation so the COMPASS Admin settings page can test unsaved values while preserving backward-compatible bodyless `POST` calls from WP Admin.

### Changed
- Updated `xophz_compass_bugnet_action_links()` in `xophz-compass-bugnet.php` to link to `admin.php?page=xophz-compass#/bugnet/settings` in COMPASS Admin while retaining the classic WP Admin settings page as a fallback.

## [2026-12-03]

### Fixed
- Marked the `compass_bug` post type non-public (`public => false`, `publicly_queryable => false`, `has_archive => false`, `exclude_from_search => true`, `show_in_nav_menus => false`) in `includes/class-xophz-compass-bugnet-cpt.php` while preserving `show_ui`, `show_in_menu`, `show_in_admin_bar`, and `show_in_rest` so bug reports are excluded from public XML sitemaps and search indexing.
