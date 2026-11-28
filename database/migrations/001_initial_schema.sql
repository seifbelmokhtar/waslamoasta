-- =====================================================================
-- WASLA — 001_initial_schema.sql
-- Initial schema (Phase 2, approved design: Phase 1 baseline + ADR-0005,
-- ADR-0011, ADR-0012, ADR-0013, ADR-0015)
--
-- Target: MariaDB >= 10.4 (XAMPP default) / MySQL 8 compatible where possible
-- Charset: utf8mb4 / utf8mb4_unicode_ci (full Arabic support)
-- Engine:  InnoDB (transactions + foreign keys)
--
-- Conventions (docs/coding-conventions.md):
--   * snake_case identifiers, BIGINT UNSIGNED surrogate keys (id)
--   * every table: PRIMARY KEY (id), created_at, most have updated_at
--   * foreign keys RESTRICT unless a documented reason says otherwise:
--       - child history/attachments follow their record  -> CASCADE
--       - records outlive accounts (anonymization PR-05) -> SET NULL on actor/user links
--   * status columns are ENUMs mirroring Phase 1 lifecycle tables (ADR-0011)
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. Administrative locations (wilaya / communes, self-referencing tree)
-- ---------------------------------------------------------------------
CREATE TABLE `administrative_locations` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Surrogate key',
  `parent_id`  BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Parent location (wilaya of a commune)',
  `code`       VARCHAR(10)  NOT NULL COMMENT 'Official administrative code (wilaya 27, commune 2701..)',
  `name_ar`    VARCHAR(120) NOT NULL COMMENT 'Name in Arabic',
  `name_fr`    VARCHAR(120) NOT NULL COMMENT 'Name in French',
  `type`       ENUM('wilaya','commune') NOT NULL COMMENT 'Location level',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_location_code` (`code`),
  KEY `idx_location_parent` (`parent_id`),
  CONSTRAINT `fk_location_parent` FOREIGN KEY (`parent_id`) REFERENCES `administrative_locations`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Wilaya/commune reference tree (Mostaganem scope, BR-15)';

-- ---------------------------------------------------------------------
-- 2. Users and profiles
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Surrogate key',
  `email`         VARCHAR(190) NOT NULL COMMENT 'Login identifier (unique)',
  `password_hash` VARCHAR(255) NOT NULL COMMENT 'Argon2id/bcrypt hash (SEC-01) - never rendered',
  `role`          ENUM('citizen','mediateur','technical_admin') NOT NULL COMMENT 'Account role (ADR-0004)',
  `full_name`     VARCHAR(120) NULL DEFAULT NULL COMMENT 'Display name (institutional accounts mandatory, citizens optional)',
  `status`        ENUM('active','disabled') NOT NULL DEFAULT 'active' COMMENT 'Account state (T-01)',
  `last_login_at` DATETIME NULL DEFAULT NULL COMMENT 'Last successful login',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_email` (`email`),
  KEY `idx_user_role_status` (`role`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='All accounts (3 roles, ADR-0004)';

CREATE TABLE `citizen_profiles` (
  `user_id`        BIGINT UNSIGNED NOT NULL COMMENT 'Owning account',
  `nin`            VARCHAR(30) NULL DEFAULT NULL COMMENT 'National Identification Number - OPTIONAL (L4, PR-01)',
  `date_of_birth`  DATE NULL DEFAULT NULL COMMENT 'Date of birth - OPTIONAL',
  `place_of_birth` VARCHAR(120) NULL DEFAULT NULL COMMENT 'Place of birth - OPTIONAL',
  `gender`         ENUM('male','female') NULL DEFAULT NULL COMMENT 'Gender - OPTIONAL',
  `phone`          VARCHAR(30) NULL DEFAULT NULL COMMENT 'Contact phone - OPTIONAL',
  `wilaya_id`      BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Residence wilaya - OPTIONAL',
  `commune_id`     BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Residence commune - OPTIONAL',
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  KEY `idx_profile_commune` (`commune_id`),
  CONSTRAINT `fk_profile_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_profile_wilaya`  FOREIGN KEY (`wilaya_id`)  REFERENCES `administrative_locations`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_profile_commune` FOREIGN KEY (`commune_id`) REFERENCES `administrative_locations`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Optional citizen profile data (all fields optional, PR-01)';

-- ---------------------------------------------------------------------
-- 3. Authorization mapping and login rate limiting
-- ---------------------------------------------------------------------
CREATE TABLE `role_space_permissions` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role`       ENUM('citizen','mediateur','technical_admin') NOT NULL COMMENT 'Account role',
  `space`      ENUM('citizen','administration','mediateur','technical_admin') NOT NULL COMMENT 'Application space',
  `allowed`    TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = role may access the space',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_role_space` (`role`,`space`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Role-to-space mapping (ADR-0004, editable via T-02)';

CREATE TABLE `auth_attempts` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `identifier`   VARCHAR(190) NOT NULL COMMENT 'E-mail used on the attempt (SEC-07)',
  `ip`           VARCHAR(45)  NOT NULL COMMENT 'Source IP (v4/v6)',
  `user_id`      BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Matched account if any',
  `outcome`      ENUM('fail','success','blocked') NOT NULL COMMENT 'Attempt result',
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attempt_identifier_time` (`identifier`,`attempted_at`),
  KEY `idx_attempt_ip_time` (`ip`,`attempted_at`),
  KEY `idx_attempt_user` (`user_id`),
  CONSTRAINT `fk_attempt_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Login attempts for rate limiting (SEC-07)';

-- ---------------------------------------------------------------------
-- 4. Complaint dictionaries (data-managed, D6)
-- ---------------------------------------------------------------------
CREATE TABLE `complaint_types` (
  `id`         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`       VARCHAR(30) NOT NULL COMMENT 'Stable code (COMPLAINT, ADDITIONAL_CONCERN, REPEATED_COMPLAINT)',
  `label_ar`   VARCHAR(120) NOT NULL COMMENT 'Label (Arabic)',
  `label_fr`   VARCHAR(120) NOT NULL COMMENT 'Label (French)',
  `is_active`  TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Soft-deactivate when in use (BR-09)',
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_type_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Record kinds hosted by complaints (ADR-0005)';

CREATE TABLE `complaint_categories` (
  `id`         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`       VARCHAR(30) NOT NULL COMMENT 'Stable code',
  `label_ar`   VARCHAR(150) NOT NULL COMMENT 'Label (Arabic)',
  `label_fr`   VARCHAR(150) NOT NULL COMMENT 'Label (French)',
  `is_active`  TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Soft-deactivate when in use (BR-09)',
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Administrator-managed categories (D6, C-13)';

-- ---------------------------------------------------------------------
-- 5. Complaints (complaint / additional concern / repeated complaint)
-- ---------------------------------------------------------------------
CREATE TABLE `complaints` (
  `id`                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference`           VARCHAR(20) NOT NULL COMMENT 'Public reference WS-YYYY-NNNNNN (TRK-01, BR-08)',
  `type_id`             SMALLINT UNSIGNED NOT NULL COMMENT 'Record kind (complaint / additional concern / repeated)',
  `category_id`         SMALLINT UNSIGNED NOT NULL COMMENT 'Category (C-13)',
  `is_anonymous`        TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = anonymous record (BR-02, PR-02)',
  `citizen_user_id`     BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Submitting account (NULL when anonymous or one-off contact)',
  `contact_full_name`   VARCHAR(120) NULL DEFAULT NULL COMMENT 'One-off identified contact name (BR-01)',
  `contact_phone`       VARCHAR(30)  NULL DEFAULT NULL COMMENT 'One-off contact phone (optional)',
  `contact_email`       VARCHAR(190) NULL DEFAULT NULL COMMENT 'One-off contact e-mail (optional)',
  `wilaya_id`           BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Wilaya of the incident',
  `commune_id`          BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Commune of the incident',
  `incident_location`   VARCHAR(200) NULL DEFAULT NULL COMMENT 'Free-text location detail of the incident',
  `occurred_on`         DATE NULL DEFAULT NULL COMMENT 'Date of the reported facts (optional)',
  `description`         TEXT NOT NULL COMMENT 'Detailed description (mandatory)',
  `status`              ENUM('SUBMITTED','RECEIVED','UNDER_REVIEW','NEEDS_INFORMATION','RESPONSE_SENT','CLOSED','REJECTED') NOT NULL DEFAULT 'SUBMITTED' COMMENT 'Lifecycle state (Table 14)',
  `parent_complaint_id` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Parent complaint for linked concerns (C-14)',
  `internal_notes`      TEXT NULL COMMENT 'Operational notes - never citizen-visible (A-06)',
  `created_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Submission timestamp',
  `updated_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_complaint_reference` (`reference`),
  KEY `idx_complaint_status` (`status`),
  KEY `idx_complaint_created` (`created_at`),
  KEY `idx_complaint_citizen` (`citizen_user_id`),
  KEY `idx_complaint_type_cat` (`type_id`,`category_id`),
  KEY `idx_complaint_commune` (`commune_id`),
  KEY `idx_complaint_parent` (`parent_complaint_id`),
  CONSTRAINT `fk_complaint_type`     FOREIGN KEY (`type_id`)             REFERENCES `complaint_types`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_complaint_category` FOREIGN KEY (`category_id`)         REFERENCES `complaint_categories`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_complaint_citizen`  FOREIGN KEY (`citizen_user_id`)     REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_complaint_wilaya`   FOREIGN KEY (`wilaya_id`)           REFERENCES `administrative_locations`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_complaint_commune`  FOREIGN KEY (`commune_id`)          REFERENCES `administrative_locations`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_complaint_parent`   FOREIGN KEY (`parent_complaint_id`) REFERENCES `complaints`(`id`) ON DELETE RESTRICT
  -- chk_complaint_anonymous_identity: Anonymous records carry no identity (PR-02)
  --     rule: `is_anonymous` = 0 OR ( `citizen_user_id` IS NULL AND `contact_full_name` IS NULL AND `contact_phone` IS NULL AND `contact_email` IS NULL )
  --     enforced by the service layer before insert. MariaDB forbids CHECK
  --     constraints referencing FK columns (error 1901) — verified in Phase 5
  --     runtime evidence; MySQL 8 would accept the original DB-level CHECK.
  -- chk_complaint_identity_anchor: Identified records have an identity anchor (BR-01)
  --     rule: `is_anonymous` = 1 OR `citizen_user_id` IS NOT NULL OR `contact_full_name` IS NOT NULL
  --     enforced by the service layer before insert. MariaDB forbids CHECK
  --     constraints referencing FK columns (error 1901) — verified in Phase 5
  --     runtime evidence; MySQL 8 would accept the original DB-level CHECK.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Core record: complaints and linked concerns (ADR-0005)';

-- ---------------------------------------------------------------------
-- 6. Register availability reports (distinct record type, BR-03/BR-04)
-- ---------------------------------------------------------------------
CREATE TABLE `register_reports` (
  `id`                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference`              VARCHAR(20) NOT NULL COMMENT 'Public reference WS-YYYY-NNNNNN (TRK-01)',
  `is_anonymous`           TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Anonymous report (BR-02)',
  `reporter_user_id`       BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Reporting account (NULL when anonymous)',
  `contact_full_name`      VARCHAR(120) NULL DEFAULT NULL COMMENT 'One-off contact name (BR-01)',
  `contact_phone`          VARCHAR(30)  NULL DEFAULT NULL COMMENT 'One-off contact phone (optional)',
  `administration_name`    VARCHAR(200) NOT NULL COMMENT 'Administration/institution concerned (free text as reported)',
  `statement_type`         ENUM('NO_ACCESS','ACCESS_WANTS_SUBMIT','ACCESS_WANTS_ANOTHER','EXISTING_WANTS_ADDITIONAL','PRESSURED_FOR_INFO','OTHER') NOT NULL COMMENT 'The six statement options (C-05)',
  `reported_availability`  ENUM('AVAILABLE','UNAVAILABLE','NOT_STATED') NOT NULL DEFAULT 'NOT_STATED' COMMENT 'Citizen-reported availability - immutable (BR-04)',
  `occurred_on`            DATE NULL DEFAULT NULL COMMENT 'Date of the report facts',
  `occurred_time`          TIME NULL DEFAULT NULL COMMENT 'Time of the report facts (optional)',
  `incident_location`      VARCHAR(200) NULL DEFAULT NULL COMMENT 'Where it happened',
  `reason`                 VARCHAR(200) NULL DEFAULT NULL COMMENT 'Reason provided (optional)',
  `explanation`            TEXT NULL COMMENT 'Citizen optional explanation',
  `verification_status`    ENUM('REPORTED','UNDER_VERIFICATION','VERIFIED','UNCONFIRMED') NOT NULL DEFAULT 'REPORTED' COMMENT 'Verification lifecycle (7.2)',
  `verified_availability`  ENUM('AVAILABLE','UNAVAILABLE') NULL DEFAULT NULL COMMENT 'Institutionally verified availability - set only via verification (BR-04)',
  `linked_complaint_id`    BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Optional related complaint',
  `wilaya_id`              BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Wilaya of the administration',
  `commune_id`             BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Commune of the administration',
  `internal_notes`         TEXT NULL COMMENT 'Operational notes - never citizen-visible',
  `created_at`             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_report_reference` (`reference`),
  KEY `idx_report_verification` (`verification_status`),
  KEY `idx_report_administration` (`administration_name`(100)),
  KEY `idx_report_created` (`created_at`),
  KEY `idx_report_reporter` (`reporter_user_id`),
  KEY `idx_report_linked` (`linked_complaint_id`),
  CONSTRAINT `fk_report_reporter`  FOREIGN KEY (`reporter_user_id`)    REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_report_linked`    FOREIGN KEY (`linked_complaint_id`) REFERENCES `complaints`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_report_wilaya`    FOREIGN KEY (`wilaya_id`)           REFERENCES `administrative_locations`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_report_commune`   FOREIGN KEY (`commune_id`)          REFERENCES `administrative_locations`(`id`) ON DELETE RESTRICT,
  -- chk_report_anonymous_identity: Anonymous reports carry no identity (PR-02)
  --     rule: `is_anonymous` = 0 OR (`reporter_user_id` IS NULL AND `contact_full_name` IS NULL AND `contact_phone` IS NULL)
  --     enforced by the service layer before insert. MariaDB forbids CHECK
  --     constraints referencing FK columns (error 1901) — verified in Phase 5
  --     runtime evidence; MySQL 8 would accept the original DB-level CHECK.
  -- chk_report_identity_anchor: Identified reports have an identity anchor (BR-01)
  --     rule: `is_anonymous` = 1 OR `reporter_user_id` IS NOT NULL OR `contact_full_name` IS NOT NULL
  --     enforced by the service layer before insert. MariaDB forbids CHECK
  --     constraints referencing FK columns (error 1901) — verified in Phase 5
  --     runtime evidence; MySQL 8 would accept the original DB-level CHECK.
  CONSTRAINT `chk_report_verified_state` CHECK (
    (`verification_status` = 'VERIFIED' AND `verified_availability` IS NOT NULL)
    OR `verification_status` <> 'VERIFIED'
  ) -- Verified outcome requires a verified availability value (BR-04)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Register-availability statements (distinct record, C-05)';

CREATE TABLE `register_report_verifications` (
  `id`                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `register_report_id`    BIGINT UNSIGNED NOT NULL COMMENT 'Verified report',
  `verifier_user_id`      BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Institutional verifier (M-10)',
  `previous_status`       ENUM('REPORTED','UNDER_VERIFICATION','VERIFIED','UNCONFIRMED') NOT NULL COMMENT 'State before this verification step',
  `new_status`            ENUM('REPORTED','UNDER_VERIFICATION','VERIFIED','UNCONFIRMED') NOT NULL COMMENT 'State after this verification step',
  `verified_availability` ENUM('AVAILABLE','UNAVAILABLE') NULL DEFAULT NULL COMMENT 'Verified availability set by this step (BR-04)',
  `note`                  TEXT NULL COMMENT 'Verifier note',
  `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_verif_report` (`register_report_id`),
  KEY `idx_verif_verifier` (`verifier_user_id`),
  CONSTRAINT `fk_verif_report`   FOREIGN KEY (`register_report_id`) REFERENCES `register_reports`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_verif_verifier` FOREIGN KEY (`verifier_user_id`)   REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Institutional verification outcomes (M-10)';

-- ---------------------------------------------------------------------
-- 7. Disclosure pressure statements (4.F, BR-05)
-- ---------------------------------------------------------------------
CREATE TABLE `identity_disclosure_reports` (
  `id`                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id`        BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Related complaint (exactly one owner, ADR-0012 pattern)',
  `register_report_id`  BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Related register report (exactly one owner)',
  `q_asked_full_name`   ENUM('yes','no') NULL DEFAULT NULL COMMENT 'Q1 asked for full name? NULL = not answered',
  `q_asked_phone`       ENUM('yes','no') NULL DEFAULT NULL COMMENT 'Q2 asked for phone?',
  `q_asked_other_info`  ENUM('yes','no') NULL DEFAULT NULL COMMENT 'Q3 asked for additional personal information?',
  `q_felt_pressured`    ENUM('yes','no') NULL DEFAULT NULL COMMENT 'Q4 felt pressured?',
  `q_refused_without`   ENUM('yes','no') NULL DEFAULT NULL COMMENT 'Q5 complaint refused without providing it?',
  `explanation`         TEXT NULL COMMENT 'Optional explanation',
  `status`              ENUM('SUBMITTED','UNDER_REVIEW','REVIEWED') NOT NULL DEFAULT 'SUBMITTED' COMMENT 'Review lifecycle (A-08)',
  `reviewed_by`         BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Reviewing account',
  `review_note`         TEXT NULL COMMENT 'Operational review note - never implies proven misconduct (BR-05)',
  `created_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_idr_complaint` (`complaint_id`),
  KEY `idx_idr_register`  (`register_report_id`),
  KEY `idx_idr_status`    (`status`),
  CONSTRAINT `fk_idr_complaint`  FOREIGN KEY (`complaint_id`)       REFERENCES `complaints`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_idr_register`   FOREIGN KEY (`register_report_id`) REFERENCES `register_reports`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_idr_reviewer`   FOREIGN KEY (`reviewed_by`)        REFERENCES `users`(`id`) ON DELETE SET NULL
  -- chk_idr_owner: Exactly one owning record (ADR-0012)
  --     rule: (`complaint_id` IS NULL) <> (`register_report_id` IS NULL)
  --     enforced by the service layer before insert. MariaDB forbids CHECK
  --     constraints referencing FK columns (error 1901) — verified in Phase 5
  --     runtime evidence; MySQL 8 would accept the original DB-level CHECK.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Disclosure-pressure statements requiring review (BR-05)';

-- ---------------------------------------------------------------------
-- 8. Reception requests and appointments (Part 6)
-- ---------------------------------------------------------------------
CREATE TABLE `reception_requests` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference`         VARCHAR(20) NOT NULL COMMENT 'Public reference WS-YYYY-NNNNNN (TRK-01)',
  `requester_user_id` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Requesting account (or one-off contact below)',
  `contact_full_name` VARCHAR(120) NOT NULL COMMENT 'Contact name (account or one-off, BR-01)',
  `contact_phone`     VARCHAR(30)  NULL DEFAULT NULL COMMENT 'Contact phone (optional)',
  `contact_email`     VARCHAR(190) NULL DEFAULT NULL COMMENT 'Contact e-mail (optional)',
  `subject`           VARCHAR(200) NOT NULL COMMENT 'Subject of the requested reception',
  `description`       TEXT NULL COMMENT 'Optional detail',
  `preferred_hint`    VARCHAR(100) NULL DEFAULT NULL COMMENT 'Preferred date/time hint - free form until schedule defined (B3)',
  `linked_complaint_id` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Optional related complaint (C-06)',
  `status`            ENUM('SUBMITTED','UNDER_REVIEW','ACCEPTED','PROPOSED_ALTERNATIVE','SCHEDULED','CONFIRMED','COMPLETED','REJECTED','CANCELLED') NOT NULL DEFAULT 'SUBMITTED' COMMENT 'Reception lifecycle (Table 15)',
  `decision_note`     TEXT NULL COMMENT 'Explanation attached to accept/reject/cancel decisions',
  `internal_notes`    TEXT NULL COMMENT 'Operational notes - never citizen-visible',
  `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reception_reference` (`reference`),
  KEY `idx_reception_status` (`status`),
  KEY `idx_reception_requester` (`requester_user_id`),
  KEY `idx_reception_linked` (`linked_complaint_id`),
  KEY `idx_reception_created` (`created_at`),
  CONSTRAINT `fk_reception_requester` FOREIGN KEY (`requester_user_id`)   REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_reception_linked`    FOREIGN KEY (`linked_complaint_id`) REFERENCES `complaints`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Reception requests, own lifecycle (C-06)';

CREATE TABLE `appointments` (
  `id`                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reception_request_id`  BIGINT UNSIGNED NOT NULL COMMENT 'Parent reception request',
  `scheduled_at`          DATETIME NOT NULL COMMENT 'Proposed/confirmed date and time (B3: free-form until schedule defined)',
  `location`              VARCHAR(200) NULL DEFAULT NULL COMMENT 'Reception location (B3)',
  `status`                ENUM('PROPOSED','CONFIRMED','RESCHEDULED','CANCELLED','COMPLETED') NOT NULL DEFAULT 'PROPOSED' COMMENT 'Appointment state (7.3)',
  `decided_by`            BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Institutional decision-maker (M-06)',
  `reschedules_of_id`     BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Previous appointment row when rescheduled (BR-11)',
  `notes`                 TEXT NULL COMMENT 'Decision notes',
  `created_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_appt_request` (`reception_request_id`),
  KEY `idx_appt_slot` (`scheduled_at`),
  KEY `idx_appt_reschedules` (`reschedules_of_id`),
  CONSTRAINT `fk_appt_request`     FOREIGN KEY (`reception_request_id`) REFERENCES `reception_requests`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_appt_decider`     FOREIGN KEY (`decided_by`)           REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_appt_reschedules` FOREIGN KEY (`reschedules_of_id`)    REFERENCES `appointments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Appointment rows, append-only after CONFIRMED (BR-11)';

-- ---------------------------------------------------------------------
-- 9. Complaint interactions
-- ---------------------------------------------------------------------
CREATE TABLE `complaint_responses` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id`   BIGINT UNSIGNED NOT NULL COMMENT 'Responded complaint',
  `author_user_id` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Author (institutional; citizen replies on own record)',
  `body`           TEXT NOT NULL COMMENT 'Response text',
  `visibility`     ENUM('CITIZEN','INTERNAL') NOT NULL DEFAULT 'CITIZEN' COMMENT 'CITIZEN = visible in thread/tracking, INTERNAL = operational only',
  `is_official`    TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = official response (M-05, sets RESPONSE_SENT)',
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_resp_complaint` (`complaint_id`,`created_at`),
  CONSTRAINT `fk_resp_complaint` FOREIGN KEY (`complaint_id`)   REFERENCES `complaints`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_resp_author`    FOREIGN KEY (`author_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Replies and official responses (C-10, M-05)';

CREATE TABLE `information_requests` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id`    BIGINT UNSIGNED NOT NULL COMMENT 'Concerned complaint',
  `requested_by`    BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Mediateur who opened the request (M-04)',
  `message`         TEXT NOT NULL COMMENT 'What is requested from the citizen',
  `deadline`        DATE NULL DEFAULT NULL COMMENT 'Optional answer deadline (no SLA asserted, B4)',
  `status`          ENUM('OPEN','RESPONDED','CANCELLED') NOT NULL DEFAULT 'OPEN' COMMENT 'Request state (7.4)',
  `response_message` TEXT NULL COMMENT 'Citizen answer text',
  `responded_at`    DATETIME NULL DEFAULT NULL COMMENT 'When the citizen answered',
  `cancel_reason`   VARCHAR(300) NULL DEFAULT NULL COMMENT 'Reason when CANCELLED',
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_info_complaint` (`complaint_id`),
  KEY `idx_info_status` (`status`),
  CONSTRAINT `fk_info_complaint`  FOREIGN KEY (`complaint_id`)  REFERENCES `complaints`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_info_requester`  FOREIGN KEY (`requested_by`)  REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Additional-information requests and follow-up (M-04, 7.4)';

-- ---------------------------------------------------------------------
-- 10. Attachments (single-owner pattern, ADR-0012)
-- ---------------------------------------------------------------------
CREATE TABLE `attachments` (
  `id`                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id`           BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Owner: complaint (exactly one owner overall)',
  `register_report_id`     BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Owner: register report',
  `reception_request_id`   BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Owner: reception request',
  `complaint_response_id`  BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Owner: complaint response',
  `information_request_id` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Owner: information request (citizen answer)',
  `stored_name`            VARCHAR(80) NOT NULL COMMENT 'Randomized stored name (ATT-04)',
  `original_name`          VARCHAR(190) NOT NULL COMMENT 'Original name, metadata only (never used for paths)',
  `mime`                   VARCHAR(100) NOT NULL COMMENT 'Server-detected MIME type (ATT-02)',
  `size_bytes`             INT UNSIGNED NOT NULL COMMENT 'Size in bytes (ATT-03)',
  `sha256`                 CHAR(64) NOT NULL COMMENT 'Content hash (ATT-06)',
  `uploaded_by`            BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Uploader account (NULL for anonymous submissions)',
  `deleted_at`             DATETIME NULL DEFAULT NULL COMMENT 'Soft-delete timestamp (PR-05)',
  `created_at`             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attachment_stored` (`stored_name`),
  KEY `idx_att_complaint`  (`complaint_id`),
  KEY `idx_att_register`   (`register_report_id`),
  KEY `idx_att_reception`  (`reception_request_id`),
  KEY `idx_att_response`   (`complaint_response_id`),
  KEY `idx_att_info`       (`information_request_id`),
  CONSTRAINT `fk_att_complaint`  FOREIGN KEY (`complaint_id`)           REFERENCES `complaints`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_register`   FOREIGN KEY (`register_report_id`)     REFERENCES `register_reports`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_reception`  FOREIGN KEY (`reception_request_id`)   REFERENCES `reception_requests`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_response`   FOREIGN KEY (`complaint_response_id`)  REFERENCES `complaint_responses`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_info`       FOREIGN KEY (`information_request_id`) REFERENCES `information_requests`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_uploader`   FOREIGN KEY (`uploaded_by`)            REFERENCES `users`(`id`) ON DELETE SET NULL
  -- chk_att_owner: Exactly one owning record (ATT-07, ADR-0012)
  --     rule: (CASE WHEN `complaint_id` IS NULL THEN 0 ELSE 1 END + CASE WHEN `register_report_id` IS NULL THEN 0 ELSE 1 END + CASE WHEN `reception_request_id` IS NULL THEN 0 ELSE 1 END + CASE WHEN `complaint_response_id` IS NULL THEN 0 ELSE 1 END + CASE WHEN `information_request_id` IS NULL THEN 0 ELSE 1 END) = 1
  --     enforced by the service layer before insert. MariaDB forbids CHECK
  --     constraints referencing FK columns (error 1901) — verified in Phase 5
  --     runtime evidence; MySQL 8 would accept the original DB-level CHECK.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Uploaded media, single-owner, gateway-only access (Part 5)';

-- ---------------------------------------------------------------------
-- 11. Lifecycle history tables (three separated lifecycles, ADR-0005)
-- ---------------------------------------------------------------------
CREATE TABLE `complaint_status_history` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `complaint_id`  BIGINT UNSIGNED NOT NULL COMMENT 'Concerned complaint',
  `from_status`   ENUM('SUBMITTED','RECEIVED','UNDER_REVIEW','NEEDS_INFORMATION','RESPONSE_SENT','CLOSED','REJECTED') NULL DEFAULT NULL COMMENT 'Previous state (NULL at creation)',
  `to_status`     ENUM('SUBMITTED','RECEIVED','UNDER_REVIEW','NEEDS_INFORMATION','RESPONSE_SENT','CLOSED','REJECTED') NOT NULL COMMENT 'New state',
  `actor_user_id` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Responsible account (NULL = citizen/anonymous action)',
  `note`          VARCHAR(500) NULL DEFAULT NULL COMMENT 'Transition note',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_csh_complaint` (`complaint_id`,`created_at`),
  CONSTRAINT `fk_csh_complaint` FOREIGN KEY (`complaint_id`)  REFERENCES `complaints`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_csh_actor`     FOREIGN KEY (`actor_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Complaint lifecycle history (Table 14)';

CREATE TABLE `register_report_status_history` (
  `id`                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `register_report_id` BIGINT UNSIGNED NOT NULL COMMENT 'Concerned register report',
  `from_status`        ENUM('REPORTED','UNDER_VERIFICATION','VERIFIED','UNCONFIRMED') NULL DEFAULT NULL COMMENT 'Previous state',
  `to_status`          ENUM('REPORTED','UNDER_VERIFICATION','VERIFIED','UNCONFIRMED') NOT NULL COMMENT 'New state',
  `actor_user_id`      BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Responsible account',
  `note`               VARCHAR(500) NULL DEFAULT NULL COMMENT 'Transition note',
  `created_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rrsh_report` (`register_report_id`,`created_at`),
  CONSTRAINT `fk_rrsh_report` FOREIGN KEY (`register_report_id`) REFERENCES `register_reports`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rrsh_actor`  FOREIGN KEY (`actor_user_id`)      REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Register report verification lifecycle history (7.2)';

CREATE TABLE `reception_request_status_history` (
  `id`                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reception_request_id` BIGINT UNSIGNED NOT NULL COMMENT 'Concerned reception request',
  `from_status`          ENUM('SUBMITTED','UNDER_REVIEW','ACCEPTED','PROPOSED_ALTERNATIVE','SCHEDULED','CONFIRMED','COMPLETED','REJECTED','CANCELLED') NULL DEFAULT NULL COMMENT 'Previous state',
  `to_status`            ENUM('SUBMITTED','UNDER_REVIEW','ACCEPTED','PROPOSED_ALTERNATIVE','SCHEDULED','CONFIRMED','COMPLETED','REJECTED','CANCELLED') NOT NULL COMMENT 'New state',
  `actor_user_id`        BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Responsible account',
  `note`                 VARCHAR(500) NULL DEFAULT NULL COMMENT 'Transition note',
  `created_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rrh_request` (`reception_request_id`,`created_at`),
  CONSTRAINT `fk_rrh_request` FOREIGN KEY (`reception_request_id`) REFERENCES `reception_requests`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rrh_actor`   FOREIGN KEY (`actor_user_id`)        REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Reception request lifecycle history (Table 15)';

-- ---------------------------------------------------------------------
-- 12. Secure tracking (generic token table - declared trade-off, ADR-0005/0013)
-- ---------------------------------------------------------------------
CREATE TABLE `reference_tokens` (
  `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entity_type`      ENUM('complaint','register_report','reception_request') NOT NULL COMMENT 'Trackable record type',
  `entity_id`        BIGINT UNSIGNED NOT NULL COMMENT 'Trackable record id',
  `reference`        VARCHAR(20) NOT NULL COMMENT 'Public reference (mirrors the record, BR-08)',
  `secret_hash`      CHAR(64) NOT NULL COMMENT 'SHA-256 of the access secret - plaintext never stored (TRK-03)',
  `issued_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_accessed_at` DATETIME NULL DEFAULT NULL COMMENT 'Last successful tracking access',
  `access_count`     INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Successful tracking accesses',
  `revoked_at`       DATETIME NULL DEFAULT NULL COMMENT 'Revocation (reissue revokes previous, TRK-04)',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_token_reference` (`reference`),
  UNIQUE KEY `uq_token_entity` (`entity_type`,`entity_id`),
  KEY `idx_token_hash` (`secret_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tracking credentials (TRK, BR-07, BR-08)';

-- ---------------------------------------------------------------------
-- 13. Notifications (account holders only, D7)
-- ---------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    BIGINT UNSIGNED NOT NULL COMMENT 'Recipient account',
  `type`       VARCHAR(50) NOT NULL COMMENT 'Notification type (reply, info_request, status_change, appointment)',
  `payload`    TEXT NULL COMMENT 'JSON payload (ids + short labels only, no sensitive content)',
  `read_at`    DATETIME NULL DEFAULT NULL COMMENT 'When the holder read it (NTF-03)',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`,`read_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Platform-internal notifications (NTF)';

-- ---------------------------------------------------------------------
-- 14. Logs (no sensitive payloads, SEC-13)
-- ---------------------------------------------------------------------
CREATE TABLE `audit_logs` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_user_id` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Acting account (NULL = anonymous/public action)',
  `action`        VARCHAR(100) NOT NULL COMMENT 'Action code (complaint.create, status.update, ...)',
  `entity_type`   VARCHAR(50) NULL DEFAULT NULL COMMENT 'Entity class',
  `entity_id`     BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Entity id',
  `ip`            VARCHAR(45) NULL DEFAULT NULL COMMENT 'Source IP',
  `user_agent`    VARCHAR(255) NULL DEFAULT NULL COMMENT 'User agent',
  `details`       TEXT NULL COMMENT 'Non-sensitive details (SEC-13): ids, statuses - never content',
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_entity` (`entity_type`,`entity_id`),
  KEY `idx_audit_actor` (`actor_user_id`,`created_at`),
  KEY `idx_audit_created` (`created_at`),
  CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Operational audit trail (SEC-11)';

CREATE TABLE `security_logs` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_type` VARCHAR(50) NOT NULL COMMENT 'Event code (login.fail, csrf.invalid, upload.rejected, rate.limit.hit)',
  `severity`   ENUM('info','warning','critical') NOT NULL DEFAULT 'info' COMMENT 'Severity (SEC-12)',
  `ip`         VARCHAR(45) NULL DEFAULT NULL COMMENT 'Source IP',
  `user_id`    BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Related account if any',
  `details`    TEXT NULL COMMENT 'Non-sensitive details (SEC-13)',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sec_event_time` (`event_type`,`created_at`),
  KEY `idx_sec_severity` (`severity`,`created_at`),
  KEY `idx_sec_user` (`user_id`),
  CONSTRAINT `fk_sec_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Security events (SEC-07, SEC-12)';

-- ---------------------------------------------------------------------
-- 15. Settings and migrations
-- ---------------------------------------------------------------------
CREATE TABLE `system_settings` (
  `setting_key`   VARCHAR(100) NOT NULL COMMENT 'Stable key (e.g. upload.max_image_mb)',
  `setting_value` TEXT NULL COMMENT 'Current value',
  `value_type`    ENUM('string','int','bool','json') NOT NULL DEFAULT 'string' COMMENT 'Interpretation hint',
  `description`   VARCHAR(300) NOT NULL COMMENT 'What the setting controls (shown in T-03)',
  `provisional`   TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = pending institutional validation (BR-14, e.g. retention)',
  `updated_by`    BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Last editor',
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`),
  KEY `idx_setting_editor` (`updated_by`),
  CONSTRAINT `fk_setting_editor` FOREIGN KEY (`updated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Platform configuration (T-03, PR-04)';

CREATE TABLE `schema_migrations` (
  `version`    VARCHAR(20) NOT NULL COMMENT 'Migration number (001, 002, ...)',
  `name`       VARCHAR(100) NOT NULL COMMENT 'Migration file name',
  `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Applied migration versions (D9)';

SET FOREIGN_KEY_CHECKS = 1;

-- Record this migration (same pattern as 002/003)
INSERT INTO `schema_migrations` (`version`,`name`) VALUES ('001','001_initial_schema.sql');
