CREATE TABLE IF NOT EXISTS request_limits (
    bucket_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    hits TEXT NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    INDEX (expires_at)
) ENGINE=InnoDB;
