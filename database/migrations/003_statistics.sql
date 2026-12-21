-- Старые файлы не содержат домен, время отдельного цикла и его HTTP-статус.
CREATE TABLE cycle_data (
    id INTEGER PRIMARY KEY,
    game_number INTEGER NOT NULL CHECK(game_number > 0),
    session_id INTEGER REFERENCES game_sessions(id),
    recorded_at TEXT DEFAULT CURRENT_TIMESTAMP,
    execution_ms REAL NOT NULL CHECK(execution_ms >= 0),
    engine_ms REAL, telegram_ms REAL, request_count INTEGER, http_status INTEGER,
    response_bytes INTEGER, memory_bytes INTEGER, success INTEGER CHECK(success IN (0,1))
);
INSERT INTO cycle_data
SELECT s.id,g.engine_game_id,s.session_id,s.recorded_at,s.execution_ms,s.engine_ms,
       s.telegram_ms,s.request_count,s.http_status,s.response_bytes,s.memory_bytes,s.success
FROM statistics s JOIN game_sessions x ON x.id=s.session_id JOIN games g ON g.id=x.game_id;
DROP TABLE statistics;
ALTER TABLE cycle_data RENAME TO statistics;
CREATE INDEX stats_game ON statistics(game_number);
CREATE INDEX stats_by_time ON statistics(session_id,recorded_at) WHERE session_id IS NOT NULL;
CREATE TABLE monitoring_marks (
    id INTEGER PRIMARY KEY, game_number INTEGER NOT NULL, local_time TEXT NOT NULL
);
CREATE INDEX marks_game ON monitoring_marks(game_number,local_time);
CREATE TABLE statistics_imports (
    filename TEXT PRIMARY KEY, bytes INTEGER NOT NULL, checksum TEXT NOT NULL,
    accepted INTEGER NOT NULL, rejected INTEGER NOT NULL, imported_at TEXT NOT NULL
);
