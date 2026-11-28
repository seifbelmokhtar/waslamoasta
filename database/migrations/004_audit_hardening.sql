-- 004_audit_hardening.sql — PostgreSQL: schema changes were folded into 001_initial_schema.sql.
INSERT INTO schema_migrations (version, name) VALUES ('004', '004_audit_hardening.sql')
ON CONFLICT (version) DO NOTHING;
