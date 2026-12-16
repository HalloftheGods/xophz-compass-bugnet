# Changelog

All notable changes to Xophz Bug-Catching Net are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2026-12-15]

### Added
- Added `GET /bugnet/v1/settings` and `POST /bugnet/v1/settings` REST endpoints (`manage_options`) in `includes/class-xophz-compass-bugnet-cpt.php` to read and save `xophz_compass_bugnet_github_owner` and `xophz_compass_bugnet_github_repo`, expose token configuration status (`token_configured` boolean only), and provide the webhook and Connectors URLs.
- Extended `POST /bugnet/v1/test-github` to accept optional `owner` and `repo` request parameters with slug validation so the COMPASS Admin settings page can test unsaved values while preserving backward-compatible bodyless `POST` calls from WP Admin.

### Changed
- Updated `xophz_compass_bugnet_action_links()` in `xophz-compass-bugnet.php` to link to `admin.php?page=xophz-compass#/bugnet/settings` in COMPASS Admin while retaining the classic WP Admin settings page as a fallback.

## [2026-12-03]

### Fixed
- Marked the `compass_bug` post type non-public (`public => false`, `publicly_queryable => false`, `has_archive => false`, `exclude_from_search => true`, `show_in_nav_menus => false`) in `includes/class-xophz-compass-bugnet-cpt.php` while preserving `show_ui`, `show_in_menu`, `show_in_admin_bar`, and `show_in_rest` so bug reports are excluded from public XML sitemaps and search indexing.
