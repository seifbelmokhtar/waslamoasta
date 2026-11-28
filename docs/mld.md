# WASLAMOASTA — MLD (Modèle Logique de Données)

> Generated from `database/migrations/001_initial_schema.sql` on 2026-11-22.
>
> Notation: `table (column, ...)` — underlined conceptually by <u>PK</u> marker;
`#` marks foreign keys. ENUM domains abbreviated by their value list.

- **administrative_locations** (id (BIGINT UNSIGNED), parent_id (BIGINT UNSIGNED →administrative_locations.id), code (VARCHAR), name_ar (VARCHAR), name_fr (VARCHAR), created_at (DATETIME), updated_at (DATETIME))
- **users** (id (BIGINT UNSIGNED), email (VARCHAR), password_hash (VARCHAR), full_name (VARCHAR), last_login_at (DATETIME), created_at (DATETIME), updated_at (DATETIME))
- **citizen_profiles** (user_id (BIGINT UNSIGNED), nin (VARCHAR), date_of_birth (DATE), place_of_birth (VARCHAR), phone (VARCHAR), wilaya_id (BIGINT UNSIGNED), commune_id (BIGINT UNSIGNED →administrative_locations.id), created_at (DATETIME), updated_at (DATETIME))
- **role_space_permissions** (id (BIGINT UNSIGNED), allowed (TINYINT), updated_at (DATETIME))
- **auth_attempts** (id (BIGINT UNSIGNED), identifier (VARCHAR), ip (VARCHAR), user_id (BIGINT UNSIGNED →users.id), attempted_at (DATETIME))
- **complaint_types** (id (SMALLINT UNSIGNED), code (VARCHAR), label_ar (VARCHAR), label_fr (VARCHAR), is_active (TINYINT), sort_order (SMALLINT UNSIGNED), created_at (DATETIME), updated_at (DATETIME))
- **complaint_categories** (id (SMALLINT UNSIGNED), code (VARCHAR), label_ar (VARCHAR), label_fr (VARCHAR), is_active (TINYINT), sort_order (SMALLINT UNSIGNED), created_at (DATETIME), updated_at (DATETIME))
- **complaints** (id (BIGINT UNSIGNED), reference (VARCHAR), type_id (SMALLINT UNSIGNED), category_id (SMALLINT UNSIGNED), is_anonymous (TINYINT), citizen_user_id (BIGINT UNSIGNED), contact_full_name (VARCHAR), contact_phone (VARCHAR), contact_email (VARCHAR), wilaya_id (BIGINT UNSIGNED), commune_id (BIGINT UNSIGNED), incident_location (VARCHAR), occurred_on (DATE), description (TEXT), parent_complaint_id (BIGINT UNSIGNED →complaints.id), internal_notes (TEXT), created_at (DATETIME), updated_at (DATETIME))
- **register_reports** (id (BIGINT UNSIGNED), reference (VARCHAR), is_anonymous (TINYINT), reporter_user_id (BIGINT UNSIGNED), contact_full_name (VARCHAR), contact_phone (VARCHAR), administration_name (VARCHAR), occurred_on (DATE), occurred_time (TIME), incident_location (VARCHAR), reason (VARCHAR), explanation (TEXT), linked_complaint_id (BIGINT UNSIGNED →complaints.id), wilaya_id (BIGINT UNSIGNED), commune_id (BIGINT UNSIGNED), internal_notes (TEXT), created_at (DATETIME), updated_at (DATETIME))
- **register_report_verifications** (id (BIGINT UNSIGNED), register_report_id (BIGINT UNSIGNED →register_reports.id), verifier_user_id (BIGINT UNSIGNED), note (TEXT), created_at (DATETIME))
- **identity_disclosure_reports** (id (BIGINT UNSIGNED), complaint_id (BIGINT UNSIGNED), register_report_id (BIGINT UNSIGNED →register_reports.id), explanation (TEXT), reviewed_by (BIGINT UNSIGNED), review_note (TEXT), created_at (DATETIME), updated_at (DATETIME))
- **reception_requests** (id (BIGINT UNSIGNED), reference (VARCHAR), requester_user_id (BIGINT UNSIGNED), contact_full_name (VARCHAR), contact_phone (VARCHAR), contact_email (VARCHAR), subject (VARCHAR), description (TEXT), preferred_hint (VARCHAR), linked_complaint_id (BIGINT UNSIGNED →complaints.id), decision_note (TEXT), internal_notes (TEXT), created_at (DATETIME), updated_at (DATETIME))
- **appointments** (id (BIGINT UNSIGNED), reception_request_id (BIGINT UNSIGNED →reception_requests.id), scheduled_at (DATETIME), location (VARCHAR), decided_by (BIGINT UNSIGNED), reschedules_of_id (BIGINT UNSIGNED), notes (TEXT), created_at (DATETIME), updated_at (DATETIME))
- **complaint_responses** (id (BIGINT UNSIGNED), complaint_id (BIGINT UNSIGNED), author_user_id (BIGINT UNSIGNED →users.id), body (TEXT), is_official (TINYINT), created_at (DATETIME))
- **information_requests** (id (BIGINT UNSIGNED), complaint_id (BIGINT UNSIGNED), requested_by (BIGINT UNSIGNED), message (TEXT), deadline (DATE), response_message (TEXT), responded_at (DATETIME), cancel_reason (VARCHAR), created_at (DATETIME), updated_at (DATETIME))
- **attachments** (id (BIGINT UNSIGNED), complaint_id (BIGINT UNSIGNED), register_report_id (BIGINT UNSIGNED), reception_request_id (BIGINT UNSIGNED), complaint_response_id (BIGINT UNSIGNED), information_request_id (BIGINT UNSIGNED →information_requests.id), stored_name (VARCHAR), original_name (VARCHAR), mime (VARCHAR), size_bytes (INT UNSIGNED), sha256 (CHAR), uploaded_by (BIGINT UNSIGNED), deleted_at (DATETIME), created_at (DATETIME))
- **complaint_status_history** (id (BIGINT UNSIGNED), complaint_id (BIGINT UNSIGNED), actor_user_id (BIGINT UNSIGNED →users.id), note (VARCHAR), created_at (DATETIME))
- **register_report_status_history** (id (BIGINT UNSIGNED), register_report_id (BIGINT UNSIGNED →register_reports.id), actor_user_id (BIGINT UNSIGNED), note (VARCHAR), created_at (DATETIME))
- **reception_request_status_history** (id (BIGINT UNSIGNED), reception_request_id (BIGINT UNSIGNED →reception_requests.id), actor_user_id (BIGINT UNSIGNED), note (VARCHAR), created_at (DATETIME))
- **reference_tokens** (id (BIGINT UNSIGNED), entity_id (BIGINT UNSIGNED), reference (VARCHAR), secret_hash (CHAR), issued_at (DATETIME), last_accessed_at (DATETIME), access_count (INT UNSIGNED), revoked_at (DATETIME))
- **notifications** (id (BIGINT UNSIGNED), user_id (BIGINT UNSIGNED →users.id), type (VARCHAR), payload (TEXT), read_at (DATETIME), created_at (DATETIME))
- **audit_logs** (id (BIGINT UNSIGNED), actor_user_id (BIGINT UNSIGNED →users.id), action (VARCHAR), entity_type (VARCHAR), entity_id (BIGINT UNSIGNED), ip (VARCHAR), user_agent (VARCHAR), details (TEXT), created_at (DATETIME))
- **security_logs** (id (BIGINT UNSIGNED), event_type (VARCHAR), ip (VARCHAR), user_id (BIGINT UNSIGNED →users.id), details (TEXT), created_at (DATETIME))
- **system_settings** (setting_key (VARCHAR), setting_value (TEXT), description (VARCHAR), provisional (TINYINT), updated_by (BIGINT UNSIGNED →users.id), updated_at (DATETIME))
- **schema_migrations** (version (VARCHAR), name (VARCHAR), applied_at (DATETIME))

Derived cardinalities (from FK actions): every FK is a many-to-one from the
holding table to the target, except `citizen_profiles.user_id` (1-1 with `users`)
and `reference_tokens` (generic per ADR-0005, no FK).
