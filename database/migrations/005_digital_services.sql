-- 005_digital_services.sql — PostgreSQL: schema changes were folded into 001_initial_schema.sql.
INSERT INTO schema_migrations (version, name) VALUES ('005', '005_digital_services.sql')
ON CONFLICT (version) DO NOTHING;
