# Changelog

## 0.2.1 (2026-12-09)

- Fixed: undo files get an unguessable name and owner-only permissions, and
  their folder gets deny-all `index.php` and `.htaccess`, for hosts that
  might serve it.

## 0.2.0 (2026-12-09)

- Added: the maintenance task runner, `wp <project> maintenance list | run |
  undo`, with dry runs, undo files, a run record, production refused without
  `--production`, and mail and outgoing HTTP off while a task runs (ENG-14).
- Removed: the `two-factor-required` module. Two-factor isn't forced on the
  client's people (SEC-03); sites no longer need the Two Factor plugin.
- Changed: no `declare(strict_types=1)` (ENG-17).

## 0.1.0

- Password policy, XML-RPC off, user enumeration blocked, code editing locked,
  two-factor for administrators.
