-- ============================================================================
-- VEHICLE EMISSION ASSESSMENT SYSTEM - DATABASE SCHEMA
-- Enterprise-Grade Multi-User Platform
-- ============================================================================

-- Create Database
CREATE DATABASE IF NOT EXISTS emission_assessment;
USE emission_assessment;

-- ============================================================================
-- 1. USER MANAGEMENT TABLES
-- ============================================================================

-- User Roles
CREATE TABLE IF NOT EXISTS roles (
    role_id INT PRIMARY KEY AUTO_INCREMENT,
    role_name VARCHAR(50) UNIQUE NOT NULL COMMENT 'Admin, Engineer, Intern',
    description VARCHAR(255),
    permissions JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Role definitions for role-based access control';

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(100) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    role_id INT NOT NULL,
    department VARCHAR(100),
    phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(role_id),
    KEY idx_username (username),
    KEY idx_email (email),
    KEY idx_role_id (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='User accounts with authentication and role assignment';

-- Sessions Table
CREATE TABLE IF NOT EXISTS sessions (
    session_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    KEY idx_user_id (user_id),
    KEY idx_session_token (session_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='User session management for authentication';

-- ============================================================================
-- 2. VEHICLE & EMISSION DATA TABLES
-- ============================================================================

-- Vehicle Types/Makes (Reference Data)
CREATE TABLE IF NOT EXISTS vehicle_types (
    vehicle_type_id INT PRIMARY KEY AUTO_INCREMENT,
    make VARCHAR(100) NOT NULL,
    model VARCHAR(100),
    year INT,
    category VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_vehicle (make, model, year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Reference table for vehicle makes and models';

-- Registered Vehicles
CREATE TABLE IF NOT EXISTS vehicles (
    vehicle_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    vehicle_type_id INT,
    license_plate VARCHAR(50),
    engine_size DECIMAL(5,2),
    cylinders INT,
    fuel_type VARCHAR(50),
    transmission VARCHAR(50),
    registration_date DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (vehicle_type_id) REFERENCES vehicle_types(vehicle_type_id),
    KEY idx_user_id (user_id),
    KEY idx_license_plate (license_plate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='User-registered vehicles for assessment';

-- Emission Assessment Tests
CREATE TABLE IF NOT EXISTS assessment_tests (
    test_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    vehicle_id INT,
    test_code VARCHAR(50) UNIQUE NOT NULL,
    engine_size DECIMAL(5,2) NOT NULL,
    cylinders INT NOT NULL,
    fuel_consumption_city DECIMAL(6,2) NOT NULL,
    fuel_consumption_highway DECIMAL(6,2) NOT NULL,
    fuel_consumption_combined DECIMAL(6,2) NOT NULL,
    model_used VARCHAR(100) NOT NULL COMMENT 'Random Forest or Linear Regression',
    predicted_co2 DECIMAL(8,2) NOT NULL,
    risk_category VARCHAR(50) NOT NULL COMMENT 'Low, Moderate, High',
    confidence_score DECIMAL(5,2),
    comparison_rf_model DECIMAL(8,2),
    comparison_lr_model DECIMAL(8,2),
    compliance_canada BOOLEAN,
    compliance_eu BOOLEAN,
    compliance_usa BOOLEAN,
    test_notes TEXT,
    test_status VARCHAR(50) DEFAULT 'completed' COMMENT 'pending, completed, archived',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id),
    KEY idx_user_id (user_id),
    KEY idx_test_date (created_at),
    KEY idx_risk_category (risk_category),
    KEY idx_test_code (test_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Main table for emission assessment results';

-- ============================================================================
-- 3. AUDIT & COMPLIANCE TABLES
-- ============================================================================

-- Audit Logs
CREATE TABLE IF NOT EXISTS audit_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action_type VARCHAR(100) NOT NULL COMMENT 'create_test, update_test, delete_test, login, logout, etc',
    entity_type VARCHAR(100) COMMENT 'test, vehicle, user, etc',
    entity_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    result_status VARCHAR(50) DEFAULT 'success',
    error_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    KEY idx_user_id (user_id),
    KEY idx_action_type (action_type),
    KEY idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Complete audit trail for compliance and security';

-- Compliance Events
CREATE TABLE IF NOT EXISTS compliance_events (
    compliance_id INT PRIMARY KEY AUTO_INCREMENT,
    test_id INT NOT NULL,
    user_id INT NOT NULL,
    compliance_type VARCHAR(100) COMMENT 'CARB_Canada, EU6d, EPA_USA',
    is_compliant BOOLEAN,
    threshold_value DECIMAL(8,2),
    predicted_value DECIMAL(8,2),
    notes TEXT,
    flagged_for_review BOOLEAN DEFAULT FALSE,
    reviewed_by INT,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (test_id) REFERENCES assessment_tests(test_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (reviewed_by) REFERENCES users(user_id),
    KEY idx_test_id (test_id),
    KEY idx_is_compliant (is_compliant),
    KEY idx_flagged (flagged_for_review)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Compliance tracking with regulatory standards';

-- ============================================================================
-- 4. REPORT & EXPORT TABLES
-- ============================================================================

-- Generated Reports
CREATE TABLE IF NOT EXISTS generated_reports (
    report_id INT PRIMARY KEY AUTO_INCREMENT,
    test_id INT NOT NULL,
    user_id INT NOT NULL,
    report_type VARCHAR(100) COMMENT 'HTML, PDF',
    report_filename VARCHAR(255),
    report_path VARCHAR(500),
    file_size INT,
    generated_by INT NOT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    downloaded_count INT DEFAULT 0,
    last_downloaded_at TIMESTAMP NULL,
    FOREIGN KEY (test_id) REFERENCES assessment_tests(test_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (generated_by) REFERENCES users(user_id),
    KEY idx_test_id (test_id),
    KEY idx_generated_at (generated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Generated assessment reports for download/export';

-- ============================================================================
-- 5. ANALYTICS & STATISTICS TABLES
-- ============================================================================

-- Daily Statistics Cache
CREATE TABLE IF NOT EXISTS daily_statistics (
    stat_id INT PRIMARY KEY AUTO_INCREMENT,
    stat_date DATE UNIQUE,
    total_tests INT DEFAULT 0,
    average_co2 DECIMAL(8,2),
    high_risk_percentage DECIMAL(5,2),
    compliant_percentage DECIMAL(5,2),
    total_users INT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_date (stat_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Cached daily statistics for dashboard';

-- ============================================================================
-- 6. SYSTEM & CONFIGURATION TABLES
-- ============================================================================

-- System Settings
CREATE TABLE IF NOT EXISTS system_settings (
    setting_id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type VARCHAR(50) COMMENT 'string, integer, boolean, json',
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='System configuration settings';

-- ============================================================================
-- 7. INSERT INITIAL DATA
-- ============================================================================

-- Insert Roles
INSERT INTO roles (role_name, description, permissions) VALUES
('Admin', 'System administrator with full access', JSON_OBJECT(
    'manage_users', true,
    'view_all_tests', true,
    'export_data', true,
    'system_settings', true,
    'audit_logs', true,
    'generate_reports', true
)),
('Engineer', 'Senior engineer with test creation and analysis capabilities', JSON_OBJECT(
    'create_test', true,
    'view_tests', true,
    'export_tests', true,
    'generate_reports', true,
    'manage_vehicles', true,
    'compliance_review', true
)),
('Intern', 'Intern with view and limited test creation capabilities', JSON_OBJECT(
    'create_test', true,
    'view_own_tests', true,
    'view_shared_tests', true,
    'generate_reports', false
));

-- Insert Admin User (default password: admin123 - CHANGE AFTER SETUP)
INSERT INTO users (username, email, password_hash, first_name, last_name, role_id, department, is_active) VALUES
('admin', 'admin@emission-lab.local', '$2y$10$K1DjrCeWb4Sme3wNgTvkhu2x7YqDhO1h8g5mJ6k8l9p0q1r2s3t4u', 'System', 'Administrator', 1, 'Management', TRUE);

-- Insert System Settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('app_name', 'Vehicle Emission Assessment System', 'string', 'Application name'),
('app_version', '2.0', 'string', 'Application version'),
('ml_api_url', 'http://localhost:5000', 'string', 'Python ML API endpoint'),
('session_timeout', '3600', 'integer', 'Session timeout in seconds'),
('max_upload_size', '50000000', 'integer', 'Maximum upload size in bytes'),
('enable_audit_logging', 'true', 'boolean', 'Enable audit logging'),
('pdf_generation_enabled', 'true', 'boolean', 'Enable PDF report generation'),
('compliance_standards', '["CARB_Canada", "EU6d", "EPA_USA"]', 'json', 'Enabled compliance standards');

-- ============================================================================
-- 8. CREATE INDEXES FOR PERFORMANCE
-- ============================================================================

CREATE INDEX idx_assessment_date ON assessment_tests(created_at DESC);
CREATE INDEX idx_assessment_user_date ON assessment_tests(user_id, created_at DESC);
CREATE INDEX idx_assessment_risk_user ON assessment_tests(risk_category, user_id);
CREATE INDEX idx_audit_date ON audit_logs(created_at DESC);
CREATE INDEX idx_compliance_test ON compliance_events(test_id);

-- ============================================================================
-- End of Database Schema
-- ============================================================================
