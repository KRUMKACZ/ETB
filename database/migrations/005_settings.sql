ALTER TABLE settings ADD COLUMN game_number INTEGER CHECK(game_number > 0);
ALTER TABLE settings ADD COLUMN initial_level INTEGER NOT NULL DEFAULT 0 CHECK(initial_level >= 0);
ALTER TABLE settings ADD COLUMN revision INTEGER NOT NULL DEFAULT 0;
ALTER TABLE settings ADD COLUMN reset_pending INTEGER NOT NULL DEFAULT 0 CHECK(reset_pending IN (0,1));
