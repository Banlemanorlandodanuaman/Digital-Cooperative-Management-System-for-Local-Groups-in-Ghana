-- ============================================================
-- SUSU CONNECT — Complete Database Schema
-- Import this file FIRST in phpMyAdmin on InfinityFree
-- This creates all tables needed for the system to work
-- ============================================================

SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';
SET time_zone="+00:00";

-- ── Users table ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
    `id`             INT AUTO_INCREMENT PRIMARY KEY,
    `phone`          VARCHAR(15) NOT NULL UNIQUE,
    `full_name`      VARCHAR(100) NOT NULL,
    `password`       VARCHAR(255) NOT NULL,
    `role`           ENUM('MEMBER','TREASURER','COLLECTOR','ADMIN') DEFAULT 'MEMBER',
    `network`        ENUM('MTN','TELECEL','AT','UNKNOWN') DEFAULT 'UNKNOWN',
    `member_code`    VARCHAR(20) UNIQUE,
    `is_active`      TINYINT(1) DEFAULT 1,
    `ghana_card`     VARCHAR(25) DEFAULT NULL,
    `preferred_lang` ENUM('en','tw') DEFAULT 'en',
    `payout_pin`     VARCHAR(255) DEFAULT NULL,
    `dark_mode`      TINYINT(1) DEFAULT 0,
    `trust_score`    DECIMAL(5,2) DEFAULT 100.00,
    `total_contributions`  INT DEFAULT 0,
    `missed_contributions` INT DEFAULT 0,
    `last_score_update`    DATETIME DEFAULT NULL,
    `created_at`     DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Groups table ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `groups_` (
    `id`                  INT AUTO_INCREMENT PRIMARY KEY,
    `name`                VARCHAR(100) NOT NULL,
    `code`                VARCHAR(20) UNIQUE,
    `description`         TEXT DEFAULT NULL,
    `location`            VARCHAR(100),
    `contribution_amount` DECIMAL(10,2) NOT NULL,
    `frequency`           ENUM('DAILY','WEEKLY','BIWEEKLY','MONTHLY') DEFAULT 'WEEKLY',
    `max_members`         INT DEFAULT 12,
    `treasurer_id`        INT NOT NULL,
    `collector_id`        INT DEFAULT NULL,
    `status`              ENUM('PENDING','ACTIVE','COMPLETED','LOCKED') DEFAULT 'PENDING',
    `invite_token`        VARCHAR(32) DEFAULT NULL,
    `invite_active`       TINYINT(1) DEFAULT 0,
    `created_at`          DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at`          DATETIME DEFAULT NULL,
    FOREIGN KEY (`treasurer_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Memberships table ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS `memberships` (
    `id`                INT AUTO_INCREMENT PRIMARY KEY,
    `group_id`          INT NOT NULL,
    `user_id`           INT NOT NULL,
    `rotation_position` INT NOT NULL,
    `is_active`         TINYINT(1) DEFAULT 1,
    `joined_at`         DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`group_id`) REFERENCES `groups_`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`)  REFERENCES `users`(`id`)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Cycles table ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `cycles` (
    `id`                 INT AUTO_INCREMENT PRIMARY KEY,
    `group_id`           INT NOT NULL,
    `cycle_number`       INT NOT NULL,
    `start_date`         DATE DEFAULT NULL,
    `expected_end_date`  DATE DEFAULT NULL,
    `actual_end_date`    DATE DEFAULT NULL,
    `total_rounds`       INT NOT NULL,
    `status`             ENUM('PENDING','ACTIVE','COMPLETED','CANCELLED') DEFAULT 'ACTIVE',
    `started_at`         DATETIME DEFAULT CURRENT_TIMESTAMP,
    `completed_at`       DATETIME DEFAULT NULL,
    FOREIGN KEY (`group_id`) REFERENCES `groups_`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Rounds table ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `rounds` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `cycle_id`     INT NOT NULL,
    `round_number` INT NOT NULL,
    `recipient_id` INT NOT NULL,
    `due_date`     DATE NOT NULL,
    `status`       ENUM('PENDING','OPEN','CLOSED','PAID') DEFAULT 'PENDING',
    `opened_at`    DATETIME DEFAULT NULL,
    `closed_at`    DATETIME DEFAULT NULL,
    `paid_at`      DATETIME DEFAULT NULL,
    FOREIGN KEY (`cycle_id`)     REFERENCES `cycles`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`recipient_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Contributions table ───────────────────────────────────
CREATE TABLE IF NOT EXISTS `contributions` (
    `id`                     INT AUTO_INCREMENT PRIMARY KEY,
    `round_id`               INT NOT NULL,
    `member_id`              INT NOT NULL,
    `amount`                 DECIMAL(10,2) NOT NULL,
    `method`                 ENUM('MOMO','CASH','BANK','USSD') DEFAULT 'MOMO',
    `status`                 ENUM('PENDING','CONFIRMED','FAILED') DEFAULT 'PENDING',
    `momo_reference`         VARCHAR(100) DEFAULT NULL,
    `momo_financial_txn_id`  VARCHAR(100) DEFAULT NULL,
    `confirmed_at`           DATETIME DEFAULT NULL,
    `created_at`             DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`round_id`)  REFERENCES `rounds`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`member_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Payouts table ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `payouts` (
    `id`                     INT AUTO_INCREMENT PRIMARY KEY,
    `round_id`               INT NOT NULL UNIQUE,
    `recipient_id`           INT NOT NULL,
    `amount`                 DECIMAL(10,2) NOT NULL,
    `status`                 ENUM('PENDING','PROCESSING','COMPLETED','FAILED') DEFAULT 'PENDING',
    `momo_reference`         VARCHAR(100) DEFAULT NULL,
    `momo_financial_txn_id`  VARCHAR(100) DEFAULT NULL,
    `processed_at`           DATETIME DEFAULT NULL,
    `created_at`             DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`round_id`)     REFERENCES `rounds`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`recipient_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── MoMo Transactions log ─────────────────────────────────
CREATE TABLE IF NOT EXISTS `momo_transactions` (
    `id`            INT AUTO_INCREMENT PRIMARY KEY,
    `reference_id`  VARCHAR(100) NOT NULL,
    `type`          ENUM('REQUEST_TO_PAY','TRANSFER') NOT NULL,
    `amount`        DECIMAL(10,2) NOT NULL,
    `phone`         VARCHAR(15),
    `external_id`   VARCHAR(100),
    `status`        VARCHAR(50),
    `request`       TEXT,
    `response`      TEXT,
    `created_at`    DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Audit Log ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `audit_log` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`    INT,
    `action`     VARCHAR(100) NOT NULL,
    `details`    TEXT,
    `ip_address` VARCHAR(45),
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── SMS Log ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `sms_log` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `recipient`  VARCHAR(15) NOT NULL,
    `message`    TEXT NOT NULL,
    `status`     ENUM('SENT','FAILED','PENDING') DEFAULT 'PENDING',
    `response`   TEXT,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Default Warnings ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS `default_warnings` (
    `id`            INT AUTO_INCREMENT PRIMARY KEY,
    `member_id`     INT NOT NULL,
    `round_id`      INT NOT NULL,
    `group_id`      INT NOT NULL,
    `warning_level` ENUM('LOW','MEDIUM','HIGH','CRITICAL') DEFAULT 'LOW',
    `reason`        VARCHAR(255),
    `issued_by`     INT,
    `resolved`      TINYINT(1) DEFAULT 0,
    `created_at`    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`member_id`) REFERENCES `users`(`id`)   ON DELETE CASCADE,
    FOREIGN KEY (`round_id`)  REFERENCES `rounds`(`id`)  ON DELETE CASCADE,
    FOREIGN KEY (`group_id`)  REFERENCES `groups_`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Notifications ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `notifications` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`    INT NOT NULL,
    `type`       VARCHAR(50) NOT NULL,
    `title`      VARCHAR(150) NOT NULL,
    `message`    TEXT,
    `link`       VARCHAR(255) DEFAULT NULL,
    `icon`       VARCHAR(50) DEFAULT 'bell',
    `color`      VARCHAR(20) DEFAULT 'blue',
    `is_read`    TINYINT(1) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Default Admin Account ─────────────────────────────────
-- Login: phone=233244000000, password=admin123
INSERT INTO `users` (`phone`, `full_name`, `password`, `role`, `network`, `member_code`) VALUES
('233244000000', 'System Administrator', '$2y$10$rTLQH8gpZmGfqj7w3F.x6.hVuVTQQOaXvWZGqfBxz/HWXq6lJDB7e', 'ADMIN', 'MTN', 'ADM-0001')
ON DUPLICATE KEY UPDATE phone=phone;

SET FOREIGN_KEY_CHECKS=1;
