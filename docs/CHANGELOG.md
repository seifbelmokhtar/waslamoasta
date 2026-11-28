# WASLAMOASTA — CHANGELOG

All notable changes to the WASLAMOASTA project. Format based on Keep a Changelog; phases per the
master specification workflow.

## [Post-delivery audit round 2] — 2026-11-24

### Security
- Installer (W-01/02/03/11): demo data OFF by default with verify-nothing
  sentinel hashes + tools/seed-demo.php printing random passwords once; the
  chosen database NAME is honoured (migrations carry no CREATE DATABASE/USE);
  admin-existence query actually executed; failed lock write aborts install;
  config.php chmod 0640; schema completeness verified (27 tables).
- Reference race (W-04): reference_sequences counter advanced inside the
  caller's transaction (LAST_INSERT_ID trick) — 12 concurrent submissions all
  succeed with distinct references.
- Privacy (W-06): anonymous complaints record ip=NULL/user_agent=NULL in
  audit_logs; security logs store truncated IPs (/24, /48); uploaded images
  are re-encoded (GD) so EXIF/GPS never reaches storage; anonymous uploads get
  generic names.
- Lockout (W-07): failures count per (identifier, ip) PAIR + per-IP ceiling —
  a stranger can no longer lock a victim's account; numeric settings have hard
  bounds (0 can no longer disable the login lock).
- Maintenance (W-08): login/logout stay reachable; tools/unlock.php CLI resets
  maintenance mode and the failure window.
- Token reissue (W-09): one ACTIVE token per entity (generated-column unique
  key); verify() answers only active rows; reissue works again.
- State machine (W-10/W-26): respond/requestInfo/close/reject all enforce
  explicit FROM states with conditional UPDATEs; closure requires an official
  answer; open information requests are cancelled on reject/close.
- File protection (W-12): subfolder-safe deny rule for private directories.
- Flood control (W-18): rate_limits buckets on submission endpoints and
  tracking (12/hour per IP; uniform blocked response).
- Permissions (W-19): technical admin cannot revoke their own space; citizen
  role can never gain an institutional space.
- Sessions (W-20): users.session_epoch bumped on password reset — old sessions
  die on the next request (verified end-to-end).
- Backup (W-22): dump targets the configured DB name, reads in batches of 500,
  excludes generated columns, and downloads are audited.
- Retention (W-23): tools/purge.php applies the retention.* settings (CLI,
  cron/Task Scheduler).

### Fixed
- Citizen reply (W-05): form targets complaint/reply (was a 405), the
  attachments entry is passed (not the whole $_FILES array), closed/rejected
  cases accept no replies, body capped at 5000.
- track.js (W-13): the fragment consumer targets the FORM element.
- Validation (W-14): occurred_on validated as date; wilaya/commune existence
  and pairing enforced; unknown validation rules throw instead of passing.
- Oversized uploads (W-15): real "file too large" message instead of a CSRF 403.
- Atomic register/reception submissions (W-16) mirroring the complaint path.
- Linking (W-17): parent_ref/linked_ref/related_ref now REQUIRE the tracking
  secret — references alone (sequential, guessable) can no longer attach
  records to someone else's case.
- Bootstrap order (W-24): exception handler registered before Database::init —
  a database failure now reaches the generic error page.
- Flash messages render at all (found during round-2 testing: takeFlash was
  never called by any layout — every user-facing message was silently dropped).
- Attachment gateway selects all five owner columns (found by the new reply
  regression test).
- Misc (W-27): st.REVIEWED key, login success message key, CSRF rotation at
  login, timing-equalized login (dummy hash), uppercase-pasted tracking
  secrets, newline-safe file logs, disclosure audit entity id, implicit
  nullable signature, lib/ removed, app/View merged into app/Views, demo
  references moved to the WS-1900 range.
- Docs (W-28): status header contradiction removed, file counts corrected.

### Evidence
- 92 PASS / 0 FAIL: 66 HTTP checks across 14 families + 26 self-test checks +
  the 4-check backup/restore drill (27/27 tables match after restore).

## [Post-delivery audit round] — 2026-11-23

### Security
- Logout moved to POST + CSRF for every role; GET logout is a no-op; logout
  added to the sidebar and public header (it was previously absent).
- Tracking: `track/result` POST-only with CSRF; the QR encodes the tracking
  URL with the secret in the URL fragment (never in server logs/Referrer/
  history); tracking page auto-fills and strips the fragment.
- Security headers emitted centrally (SEC-14): X-Frame-Options DENY, nosniff,
  strict-origin-when-cross-origin, strict CSP (script-src 'self' — inline QR
  script moved to assets/js/track.js), Permissions-Policy, conditional HSTS.
- Rate limiter fail-closed; account status/role re-checked per request.
- Attachment gateway: ownership enforced for all five owner types.
- Password hashing unified in `Auth::hashPassword` (Argon2id preferred,
  BCRYPT fallback) with rehash-on-login.

### Fixed
- Submission atomicity: attachments validated pre-write; complaint + history
  + token + attachments commit in one transaction with file compensation
  (previously a failed upload left the record committed and the one-time
  secret lost). Citizen reply attaches files to exactly one owner (ATT-07).

### Evidence
- e2e extended to 46 checks (regression families for every fix); selftest
  extended to 21 checks (headers wiring, hashing policy, ATT-07 invariant);
  backup/restore drill executed (T-06): platform backup over HTTP → fresh
  database → 25/25 tables match. Final: 71 PASS / 0 FAIL.

## [Phase 6] — 2026-11-23

### Added
- Final thesis document `WASLAMOASTA_Thesis.docx` (27 pages): R5 academic cover,
  Abstract (EN) / Résumé (FR) / ملخص (AR), field-code TOC, seven chapters
  (context → needs → architecture → implementation → testing → deployment →
  conclusion), 14 verifiable references, Appendix A with the verbatim
  self-test evidence excerpt; 5 figures (delivered MCD + ERD diagrams and
  three charts generated from measured metrics) and 4 three-line tables.
  PDF render kept alongside.
- `WASLAMOASTA_Final_Technical_Report.docx` (8 pages, R1 cover): deliverable
  inventory, validation results (17/17 + 42/42), security telemetry, the
  eight-finding defect log with detection layers and corrections, residual
  risks, conclusions. PDF render kept alongside.
- `wasla-final.zip`: complete platform tree + both documents + PDFs in a
  single archive (184 entries).

## [Phase 5] — 2026-11-23

### Added
- Real runtime verification path: static PHP 8.3.14 CLI obtained in the sandbox;
  `php -l` across the whole tree (104 files, 0 errors) — three real defects
  caught and fixed (base_space layout stray docblock terminator, InstallLock
  static-call syntax, 001 migration missing its schema_migrations self-record).
- TRK-05: offline QR rendering on the submission success panel
  (`assets/js/vendor/qrcode-generator.js`, MIT, license note included; BR-12
  respected — bundled, no CDN).
- C-08 capture UI: MediaRecorder audio/video capture buttons feeding the same
  server-validated upload input; hidden when unsupported (progressive
  enhancement); 4 new bilingual keys (367/367 parity).
- Evidence pack `docs/evidence/`: check matrix (baseline IDs → evidence) and
  `runtime-evidence.txt` (end-to-end HTTP driver against a live MariaDB +
  PHP server: submission → tracking → CSRF rejection → RBAC gates →
  rate-limit security events → selftest output).
- Evidence tooling persisted in `scripts/evidence/` (CLI installer harness +
  e2e driver) — kept out of the delivery tree by design.

### Fixed
- `database/migrations/001_initial_schema.sql`: records itself in
  `schema_migrations` (consistent with 002/003).
- `tests/selftest.php`: migration check verifies recorded versions instead of
  a bare count (works with or without demo data).
- **Schema portability (real-MariaDB-validated)**: MariaDB rejects CHECK
  constraints referencing FK columns (error 1901, verified empirically). The
  six affected checks (anonymous/identity anchors for complaints and register
  reports, disclosure single-owner, attachment single-owner) are now
  documented inline as service-layer enforced rules — enforcement already
  existed pre-insert in the services; `chk_report_verified_state` (BR-04) kept
  as a real DB CHECK. Plus: `install.php` now guarantees the storage
  runtime directories; `tests/selftest.php` fixed `$check()` call syntax;
  layouts gained the missing `use App\Core\View;` (caught by the live
  render path, not by static lint).

## [Phase 4] — 2026-11-23

### Added
- Core infrastructure (16 classes in `app/Core/`): autoloader, config sample,
  PDO database singleton (real prepares, transactions), hardened session with
  inactivity timeout, settings cache, CSRF token + guard, client metadata,
  app exception (translated keys), validator, RBAC (deny-by-default from
  `role_space_permissions`), unified auth with settings-driven rate limiting
  (SEC-07), audit/security loggers with file fallback, install lock, bootstrap
  with SEC-16 error handling.
- Services (10 in `app/Services/`): references (WS-YYYY-NNNNNN, retry on
  unique collision), tracking tokens (SHA-256 secret, uniform failure,
  reissue revokes previous), uploads (server-detected MIME allowlist, size
  limits from settings, randomized names, SHA-256, gateway-only streaming),
  complaints (anonymity constraints enforced pre-insert, linked concerns,
  citizen replies answering information requests), register reports +
  verification lifecycle (BR-04 enforced), reception + appointments
  (append-only, BR-11), disclosure statements (exactly-one-owner per schema),
  notifications, accounts/profile, admin intake (combined prepared-statement
  filters), mediateur decisions (mandatory rejection reason BR-06, official
  responses, information requests), statistics (real aggregates, BR-16 group
  threshold), technical admin (accounts, settings, permission map, logs,
  pure-PDO backup + authenticated download).
- Controllers (26) + real front controller `index.php`: same route keys as the
  Phase 3 skeleton, GET renders / POST mutates, installer gate, maintenance
  mode, RBAC enforcement per space. 26 views rewritten to consume live data.
- Installer `install.php` (D9): DB check, ordered migrations, first technical
  admin, `config/config.php`, self-lock `storage/installed.lock`.
- Self-test `tests/selftest.php` (Phase 5 tool): 20+ PASS/FAIL checks with
  evidence — environment, schema tables, seeds, hashing, tracking-hash path,
  transactional audit rollback proof; exits non-zero on failure.
- `docs/INSTALL.md`; README at the delivery root updated.
- Validation/error language keys: +27 keys per locale (parity checked).

### Verified (sandbox, no PHP/MySQL runtime — ADR-0010)
- `scripts/phase4_lint.py`: structural lint of all 103 PHP files (string- and
  comment-aware brace balance) — 0 issues.
- Security audit: every `$_POST` controller path calls `Csrf::guard`; no view
  emits `<?= $var` without escaping; all SQL uses prepared statements except
  two reviewed-safe concats (table name from closed `match()` whitelist and
  from `SHOW TABLES`).
- Dictionary audit re-run: 363/363 keys, parity perfect, all used keys resolve.

### Pending
- Phase 5 runtime evidence on the target XAMPP (selftest + manual workflow runs).

## [Phase 3] — 2026-11-22

### Added
- Design system: `assets/css/tokens.css` (measured reference-board tokens) +
  `assets/css/app.css` (components, RTL/LTR via CSS logical properties, four distinct
  space identities: citizen / administration (blue) / mediateur (green+gold) /
  technical admin (dark console)).
- Bundled fonts (offline, BR-12): Noto Naskh Arabic, Noto Kufi Arabic, Inter — variable
  TTFs with SIL OFL licenses in `assets/fonts/licenses/`.
- `assets/js/app.js` skeleton behaviours (drawer, reveal, upload zone, media preview).
- Complete bilingual dictionaries `lang/ar.php` + `lang/fr.php` (336 keys each, parity-checked).
- Front controller `index.php` with skeleton route table (35 screens navigable), core stubs
  `app/Core/{Lang,View,helpers}.php`, layouts + partials (public header/footer, space sidebar).
- 35 skeleton views: citizen (15), administration (6), mediateur (6), technical admin (8);
  deny `.htaccess` in every private directory (ADR-0003).
- `docs/design-tokens.md`; static self-contained design preview
  `WASLAMOASTA_Phase3_Design_Preview.html` (inlines the real CSS).
- Verification: `scripts/phase3_audit.py` (INTL-01 key coverage + BR-12 no-CDN audit) —
  0 errors; headless-browser overflow check at 375px and 1280px — 0 overflow on all frames
  and document.

### Pending
- Phase 4 wires controllers/services/repositories behind the unchanged layouts.

## [Phase 2] — 2026-11-22

### Added
- Database schema `database/migrations/001_initial_schema.sql`: 25 InnoDB tables, utf8mb4,
  38 foreign keys with explicit ON DELETE rules, 50+ indexes (full FK coverage), 9 CHECK
  constraints (privacy/integrity invariants), COMMENT metadata on columns.
- Reference seed `002_reference_seed.sql` (generated): 3 record types, 10 categories (AR/FR),
  role-space mapping (D4), 16 settings (retention flagged provisional), wilaya 27 + 32 communes
  from the MIT-licensed Algeria-Cities dataset cross-checked with Wikipedia (ADR-0014, B7).
- Demonstration data `003_demo_data.sql`: clearly marked demo accounts/records, demo reference
  range WS-2026-9xxxxx, printed demo credentials and tracking secrets (BR-13).
- Diagrams: ERD overview (25 tables, geometry-validated) and Merise MCD of the business core
  (French labels) in `docs/diagrams/`.
- Generated artefacts: `docs/db-data-dictionary.md` and `docs/mld.md` produced from the schema
  by `scripts/gen_db_docs.py` (never hand-edited).
- `docs/coding-conventions.md` and `docs/security-architecture.md` (control-to-component map).
- Structural verification: `scripts/sql_structural_check.py` — 0 errors, 0 warnings.
- New ADRs: 0011 (ENUM statuses), 0012 (single-owner attachments), 0013 (reference/token
  format), 0014 (commune source), 0015 (MariaDB dialect).
- Design review document delivered: WASLAMOASTA_Phase2_Database_Architecture_Design.docx/.pdf.

### Pending
- Runtime verification of the schema on the target XAMPP (Phase 5, ADR-0010).
- ~~Schema review by the reviewer~~ — approved on 2026-11-22.

## [Phase 1] — 2026-11-22

### Added
- Requirements & Security Baseline (delivered document, version 1.0): functional requirements
  C/A/M/T with acceptance criteria; cross-cutting TRK/ATT/INTL/NTF models; permission keys;
  privacy inventory and rules (PR); workflow/lifecycle definitions; business rules (BR);
  security baseline (SEC-01..20); legal register L1–L7 and business register B1–B9 with approved
  working defaults; phase exit criteria.
- Project documentation directory (`wasla/docs/`): requirements-spec.md, decisions.md (ADR-0001..0015),
  CHANGELOG.md, implementation-status.md.
- B7 partially resolved: wilaya 27 commune list verified against two sources (32 communes, 10 daïras).

### Decided
- All Phase 0 decisions D1–D10 approved by the reviewer on 2026-11-22 (no amendments).

## [Phase 0] — 2026-11-22

### Added
- Discovery report (delivered document): workspace and environment findings; visual reference
  analysis (palette measured programmatically); architecture proposal; 25-entity database
  proposal; folder structure; development and thesis roadmaps; decisions D1–D10.

### Notes
- Development sandbox has no PHP/MySQL/Apache; all runtime verification deferred to the target
  XAMPP environment per ADR-0010.


## 2026-11-27 — Audit fonctionnel et clarification professionnelle

- Correction P0 : le formulaire `register-report` envoie désormais `administration_name` et `statement_type` (auparavant `administration` / `statement`, ce qui bloquait chaque envoi).
- Correction P1 : le formulaire de suivi de l'accueil utilise désormais POST + CSRF et conserve la référence/le secret.
- Interface citoyenne : services regroupés, champs conditionnels, explications claires, suppression des textes de développement et des contrôles morts, liste des pièces jointes, notifications traduites.
- Espace citoyen : tableau de bord avec statistiques réelles, centre d'aide multilingue, lien de langue qui préserve les paramètres.
- Espaces institutionnels : navigation simplifiée, liste médiateur des réclamations, actions conditionnées par statut, affichage des données déjà enregistrées, bouton de réinitialisation du mot de passe.
- Services : annulation des demandes d'information ouvertes lors de la reprise en instruction ou de la réponse, vérification conditionnelle des signalements, réordonnancement des rendez-vous avec historique, notifications supplémentaires, garde `citizen:citizen`.
- Aucune migration de base de données, aucune table supprimée, aucune donnée historique modifiée.
- Tests : `php -l` 0 erreur ; selftest 26/26 ; 128 requêtes multi-rôles sans HTTP 500 ; CSRF 10/10 ; pièce jointe propriétaire 200 / invité 302 ; register-report, disclosure, reception et suivi validés par HTTP.


## 2026-11-27 — Premium citizen digital services

- New migration `005_digital_services.sql`: voice_recordings, issued_documents, qr_verification_tokens, appointment_slots, appointment_history (no existing table altered).
- Added Composer dependencies: dompdf/dompdf, endroid/qr-code; enabled PHP GD and zip in XAMPP.
- New central citizen services directory `?r=services` with 15 services in 3 categories.
- New guided complaint wizard with conditional steps, voice recording UI, secure audio upload and consent.
- New guided reception wizard independent from complaints.
- Server-generated PDF receipts: complaint receipt, reception request receipt, official appointment confirmation.
- Secure QR tokens with verification page `?r=verify`, rate limiting and revocation/rotation.
- Citizen document centre `?r=documents` with secure download and automatic regeneration if a PDF file is missing.
- Independent appointment management `?r=admin/appointments`: slots, propose, confirm, reject, cancel, complete, reschedule with history and QR invalidation.
- Mediateur confirmation document generation on appointment confirmation.
- Tests: PHP lint 0 errors; selftest 26/26; public/role pages 200; complaint with voice, reception, PDF download, QR verification, appointment proposal/confirmation/rescheduling all executed successfully.
