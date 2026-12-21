ALTER TABLE admin RENAME TO admin_single;
CREATE TABLE admin (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE CHECK(length(username) BETWEEN 1 AND 256),
    password_hash TEXT NOT NULL,
    session_key TEXT NOT NULL,
    last_login_at TEXT
);
INSERT INTO admin (id,username,password_hash,session_key,last_login_at)
SELECT id,username,password_hash,lower(hex(randomblob(32))),last_login_at FROM admin_single;
DROP TABLE admin_single;
