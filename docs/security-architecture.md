# WASLAMOASTA — Security Architecture (Phase 2)

Implementation contract for the Phase 1 baseline (SEC-01..20). This file maps every control to
its concrete component and enforcement point. Phase 4 code implements this mapping; Phase 5 tests
verify it on the target XAMPP.

## Request lifecycle (every request passes the same funnel)

```
Apache (.htaccess: deny private dirs; rewrite -> index.php)
  └─ index.php (front controller)
       ├─ bootstrap: config, error handler (SEC-16), session start (SEC-06)
       ├─ Router: resolve route -> declared space + permission key
       ├─ AuthGuard: session valid? role maps to space (ADR-0004)? permission granted (Table 11)?
       ├─ CsrfGuard: for POST/PUT/DELETE - token check (SEC-03)
       ├─ Controller -> Validator (SEC-05) -> Service (transaction, BR checks)
       │     └─ Repository (PDO prepared, SEC-02) -> MySQL (InnoDB, FKs)
       ├─ AuditLogger (SEC-11) / SecurityLogger (SEC-12) on relevant events
       └─ View: escaped output (SEC-04) + security headers (SEC-14)
```

## Control map

| Control | Component | Enforcement point |
|---|---|---|
| SEC-01 passwords | `AuthService` | `password_hash()` Argon2id, rehash-on-login |
| SEC-02 SQL | `app/Repositories/*` | 100% prepared statements; checklist per commit |
| SEC-03 CSRF | `Core/Csrf` | token in session, hidden field in every form, verify before any write; **logout is POST-only (audit fix)** — GET logout is a no-op reachable by every role |
| SEC-04 XSS | `Core/View` + `e()` | only escape helper renders dynamic data; CSP header |
| SEC-05 validation | `Core/Validator` | declarative rules per route; fail closed |
| SEC-06 sessions | `Core/Session` | strict mode, regenerate on login/role change, cookie flags, 30-min timeout |
| SEC-07 brute force | `AuthService` + `auth_attempts` | 5 fails / 15 min per identifier and per IP → block + security log; **fail-closed** (audit fix) |
| SEC-08 RBAC/IDOR | `Core/Rbac` + services | route middleware + ownership condition in every fetch-by-id; attachment gateway enforces ownership for ALL five owner types (audit fix); account status re-checked per request |
| SEC-09 uploads | `UploadService` | whitelist ext, finfo MIME, size caps, random name, web-denied storage, gateway streaming |
| SEC-10 tracking | `TrackingService` | CSPRNG secret ≥ 20 chars, SHA-256 stored, hash lookup, constant-time compare, uniform failures; **POST-only with CSRF (audit fix)**; QR carries the secret in the URL fragment only |
| SEC-11 audit | `AuditLogger` | every C/U/D + every institutional decision |
| SEC-12 security events | `SecurityLogger` | login fails, denials, CSRF failures, upload rejections, rate-limit hits |
| SEC-13 log hygiene | both loggers | allow-list of fields; reviewers reject payload content |
| SEC-14 headers | `Response::sendSecurityHeaders()` called from bootstrap | X-Frame-Options DENY, nosniff, Referrer-Policy strict-origin-when-cross-origin, CSP (script-src 'self', frame-ancestors 'none', form-action 'self'), Permissions-Policy camera/mic self — HSTS when TLS |
| SEC-15 backups | `BackupService` (T-06) | mysqldump via PHP exec with escaped args; download via gateway; restore doc exercised |
| SEC-16 errors | `Core/ErrorHandler` | display off, log to storage/logs, generic user error pages |
| SEC-17 enumeration | `TrackingService`, list views | identical failure responses; no count leaks for restricted data |
| SEC-18 installer | `install.php` | self-lock file after setup; environment checks fail loudly |
| SEC-19 dependencies | `assets/vendor`, `lib/` | pinned versions, license files, no runtime downloads |
| SEC-20 config | `config/config.php` | app key generated at install; config web-denied; optional storage outside htdocs |

## Privacy enforcement in queries

- Anonymous records are never joined to `users`: repository methods for public tracking select
  only the public column set (reference, dates, status, public responses).
- `internal_notes` and INTERNAL responses are excluded from citizen and tracking queries by
  explicit column selection, not by view logic.
- Personal profile columns are selected only where the purpose requires them (PR-01).

## Known residual risks (documented, accepted)

1. `.htaccess` protection depends on `AllowOverride All` (XAMPP default) — verified by the
   installation checklist; hardened deployments move storage outside htdocs (ADR-0003).
2. Local-only deployment (http://localhost) has no TLS; cookies use SameSite+HttpOnly without
   Secure flag unless the reviewer serves over TLS; documented in the installation guide.
3. Backup files downloaded to the operator's machine are plaintext SQL containing personal data
   — handled as institutional data, retention/deletion per policy (L5).

## Post-delivery audit round (2026-11-23)

An independent code audit raised six findings; verification confirmed all six
plus two additional gaps (no logout control in any template, and security
headers documented but never emitted). All were fixed and re-verified on the
real runtime (see docs/evidence/runtime-evidence.txt):

1. Logout: POST + CSRF only, routed outside the citizen space gate so every
   role can log out (GET is a no-op).
2. Tracking/QR: `track/result` accepts POST+CSRF only; the success-panel QR
   encodes the ABSOLUTE tracking URL with the secret in the URL fragment, so
   the secret never reaches server access logs, Referrer, or browser history.
   The tracking page consumes the fragment, submits POST, and strips it.
3. Submission atomicity: attachments validated before any write; the
   complaint, status history, tracking token and attachment rows commit in ONE
   transaction; moved files are compensated (unlinked) on any failure. The
   citizen reply now attaches files to exactly ONE owner (ATT-07).
4. Passwords: single helper `Auth::hashPassword` (Argon2id preferred, BCRYPT
   documented fallback) + rehash-on-login for legacy hashes.
5. Attachment gateway: ownership enforced for complaint, register-report,
   reception-request, complaint-response and information-request owners.
6. Headers: emitted centrally from bootstrap for every response.
7. Rate limiter: fail-closed (limiter failure locks logins, not unlocks).
8. Sessions: account status and role re-checked on every authenticated
   request; disabled accounts lose access on their next request.

## Post-delivery audit round 2 (2026-11-24)

A second independent audit raised 28 findings (5 P0, 7 P1, 12 P2, 4 P3).
Verification confirmed them all plus four additional gaps (flash messages never
rendered, attachment gateway selecting only three of five owner columns,
generated columns breaking positional backup dumps, stale demo credentials in
the evidence harness). Round-2 outcome, all re-verified on the real runtime:

1. Installer hardened: no default credentials, honoured DB name, mandatory
   lock write, executed admin-existence query, 27-table completeness check.
2. Reference generation is transactional (reference_sequences + LAST_INSERT_ID
   trick inside the caller's transaction) — concurrency-proven.
3. Privacy: no client fingerprint on anonymous records, truncated IPs in
   security logs, GD re-encoding strips EXIF, anonymous files get generic names.
4. Lockout counts per (identifier, ip) pair with a per-IP ceiling; settings
   bounds block destructive values.
5. Maintenance mode keeps login/logout reachable; tools/unlock.php escapes.
6. Token lifecycle: exactly one active token per record; reissue revokes and
   replaces; verify answers active rows only.
7. Complaint state machine: explicit FROM maps + conditional updates; closure
   requires an official answer; open information requests cancel on reject/close.
8. Flood control buckets (rate_limits) on public submissions and tracking.
9. Permission editor self-lock guard + citizen-role escalation guard.
10. Session epoch invalidates sessions after password resets.
11. Backup: configured DB name, batched reads, generated columns excluded,
    downloads audited; restore drill proves 27/27 tables.
12. Retention: tools/purge.php applies retention.* (cron-ready).
13. Linking requires the tracking secret of the target record.
14. Emergency tools: tools/seed-demo.php, tools/unlock.php, tools/purge.php (CLI only).


## Contrôles conservés après l'audit 2026-11-27

Tous les contrôles existants sont conservés : Argon2id, PDO préparé, CSRF, échappement, CSP, sessions, RBAC denied-by-default, propriété des dossiers, secret haché et `hash_equals`, téléversements validés, stockage web-denied, journaux, sauvegarde protégée, verrou installateur. Les nouvelles routes utilisent `Rbac::requireSpace()` ou restent publiques uniquement pour l'aide. Aucune nouvelle dépendance externe ni appel réseau obligatoire.


## Premium experience — controls preserved and extended

All previous controls remain: Argon2id, PDO prepared statements, CSRF, escaping, CSP, secure sessions, RBAC, ownership checks, hashed tracking secrets, protected uploads, audit/security logs, installer lock. New controls: cryptographically random QR tokens stored only as SHA-256, QR rate limiting, token revocation/rotation, private PDF storage with 0600 mode, document ownership checks, appointment double-booking checks, voice-recording consent requirement and MIME/size validation.
