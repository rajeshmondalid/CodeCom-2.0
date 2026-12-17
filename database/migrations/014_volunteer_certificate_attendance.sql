CREATE TABLE IF NOT EXISTS volunteer_certificate_attendance (
    volunteer_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    attendance_status ENUM('unverified', 'present', 'absent') NOT NULL,
    verified_by VARCHAR(254) NOT NULL,
    verified_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_certificate_attendance_volunteer
        FOREIGN KEY (volunteer_id) REFERENCES volunteer_registrations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
