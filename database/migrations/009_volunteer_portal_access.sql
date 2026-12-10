ALTER TABLE volunteer_registrations
    ADD COLUMN portal_status ENUM('pending', 'active', 'suspended') NOT NULL DEFAULT 'pending' AFTER password_hash,
    ADD COLUMN role_name VARCHAR(80) NOT NULL DEFAULT 'Volunteer' AFTER portal_status,
    ADD COLUMN permissions TEXT NULL AFTER role_name,
    ADD COLUMN last_login_at DATETIME NULL AFTER permissions;
