-- ═══════════════════════════════════════════════════════════
--  SUSU CONNECT — Loans Module
--  Run this in phpMyAdmin on database: susu_group
--  Safe to run multiple times (IF NOT EXISTS)
-- ═══════════════════════════════════════════════════════════

-- Loan applications
CREATE TABLE IF NOT EXISTS loans (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    member_id        INT            NOT NULL,
    group_id         INT            NULL,
    amount_requested DECIMAL(10,2)  NOT NULL,
    amount_approved  DECIMAL(10,2)  NULL,
    interest_rate    DECIMAL(5,2)   DEFAULT 0.00,
    term_months      INT            DEFAULT 1,
    total_repayable  DECIMAL(10,2)  NULL,
    purpose          TEXT           NULL,
    status           ENUM('PENDING','APPROVED','REJECTED','ACTIVE','COMPLETED','DEFAULTED') DEFAULT 'PENDING',
    admin_notes      TEXT           NULL,
    applied_at       DATETIME       DEFAULT CURRENT_TIMESTAMP,
    reviewed_at      DATETIME       NULL,
    reviewed_by      INT            NULL,
    disbursed_at     DATETIME       NULL,
    due_date         DATE           NULL,
    FOREIGN KEY (member_id)   REFERENCES users(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Loan repayments
CREATE TABLE IF NOT EXISTS loan_repayments (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    loan_id         INT            NOT NULL,
    amount          DECIMAL(10,2)  NOT NULL,
    method          ENUM('MOMO','CASH') DEFAULT 'CASH',
    momo_reference  VARCHAR(100)   NULL,
    recorded_by     INT            NULL,
    status          ENUM('PENDING','CONFIRMED','FAILED') DEFAULT 'CONFIRMED',
    notes           TEXT           NULL,
    created_at      DATETIME       DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id)     REFERENCES loans(id),
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
);
