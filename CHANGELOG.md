# Changelog

All notable changes to this project will be documented in this file.

## [0.2.0] - 2026-03-06

### Added
- CP Blade utility screen for translation management with group and locale switching.
- Install command: `statamic-translate-lang-files:install`.
- Integration tests using Orchestra Testbench and Statamic provider boot.
- CI workflow for PHP 8.4 and 8.5.

### Changed
- Updated utility registration for Statamic 6 API compatibility.
- Aligned access permission to Statamic utility convention: `access translation-manager utility`.
- Added search and unsaved-change indicator to CP table UI.

## [0.1.0] - 2026-03-06

### Added
- Initial package scaffold for Statamic language file management.
- Domain services for locale/group discovery, save, and sync missing keys.
- CP controller endpoints (`index`, `save`, `sync-missing`).
- Event/listener pipeline for cache refresh and optional Git commit.
- First unit test for translation sync behavior.
