CREATE TABLE encounter_session (
    id INTEGER PRIMARY KEY CHECK(id=1) REFERENCES settings(id),
    ciphertext BLOB NOT NULL,
    cookie_count INTEGER NOT NULL CHECK(cookie_count>0),
    verified_at INTEGER NOT NULL
);
CREATE TRIGGER invalidate_encounter_session AFTER UPDATE OF engine_url,engine_login ON settings
WHEN OLD.engine_url IS NOT NEW.engine_url OR OLD.engine_login IS NOT NEW.engine_login
BEGIN
    DELETE FROM encounter_session;
END;

-- На схеме 6/7 эта же таблица доступна для входа перед обновлением через панель.
CREATE TABLE IF NOT EXISTS login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT, client TEXT NOT NULL, attempted_at INTEGER NOT NULL
);
CREATE INDEX attempts_by_time ON login_attempts(attempted_at);
CREATE INDEX attempts_by_client ON login_attempts(client,id);

CREATE TABLE process_locks (
    name TEXT PRIMARY KEY CHECK(name IN ('runner','monitor','cookies')),
    owner TEXT NOT NULL, expires_at INTEGER NOT NULL
);
