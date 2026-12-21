CREATE TABLE panel_sessions (
    id_hash TEXT PRIMARY KEY NOT NULL,
    payload BLOB NOT NULL,
    expires_at INTEGER NOT NULL
) WITHOUT ROWID;
CREATE INDEX panel_sessions_expiry ON panel_sessions(expires_at);
