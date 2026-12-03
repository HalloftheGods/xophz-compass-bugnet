# Changelog

All notable changes to Xophz Bug-Catching Net are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2026-12-03]

### Fixed
- Marked the `compass_bug` post type non-public (`public => false`, `publicly_queryable => false`, `has_archive => false`, `exclude_from_search => true`, `show_in_nav_menus => false`) in `includes/class-xophz-compass-bugnet-cpt.php` while preserving `show_ui`, `show_in_menu`, `show_in_admin_bar`, and `show_in_rest` so bug reports are excluded from public XML sitemaps and search indexing.
