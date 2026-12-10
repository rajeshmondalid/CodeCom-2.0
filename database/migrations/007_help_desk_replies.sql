ALTER TABLE help_desk_queries
    ADD COLUMN admin_reply TEXT DEFAULT NULL AFTER description,
    ADD COLUMN admin_replied_at DATETIME(6) DEFAULT NULL AFTER admin_reply,
    ADD INDEX idx_help_desk_team_reply (team_id, admin_replied_at, id);
