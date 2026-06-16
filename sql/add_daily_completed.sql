-- Add daily_completed column for officer end-of-day workflow
USE cert_verification_db;

ALTER TABLE tasks
    ADD COLUMN IF NOT EXISTS daily_completed TINYINT NOT NULL DEFAULT 0;
