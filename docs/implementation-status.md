# WASLAMOASTA — Implementation Status

Single source of truth for what is implemented and verified. A feature is **implemented**
only when its code exists and **verified** only when its Phase 5 acceptance criterion has
actually executed on a real runtime (ADR-0010). Verification status below is current:
every claim carries executed evidence in docs/evidence/runtime-evidence.txt
(92 PASS / 0 FAIL: 66 HTTP checks + 26 self-test checks + a 4-check backup-restore drill).

Legend: `[x]` done · `[~]` partial · `[ ]` not started

## Phase 0 — Discovery
- [x] Workspace, environment and visual reference analysis
- [x] Architecture, database, folder structure and roadmap proposals
- [x] Decisions D1–D10 approved (2026-11-22)

## Phase 1 — Requirements & security baseline
- [x] Requirements specification with traceable IDs
- [x] Permission model (roles, spaces, permission keys)
- [x] Privacy inventory and rules
- [x] Lifecycle definitions (complaint, register report, reception, information request)
- [x] Business rules register (BR-01..16)
- [x] Security baseline (SEC-01..20)
- [x] Legal/business registers with approved working defaults (L1–L7, B1–B9)
- [x] B7 commune list verified from two sources (pending final institutional confirmation)

## Phase 2 — Database & architecture (complete)
- [x] Schema SQL `database/migrations/001_initial_schema.sql` (25 tables, 38 FKs, CHECKs)
- [x] Reference seed `002_reference_seed.sql` (types, categories, mapping, settings, locations)
- [x] Demonstration data `003_demo_data.sql` (clearly marked)
- [x] ERD + MCD diagrams (geometry-validated, embedded in the review document)
- [x] Data dictionary generated from schema (`docs/db-data-dictionary.md`)
- [x] MLD generated from schema (`docs/mld.md`); MPD = 001_initial_schema.sql
- [x] Structural schema checks pass (0 errors, 0 warnings)
- [x] Coding conventions and security architecture docs
- [x] Schema review by reviewer (approved 2026-11-22)

## Phase 3 — Design system & frontend (complete)
- [x] Design tokens extracted from reference board (`assets/css/tokens.css`, `docs/design-tokens.md`)
- [x] Design-system stylesheet with RTL/LTR logical properties (`assets/css/app.css`)
- [x] Four distinct space layouts (citizen / administration / mediateur / technical)
- [x] 35 skeleton views + navigable skeleton router (`index.php`), bilingual dictionaries (336 keys)
- [x] Fonts bundled offline with OFL licenses (BR-12); no-CDN audit passed
- [x] Responsive verification mobile + desktop: 0 horizontal overflow at 375px/1280px
      (headless browser, all frames)
- [x] Static design preview: WASLAMOASTA_Phase3_Design_Preview.html (self-contained)

## Phase 4 — Backend & business logic (complete)
- [x] Core classes: Autoloader, Database (PDO), Session, Settings, Csrf, Client,
      AppException, Validator, Rbac, Auth (rate-limited), Logger (audit+security),
      InstallLock, Response, bootstrap (SEC-16 error handling)
- [x] Services: references, tracking tokens, uploads (ATT pipeline), complaints,
      register reports + verifications, receptions + appointments, disclosure,
      notifications, accounts, admin intake, mediateur decisions, statistics,
      technical admin (accounts/settings/logs/backup)
- [x] Real front controller + 26 controllers; 26 views consume live data
- [x] Installer lifecycle: install.php, migrations runner, self-lock (D9)
- [x] Self-test suite for target XAMPP: tests/selftest.php (evidence output)
- [x] Structural lint 103/103 PHP files clean; CSRF + escaping + SQL audits clean
- [~] QR rendering in the success panel (phpqrcode drop-in slot, Phase 5 wiring)

## Phase 5 — Integration & testing (evidence in docs/evidence/)
- [x] Real parser validation: `php -l` via static PHP 8.3.14 CLI — 104/104 files clean;
      smoke run of the front controller clean; 3 real defects found and fixed
      (base_space layout docblock, InstallLock call syntax, 001 migration self-record)
- [x] TRK-05 wired: offline QR rendering on the success panel
      (qrcode-generator 1.4.4 bundled MIT, BR-12-compliant) + 4 new lang keys
- [x] C-08 capture UI wired: MediaRecorder audio/video buttons feeding the same
      validated upload input (progressive enhancement, graceful fallback)
- [x] Evidence pack: docs/evidence/README.md (check matrix ID → evidence)
- [x] Runtime evidence captured 2026-11-23 on an in-sandbox MariaDB 10.6.18 +
      PHP 8.3 server: **42/42 end-to-end checks PASS** (submission → tracking →
      CSRF rejection → RBAC gates → rate-limit security events) and
      **tests/selftest.php 17/17 PASS (exit 0)** — docs/evidence/runtime-evidence.txt
- [x] Schema portability correction validated on the live engine: 6 CHECKs that
      referenced FK columns (MariaDB error 1901) became documented service-layer
      rules; chk_report_verified_state (BR-04) kept as a real DB CHECK
- [~] Browser-only exercises (MediaRecorder capture, QR phone scan, phpMyAdmin
      install walkthrough, backup restore drill) remain for the target XAMPP

## Post-delivery audit round 1 — 2026-11-23 (complete)
- [x] All six audit findings + two additional gaps fixed (see CHANGELOG)
- [x] Regression suites extended — 71 PASS / 0 FAIL at the time
- [x] Backup/restore drill executed on the real engine

## Post-delivery audit round 2 — 2026-11-24 (complete)
- [x] All 28 findings of the second independent audit processed: W-01..W-16 fixed
      and regression-tested, W-17..W-24 fixed or implemented as tools, W-25..W-27
      fixed where bounded, W-28 documentation corrected
- [x] Migration 004 added: reference_sequences (W-04), active-token uniqueness
      (W-09), users.session_epoch (W-20), rate_limits (W-18)
- [x] Evidence extended to 92 PASS / 0 FAIL (66 HTTP + 26 selftest + drill)

## Phase 6 — Final delivery (complete)
- [x] Thesis document WASLAMOASTA_Thesis.docx + PDF (27 pages, 7 chapters, EN/FR/AR
      abstracts, TOC, 14 references, evidence appendix; postcheck 0 errors)
- [x] WASLAMOASTA_Final_Technical_Report.docx + PDF (deliverable inventory, results,
      defect log, residual risks, conclusions; postcheck 0 errors)
- [x] wasla-final.zip — platform tree + documents, single archive
- [x] docs/INSTALL.md delivered; XAMPP walkthrough remains an operational step


## Mise à jour — 2026-11-27

Statut global : **implémenté et validé sur XAMPP 8.2.12 / MariaDB 10.4.32**.

- [x] Audit fonctionnel complet des quatre espaces (`WASLAMOASTA_FUNCTIONAL_AUDIT.md` hors dépôt, synthèse ci-dessus).
- [x] Réorganisation de l'information (`WASLAMOASTA_FUNCTIONAL_REDESIGN.md` hors dépôt).
- [x] Formulaires citoyens clarifiés et conditionnels.
- [x] Centre d'aide public `?r=help` (AR/FR).
- [x] Liste médiateur des réclamations `?r=med/complaints`.
- [x] Notifications traduites et liées aux dossiers.
- [x] Statistiques réelles affichées (dashboard citoyen, médiateur, réception).
- [x] Workflows sécurisés sans changement de schéma.
- [~] Restauration intégrée : non implémentée volontairement (procédure SQL documentée, risque destructif).
- [~] `accept`/`reject` explicites des demandes d'audience et réordonnancement UI complet : à valider institutionnellement.


## Mise à jour — 2026-11-27 (premium experience)

- [x] Citizen services landing page and 15-service directory.
- [x] 6-step complaint wizard and 5-step reception wizard.
- [x] Voice recording UI + secure server-side upload pipeline (validated with a WAV file via HTTP).
- [x] Complaint and reception PDF receipts with QR.
- [x] Official appointment confirmation PDF with QR, rescheduling and previous-token revocation.
- [x] Unified tracking entry and public QR verification page.
- [x] Citizen document centre with ownership checks and regeneration fallback.
- [x] Administration appointment board with slot/booking checks.
- [~] Real browser MediaRecorder consent flow: implemented but not executed in this environment.
- [~] Responsive visual snapshots at 360–1440px: CSS media queries present; visual capture pending.
- [~] Load testing and institutional validation of pending procedures.
