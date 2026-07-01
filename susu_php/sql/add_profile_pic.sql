-- ═══════════════════════════════════════════════════════
--  Add profile_pic column to users table
--  Safe to run — only adds if column doesn't exist
--  Run in phpMyAdmin on database: susu_group
-- ═══════════════════════════════════════════════════════
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS profile_pic VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS birthday DATE NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS bio TEXT NULL DEFAULT NULL;
