ALTER TABLE auth_logs ADD COLUMN import_key TEXT;
CREATE UNIQUE INDEX auth_import ON auth_logs(import_key) WHERE import_key IS NOT NULL;
CREATE INDEX auth_result_time ON auth_logs(result,created_at,id);
