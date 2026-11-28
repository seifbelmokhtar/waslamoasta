# WASLAMOASTA — Architecture Decision Records

Format: lightweight ADR. Status: accepted (or superseded). Each ADR records a decision
approved in Phase 0 review (D1–D10) or made during design with its rationale and consequences.

---

## ADR-0001 — Offline bundled library set (D1)
**Status:** accepted (approved 2026-11-22) · **Scope:** application
**Context:** The platform must run on XAMPP with no mandatory internet access and no paid services.
**Decision:** Bundle Bootstrap 5.3, Bootstrap Icons, Chart.js 4 (UMD), phpqrcode and TCPDF locally
with pinned versions and license files; no Composer runtime dependency.
**Consequences:** Manual upgrades; full offline operation; reproducible deployment.

## ADR-0002 — Front controller routing with fallback (D2)
**Status:** accepted (approved 2026-11-22) · **Scope:** HTTP layer
**Context:** mod_rewrite availability on the target XAMPP is probable but not guaranteed.
**Decision:** Single entry point `index.php` via `.htaccess` rewrite; automatic fallback to
`index.php?r=route` query routing when rewriting is unavailable.
**Consequences:** Works on default XAMPP; URLs degrade cosmetically if rewrite is off.

## ADR-0003 — Attachment storage strategy (D3)
**Status:** accepted (approved 2026-11-22) · **Scope:** storage/security
**Context:** Single-folder deployment in `htdocs/waslamoasta` vs storage outside the web root.
**Decision:** Default storage inside the project but fully web-denied by `.htaccess`; a
configuration option moves storage outside `htdocs` entirely (recommended for real deployments).
**Consequences:** Portable by default; hardened posture documented; residual risk tied to
`AllowOverride`, covered by the installation checklist.

## ADR-0004 — Three roles, four spaces, mapping table (D4)
**Status:** accepted (approved 2026-11-22) · **Scope:** authorization
**Decision:** Roles CITIZEN / MEDIATEUR / TECHNICAL_ADMIN; spaces citizen/administration/
mediateur/technical_admin; `role_space_permissions` mapping editable in Technical Admin.
Administration and Mediateur spaces are both served to Mediateur accounts. No invented roles.
**Consequences:** Permission model stays simple; institutional reorganization later = data change.

## ADR-0005 — Record modelling (D5)
**Status:** accepted (approved 2026-11-22) · **Scope:** domain model
**Decision:** `complaints` hosts complaint / additional concern / repeated complaint via
`complaint_types` with `parent_complaint_id`; register reports and reception requests are separate
tables; three lifecycle history tables (complaint, register report, reception request);
single generic `reference_tokens` table (declared trade-off).
**Consequences:** One audited tracking mechanism; generic token table cannot be FK-enforced —
integrity guaranteed by service-layer transactions.

## ADR-0006 — Categories and types are data (D6)
**Status:** accepted (approved 2026-11-22)
**Decision:** Managed in Technical Admin settings; soft-deactivation when in use (BR-09).
**Consequences:** No code change for list adjustments.

## ADR-0007 — Platform-internal notifications only (D7)
**Status:** accepted (approved 2026-11-22)
**Decision:** No e-mail/SMS in the initial release; triggers table exists for later adapters (B8).
**Consequences:** Non-account submitters rely on tracking page (NTF-04).

## ADR-0008 — Bilingual Arabic-first (D8)
**Status:** accepted (approved 2026-11-22)
**Decision:** AR (RTL) default for citizen space, FR fully supported everywhere; single stylesheet
with CSS logical properties.
**Consequences:** One design system serves both directions.

## ADR-0009 — Web installer with versioned migrations (D9)
**Status:** accepted (approved 2026-11-22)
**Decision:** `install.php` performs environment checks, writes config, applies
`database/migrations/*.sql` in order, records versions in `schema_migrations`, creates the first
TECHNICAL_ADMIN, then self-locks (SEC-18).
**Consequences:** No CLI required; migrations repeatable and auditable.

## ADR-0010 — Verification strategy (D10)
**Status:** accepted (approved 2026-11-22)
**Decision:** Sandbox-side static/structural review only; runtime evidence exclusively from the
target XAMPP via `tests/selftest.php`; no test claimed without execution.
**Consequences:** Phase 5 evidence is authoritative; earlier phases marked "pending runtime
verification" until executed.

---

## ADR-0011 — Status values as ENUMs, transition rules as code
**Status:** accepted (2026-11-22, Phase 2)
**Context:** Statuses are fixed by the specification; dictionaries would allow runtime changes to
state machines, which is dangerous.
**Decision:** Status columns are ENUMs mirroring the Phase 1 lifecycle tables; permitted
transitions live in service-layer code keyed by permission (BR-06); history tables record every
transition with actor and note.
**Consequences:** Illegal states impossible at schema level; transitions reviewable in code.

## ADR-0012 — Exactly-one-owner attachments via nullable FKs + CHECK
**Status:** accepted (2026-11-22, Phase 2)
**Context:** Polymorphic attachment tables lose referential integrity.
**Decision:** `attachments` carries nullable FKs to complaint / register_report /
reception_request / complaint_response / information_request plus a CHECK that exactly one is set;
service layer re-verifies (ATT-07).
**Consequences:** True FK integrity; new owner types require a schema change (deliberate).

## ADR-0013 — Reference format and token hashing
**Status:** accepted (2026-11-22, Phase 2)
**Decision:** References `WS-YYYY-NNNNNN` (per-year sequence, unique index); secrets ≥ 20 chars
from CSPRNG, stored as SHA-256 hex with unique index on the hash; lookups rate-limited; failures
uniform (TRK-03/06).
**Consequences:** Enumeration-resistant; hash index enables fast constant-time lookup.

## ADR-0014 — Commune seeding source
**Status:** accepted (2026-11-22, Phase 2) · **Resolves:** B7 (provisionally)
**Decision:** Seed wilaya 27 (Mostaganem) and its 32 communes / 10 daïras from the MIT-licensed
"Algeria-Cities" dataset (github.com/ihahachi/Algeria-Cities), cross-checked against the Wikipedia
commune category for Mostaganem Province; names stored in Arabic and French; rows carry a comment
marking the source and remain pending final institutional confirmation (BR-15).
**Consequences:** Verified-enough seeding now; corrections are pure data updates.

## ADR-0015 — MariaDB target dialect
**Status:** accepted (2026-11-22, Phase 2)
**Context:** XAMPP ships MariaDB, not MySQL 8; the specification allows "MySQL 8 / MariaDB
compatible where necessary".
**Decision:** Target MariaDB ≥ 10.4 (XAMPP default) with utf8mb4_unicode_ci; avoid MySQL-8-only
features (e.g., functional indexes) so the schema also imports on MySQL 8 where possible;
CHECK constraints used within MariaDB 10.4 support.
**Consequences:** Schema verified structurally now, runtime-verified on XAMPP in Phase 5 (ADR-0010).
