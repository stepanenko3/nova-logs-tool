# Changelog

All notable changes to `nova-logs-tool` will be documented in this file

## 4.0.0 (unreleased)

- Requires PHP 8.2+, Laravel 12 or 13 and Nova 5. `stepanenko3/laravel-log-viewer` `^1.3.3|^2.0`
  (Laravel 13 needs log-viewer 2.0).
- Fixed: icons were missing on Nova 5 (#32, #36): icons now come from `laravel-nova-ui` with Heroicons v2 names.
- Fixed: `->canSee()` on the registered tool was not applied to the tool's API (the middleware built a new tool instance).
- Fixed: "Creation of dynamic property ... LogFile::$sizeFormatted" deprecation (#39).
- Fixed: downloading files whose names contain `#`, spaces or `../`; an unknown file no longer returns a 500.
- Build: Vite 8, @vitejs/plugin-vue 6, Tailwind 3.4 (Nova 5's major), Nova 5 globals as externals.
- Added PHPUnit tests (with a Nova stub), a JSDOM test of the page, and CI for PHP 8.2–8.5 × Laravel 12/13.
- The Nova Composer repository is now `https://nova.laravel.com`.

## 2.0.0

- Now our package is based on [laravel-log-viewer](https://github.com/stepanenko3/laravel-log-viewer)
- Drop LogsService class
- Dropping our configs and using them from [laravel-log-viewer](https://github.com/stepanenko3/laravel-log-viewer)
- Added log levels
- Support regex in search
- Show log file size
- Logs and files sorting
- Custom pagination
- Show line index
- Show environment
- Show loading time and memory
- Other fixes and updates

## 1.0.0

- Nova 4 support
- initial release
