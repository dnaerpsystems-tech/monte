-- =====================================================
-- Petty Cash Management Module - Database Migration Script
-- Version: 1.0
-- Date: April 2026
-- =====================================================

-- Table: 0_petty_cash_accounts
-- Branch petty cash account configuration
CREATE TABLE IF NOT EXISTS `0_petty_cash_accounts` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `loc_code` VARCHAR(5) NOT NULL,
    `pc_gl_account` VARCHAR(15) NOT NULL,
    `pc_name` VARCHAR(60) NOT NULL,
    `max_limit` DECIMAL(14,2) DEFAULT '0',
    `inactive` TINYINT(1) DEFAULT '0',
    `created_by` SMALLINT(6) NOT NULL,
    `created_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `loc_code` (`loc_code`),
    KEY `pc_gl_account` (`pc_gl_account`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Table: 0_petty_cash_issuance
-- Petty cash issuance from Finance to branches
CREATE TABLE IF NOT EXISTS `0_petty_cash_issuance` (
    `issuance_id` INT(11) NOT NULL AUTO_INCREMENT,
    `reference` VARCHAR(60) NOT NULL,
    `loc_code` VARCHAR(5) NOT NULL,
    `issuance_date` DATE NOT NULL,
    `amount` DECIMAL(14,2) NOT NULL,
    `source_bank_account` INT(11) NOT NULL,
    `trans_type` INT(11) DEFAULT NULL,
    `trans_no` INT(11) DEFAULT NULL,
    `memo_` TEXT DEFAULT NULL,
    `issued_by` SMALLINT(6) NOT NULL,
    `issued_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`issuance_id`),
    KEY `reference` (`reference`),
    KEY `loc_code` (`loc_code`),
    KEY `issuance_date` (`issuance_date`),
    KEY `trans_type_no` (`trans_type`, `trans_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Table: 0_petty_cash_expense
-- Expense entry header
CREATE TABLE IF NOT EXISTS `0_petty_cash_expense` (
    `expense_id` INT(11) NOT NULL AUTO_INCREMENT,
    `reference` VARCHAR(60) NOT NULL,
    `loc_code` VARCHAR(5) NOT NULL,
    `expense_date` DATE NOT NULL,
    `total_amount` DECIMAL(14,2) NOT NULL DEFAULT '0',
    `total_tax` DECIMAL(14,2) NOT NULL DEFAULT '0',
    `status` TINYINT(1) NOT NULL DEFAULT '0' COMMENT '0=Draft, 1=Submitted, 2=Approved, 3=Rejected',
    `memo_` TEXT DEFAULT NULL,
    `entered_by` SMALLINT(6) NOT NULL,
    `submitted_date` DATETIME DEFAULT NULL,
    `approved_by` SMALLINT(6) DEFAULT NULL,
    `approved_date` DATETIME DEFAULT NULL,
    `rejected_by` SMALLINT(6) DEFAULT NULL,
    `rejected_date` DATETIME DEFAULT NULL,
    `rejection_reason` TEXT DEFAULT NULL,
    `trans_type` INT(11) DEFAULT NULL,
    `trans_no` INT(11) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`expense_id`),
    KEY `reference` (`reference`),
    KEY `loc_code` (`loc_code`),
    KEY `expense_date` (`expense_date`),
    KEY `status` (`status`),
    KEY `entered_by` (`entered_by`),
    KEY `trans_type_no` (`trans_type`, `trans_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Table: 0_petty_cash_expense_details
-- Individual expense items
CREATE TABLE IF NOT EXISTS `0_petty_cash_expense_details` (
    `detail_id` INT(11) NOT NULL AUTO_INCREMENT,
    `expense_id` INT(11) NOT NULL,
    `expense_gl_account` VARCHAR(15) NOT NULL,
    `description` VARCHAR(200) NOT NULL,
    `amount` DECIMAL(14,2) NOT NULL,
    `tax_type_id` INT(11) DEFAULT NULL,
    `tax_amount` DECIMAL(14,2) DEFAULT '0',
    `invoice_ref` VARCHAR(60) DEFAULT NULL,
    `invoice_date` DATE DEFAULT NULL,
    `dimension_id` INT(11) DEFAULT '0',
    `dimension2_id` INT(11) DEFAULT '0',
    `remarks` TEXT DEFAULT NULL,
    PRIMARY KEY (`detail_id`),
    KEY `expense_id` (`expense_id`),
    KEY `expense_gl_account` (`expense_gl_account`),
    CONSTRAINT `fk_pc_expense_detail` FOREIGN KEY (`expense_id`)
        REFERENCES `0_petty_cash_expense` (`expense_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Table: 0_petty_cash_history
-- Audit trail for all petty cash transactions
CREATE TABLE IF NOT EXISTS `0_petty_cash_history` (
    `history_id` INT(11) NOT NULL AUTO_INCREMENT,
    `trans_type` TINYINT(1) NOT NULL COMMENT '1=Issuance, 2=Expense',
    `trans_id` INT(11) NOT NULL,
    `action` VARCHAR(50) NOT NULL,
    `action_by` SMALLINT(6) NOT NULL,
    `action_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `comments` TEXT DEFAULT NULL,
    `details` TEXT DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    PRIMARY KEY (`history_id`),
    KEY `trans_type_id` (`trans_type`, `trans_id`),
    KEY `action_date` (`action_date`),
    KEY `action_by` (`action_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Add reference line for Petty Cash Issuance (PCI-0001 format)
INSERT INTO `0_reflines` (`trans_type`, `prefix`, `pattern`, `description`, `default`)
VALUES (107, 'PCI', '{0001}', 'Petty Cash Issuance', 1)
ON DUPLICATE KEY UPDATE `description` = 'Petty Cash Issuance';

-- Add reference line for Petty Cash Expense (PCE-0001 format)
INSERT INTO `0_reflines` (`trans_type`, `prefix`, `pattern`, `description`, `default`)
VALUES (108, 'PCE', '{0001}', 'Petty Cash Expense', 1)
ON DUPLICATE KEY UPDATE `description` = 'Petty Cash Expense';

-- =====================================================
-- End of Petty Cash Management Module Migration Script
-- =====================================================
