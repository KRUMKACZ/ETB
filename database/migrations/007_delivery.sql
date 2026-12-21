-- Последнее подтверждение Telegram отличается от последнего наблюдения Encounter.
CREATE TABLE delivery_state (
    id INTEGER PRIMARY KEY CHECK(id=1) REFERENCES settings(id),
    level_number TEXT NOT NULL,
    level_id INTEGER,
    notified_event INTEGER,
    pending_header TEXT,
    legacy_hint INTEGER NOT NULL DEFAULT 0,
    legacy_message INTEGER NOT NULL DEFAULT 0
);
INSERT INTO delivery_state(id,level_number) SELECT id,initial_level FROM settings;
CREATE TABLE delivery_receipts (
    kind TEXT NOT NULL CHECK(kind IN ('hint','message')),
    item_id INTEGER NOT NULL,
    PRIMARY KEY(kind,item_id)
) WITHOUT ROWID;
CREATE TABLE task_log (
    id INTEGER PRIMARY KEY,
    engine_url TEXT NOT NULL,
    game_number INTEGER NOT NULL,
    level_id INTEGER NOT NULL,
    level_number TEXT NOT NULL,
    task TEXT NOT NULL,
    delivered_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX tasks_by_game ON task_log(engine_url,game_number,id);
