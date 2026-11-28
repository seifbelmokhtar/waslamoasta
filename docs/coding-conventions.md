# WASLAMOASTA — Coding Conventions (Phase 2)

Binding for all code from Phase 4 onward. The code reviewer checklist derives from this file.

## Language and files

- PHP 8.2+, UTF-8, LF line endings, trailing newline at EOF.
- All classes `PascalCase`, one class per file, file name = class name.
- Repositories end with `Repository`, services with `Service`, controllers with `Controller`.
- Views: lowercase snake names (`complaint_detail.php`), one folder per space.
- SQL: snake_case tables/columns (as in `database/migrations/001_initial_schema.sql`).

## Architecture rules (Phase 0 report §5, ADR-0001..0015)

1. One public entry point (`index.php`); everything else web-denied by `.htaccess`.
2. Controllers are thin: parse request, call one service, return a view/redirect.
3. Business rules live in services; **SQL lives only in repositories**.
4. Repositories: PDO prepared statements with bound parameters only (SEC-02).
5. Multi-table writes (record + token + history) are single transactions.
6. No output in services; no business logic in views; no `$_GET/$_POST` below controllers.
7. Views echo exclusively through the escaping helper `e($value)` (SEC-04); `echo $x` raw is forbidden.
8. Every user-facing string comes from `lang/ar.php` / `lang/fr.php` (INTL-01).
9. Every state-changing POST verifies CSRF token first (SEC-03).
10. Every fetch-by-id carries an ownership/permission condition (SEC-08).

## Database

- Statuses: ENUM values as in the schema; transitions only via the transition table in the
  ComplaintService (BR-06); each transition writes its history row in the same transaction.
- No `SELECT *` — explicit column lists.
- Identifier formatting: dates via PHP IntlDateFormatter per active locale.
- Schema changes = new migration file `NNN_description.sql` + data dictionary regeneration.

## Security hygiene checklist (per commit)

- [ ] No new SQL string interpolation
- [ ] No raw echo of user data (must pass through `e()`)
- [ ] CSRF on every form; authz on every route
- [ ] Uploads only through UploadService (ATT pipeline)
- [ ] Logs contain no personal data or secrets (SEC-13)
- [ ] No runtime network calls (BR-12)

## Git / delivery

- Meaningful commit messages referencing requirement IDs (e.g. `C-07: implement tracking gateway`).
- CHANGELOG.md updated per phase; implementation-status.md updated per feature.
