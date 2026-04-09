-- =====================================================
-- Material Request Module - Database Migration Script
-- Version: 1.0
-- Date: April 2026
-- =====================================================

-- Table: 0_material_request
-- Main header table for material requests
CREATE TABLE IF NOT EXISTS `0_material_request` (
    `request_id` INT(11) NOT NULL AUTO_INCREMENT,
    `reference` VARCHAR(60) NOT NULL DEFAULT '',
    `from_loc` VARCHAR(5) NOT NULL DEFAULT '',
    `to_loc` VARCHAR(5) NOT NULL DEFAULT '',
    `request_date` DATE NOT NULL,
    `required_date` DATE DEFAULT NULL,
    `priority` TINYINT(1) NOT NULL DEFAULT '1' COMMENT '1=Normal, 2=Urgent, 3=Critical',
    `status` TINYINT(1) NOT NULL DEFAULT '0' COMMENT '0=Draft, 1=Submitted, 2=Pending Approval, 3=Approved, 4=Partially Fulfilled, 5=Completed, 6=Rejected',
    `requested_by` SMALLINT(6) NOT NULL,
    `approved_by` SMALLINT(6) DEFAULT NULL,
    `approved_date` DATETIME DEFAULT NULL,
    `rejected_by` SMALLINT(6) DEFAULT NULL,
    `rejected_date` DATETIME DEFAULT NULL,
    `rejection_reason` TEXT DEFAULT NULL,
    `memo_` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`request_id`),
    KEY `reference` (`reference`),
    KEY `from_loc` (`from_loc`),
    KEY `to_loc` (`to_loc`),
    KEY `status` (`status`),
    KEY `request_date` (`request_date`),
    KEY `requested_by` (`requested_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Table: 0_material_request_details
-- Line items for each material request
CREATE TABLE IF NOT EXISTS `0_material_request_details` (
    `detail_id` INT(11) NOT NULL AUTO_INCREMENT,
    `request_id` INT(11) NOT NULL,
    `stock_id` VARCHAR(20) NOT NULL DEFAULT '',
    `description` VARCHAR(200) DEFAULT NULL,
    `quantity_requested` DOUBLE NOT NULL DEFAULT '0',
    `quantity_transferred` DOUBLE NOT NULL DEFAULT '0',
    `quantity_ordered` DOUBLE NOT NULL DEFAULT '0',
    `unit` VARCHAR(20) DEFAULT NULL,
    `remarks` VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (`detail_id`),
    KEY `request_id` (`request_id`),
    KEY `stock_id` (`stock_id`),
    CONSTRAINT `fk_mr_detail` FOREIGN KEY (`request_id`)
        REFERENCES `0_material_request` (`request_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Table: 0_material_request_processing
-- Tracks transfers and POs created from material requests
CREATE TABLE IF NOT EXISTS `0_material_request_processing` (
    `processing_id` INT(11) NOT NULL AUTO_INCREMENT,
    `request_id` INT(11) NOT NULL,
    `detail_id` INT(11) NOT NULL,
    `trans_type` INT(11) NOT NULL COMMENT '16=ST_LOCTRANSFER, 18=ST_PURCHORDER',
    `trans_no` INT(11) NOT NULL,
    `from_loc` VARCHAR(5) DEFAULT NULL COMMENT 'For transfers - source location',
    `supplier_id` INT(11) DEFAULT NULL COMMENT 'For POs - supplier',
    `quantity` DOUBLE NOT NULL,
    `processed_by` SMALLINT(6) NOT NULL,
    `processed_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`processing_id`),
    KEY `request_id` (`request_id`),
    KEY `detail_id` (`detail_id`),
    KEY `trans_type_no` (`trans_type`, `trans_no`),
    CONSTRAINT `fk_mr_processing` FOREIGN KEY (`request_id`)
        REFERENCES `0_material_request` (`request_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Table: 0_material_request_history
-- Audit trail for all actions on material requests
CREATE TABLE IF NOT EXISTS `0_material_request_history` (
    `history_id` INT(11) NOT NULL AUTO_INCREMENT,
    `request_id` INT(11) NOT NULL,
    `action` VARCHAR(50) NOT NULL COMMENT 'created, edited, submitted, approved, rejected, transferred, ordered, completed',
    `action_by` SMALLINT(6) NOT NULL,
    `action_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `comments` TEXT DEFAULT NULL,
    `details` TEXT DEFAULT NULL COMMENT 'JSON: additional action details',
    PRIMARY KEY (`history_id`),
    KEY `request_id` (`request_id`),
    KEY `action_date` (`action_date`),
    CONSTRAINT `fk_mr_history` FOREIGN KEY (`request_id`)
        REFERENCES `0_material_request` (`request_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Table: 0_approval_loc_setup
-- Maps security roles to allowed destination locations for Material Requests
CREATE TABLE IF NOT EXISTS `0_approval_loc_setup` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `role_id` VARCHAR(20) NOT NULL DEFAULT '',
    `loc_code` VARCHAR(20) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `role_loc` (`role_id`, `loc_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Add reference line for Material Request (MR-0001 format)
INSERT INTO `0_reflines` (`trans_type`, `prefix`, `pattern`, `description`, `default`)
VALUES (106, 'MR', '{0001}', 'Material Request', 1)
ON DUPLICATE KEY UPDATE `description` = 'Material Request';

-- =====================================================
-- End of Material Request Module Migration Script
-- =====================================================
