-- =====================================================================
-- WASLA — 004_audit_hardening.sql
-- Post-audit hardening round (2026-11-24): W-04, W-09, W-18, W-20.
-- Applied by install.php / evidence harness AFTER 001..003.
-- =====================================================================

-- W-04: transactional reference counter. ReferenceService::next() uses the
-- LAST_INSERT_ID() trick so the row lock is held until the CALLER's
-- transaction ends — concurrent submissions serialize on this row instead of
-- racing MAX+1.
CREATE TABLE `reference_sequences` (
  `year`       SMALLINT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'Reference year (WS-YYYY-NNNNNN)',
  `last_value` INT UNSIGNED NOT NULL COMMENT 'Last issued sequence number'
) ENGINE=InnoDB;

-- Seed the counter from the highest existing reference of each year (demo
-- rows live in the WS-1900 range; the current year starts clean at 000001).
INSERT IGNORE INTO `reference_sequences` (`year`, `last_value`)
SELECT CAST(SUBSTRING(`reference`, 4, 4) AS UNSIGNED) AS `y`,
       MAX(CAST(SUBSTRING(`reference`, -6) AS UNSIGNED)) AS `last`
FROM (
    SELECT `reference` FROM `complaints`
    UNION ALL SELECT `reference` FROM `register_reports`
    UNION ALL SELECT `reference` FROM `reception_requests`
) `t`
GROUP BY CAST(SUBSTRING(`reference`, 4, 4) AS UNSIGNED);

-- W-09: exactly ONE ACTIVE token per entity; revoked rows keep their
-- reference for history. active_key is NULL for revoked rows, and MySQL
-- UNIQUE keys ignore NULL — so uniqueness applies only while active.
ALTER TABLE `reference_tokens`
  DROP INDEX `uq_token_reference`,
  DROP INDEX `uq_token_entity`,
  ADD COLUMN `active_key` TINYINT GENERATED ALWAYS AS (IF(`revoked_at` IS NULL, 1, NULL)) VIRTUAL,
  ADD UNIQUE KEY `uq_token_active` (`entity_type`,`entity_id`,`active_key`),
  ADD KEY `idx_token_reference` (`reference`);

-- W-20: session epoch. Bumped on password reset; requireActiveUser compares
-- it with the value stored in the session, so reset passwords kill old
-- sessions on the very next request.
ALTER TABLE `users`
  ADD COLUMN `session_epoch` INT UNSIGNED NOT NULL DEFAULT 0;

-- W-18: generic rate-limiter buckets (registration, submissions, tracking…).
CREATE TABLE `rate_limits` (
  `bucket`       VARCHAR(40) NOT NULL COMMENT 'Endpoint family (submit, tracking…)',
  `key_hash`     CHAR(64) NOT NULL COMMENT 'SHA-256 of the bucket key (IP / session)',
  `window_start` DATETIME NOT NULL COMMENT 'Start of the current fixed window',
  `hits`         INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`bucket`,`key_hash`,`window_start`),
  KEY `idx_rate_window` (`window_start`)
) ENGINE=InnoDB;

INSERT INTO `schema_migrations` (`version`,`name`) VALUES ('004','004_audit_hardening.sql');
