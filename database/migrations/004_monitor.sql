CREATE TABLE game_clock (
    game_number INTEGER PRIMARY KEY CHECK(game_number>0),
    started_at INTEGER NOT NULL,
    stopped_at INTEGER CHECK(stopped_at>=started_at),
    finished INTEGER NOT NULL DEFAULT 0 CHECK(finished IN (0,1))
);
CREATE TABLE monitor_state (
    game_number INTEGER PRIMARY KEY,
    observed_at INTEGER NOT NULL,
    source TEXT NOT NULL,
    payload TEXT NOT NULL
);
-- Старый текстовый формат не содержал сетевых данных и данных устройства.
DELETE FROM auth_logs WHERE import_key IS NOT NULL AND ip IS NULL AND country IS NULL
 AND browser IS NULL AND os IS NULL AND transport IS NULL AND result IN (0,200);

-- Сверяем источник и количество. Живые циклы имеют recorded_at.
DELETE FROM statistics WHERE game_number=31631 AND recorded_at IS NULL
 AND EXISTS (SELECT 1 FROM statistics_imports WHERE filename='logGames_31631.txt'
 AND checksum='8546b019aa80775bf4a450b361f82d874de412eab6dc075fcce32ab4a6ed1d51'
 AND accepted=(SELECT count(*) FROM statistics WHERE game_number=31631 AND recorded_at IS NULL));
DELETE FROM statistics_imports WHERE filename='logGames_31631.txt'
 AND checksum='8546b019aa80775bf4a450b361f82d874de412eab6dc075fcce32ab4a6ed1d51'
 AND NOT EXISTS (SELECT 1 FROM statistics WHERE game_number=31631 AND recorded_at IS NULL);
DELETE FROM statistics WHERE game_number=62612 AND recorded_at IS NULL
 AND EXISTS (SELECT 1 FROM statistics_imports WHERE filename='logGames_62612.txt'
 AND checksum='68ce67b9af272f61dae3c31210d5610a5284a518a3f50da7ec9bf37951b6624c'
 AND accepted=(SELECT count(*) FROM statistics WHERE game_number=62612 AND recorded_at IS NULL));
DELETE FROM statistics_imports WHERE filename='logGames_62612.txt'
 AND checksum='68ce67b9af272f61dae3c31210d5610a5284a518a3f50da7ec9bf37951b6624c'
 AND NOT EXISTS (SELECT 1 FROM statistics WHERE game_number=62612 AND recorded_at IS NULL);
DELETE FROM statistics WHERE game_number=63366 AND recorded_at IS NULL
 AND EXISTS (SELECT 1 FROM statistics_imports WHERE filename='logGames_63366.txt'
 AND checksum='cc4c44e13dd2ede6736054dc6578eb58ef880c628ad4e70ab11fd442b4c6d5ca'
 AND accepted=(SELECT count(*) FROM statistics WHERE game_number=63366 AND recorded_at IS NULL));
DELETE FROM statistics_imports WHERE filename='logGames_63366.txt'
 AND checksum='cc4c44e13dd2ede6736054dc6578eb58ef880c628ad4e70ab11fd442b4c6d5ca'
 AND NOT EXISTS (SELECT 1 FROM statistics WHERE game_number=63366 AND recorded_at IS NULL);
DELETE FROM monitoring_marks WHERE game_number=77163
 AND EXISTS (SELECT 1 FROM statistics_imports WHERE filename='timeGameLog_77163.txt'
 AND checksum='e2dac5360f9940f76025cabd01368e24af8565335d732c1ddd63882b2a17c831'
 AND accepted=(SELECT count(*) FROM monitoring_marks WHERE game_number=77163));
DELETE FROM statistics_imports WHERE filename='timeGameLog_77163.txt'
 AND checksum='e2dac5360f9940f76025cabd01368e24af8565335d732c1ddd63882b2a17c831'
 AND NOT EXISTS (SELECT 1 FROM monitoring_marks WHERE game_number=77163);
DELETE FROM monitoring_marks WHERE game_number=78800
 AND EXISTS (SELECT 1 FROM statistics_imports WHERE filename='timeGameLog_78800.txt'
 AND checksum='99dc46a77fd3be24d24f3123e08e19a54c9b3d48e907642b123acec71b325cd9'
 AND accepted=(SELECT count(*) FROM monitoring_marks WHERE game_number=78800));
DELETE FROM statistics_imports WHERE filename='timeGameLog_78800.txt'
 AND checksum='99dc46a77fd3be24d24f3123e08e19a54c9b3d48e907642b123acec71b325cd9'
 AND NOT EXISTS (SELECT 1 FROM monitoring_marks WHERE game_number=78800);
CREATE TABLE monitor_pause(game_number INTEGER PRIMARY KEY);
