# WASLA — Evidence Pack (Phase 5 + audit rounds 1 & 2)

**Captured 2026-11-24 on a live in-sandbox runtime: 66 end-to-end HTTP checks
PASS + tests/selftest.php 26/26 PASS + backup/restore drill 4/4 PASS — zero
FAIL (92 PASS lines total).** Runtime: MariaDB 10.6.18 (port 3307) + static
PHP 8.3.14 CLI + PHP built-in server serving the delivery tree. See
`runtime-evidence.txt` for every PASS line with actual values (references,
redirect codes, security-log event types).

The end-to-end suite was extended after the independent code audit to cover
the eight fixes: POST-only tracking (secret never in URLs), QR with the
secret in the URL fragment, POST+CSRF logout for every role, central security
headers, the attachment ownership matrix, and the exactly-one-owner invariant.

The same runtime validation produced a **schema portability correction**: MariaDB
rejects CHECK constraints that reference FK columns (error 1901) — the six
affected checks in `001_initial_schema.sql` are now documented as service-layer
enforced rules (all enforced pre-insert in the services), while
`chk_report_verified_state` (BR-04, no FK columns) remains a real DB CHECK.
Behavior is unchanged; the target-platform compatibility is now proven, not
assumed.

## Files

| File | Content |
|---|---|
| `runtime-evidence.txt` | End-to-end HTTP evidence: every check prints PASS/FAIL with actual values (references, redirect codes, security-log events), followed by the full `tests/selftest.php` output. |
| `README.md` | This mapping. |

## How the evidence was produced

Sandbox runtime assembled for Phase 5 (no root access, stock Debian 13):

- PHP: static php-cli 8.3.14 build (pdo_mysql, session) — `/tmp/phpx/php`
- DB: MariaDB 10.6.18 bintar on port 3307, socket auth root, datadir `/tmp/dbx/data`
- App served by PHP built-in server from the delivery tree (`php -S 127.0.0.1:8088 -t wasla`)
- Installer path exercised: the CLI harness `scripts/evidence/evidence_install.php`
  performs exactly what `install.php` does over HTTP (connect → run migrations
  001–003 → first technical admin → write `config/config.php` → self-lock D9)
- Driver: `scripts/evidence/e2e.sh` (curl flows with cookie jars + CSRF extraction)

After capture, the sandbox artefacts (`config/config.php`,
`storage/installed.lock`, runtime uploads/logs) are removed again so the
delivery tree reaches XAMPP in the same virgin state as documented in
`docs/INSTALL.md`.

## Check matrix (baseline IDs → evidence)

| ID / Area | Check | Evidence |
|---|---|---|
| Schema portability | MariaDB 10.6 accepts the full 001 schema (CHECK-on-FK limitation corrected) | harness "migration 001 applied" + all 25 tables present |
| D9 installer | migrations 001–003 applied in order, versions recorded, self-lock | runtime-evidence.txt (harness lines + selftest "migrations recorded") |
| BR-15 / B7 | 32 communes of wilaya 27 seeded | selftest "reference seed: 32 communes" |
| C-13 | 10 categories / 3 record types seeded | selftest "reference seed" lines |
| C-03/C-04, PR-02 | anonymous complaint accepted; no identity columns touched | e2e §2 (POST → success panel with reference + one-time secret) |
| C-07, TRK-04 | one-time secret panel + offline QR | e2e §2 ("data-qr" present; QR library bundled under assets/js/vendor, MIT) |
| TRK-01..06, BR-07/08 | tracking succeeds with ref+secret; wrong/missing secret fails uniformly | e2e §3 (200 with REF; 302 on wrong/empty secret) |
| SEC-03 | POST without CSRF token rejected | e2e §4 (HTTP 403) |
| ADR-0004, SEC-08 | mediateur cannot open technical space; guest redirects to login | e2e §5/§6 (403 / 302) |
| T-01..T-05 | technical dashboard, settings, security logs render | e2e §6 |
| SEC-07/SEC-12 | failed logins recorded as security events | e2e §7 ("login.fail" rows in security log viewer) |
| SEC-01 | password hashing policy unified (Auth::hashPassword, Argon2id preferred, rehash-on-login) | selftest (active algo reported) |
| SEC-14 | central security headers (XFO/nosniff/Referrer/CSP/Permissions-Policy) | e2e §1b (curl -I) + selftest wiring check |
| SEC-03 logout | GET logout is a no-op; POST+CSRF logout for every role; CSRF-less logout rejected | e2e §6 (6 checks) |
| TRK POST-only | GET tracking redirects; POST with CSRF works; uniform failures kept | e2e §3 |
| QR fragment | QR encodes the tracking URL with the secret in #fragment; no secret in query params | e2e §2 (2 checks) |
| ATT-08/SEC-08 | attachment ownership for complaint AND register-report owners; guest denied; tech allowed | e2e §8 (5 checks, fixture-seeded) |
| ATT-07 | exactly-one-owner invariant over all attachment rows | selftest |
| T-06/SEC-15 | backup created over HTTP, restored into a fresh DB, 27/27 tables match | backup/restore drill (4 checks) |
| W-01 | demo accounts carry verify-nothing hashes; random passwords via tools/seed-demo.php | db_up probe: probe-db users=0; e2e uses rotated credentials |
| W-02 | custom DB name honoured (no CREATE DATABASE/USE in migrations) | selftest static check + probe-db 27 tables/0 users + e2e §11 |
| W-04 | 12 concurrent submissions: 12 rows, 12 distinct references | e2e §9 |
| W-05 | citizen reply with PNG attachment accepted, stored, downloadable | e2e §8b |
| W-06 | anonymous audit rows ip/ua NULL; GD re-encode changes stored image bytes | e2e §2b + §8b |
| W-07 | lockout pairs; settings bounds reject 0 | e2e §7b/§7c |
| W-08 | maintenance keeps login reachable; tech stays inside | e2e §7f |
| W-13 | track.js submits the form element | selftest + e2e §1 |
| W-15 | oversized upload shows the real message | e2e §8d |
| W-17 | linking requires the tracking secret | e2e §8c |
| W-18 | 13th submission in the hour is flood-blocked | e2e §10 |
| W-19 | technical admin cannot self-lock; citizen cannot gain admin spaces | e2e §7d |
| W-20 | password reset kills live sessions (session_epoch) | e2e §7e |
| SEC-11 | audit insert transactional (rollback proof) | selftest |
| ATT-01..05 | server-side MIME/size validation pipeline (code path reviewed; file-variant exercises on XAMPP) | listed in test-plan checklist below |
| Responsive/N-03 | four-space theming, RTL/LTR | Phase 3 evidence (audit scripts + headless run) |

## Remaining to capture on the target XAMPP (ADR-0010)

- `install.php` over HTTP (browser) + `tests/selftest.php` output save
- Upload variants: each MIME allowlisted/rejected file type, size-limit edges
- MediaRecorder capture (audio/video) in a real browser + attachment intake
- QR scan round-trip on a phone camera
- MediaRecorder/QR device exercises below only (the T-06 restore drill is
  EXECUTED and now covers migration 004: 27/27 tables restored, row counts
  match, audit journal delta explained, generated-column-safe dumps)

Run on XAMPP: open `http://localhost/wasla/tests/selftest.php`, save the page
output into this directory, and keep it with the thesis annex.
