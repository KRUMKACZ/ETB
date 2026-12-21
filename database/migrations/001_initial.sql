CREATE TABLE settings (
    id INTEGER PRIMARY KEY CHECK(id=1),
    engine_url TEXT, engine_login TEXT, password_ciphertext BLOB,
    team_id INTEGER, game_chat_id INTEGER, staff_chat_id INTEGER,
    code_mode TEXT NOT NULL DEFAULT 'off' CHECK(code_mode IN ('off','on','bonus')),
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO settings(id) VALUES(1);
CREATE TABLE admin (
    id INTEGER PRIMARY KEY CHECK(id=1),
    username TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL,
    last_login_at TEXT
);
CREATE TABLE auth_logs (
    id INTEGER PRIMARY KEY, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    result INTEGER NOT NULL, username TEXT, ip TEXT, country TEXT,
    browser TEXT, os TEXT, transport TEXT
);
CREATE INDEX auth_by_time ON auth_logs(created_at);
CREATE TABLE games (
    id INTEGER PRIMARY KEY, domain TEXT NOT NULL, engine_game_id INTEGER NOT NULL,
    name TEXT, started_at TEXT, finished_at TEXT, UNIQUE(domain,engine_game_id)
);
CREATE TABLE game_sessions (
    id INTEGER PRIMARY KEY, game_id INTEGER NOT NULL REFERENCES games(id),
    started_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, stopped_at TEXT,
    last_poll_at TEXT, last_success_at TEXT
);
CREATE UNIQUE INDEX one_active_session ON game_sessions((1)) WHERE stopped_at IS NULL;
CREATE TABLE levels (
    id INTEGER PRIMARY KEY, game_id INTEGER NOT NULL REFERENCES games(id),
    engine_level_id INTEGER NOT NULL, number INTEGER NOT NULL, name TEXT, task TEXT,
    opened_at TEXT, passed_at TEXT, UNIQUE(game_id,engine_level_id)
);
CREATE TABLE game_state (
    game_id INTEGER PRIMARY KEY REFERENCES games(id), event INTEGER NOT NULL,
    engine_level_id INTEGER, sectors_total INTEGER, sectors_remaining INTEGER,
    author_message_id INTEGER, state_hash TEXT, state_json TEXT,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(game_id,engine_level_id) REFERENCES levels(game_id,engine_level_id)
);
CREATE TABLE hints (
    id INTEGER PRIMARY KEY, level_id INTEGER NOT NULL REFERENCES levels(id),
    engine_hint_id TEXT NOT NULL, kind TEXT NOT NULL, body TEXT, penalty_seconds INTEGER,
    available_at TEXT, received_at TEXT, UNIQUE(level_id,kind,engine_hint_id)
);
CREATE TABLE events (
    id INTEGER PRIMARY KEY, game_id INTEGER NOT NULL REFERENCES games(id),
    engine_level_id INTEGER, kind TEXT NOT NULL, event_key TEXT NOT NULL,
    payload_json TEXT, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(game_id,event_key),
    FOREIGN KEY(game_id,engine_level_id) REFERENCES levels(game_id,engine_level_id)
);
CREATE INDEX events_by_time ON events(game_id,created_at);
CREATE TABLE telegram_updates (
    update_id INTEGER PRIMARY KEY, chat_id INTEGER, received_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    processed_at TEXT, status TEXT NOT NULL DEFAULT 'pending'
);
CREATE TABLE answers (
    id INTEGER PRIMARY KEY, level_id INTEGER NOT NULL REFERENCES levels(id),
    update_id INTEGER UNIQUE REFERENCES telegram_updates(update_id),
    chat_id INTEGER NOT NULL, player_id INTEGER, answer TEXT NOT NULL,
    is_bonus INTEGER NOT NULL DEFAULT 0 CHECK(is_bonus IN (0,1)),
    result TEXT NOT NULL DEFAULT 'unknown', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE telegram_outbox (
    id INTEGER PRIMARY KEY, event_id INTEGER NOT NULL REFERENCES events(id),
    chat_id INTEGER NOT NULL, part INTEGER NOT NULL DEFAULT 0, payload_json TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'pending' CHECK(status IN ('pending','processing','sent','retry','failed','unknown')),
    attempts INTEGER NOT NULL DEFAULT 0, next_attempt_at TEXT, last_error TEXT,
    message_id INTEGER, sent_at TEXT, UNIQUE(event_id,chat_id,part)
);
CREATE INDEX pending_messages ON telegram_outbox(status,next_attempt_at);
CREATE TABLE statistics (
    id INTEGER PRIMARY KEY, session_id INTEGER NOT NULL REFERENCES game_sessions(id),
    recorded_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    execution_ms REAL NOT NULL CHECK(execution_ms>=0), engine_ms REAL, telegram_ms REAL,
    request_count INTEGER, http_status INTEGER, response_bytes INTEGER, memory_bytes INTEGER,
    success INTEGER NOT NULL CHECK(success IN (0,1))
);
CREATE INDEX stats_by_time ON statistics(session_id,recorded_at);
