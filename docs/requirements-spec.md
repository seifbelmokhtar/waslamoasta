# WASLAMOASTA — Requirements Specification (Phase 1 baseline)

> Authoritative normative text: `WASLAMOASTA_Phase1_Requirements_and_Security_Baseline.docx`
> (in the project delivery area). This file is the travelling mirror kept in sync
> with the code. Requirement IDs are stable and cited by tests and the thesis.

Status: Version 1.0 — Phase 0 decisions D1–D10 approved on 2026-11-22.
Scope: WASLAMOASTA graduation project — Mediator of the Republic, Wilaya of Mostaganem (code 27).

## Spaces and roles

| Space | Reachable by | Purpose |
|---|---|---|
| Citizen | Anonymous visitors + CITIZEN accounts | Submit and track records, manage profile |
| Administration | MEDIATEUR accounts (mapping D4) | Intake, organization, permitted status updates |
| Mediateur | MEDIATEUR accounts | Review, decisions, responses, appointments, statistics, archive |
| Technical Admin | TECHNICAL_ADMIN accounts | Accounts, permissions, settings, logs, backups |

Exactly three roles. Deny-by-default authorization: route middleware (space + permission key)
plus record-ownership checks in services. Permission keys: see Phase 1 document, Table 11.

## Functional requirements (IDs)

- **Citizen (C):** C-01 public bilingual pages · C-02 optional accounts · C-03 anonymous complaints
  (L2-pending) · C-04 identified complaints (account or one-off contact) · C-05 register reports
  (6 statement options) · C-06 reception requests (standalone or linked) · C-07 tracking
  (reference + secret + QR) · C-08 attachments incl. in-browser recording · C-09 disclosure-pressure
  questionnaire · C-10 replies + notifications · C-11 citizen dashboard · C-12 profile + privacy
  notices · C-13 admin-managed categories/types · C-14 additional/repeated concerns linked to parent.
- **Administration (A):** A-01 intake dashboard · A-02 filters/search · A-03 gateway attachment
  review · A-04 permitted status updates + history · A-05 register verification intake ·
  A-06 record maintenance (notes, categorization) · A-07 processing history · A-08 disclosure
  statements queue.
- **Mediateur (M):** M-01 oversight dashboard · M-02 review · M-03 accept/reject with explanation ·
  M-04 information requests · M-05 official responses · M-06 appointment decisions ·
  M-07 repeated register reports view · M-08 statistics (analytical only) · M-09 archive ·
  M-10 verification outcome.
- **Technical Admin (T):** T-01 accounts · T-02 permission mapping · T-03 settings · T-04 audit
  logs · T-05 security logs · T-06 backups + restore · T-07 error monitor · T-08 configuration
  without code changes · T-09 installer lifecycle.
- **Tracking (TRK):** TRK-01 reference `WS-YYYY-NNNNNN` · TRK-02 secret 20+ chars CSPRNG ·
  TRK-03 SHA-256 hashed, constant-time compare · TRK-04 shown once, reissue revokes *(amended post-audit: reissue is live again — one ACTIVE token per record, W-09)* · TRK-05 QR
  URL only *(amended post-audit: QR encodes the ABSOLUTE tracking URL with the secret in the
  URL fragment; verification is POST+CSRF only)* · TRK-06 fail-closed uniform responses ·
  TRK-07 public history only *(amended post-audit: linking by reference now
  also requires the tracking secret, W-17)*.
- **Attachments (ATT):** ATT-01 type whitelist · ATT-02 content MIME detection · ATT-03 size caps ·
  ATT-04 randomized names · ATT-05 web-denied storage + gateway · ATT-06 sha256 + soft delete ·
  ATT-07 exactly one owner · ATT-08 explicit capture permissions + previews.
- **Internationalization (INTL):** INTL-01 dictionaries complete · INTL-02 CSS logical properties ·
  INTL-03 per-session switch · INTL-04 utf8mb4 end-to-end · INTL-05 Arabic citizen default (D8).
- **Notifications (NTF):** NTF-01 platform-internal only (D7) · NTF-02 four triggers · NTF-03
  read state · NTF-04 none for anonymous (tracking only).

## Lifecycles

- **Complaint:** SUBMITTED → RECEIVED → UNDER_REVIEW → (NEEDS_INFORMATION ⇄) RESPONSE_SENT → CLOSED,
  or REJECTED (with mandatory explanation) from SUBMITTED/RECEIVED/UNDER_REVIEW. Actor per
  transition: Phase 1 document, Table 14.
- **Register report verification:** REPORTED → UNDER_VERIFICATION → VERIFIED (with institutional
  verified availability) or UNCONFIRMED. Citizen-reported availability is immutable (BR-04).
- **Reception request:** SUBMITTED → UNDER_REVIEW → ACCEPTED → SCHEDULED (appointment proposed) →
  CONFIRMED → COMPLETED, or REJECTED (explanation) / CANCELLED; alternative proposals create new
  PROPOSED appointments, old rows become RESCHEDULED. See Table 15.
- **Information request:** OPEN → RESPONDED (citizen reply returns complaint to UNDER_REVIEW) or
  CANCELLED.

## Privacy (PR) — summary

PR-01 minimization (every field in the inventory, Table 12) · PR-02 anonymous records structurally
unlinkable (schema CHECKs) · PR-03 purpose notices on every personal field · PR-04 retention as
configurable settings (pending L5) · PR-05 deletion/anonymization explicit + audited · PR-06 log
hygiene · PR-07 L2 pending label · PR-08 verified vs reported separation.

## Business rules (BR) — summary

BR-01 identity anchor · BR-02 anonymous unlinkability · BR-03 distinct record types · BR-04
reported/verified separation · BR-05 neutral disclosure wording · BR-06 transitions only per matrix ·
BR-07 one active secret · BR-08 reference format · BR-09 categories soft-deactivate · BR-10
attachment single owner + server-side validation · BR-11 appointments append-only after CONFIRMED ·
BR-12 no runtime network calls · BR-13 seed data marked · BR-14 pending-validation labels ·
BR-15 Mostaganem scope, communes from referenced dataset (pending confirmation) · BR-16 real data
only in statistics.

## Security baseline (SEC) — summary

SEC-01 Argon2id/bcrypt · SEC-02 PDO prepared only · SEC-03 CSRF on all state changes · SEC-04
escaping + CSP · SEC-05 fail-closed validation · SEC-06 session hardening (strict, regeneration,
cookie flags, 30-min timeout) · SEC-07 rate limiting (5 fails/15 min per identifier+IP) · SEC-08
RBAC + ownership (IDOR) · SEC-09 upload pipeline · SEC-10 token hashing + constant-time · SEC-11
audit logs · SEC-12 security logs · SEC-13 log hygiene · SEC-14 headers · SEC-15 backups ·
SEC-16 error handling · SEC-17 enumeration resistance · SEC-18 installer lockdown · SEC-19 pinned
dependencies · SEC-20 config safety.

## Open items register

Legal L1–L7 and business B1–B9 with approved working defaults: Phase 1 document, Chapter 10
(tables 18–19). Anything affecting a visible procedure displays its pending-validation status (BR-14).


## Clarifications fonctionnelles — 2026-11-27

- Une réclamation complémentaire ou répétée crée un **nouveau dossier lié** (`parent_complaint_id`) avec sa propre référence et son secret ; elle ne modifie pas le dossier initial.
- Un signalement de registre décrit l'état du registre ; la disponibilité déclarée par le citoyen est immuable et la vérification institutionnelle est une étape distincte.
- Une déclaration de pression est un énoncé optionnel soumis à relecture humaine ; aucune conclusion automatique n'est produite.
- Une demande d'audience est un dossier distinct, même lorsqu'elle est liée à une réclamation.
- Les traductions AR/FR couvrent les nouveaux libellés ; `t()` est obligatoire pour tout texte visible.
