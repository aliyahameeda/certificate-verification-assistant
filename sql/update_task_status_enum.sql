-- Extend task status values for completed/failed workflow
USE cert_verification_db;

ALTER TABLE tasks
    MODIFY status ENUM('pending', 'assigned', 'in_progress', 'verified', 'completed', 'failed', 'cancelled') NOT NULL DEFAULT 'pending';
