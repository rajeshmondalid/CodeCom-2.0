CREATE TABLE IF NOT EXISTS volunteer_registrations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    department VARCHAR(120) NOT NULL,
    roll_number VARCHAR(80) NOT NULL,
    college_name VARCHAR(160) NOT NULL,
    mobile_number VARCHAR(24) NOT NULL,
    email VARCHAR(254) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_volunteer_registrations_email (email),
    KEY idx_volunteer_registrations_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
