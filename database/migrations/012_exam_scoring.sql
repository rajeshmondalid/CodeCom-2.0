CREATE TABLE IF NOT EXISTS exam_scoring_reviews (
    event_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    deduct TINYINT(1) NOT NULL,
    reviewed_by VARCHAR(254) NOT NULL,
    reviewed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT scoring_review_event FOREIGN KEY (event_id) REFERENCES exam_activity(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS exam_published_standings (
    exam_id INT NOT NULL PRIMARY KEY,
    standings JSON NOT NULL,
    published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
