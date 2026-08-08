-- Certificate Verification Site Visit Assistant - Database Schema
-- Run this file to create the database and tables

CREATE DATABASE IF NOT EXISTS cert_verification_db;
USE cert_verification_db;

-- Users table (Admin, Verification Officer, Applicant)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'officer', 'applicant') NOT NULL,
    district VARCHAR(100) NULL,
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    base_latitude DOUBLE NULL,
    base_longitude DOUBLE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Institutions (name and location for site visits)
CREATE TABLE institutions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    address TEXT NOT NULL,
    district VARCHAR(100) NOT NULL,
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Certificate verification tasks
CREATE TABLE tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    certificate_ref VARCHAR(100) NOT NULL,
    institution_id INT NOT NULL,
    scheduled_date DATE NOT NULL,
    status ENUM('pending', 'assigned', 'in_progress', 'verified', 'completed', 'failed', 'cancelled') NOT NULL DEFAULT 'pending',
    daily_completed TINYINT NOT NULL DEFAULT 0,
    notes TEXT NULL,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    certificate_path VARCHAR(255) NULL,
    officer_id INT NULL,
    route_distance_km FLOAT NULL,
    FOREIGN KEY (institution_id) REFERENCES institutions(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (officer_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Task assignments to verification officers
CREATE TABLE task_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    officer_id INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (officer_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_task_assignment (task_id)
);

-- Verification results (Verified Genuine / Verified Fraud)
CREATE TABLE verification_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    officer_id INT NOT NULL,
    result ENUM('verified_genuine', 'verified_fraud') NOT NULL,
    remarks TEXT NULL,
    verified_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (officer_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_task_result (task_id)
);

-- Travel logs (distance, petrol, and cost per completed visit)
CREATE TABLE travel_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    officer_id INT NOT NULL,
    distance_km DECIMAL(10, 2) NOT NULL,
    petrol_used DECIMAL(10, 2) NOT NULL,
    cost DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (officer_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Indexes for common queries
CREATE INDEX idx_tasks_scheduled_date ON tasks(scheduled_date);
CREATE INDEX idx_tasks_status ON tasks(status);
CREATE INDEX idx_task_assignments_officer ON task_assignments(officer_id);
CREATE INDEX idx_verification_results_officer ON verification_results(officer_id);
CREATE INDEX idx_travel_logs_task ON travel_logs(task_id);
CREATE INDEX idx_travel_logs_officer ON travel_logs(officer_id);

-- Default users - password for both is 'password'. Change in production.
INSERT INTO users (username, password_hash, full_name, role, district, latitude, longitude) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Admin', 'admin', NULL, NULL, NULL),
('officer1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Verification Officer One', 'officer', NULL, NULL, NULL);
