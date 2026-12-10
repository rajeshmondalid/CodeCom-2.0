CREATE TABLE IF NOT EXISTS exam_activity (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    team_id INT NOT NULL,
    event_type VARCHAR(32) NOT NULL,
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX exam_activity_exam_recent (exam_id, id),
    INDEX exam_activity_team_event (exam_id, team_id, event_type, recorded_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS exam_monitor (
    exam_id INT NOT NULL,
    team_id INT NOT NULL,
    active_question_id INT DEFAULT NULL,
    last_seen BIGINT UNSIGNED DEFAULT NULL,
    tab_hidden TINYINT(1) NOT NULL DEFAULT 0,
    tab_incidents TINYINT UNSIGNED NOT NULL DEFAULT 0,
    screenshot_signals INT UNSIGNED NOT NULL DEFAULT 0,
    terminated_at DATETIME DEFAULT NULL,
    PRIMARY KEY (exam_id, team_id),
    KEY idx_exam_monitor_team (team_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS exam_problem_active_time (
    exam_id INT NOT NULL,
    team_id INT NOT NULL,
    question_id INT NOT NULL,
    active_seconds INT UNSIGNED NOT NULL DEFAULT 0,
    solved_at DATETIME DEFAULT NULL,
    PRIMARY KEY (exam_id, team_id, question_id),
    KEY idx_exam_active_time_team (team_id, solved_at)
) ENGINE=InnoDB;
