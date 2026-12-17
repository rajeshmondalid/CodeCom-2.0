CREATE TABLE IF NOT EXISTS certificate_attendance (
    team_id INT NOT NULL,
    member_role ENUM('leader', 'm1', 'm2', 'm3') NOT NULL,
    member_identity CHAR(64) CHARACTER SET ascii NOT NULL,
    attendance_status ENUM('present', 'absent') NOT NULL,
    verified_by VARCHAR(254) NOT NULL,
    verified_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (team_id, member_role),
    CONSTRAINT certificate_attendance_team FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
