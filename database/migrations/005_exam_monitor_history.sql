CREATE TABLE IF NOT EXISTS exam_monitor_history (
    attempt_id INT NOT NULL PRIMARY KEY,
    exam_id INT NOT NULL,
    team_id INT NOT NULL,
    deadline_at DATETIME DEFAULT NULL,
    tab_incidents TINYINT UNSIGNED NOT NULL DEFAULT 0,
    screenshot_signals INT UNSIGNED NOT NULL DEFAULT 0,
    terminated_at DATETIME DEFAULT NULL,
    reset_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    retry_used_at DATETIME DEFAULT NULL,
    KEY idx_exam_monitor_history_team_exam (team_id, exam_id)
) ENGINE=InnoDB;
