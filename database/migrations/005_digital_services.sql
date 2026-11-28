-- WASLA migration 005 — premium citizen digital services
-- Adds: voice recordings, issued PDF documents, secure QR verification tokens,
-- appointment slots and appointment history. No existing table or record is modified.

CREATE TABLE IF NOT EXISTS voice_recordings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  entity_type ENUM('complaint','register_report','reception_request','identity_disclosure_report') NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  attachment_id BIGINT UNSIGNED NOT NULL,
  uploaded_by BIGINT UNSIGNED NULL DEFAULT NULL,
  original_name VARCHAR(190) NOT NULL,
  stored_name VARCHAR(80) NOT NULL,
  mime VARCHAR(100) NOT NULL,
  size_bytes INT UNSIGNED NOT NULL,
  sha256 CHAR(64) NOT NULL,
  duration_seconds INT UNSIGNED NULL DEFAULT NULL,
  consent_accepted TINYINT(1) NOT NULL DEFAULT 1,
  deleted_at DATETIME NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_voice_attachment (attachment_id),
  KEY idx_voice_entity (entity_type, entity_id),
  KEY idx_voice_uploader (uploaded_by),
  CONSTRAINT fk_voice_attachment FOREIGN KEY (attachment_id) REFERENCES attachments(id) ON DELETE CASCADE,
  CONSTRAINT fk_voice_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS issued_documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_ref VARCHAR(40) NOT NULL,
  entity_type ENUM('complaint','reception_request','appointment') NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  document_type ENUM('complaint_receipt','reception_receipt','appointment_confirmation') NOT NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  stored_name VARCHAR(120) NOT NULL,
  mime VARCHAR(60) NOT NULL DEFAULT 'application/pdf',
  size_bytes INT UNSIGNED NOT NULL DEFAULT 0,
  qr_token_id BIGINT UNSIGNED NULL DEFAULT NULL,
  issued_by BIGINT UNSIGNED NULL DEFAULT NULL,
  issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revoked_at DATETIME NULL DEFAULT NULL,
  metadata JSON NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_document_ref (document_ref),
  UNIQUE KEY uq_document_version (entity_type, entity_id, document_type, version),
  KEY idx_document_entity (entity_type, entity_id),
  KEY idx_document_type (document_type),
  CONSTRAINT fk_document_issuer FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS qr_verification_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  token_hash CHAR(64) NOT NULL,
  entity_type ENUM('complaint','reception_request','appointment','issued_document') NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  document_id BIGINT UNSIGNED NULL DEFAULT NULL,
  purpose ENUM('receipt','tracking','appointment') NOT NULL,
  issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NULL DEFAULT NULL,
  revoked_at DATETIME NULL DEFAULT NULL,
  access_count INT UNSIGNED NOT NULL DEFAULT 0,
  last_accessed_at DATETIME NULL DEFAULT NULL,
  active_key TINYINT GENERATED ALWAYS AS (IF(revoked_at IS NULL, 1, NULL)) VIRTUAL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_qr_hash (token_hash),
  UNIQUE KEY uq_qr_active (entity_type, entity_id, purpose, active_key),
  KEY idx_qr_entity (entity_type, entity_id),
  KEY idx_qr_document (document_id),
  CONSTRAINT fk_qr_document FOREIGN KEY (document_id) REFERENCES issued_documents(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointment_slots (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slot_at DATETIME NOT NULL,
  location VARCHAR(200) NULL DEFAULT NULL,
  capacity INT UNSIGNED NOT NULL DEFAULT 1,
  booked_count INT UNSIGNED NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_slot_at (slot_at),
  KEY idx_slot_active (is_active, slot_at),
  CONSTRAINT fk_slot_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointment_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  appointment_id BIGINT UNSIGNED NOT NULL,
  from_status ENUM('PROPOSED','CONFIRMED','RESCHEDULED','CANCELLED','COMPLETED') NULL DEFAULT NULL,
  to_status ENUM('PROPOSED','CONFIRMED','RESCHEDULED','CANCELLED','COMPLETED') NOT NULL,
  actor_user_id BIGINT UNSIGNED NULL DEFAULT NULL,
  note VARCHAR(500) NULL DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_appointment_history (appointment_id, created_at),
  CONSTRAINT fk_appointment_history_appointment FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
  CONSTRAINT fk_appointment_history_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (version, name, applied_at)
VALUES ('005', '005_digital_services.sql', CURRENT_TIMESTAMP)
ON DUPLICATE KEY UPDATE name = VALUES(name);
