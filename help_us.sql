DROP DATABASE IF EXISTS help_us;
CREATE DATABASE IF NOT EXISTS help_us
  DEFAULT CHARACTER SET = utf8mb4
  DEFAULT COLLATE = utf8mb4_unicode_ci;

USE help_us;

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(30),
    role ENUM('admin','pwd','donor') NOT NULL DEFAULT 'pwd',
    bio TEXT,
    profile_image VARCHAR(255) DEFAULT NULL,
    is_verified TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_users_role (role),
    INDEX idx_users_email (email),
    INDEX idx_users_verified (is_verified),
    INDEX idx_users_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS cases (
    case_id INT AUTO_INCREMENT PRIMARY KEY,
    creator_id INT NOT NULL,
    title VARCHAR(180) NOT NULL,
    short_description VARCHAR(300),
    description TEXT NOT NULL,
    category ENUM('medical','education','equipment','livelihood','other') DEFAULT 'other',
    target_amount DECIMAL(12,2) DEFAULT 0.00,
    received_amount DECIMAL(12,2) DEFAULT 0.00,
    status ENUM('open','verified','in_progress','closed') DEFAULT 'open',
    cover_image VARCHAR(255) DEFAULT NULL,
    location VARCHAR(200) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (creator_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_cases_category (category),
    INDEX idx_cases_status (status),
    INDEX idx_cases_creator (creator_id),
    INDEX idx_cases_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS donations (
    donation_id INT AUTO_INCREMENT PRIMARY KEY,
    case_id INT NOT NULL,
    donor_id INT NULL,
    donor_name VARCHAR(150) DEFAULT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_method ENUM('cash','mobile_money','bank_transfer','other') DEFAULT 'mobile_money',
    message VARCHAR(300) DEFAULT NULL,
    status ENUM('pending','confirmed','failed','refunded') DEFAULT 'confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (case_id) REFERENCES cases(case_id) ON DELETE CASCADE,
    FOREIGN KEY (donor_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_donations_case (case_id),
    INDEX idx_donations_donor (donor_id),
    INDEX idx_donations_status (status),
    INDEX idx_donations_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS contacts (
    contact_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(200),
    message TEXT NOT NULL,
    is_handled TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_contacts_handled (is_handled),
    INDEX idx_contacts_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    subject VARCHAR(200),
    body TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (sender_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_messages_sender (sender_id),
    INDEX idx_messages_receiver (receiver_id),
    INDEX idx_messages_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS activity_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(255) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_activity_user (user_id),
    INDEX idx_activity_action (action),
    INDEX idx_activity_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS attachments (
    attach_id INT AUTO_INCREMENT PRIMARY KEY,
    owner_type ENUM('case','user','donation') NOT NULL,
    owner_id INT NOT NULL,
    filename VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_attachments_owner (owner_type, owner_id),
    INDEX idx_attachments_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



-- View: Active Cases Summary
CREATE OR REPLACE VIEW v_active_cases AS
SELECT 
    c.case_id,
    c.title,
    c.category,
    c.target_amount,
    c.received_amount,
    ROUND((c.received_amount / c.target_amount) * 100, 2) AS percentage_funded,
    c.status,
    u.full_name AS creator_name,
    u.email AS creator_email,
    COUNT(DISTINCT d.donation_id) AS donation_count,
    c.created_at
FROM cases c
JOIN users u ON c.creator_id = u.user_id
LEFT JOIN donations d ON c.case_id = d.case_id AND d.status = 'confirmed'
WHERE c.status IN ('verified', 'in_progress')
GROUP BY c.case_id
ORDER BY c.created_at DESC;

-- View: Donation Statistics
CREATE OR REPLACE VIEW v_donation_stats AS
SELECT 
    DATE(created_at) AS donation_date,
    COUNT(*) AS total_donations,
    SUM(amount) AS total_amount,
    AVG(amount) AS average_amount,
    MIN(amount) AS min_amount,
    MAX(amount) AS max_amount
FROM donations
WHERE status = 'confirmed'
GROUP BY DATE(created_at)
ORDER BY donation_date DESC;

-- View: User Activity Summary
CREATE OR REPLACE VIEW v_user_activity AS
SELECT 
    u.user_id,
    u.full_name,
    u.email,
    u.role,
    u.is_verified,
    COUNT(DISTINCT CASE WHEN u.role = 'pwd' THEN c.case_id END) AS cases_created,
    COUNT(DISTINCT CASE WHEN u.role = 'donor' THEN d.donation_id END) AS donations_made,
    COALESCE(SUM(CASE WHEN u.role = 'donor' THEN d.amount END), 0) AS total_donated,
    u.created_at
FROM users u
LEFT JOIN cases c ON u.user_id = c.creator_id
LEFT JOIN donations d ON u.user_id = d.donor_id AND d.status = 'confirmed'
GROUP BY u.user_id
ORDER BY u.created_at DESC;

-- =====================================================
-- STORED PROCEDURES
-- =====================================================

-- Procedure: Get Case Details with Donations
DELIMITER //
CREATE PROCEDURE sp_get_case_details(IN p_case_id INT)
BEGIN
    SELECT 
        c.*,
        u.full_name AS creator_name,
        u.email AS creator_email,
        u.phone AS creator_phone,
        COUNT(DISTINCT d.donation_id) AS donation_count,
        COALESCE(SUM(d.amount), 0) AS total_donations
    FROM cases c
    JOIN users u ON c.creator_id = u.user_id
    LEFT JOIN donations d ON c.case_id = d.case_id AND d.status = 'confirmed'
    WHERE c.case_id = p_case_id
    GROUP BY c.case_id;
END //
DELIMITER ;

-- Procedure: Get User Statistics
DELIMITER //
CREATE PROCEDURE sp_get_user_statistics(IN p_user_id INT)
BEGIN
    SELECT 
        u.*,
        COUNT(DISTINCT c.case_id) AS total_cases,
        COUNT(DISTINCT d.donation_id) AS total_donations,
        COALESCE(SUM(d.amount), 0) AS total_donated,
        COALESCE(SUM(c.received_amount), 0) AS total_received
    FROM users u
    LEFT JOIN cases c ON u.user_id = c.creator_id
    LEFT JOIN donations d ON u.user_id = d.donor_id AND d.status = 'confirmed'
    WHERE u.user_id = p_user_id
    GROUP BY u.user_id;
END //
DELIMITER ;

-- =====================================================
-- TRIGGERS
-- =====================================================

-- Trigger: Update case status when target reached
DELIMITER //
CREATE TRIGGER tr_update_case_status
AFTER INSERT ON donations
FOR EACH ROW
BEGIN
    DECLARE v_target DECIMAL(12,2);
    DECLARE v_received DECIMAL(12,2);
    
    SELECT target_amount, received_amount 
    INTO v_target, v_received
    FROM cases 
    WHERE case_id = NEW.case_id;
    
    IF v_received >= v_target THEN
        UPDATE cases 
        SET status = 'in_progress' 
        WHERE case_id = NEW.case_id 
        AND status = 'verified';
    END IF;
END //
DELIMITER ;

-- =====================================================
-- INDEXES FOR PERFORMANCE
-- =====================================================

-- Full-text search index for cases
ALTER TABLE cases ADD FULLTEXT INDEX ft_cases_search (title, description);

-- Composite indexes for common queries
CREATE INDEX idx_cases_status_category ON cases(status, category);
CREATE INDEX idx_donations_case_status ON donations(case_id, status);
CREATE INDEX idx_users_role_verified ON users(role, is_verified);

-- =====================================================
-- GRANTS (Optional - for production)
-- =====================================================

-- Create application user (uncomment for production)
-- CREATE USER IF NOT EXISTS 'helpus_app'@'localhost' IDENTIFIED BY 'strong_password_here';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON help_us.* TO 'helpus_app'@'localhost';
-- FLUSH PRIVILEGES;

-- =====================================================
-- SUMMARY
-- =====================================================

SELECT 'Database setup completed successfully!' AS status;
SELECT COUNT(*) AS total_users FROM users;
SELECT COUNT(*) AS total_cases FROM cases;
SELECT COUNT(*) AS total_donations FROM donations;
SELECT SUM(amount) AS total_donation_amount FROM donations WHERE status = 'confirmed';

-- =====================================================
-- END OF SCRIPT
-- =====================================================
