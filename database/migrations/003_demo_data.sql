-- =====================================================================
-- WASLA — 003_demo_data.sql
-- *** DEMONSTRATION DATA — NOT REAL INSTITUTIONAL INFORMATION (BR-13) ***
--
-- Purpose: let the reviewer exercise every workflow immediately after install.
-- Every row below is invented for testing. All references use the demo range
-- WS-1900-9xxxxx. DELETE THIS FILE'S CONTENT (or the whole file) before any
-- real deployment, and change or remove the demo accounts (T-01).
--
-- Demo account password hashes below are SENTINELS: they verify nothing
-- (audit fix W-01 — no credentials ship in SQL). tools/seed-demo.php assigns
-- fresh random passwords to the demo accounts and prints them once.
--
-- Demo tracking credentials (reference + secret):
--   WS-1900-900001 + DEMO-TRACK-SECRET-1   (identified complaint)
--   WS-1900-900002 + DEMO-TRACK-SECRET-2   (anonymous complaint)
--   WS-1900-900003 + DEMO-TRACK-SECRET-3   (register report)
-- =====================================================================

-- ---- Demo accounts (bcrypt $2b$ hashes generated 2026-11-22) ----
INSERT INTO `users` (`id`,`email`,`password_hash`,`role`,`full_name`,`status`) VALUES
  (1,'tech.admin@demo.local','$2y$10$aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa','technical_admin','Demo Technical Administrator','active'),
  (2,'mediateur@demo.local','$2y$10$aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa','mediateur','Demo Mediateur','active'),
  (3,'citizen@demo.local','$2y$10$aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa','citizen','Demo Citizen','active');

INSERT INTO `citizen_profiles` (`user_id`,`phone`,`wilaya_id`,`commune_id`) VALUES
  (3,'0555 00 00 00',1,1+1); -- wilaya 27 (id 1), commune 2701 Mostaganem (id 2)

-- ---- Demo complaint 1: identified, with citizen account (id 3) ----
INSERT INTO `complaints` (`id`,`reference`,`type_id`,`category_id`,`is_anonymous`,`citizen_user_id`,
  `wilaya_id`,`commune_id`,`incident_location`,`occurred_on`,`description`,`status`) VALUES
  (1,'WS-1900-900001',1,1,0,3,1,2,'Demo administration office, Mostaganem','2026-11-10',
   'DEMO DATA: Example of an identified complaint used to demonstrate the processing workflow.','RECEIVED');

INSERT INTO `complaint_status_history` (`complaint_id`,`from_status`,`to_status`,`actor_user_id`,`note`) VALUES
  (1,NULL,'SUBMITTED',NULL,'Demo submission'),
  (1,'SUBMITTED','RECEIVED',2,'Demo intake by mediateur account');

INSERT INTO `reference_tokens` (`entity_type`,`entity_id`,`reference`,`secret_hash`) VALUES
  ('complaint',1,'WS-1900-900001','702bb4a9cee9f85ca81734eed3e9cea8a3f54d0733ebb30e424b9b4048b7d69b');

-- ---- Demo complaint 2: anonymous (no identity columns at all, PR-02) ----
INSERT INTO `complaints` (`id`,`reference`,`type_id`,`category_id`,`is_anonymous`,
  `wilaya_id`,`incident_location`,`description`,`status`) VALUES
  (2,'WS-1900-900002',1,8,1,1,'Demo public administration, commune of Achaacha',
   'DEMO DATA: Example of an anonymous complaint; this record carries no personal data by design.','SUBMITTED');

INSERT INTO `complaint_status_history` (`complaint_id`,`from_status`,`to_status`,`actor_user_id`,`note`) VALUES
  (2,NULL,'SUBMITTED',NULL,'Demo anonymous submission');

INSERT INTO `reference_tokens` (`entity_type`,`entity_id`,`reference`,`secret_hash`) VALUES
  ('complaint',2,'WS-1900-900002','76666392e335df4b4ee7b39157f4a58a970af83e49010f662a31559353de967c');

-- ---- Demo register report: reported, awaiting verification ----
INSERT INTO `register_reports` (`id`,`reference`,`is_anonymous`,`reporter_user_id`,
  `administration_name`,`statement_type`,`reported_availability`,`occurred_on`,
  `explanation`,`verification_status`) VALUES
  (1,'WS-1900-900003',0,3,'Demo municipal administration (APC)','NO_ACCESS','UNAVAILABLE','2026-11-15',
   'DEMO DATA: example statement for the register-availability workflow.','REPORTED');

INSERT INTO `register_report_status_history` (`register_report_id`,`from_status`,`to_status`,`actor_user_id`,`note`) VALUES
  (1,NULL,'REPORTED',NULL,'Demo report submission');

INSERT INTO `reference_tokens` (`entity_type`,`entity_id`,`reference`,`secret_hash`) VALUES
  ('register_report',1,'WS-1900-900003','06cd169c37f0d1d6402d7ce9c4b3e87f82ff9843662c0ebac5e89f0038d0541a');

-- ---- Demo reception request: standalone, linked later in tests ----
INSERT INTO `reception_requests` (`id`,`reference`,`requester_user_id`,`contact_full_name`,
  `contact_phone`,`subject`,`preferred_hint`,`linked_complaint_id`,`status`) VALUES
  (1,'WS-1900-900004',3,'Demo Citizen','0555 00 00 00',
   'DEMO DATA: request to discuss demo complaint WS-1900-900001','Morning, week of 2026-11-30',1,'SUBMITTED');

INSERT INTO `reception_request_status_history` (`reception_request_id`,`from_status`,`to_status`,`actor_user_id`,`note`) VALUES
  (1,NULL,'SUBMITTED',NULL,'Demo request submission');

INSERT INTO `reference_tokens` (`entity_type`,`entity_id`,`reference`,`secret_hash`) VALUES
  ('reception_request',1,'WS-1900-900004','06cd169c37f0d1d6402d7ce9c4b3e87f82ff9843662c0ebac5e89f0038d0541a');

-- ---- Demo audit entry ----
INSERT INTO `audit_logs` (`actor_user_id`,`action`,`entity_type`,`entity_id`,`details`) VALUES
  (1,'demo.seed','system',NULL,'Demonstration data loaded by installer (BR-13 marker).');

INSERT INTO `schema_migrations` (`version`,`name`) VALUES ('003','003_demo_data.sql');
