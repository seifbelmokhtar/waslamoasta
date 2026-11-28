-- =====================================================================
-- WASLA — 002_reference_seed.sql
-- Reference data (NOT demonstration data): dictionaries, role-space mapping,
-- administrative locations, default settings.
--
-- Commune source (ADR-0014): MIT-licensed dataset github.com/ihahachi/Algeria-Cities
-- (file csv/algeria_cities.csv, wilaya_code=27), cross-checked with Wikipedia
-- "Communes of Mostaganem Province" (31 shared names + Mostaganem commune itself).
-- Names pending final institutional confirmation (open item B7, BR-15).
-- Generated 2026-11-22 by scripts/gen_seed_locations.py.
-- =====================================================================

-- ---- Complaint types (ADR-0005) ----
INSERT INTO `complaint_types` (`code`,`label_ar`,`label_fr`,`sort_order`) VALUES
  ('COMPLAINT','شكوى','Réclamation',1),
  ('ADDITIONAL_CONCERN','إشكال إضافي','Préoccupation complémentaire',2),
  ('REPEATED_COMPLAINT','شكوى متكررة','Réclamation répétée',3);

-- ---- Complaint categories (Part 4.D of the specification) ----
INSERT INTO `complaint_categories` (`code`,`label_ar`,`label_fr`,`sort_order`) VALUES
  ('COMPLAINT','شكوى','Réclamation',1),
  ('RECEPTION_REQUEST','طلب استقبال','Demande d\'audience',2),
  ('REPEATED_COMPLAINT','شكوى متكررة','Réclamation répétée',3),
  ('ADDITIONAL_CONCERN','إشكال إضافي','Préoccupation complémentaire',4),
  ('REGISTER_UNAVAILABLE','سجل الشكاوى غير متاح','Registre de plaintes indisponible',5),
  ('DISCLOSURE_PRESSURE','الضغط للإفصاح عن معلومات شخصية','Pression pour divulguer des informations personnelles',6),
  ('ADMIN_NO_RESPONSE','عدم استجابة الإدارة','Absence de réponse d\'une administration',7),
  ('ADMIN_DELAY','تأخير إداري','Retard administratif',8),
  ('GENERAL_CONCERN','إشكال عام','Préoccupation générale',9),
  ('SUGGESTION','اقتراح','Suggestion',10);

-- ---- Role-to-space mapping (D4, initial) ----
INSERT INTO `role_space_permissions` (`role`,`space`,`allowed`) VALUES
  ('citizen','citizen',1),
  ('mediateur','administration',1),
  ('mediateur','mediateur',1),
  ('technical_admin','technical_admin',1);

-- ---- Administrative locations: wilaya 27 + its 32 communes ----
INSERT INTO `administrative_locations` (`id`,`parent_id`,`code`,`name_ar`,`name_fr`,`type`) VALUES
  (1,NULL,'27','مستغانم','Mostaganem','wilaya'),
  (1+1,1,'2701','مستغانم','Mostaganem','commune'),
  (1+2,1,'2702','صيادة','Sayada','commune'),
  (1+3,1,'2703','فرناقة','Fornaka','commune'),
  (1+4,1,'2704','ستيدية','Stidia','commune'),
  (1+5,1,'2705','عين نويسي','Aïn Nouïssy','commune'),
  (1+6,1,'2706','حاسي ماماش','Hassi Mamèche','commune'),
  (1+7,1,'2707','عين تادلس','Aïn Tédelès','commune'),
  (1+8,1,'2708','سور','Sour','commune'),
  (1+9,1,'2709','وادي الخير','Oued El Kheïr','commune'),
  (1+10,1,'2710','سيدي بلعطار','Sidi Bellater','commune'),
  (1+11,1,'2711','خير الدين','Kheïr Eddine','commune'),
  (1+12,1,'2712','سيدي علي','Sidi Ali','commune'),
  (1+13,1,'2713','بن عبد المالك رمضان','Benabdelmalek Ramdane','commune'),
  (1+14,1,'2714','حجاج','Hadjadj','commune'),
  (1+15,1,'2715','نكمارية','Nékmaria','commune'),
  (1+16,1,'2716','سيدي لخضر','Sidi Lakhdar','commune'),
  (1+17,1,'2717','عشعاشة','Achaacha','commune'),
  (1+18,1,'2718','خضرة','Khadra','commune'),
  (1+19,1,'2719','بوقيراط','Bouguirat','commune'),
  (1+20,1,'2720','سيرات','Sirat','commune'),
  (1+21,1,'2721','عين سيدي الشريف','Aïn Sidi Chérif','commune'),
  (1+22,1,'2722','ماسرة','Mesra','commune'),
  (1+23,1,'2723','منصورة','Mansourah','commune'),
  (1+24,1,'2724','السوافلية','Souaflia','commune'),
  (1+25,1,'2725','أولاد بوغالم','Ouled Boughalem','commune'),
  (1+26,1,'2726','أولاد مع الله','Ouled Maalah','commune'),
  (1+27,1,'2727','مزغران','Mazagran','commune'),
  (1+28,1,'2728','عين بودينار','Aïn Boudinar','commune'),
  (1+29,1,'2729','تزقايت','Tazgait','commune'),
  (1+30,1,'2730','صفصاف','Safsaf','commune'),
  (1+31,1,'2731','الطواهرية','Touahria','commune'),
  (1+32,1,'2732','الحسيان','El Hassaine','commune');

-- ---- Default settings (T-03) ----
-- provisional=1 marks values awaiting institutional validation (L5, B3, BR-14)
INSERT INTO `system_settings` (`setting_key`,`setting_value`,`value_type`,`description`,`provisional`) VALUES
  ('app.name','WASLA','string','Platform display name',0),
  ('app.default_language','ar','string','Default interface language (D8)',0),
  ('app.maintenance_mode','0','bool','Maintenance mode switch',0),
  ('upload.max_image_mb','10','int','Max image attachment size (MB)',0),
  ('upload.max_pdf_mb','20','int','Max PDF attachment size (MB)',0),
  ('upload.max_audio_mb','25','int','Max audio attachment size (MB)',0),
  ('upload.max_video_mb','100','int','Max video attachment size (MB)',0),
  ('tracking.secret_length','26','int','Tracking secret length in characters',0),
  ('security.max_login_attempts','5','int','Failed attempts before progressive delay (SEC-07)',0),
  ('security.lockout_minutes','15','int','Rate-limit window (minutes)',0),
  ('security.session_timeout_minutes','30','int','Inactivity timeout (SEC-06)',0),
  ('retention.complaint_years','5','int','Years to retain complaint records (L5 pending)',1),
  ('retention.attachment_years_after_close','2','int','Years to retain attachments after closure (L5 pending)',1),
  ('retention.log_months','12','int','Months to retain audit/security logs (L5 pending)',1),
  ('retention.auth_attempts_days','90','int','Days to retain login attempts',0),
  ('statistics.min_group_size','5','int','Minimum group size before statistics drill-down',1);

-- Record this migration
INSERT INTO `schema_migrations` (`version`,`name`) VALUES ('002','002_reference_seed.sql');
