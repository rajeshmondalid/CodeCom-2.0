CREATE TABLE IF NOT EXISTS exam_activity (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    team_id INT NOT NULL,
    event_type VARCHAR(32) NOT NULL,
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX exam_activity_exam_recent (exam_id, id),
    INDEX exam_activity_team_event (exam_id, team_id, event_type, recorded_at)
) ENGINE=InnoDB;
