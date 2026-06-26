# SQL incremental updates

This directory contains database update scripts executed by `webroot/update.php`.

Rules:

- Each database change must be stored in a new incremental SQL file.
- Files must be named with an integer version: `1.sql`, `2.sql`, `3.sql`, etc.
- Never modify an already applied SQL file.
- `current.ini` is created and updated by the installer on each environment.
- `current.ini` is intentionally ignored by Git.

Example `current.ini` created by the updater:

```ini
[database]
version = 3
updated_at = "2026-06-27T10:30:00+00:00"
```

If an SQL change is needed during development, create the next numbered file in
this directory in the same commit as the application code that depends on it.
