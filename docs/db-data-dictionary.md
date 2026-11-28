# WASLAMOASTA — Data Dictionary

> Generated from `database/migrations/001_initial_schema.sql` by `scripts/gen_db_docs.py`
> on 2026-11-22. Regenerate after any schema change - never edit by hand.

25 tables · InnoDB · utf8mb4_unicode_ci · target MariaDB ≥ 10.4 (ADR-0015).

Legend: NN = NOT NULL · FK → table.column (ON DELETE action) · PK = primary key · UQ = unique key.

## Table index

| # | Table | Purpose |
|---|-------|---------|
| 1 | `administrative_locations` | Wilaya/commune reference tree (Mostaganem scope, BR-15) |
| 2 | `users` | All accounts (3 roles, ADR-0004) |
| 3 | `citizen_profiles` | Optional citizen profile data (all fields optional, PR-01) |
| 4 | `role_space_permissions` | Role-to-space mapping (ADR-0004, editable via T-02) |
| 5 | `auth_attempts` | Login attempts for rate limiting (SEC-07) |
| 6 | `complaint_types` | Record kinds hosted by complaints (ADR-0005) |
| 7 | `complaint_categories` | Administrator-managed categories (D6, C-13) |
| 8 | `complaints` | Core record: complaints and linked concerns (ADR-0005) |
| 9 | `register_reports` | Register-availability statements (distinct record, C-05) |
| 10 | `register_report_verifications` | Institutional verification outcomes (M-10) |
| 11 | `identity_disclosure_reports` | Disclosure-pressure statements requiring review (BR-05) |
| 12 | `reception_requests` | Reception requests, own lifecycle (C-06) |
| 13 | `appointments` | Appointment rows, append-only after CONFIRMED (BR-11) |
| 14 | `complaint_responses` | Replies and official responses (C-10, M-05) |
| 15 | `information_requests` | Additional-information requests and follow-up (M-04, 7.4) |
| 16 | `attachments` | Uploaded media, single-owner, gateway-only access (Part 5) |
| 17 | `complaint_status_history` | Complaint lifecycle history (Table 14) |
| 18 | `register_report_status_history` | Register report verification lifecycle history (7.2) |
| 19 | `reception_request_status_history` | Reception request lifecycle history (Table 15) |
| 20 | `reference_tokens` | Tracking credentials (TRK, BR-07, BR-08) |
| 21 | `notifications` | Platform-internal notifications (NTF) |
| 22 | `audit_logs` | Operational audit trail (SEC-11) |
| 23 | `security_logs` | Security events (SEC-07, SEC-12) |
| 24 | `system_settings` | Platform configuration (T-03, PR-04) |
| 25 | `schema_migrations` | Applied migration versions (D9) |

### 1. `administrative_locations`

Wilaya/commune reference tree (Mostaganem scope, BR-15).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | Surrogate key |
| `parent_id` | BIGINT UNSIGNED |  | NULL | Parent location (wilaya of a commune) |
| `code` | VARCHAR(10) | NN | - | Official administrative code (wilaya 27, commune 2701..) |
| `name_ar` | VARCHAR(120) | NN | - | Name in Arabic |
| `name_fr` | VARCHAR(120) | NN | - | Name in French |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |
| `updated_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `uq_location_code` (code)
- `idx_location_parent` (parent_id)

**Foreign keys:**

- `parent_id` → `administrative_locations.id` (ON DELETE RESTRICT)


### 2. `users`

All accounts (3 roles, ADR-0004).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | Surrogate key |
| `email` | VARCHAR(190) | NN | - | Login identifier (unique) |
| `password_hash` | VARCHAR(255) | NN | - | Argon2id/bcrypt hash (SEC-01) - never rendered |
| `full_name` | VARCHAR(120) |  | NULL | Display name (institutional accounts mandatory, citizens optional) |
| `last_login_at` | DATETIME |  | NULL | Last successful login |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |
| `updated_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `uq_user_email` (email)
- `idx_user_role_status` (role,status)


### 3. `citizen_profiles`

Optional citizen profile data (all fields optional, PR-01).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `user_id` | BIGINT UNSIGNED | NN | - | Owning account |
| `nin` | VARCHAR(30) |  | NULL | National Identification Number - OPTIONAL (L4, PR-01) |
| `date_of_birth` | DATE |  | NULL | Date of birth - OPTIONAL |
| `place_of_birth` | VARCHAR(120) |  | NULL | Place of birth - OPTIONAL |
| `phone` | VARCHAR(30) |  | NULL | Contact phone - OPTIONAL |
| `wilaya_id` | BIGINT UNSIGNED |  | NULL | Residence wilaya - OPTIONAL |
| `commune_id` | BIGINT UNSIGNED |  | NULL | Residence commune - OPTIONAL |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |
| `updated_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `idx_profile_commune` (commune_id)

**Foreign keys:**

- `commune_id` → `administrative_locations.id` (ON DELETE RESTRICT)


### 4. `role_space_permissions`

Role-to-space mapping (ADR-0004, editable via T-02).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `allowed` | TINYINT(1) | NN | 0 | 1 = role may access the space |
| `updated_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `uq_role_space` (role,space)


### 5. `auth_attempts`

Login attempts for rate limiting (SEC-07).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `identifier` | VARCHAR(190) | NN | - | E-mail used on the attempt (SEC-07) |
| `ip` | VARCHAR(45) | NN | - | Source IP (v4/v6) |
| `user_id` | BIGINT UNSIGNED |  | NULL | Matched account if any |
| `attempted_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `idx_attempt_identifier_time` (identifier,attempted_at)
- `idx_attempt_ip_time` (ip,attempted_at)
- `idx_attempt_user` (user_id)

**Foreign keys:**

- `user_id` → `users.id` (ON DELETE SET)


### 6. `complaint_types`

Record kinds hosted by complaints (ADR-0005).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | SMALLINT UNSIGNED | NN | - | - |
| `code` | VARCHAR(30) | NN | - | Stable code (COMPLAINT, ADDITIONAL_CONCERN, REPEATED_COMPLAINT) |
| `label_ar` | VARCHAR(120) | NN | - | Label (Arabic) |
| `label_fr` | VARCHAR(120) | NN | - | Label (French) |
| `is_active` | TINYINT(1) | NN | 1 | Soft-deactivate when in use (BR-09) |
| `sort_order` | SMALLINT UNSIGNED | NN | 0 | - |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |
| `updated_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `uq_type_code` (code)


### 7. `complaint_categories`

Administrator-managed categories (D6, C-13).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | SMALLINT UNSIGNED | NN | - | - |
| `code` | VARCHAR(30) | NN | - | Stable code |
| `label_ar` | VARCHAR(150) | NN | - | Label (Arabic) |
| `label_fr` | VARCHAR(150) | NN | - | Label (French) |
| `is_active` | TINYINT(1) | NN | 1 | Soft-deactivate when in use (BR-09) |
| `sort_order` | SMALLINT UNSIGNED | NN | 0 | - |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |
| `updated_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `uq_category_code` (code)


### 8. `complaints`

Core record: complaints and linked concerns (ADR-0005).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `reference` | VARCHAR(20) | NN | - | Public reference WS-YYYY-NNNNNN (TRK-01, BR-08) |
| `type_id` | SMALLINT UNSIGNED | NN | - | Record kind (complaint / additional concern / repeated) |
| `category_id` | SMALLINT UNSIGNED | NN | - | Category (C-13) |
| `is_anonymous` | TINYINT(1) | NN | 0 | 1 = anonymous record (BR-02, PR-02) |
| `citizen_user_id` | BIGINT UNSIGNED |  | NULL | Submitting account (NULL when anonymous or one-off contact) |
| `contact_full_name` | VARCHAR(120) |  | NULL | One-off identified contact name (BR-01) |
| `contact_phone` | VARCHAR(30) |  | NULL | One-off contact phone (optional) |
| `contact_email` | VARCHAR(190) |  | NULL | One-off contact e-mail (optional) |
| `wilaya_id` | BIGINT UNSIGNED |  | NULL | Wilaya of the incident |
| `commune_id` | BIGINT UNSIGNED |  | NULL | Commune of the incident |
| `incident_location` | VARCHAR(200) |  | NULL | Free-text location detail of the incident |
| `occurred_on` | DATE |  | NULL | Date of the reported facts (optional) |
| `description` | TEXT | NN | - | Detailed description (mandatory) |
| `parent_complaint_id` | BIGINT UNSIGNED |  | NULL | Parent complaint for linked concerns (C-14) |
| `internal_notes` | TEXT |  | - | Operational notes - never citizen-visible (A-06) |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | Submission timestamp |
| `updated_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `uq_complaint_reference` (reference)
- `idx_complaint_status` (status)
- `idx_complaint_created` (created_at)
- `idx_complaint_citizen` (citizen_user_id)
- `idx_complaint_type_cat` (type_id,category_id)
- `idx_complaint_commune` (commune_id)
- `idx_complaint_parent` (parent_complaint_id)

**Foreign keys:**

- `parent_complaint_id` → `complaints.id` (ON DELETE RESTRICT)


### 9. `register_reports`

Register-availability statements (distinct record, C-05).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `reference` | VARCHAR(20) | NN | - | Public reference WS-YYYY-NNNNNN (TRK-01) |
| `is_anonymous` | TINYINT(1) | NN | 0 | Anonymous report (BR-02) |
| `reporter_user_id` | BIGINT UNSIGNED |  | NULL | Reporting account (NULL when anonymous) |
| `contact_full_name` | VARCHAR(120) |  | NULL | One-off contact name (BR-01) |
| `contact_phone` | VARCHAR(30) |  | NULL | One-off contact phone (optional) |
| `administration_name` | VARCHAR(200) | NN | - | Administration/institution concerned (free text as reported) |
| `occurred_on` | DATE |  | NULL | Date of the report facts |
| `occurred_time` | TIME |  | NULL | Time of the report facts (optional) |
| `incident_location` | VARCHAR(200) |  | NULL | Where it happened |
| `reason` | VARCHAR(200) |  | NULL | Reason provided (optional) |
| `explanation` | TEXT |  | - | Citizen optional explanation |
| `linked_complaint_id` | BIGINT UNSIGNED |  | NULL | Optional related complaint |
| `wilaya_id` | BIGINT UNSIGNED |  | NULL | Wilaya of the administration |
| `commune_id` | BIGINT UNSIGNED |  | NULL | Commune of the administration |
| `internal_notes` | TEXT |  | - | Operational notes - never citizen-visible |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |
| `updated_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `uq_report_reference` (reference)
- `idx_report_verification` (verification_status)
- `idx_report_administration` (administration_name(100)
- `idx_report_created` (created_at)
- `idx_report_reporter` (reporter_user_id)
- `idx_report_linked` (linked_complaint_id)

**Foreign keys:**

- `linked_complaint_id` → `complaints.id` (ON DELETE SET)


### 10. `register_report_verifications`

Institutional verification outcomes (M-10).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `register_report_id` | BIGINT UNSIGNED | NN | - | Verified report |
| `verifier_user_id` | BIGINT UNSIGNED |  | NULL | Institutional verifier (M-10) |
| `note` | TEXT |  | - | Verifier note |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `idx_verif_report` (register_report_id)
- `idx_verif_verifier` (verifier_user_id)

**Foreign keys:**

- `register_report_id` → `register_reports.id` (ON DELETE CASCADE)


### 11. `identity_disclosure_reports`

Disclosure-pressure statements requiring review (BR-05).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `complaint_id` | BIGINT UNSIGNED |  | NULL | Related complaint (exactly one owner, ADR-0012 pattern) |
| `register_report_id` | BIGINT UNSIGNED |  | NULL | Related register report (exactly one owner) |
| `explanation` | TEXT |  | - | Optional explanation |
| `reviewed_by` | BIGINT UNSIGNED |  | NULL | Reviewing account |
| `review_note` | TEXT |  | - | Operational review note - never implies proven misconduct (BR-05) |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |
| `updated_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `idx_idr_complaint` (complaint_id)

**Foreign keys:**

- `register_report_id` → `register_reports.id` (ON DELETE CASCADE)


### 12. `reception_requests`

Reception requests, own lifecycle (C-06).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `reference` | VARCHAR(20) | NN | - | Public reference WS-YYYY-NNNNNN (TRK-01) |
| `requester_user_id` | BIGINT UNSIGNED |  | NULL | Requesting account (or one-off contact below) |
| `contact_full_name` | VARCHAR(120) | NN | - | Contact name (account or one-off, BR-01) |
| `contact_phone` | VARCHAR(30) |  | NULL | Contact phone (optional) |
| `contact_email` | VARCHAR(190) |  | NULL | Contact e-mail (optional) |
| `subject` | VARCHAR(200) | NN | - | Subject of the requested reception |
| `description` | TEXT |  | - | Optional detail |
| `preferred_hint` | VARCHAR(100) |  | NULL | Preferred date/time hint - free form until schedule defined (B3) |
| `linked_complaint_id` | BIGINT UNSIGNED |  | NULL | Optional related complaint (C-06) |
| `decision_note` | TEXT |  | - | Explanation attached to accept/reject/cancel decisions |
| `internal_notes` | TEXT |  | - | Operational notes - never citizen-visible |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |
| `updated_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `uq_reception_reference` (reference)
- `idx_reception_status` (status)
- `idx_reception_requester` (requester_user_id)
- `idx_reception_linked` (linked_complaint_id)
- `idx_reception_created` (created_at)

**Foreign keys:**

- `linked_complaint_id` → `complaints.id` (ON DELETE SET)


### 13. `appointments`

Appointment rows, append-only after CONFIRMED (BR-11).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `reception_request_id` | BIGINT UNSIGNED | NN | - | Parent reception request |
| `scheduled_at` | DATETIME | NN | - | Proposed/confirmed date and time (B3: free-form until schedule defined) |
| `location` | VARCHAR(200) |  | NULL | Reception location (B3) |
| `decided_by` | BIGINT UNSIGNED |  | NULL | Institutional decision-maker (M-06) |
| `reschedules_of_id` | BIGINT UNSIGNED |  | NULL | Previous appointment row when rescheduled (BR-11) |
| `notes` | TEXT |  | - | Decision notes |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |
| `updated_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `idx_appt_request` (reception_request_id)
- `idx_appt_slot` (scheduled_at)
- `idx_appt_reschedules` (reschedules_of_id)

**Foreign keys:**

- `reception_request_id` → `reception_requests.id` (ON DELETE CASCADE)


### 14. `complaint_responses`

Replies and official responses (C-10, M-05).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `complaint_id` | BIGINT UNSIGNED | NN | - | Responded complaint |
| `author_user_id` | BIGINT UNSIGNED |  | NULL | Author (institutional; citizen replies on own record) |
| `body` | TEXT | NN | - | Response text |
| `is_official` | TINYINT(1) | NN | 0 | 1 = official response (M-05, sets RESPONSE_SENT) |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `idx_resp_complaint` (complaint_id,created_at)

**Foreign keys:**

- `author_user_id` → `users.id` (ON DELETE SET)


### 15. `information_requests`

Additional-information requests and follow-up (M-04, 7.4).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `complaint_id` | BIGINT UNSIGNED | NN | - | Concerned complaint |
| `requested_by` | BIGINT UNSIGNED |  | NULL | Mediateur who opened the request (M-04) |
| `message` | TEXT | NN | - | What is requested from the citizen |
| `deadline` | DATE |  | NULL | Optional answer deadline (no SLA asserted, B4) |
| `response_message` | TEXT |  | - | Citizen answer text |
| `responded_at` | DATETIME |  | NULL | When the citizen answered |
| `cancel_reason` | VARCHAR(300) |  | NULL | Reason when CANCELLED |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |
| `updated_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `idx_info_complaint` (complaint_id)
- `idx_info_status` (status)


### 16. `attachments`

Uploaded media, single-owner, gateway-only access (Part 5).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `complaint_id` | BIGINT UNSIGNED |  | NULL | Owner: complaint (exactly one owner overall) |
| `register_report_id` | BIGINT UNSIGNED |  | NULL | Owner: register report |
| `reception_request_id` | BIGINT UNSIGNED |  | NULL | Owner: reception request |
| `complaint_response_id` | BIGINT UNSIGNED |  | NULL | Owner: complaint response |
| `information_request_id` | BIGINT UNSIGNED |  | NULL | Owner: information request (citizen answer) |
| `stored_name` | VARCHAR(80) | NN | - | Randomized stored name (ATT-04) |
| `original_name` | VARCHAR(190) | NN | - | Original name, metadata only (never used for paths) |
| `mime` | VARCHAR(100) | NN | - | Server-detected MIME type (ATT-02) |
| `size_bytes` | INT UNSIGNED | NN | - | Size in bytes (ATT-03) |
| `sha256` | CHAR(64) | NN | - | Content hash (ATT-06) |
| `uploaded_by` | BIGINT UNSIGNED |  | NULL | Uploader account (NULL for anonymous submissions) |
| `deleted_at` | DATETIME |  | NULL | Soft-delete timestamp (PR-05) |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `uq_attachment_stored` (stored_name)

**Foreign keys:**

- `information_request_id` → `information_requests.id` (ON DELETE CASCADE)


### 17. `complaint_status_history`

Complaint lifecycle history (Table 14).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `complaint_id` | BIGINT UNSIGNED | NN | - | Concerned complaint |
| `actor_user_id` | BIGINT UNSIGNED |  | NULL | Responsible account (NULL = citizen/anonymous action) |
| `note` | VARCHAR(500) |  | NULL | Transition note |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `idx_csh_complaint` (complaint_id,created_at)

**Foreign keys:**

- `actor_user_id` → `users.id` (ON DELETE SET)


### 18. `register_report_status_history`

Register report verification lifecycle history (7.2).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `register_report_id` | BIGINT UNSIGNED | NN | - | Concerned register report |
| `actor_user_id` | BIGINT UNSIGNED |  | NULL | Responsible account |
| `note` | VARCHAR(500) |  | NULL | Transition note |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `idx_rrsh_report` (register_report_id,created_at)

**Foreign keys:**

- `register_report_id` → `register_reports.id` (ON DELETE CASCADE)


### 19. `reception_request_status_history`

Reception request lifecycle history (Table 15).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `reception_request_id` | BIGINT UNSIGNED | NN | - | Concerned reception request |
| `actor_user_id` | BIGINT UNSIGNED |  | NULL | Responsible account |
| `note` | VARCHAR(500) |  | NULL | Transition note |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `idx_rrh_request` (reception_request_id,created_at)

**Foreign keys:**

- `reception_request_id` → `reception_requests.id` (ON DELETE CASCADE)


### 20. `reference_tokens`

Tracking credentials (TRK, BR-07, BR-08).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `entity_id` | BIGINT UNSIGNED | NN | - | Trackable record id |
| `reference` | VARCHAR(20) | NN | - | Public reference (mirrors the record, BR-08) |
| `secret_hash` | CHAR(64) | NN | - | SHA-256 of the access secret - plaintext never stored (TRK-03) |
| `issued_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |
| `last_accessed_at` | DATETIME |  | NULL | Last successful tracking access |
| `access_count` | INT UNSIGNED | NN | 0 | Successful tracking accesses |
| `revoked_at` | DATETIME |  | NULL | Revocation (reissue revokes previous, TRK-04) |

**Keys and indexes:**

- `uq_token_reference` (reference)
- `uq_token_entity` (entity_type,entity_id)
- `idx_token_hash` (secret_hash)


### 21. `notifications`

Platform-internal notifications (NTF).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `user_id` | BIGINT UNSIGNED | NN | - | Recipient account |
| `type` | VARCHAR(50) | NN | - | Notification type (reply, info_request, status_change, appointment) |
| `payload` | TEXT |  | - | JSON payload (ids + short labels only, no sensitive content) |
| `read_at` | DATETIME |  | NULL | When the holder read it (NTF-03) |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `idx_notif_user_read` (user_id,read_at)

**Foreign keys:**

- `user_id` → `users.id` (ON DELETE CASCADE)


### 22. `audit_logs`

Operational audit trail (SEC-11).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `actor_user_id` | BIGINT UNSIGNED |  | NULL | Acting account (NULL = anonymous/public action) |
| `action` | VARCHAR(100) | NN | - | Action code (complaint.create, status.update, ...) |
| `entity_type` | VARCHAR(50) |  | NULL | Entity class |
| `entity_id` | BIGINT UNSIGNED |  | NULL | Entity id |
| `ip` | VARCHAR(45) |  | NULL | Source IP |
| `user_agent` | VARCHAR(255) |  | NULL | User agent |
| `details` | TEXT |  | - | Non-sensitive details (SEC-13): ids, statuses - never content |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `idx_audit_entity` (entity_type,entity_id)
- `idx_audit_actor` (actor_user_id,created_at)
- `idx_audit_created` (created_at)

**Foreign keys:**

- `actor_user_id` → `users.id` (ON DELETE SET)


### 23. `security_logs`

Security events (SEC-07, SEC-12).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `id` | BIGINT UNSIGNED | NN | - | - |
| `event_type` | VARCHAR(50) | NN | - | Event code (login.fail, csrf.invalid, upload.rejected, rate.limit.hit) |
| `ip` | VARCHAR(45) |  | NULL | Source IP |
| `user_id` | BIGINT UNSIGNED |  | NULL | Related account if any |
| `details` | TEXT |  | - | Non-sensitive details (SEC-13) |
| `created_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `idx_sec_event_time` (event_type,created_at)
- `idx_sec_severity` (severity,created_at)
- `idx_sec_user` (user_id)

**Foreign keys:**

- `user_id` → `users.id` (ON DELETE SET)


### 24. `system_settings`

Platform configuration (T-03, PR-04).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `setting_key` | VARCHAR(100) | NN | - | Stable key (e.g. upload.max_image_mb) |
| `setting_value` | TEXT |  | - | Current value |
| `description` | VARCHAR(300) | NN | - | What the setting controls (shown in T-03) |
| `provisional` | TINYINT(1) | NN | 0 | 1 = pending institutional validation (BR-14, e.g. retention) |
| `updated_by` | BIGINT UNSIGNED |  | NULL | Last editor |
| `updated_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |

**Keys and indexes:**

- `idx_setting_editor` (updated_by)

**Foreign keys:**

- `updated_by` → `users.id` (ON DELETE SET)


### 25. `schema_migrations`

Applied migration versions (D9).

| Column | Type | NN | Default | Description |
|--------|------|----|---------|-------------|
| `version` | VARCHAR(20) | NN | - | Migration number (001, 002, ...) |
| `name` | VARCHAR(100) | NN | - | Migration file name |
| `applied_at` | DATETIME | NN | CURRENT_TIMESTAMP | - |


