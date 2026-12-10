CREATE TABLE IF NOT EXISTS help_desk_queries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    team_id INT NOT NULL,
    team_name VARCHAR(100) NOT NULL,
    leader_name VARCHAR(100) NOT NULL,
    leader_email VARCHAR(254) NOT NULL,
    leader_phone VARCHAR(30) NOT NULL DEFAULT '',
    exam_id INT DEFAULT NULL,
    description TEXT NOT NULL,
    status ENUM('open', 'resolved') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_help_desk_status (status, id),
    INDEX idx_help_desk_team (team_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
