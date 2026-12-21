-- 004: user moderation (ban / activate)
ALTER TABLE users ADD COLUMN status VARCHAR(24) NOT NULL DEFAULT 'active' AFTER role;
ALTER TABLE users ADD COLUMN status_reason VARCHAR(255) NULL AFTER status;
ALTER TABLE users ADD COLUMN status_updated_at DATETIME NULL AFTER status_reason;
ALTER TABLE users ADD KEY users_status_index (status);
