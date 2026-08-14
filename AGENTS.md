# Development Rules For AI Agents

## Database Changes

Any database schema or data migration required by application code must be
implemented as an incremental SQL file in `sql/`.

Strict rules:

- Before changing code that depends on database structure, inspect `sql/`.
- Create exactly one new SQL file per logical database change set.
- Name SQL files with the next integer: `1.sql`, `2.sql`, `3.sql`, etc.
- Never edit, reorder, rename, or delete an existing numbered SQL file.
- Preserve existing database data. When a schema or behavior change requires
  transforming stored data, include the SQL statements needed to migrate current
  data to the new format so it remains available after the update.
- Do not commit `sql/current.ini`; it is environment-local state.
- If a change needs no database update, say so explicitly in the final response.
- Run or mention the update path after adding SQL: `http://orbit.local/update.php`.

The production update tool reads CakePHP datasource configuration and applies
pending SQL files in order.

## User Interface Commands

In a project planning view, every new user action must be added to the main
ribbon (`templates/layout/default.php`), not as an isolated button in the page
content. Each ribbon action must use the existing `orbit-command` pattern and
have a dedicated icon registered in `$ribbonIcons`. Before placing a new action,
inspect the ribbon groups and add it to the semantically appropriate group (or
create a clearly labelled group when needed).

## Git Workflow

AI agents must use a dedicated development branch for their work.

Strict rules:

- Never push directly to the `main` branch.
- Never push directly to the `master` branch if it exists.
- Do not develop directly on `main` or `master`.
- Prefer a dedicated branch named for the task, for example `feature/sql-installer` or `fix/project-versions`.
- Commit work regularly.
- Keep commits atomic: each commit should contain one coherent change.
- Push work regularly to the remote task branch.
- Before committing, check `git status` and make sure no local secrets or ignored runtime files are staged.
- Before pushing, run the relevant checks for the change.
- If a database change is included, commit the matching `sql/N.sql` file with the application code that requires it.
- Mention the branch name, commit hash, and verification status in the final response.
