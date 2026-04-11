# Petty Cash Management Module - Deep Analysis & Implementation Plan

## Document Information

| Item | Value |
|------|-------|
| **Document Version** | 1.0 |
| **Date** | April 2026 |
| **Status** | Awaiting Approval |
| **Project** | Monterose ERP System |

---

## Executive Summary

This document provides a comprehensive analysis of the existing Monterose ERP codebase and presents a detailed implementation plan for the **Petty Cash Management Module**. The module will enable branch-level petty cash management with proper GL integration, tax handling, approval workflows, and audit trails.

---

## Part 1: Codebase Analysis

### 1.1 Existing System Architecture

The Monterose ERP system is built on the FrontAccounting framework with the following key characteristics:

| Component | Technology/Pattern |
|-----------|-------------------|
| **Language** | PHP 7.x+ |
| **Database** | MySQL/MariaDB |
| **Table Prefix** | `0_` (configurable) |
| **Session Management** | PHP Sessions |
| **UI Framework** | Custom + Bootstrap |
| **Reporting** | TCPDF for PDF, PHPExcel for Excel |

### 1.2 Transaction Type System

Located in: `includes/types.inc`

```php
// Current transaction types used:
define('ST_JOURNAL', 0);
define('ST_BANKPAYMENT', 1);
define('ST_BANKDEPOSIT', 2);
define('ST_BANKTRANSFER', 4);
// ... other types ...
define('ST_MATERIALREQUEST', 106);
```

**Recommendation**: We will add new transaction types:
- `ST_PETTYCASH_ISSUANCE` (107) - For petty cash issuances
- `ST_PETTYCASH_EXPENSE` (108) - For petty cash expense entries

### 1.3 Security/Access Control System

Located in: `includes/access_levels.inc`

The system uses a two-level security model:
- **Security Sections** (SS_*): Group related functions (e.g., SS_GL for Banking & GL)
- **Security Areas** (SA_*): Individual permissions within sections

```php
// Example structure:
define('SS_GL', 62 << 8);    // Banking & GL transactions section
$security_areas = array(
    'SA_PAYMENT' => array(SS_GL | 4, _("Bank payments")),
    'SA_DEPOSIT' => array(SS_GL | 5, _("Bank deposits")),
    // ...
);
```

**Recommendation**: Create new security section `SS_PETTYCASH` with areas:
- `SA_PETTYCASH_SETUP` - Setup branch petty cash accounts
- `SA_PETTYCASH_ISSUANCE` - Issue petty cash (Finance only)
- `SA_PETTYCASH_EXPENSE` - Enter expenses (Branch users)
- `SA_PETTYCASH_VIEW` - View own branch petty cash
- `SA_PETTYCASH_APPROVE` - Approve expenses (Finance/Admin)
- `SA_PETTYCASH_REPORT` - Access reports

### 1.4 Location/Branch System

Located in: `inventory/includes/db/items_locations_db.inc`

The existing `0_locations` table can represent branches:

```sql
-- Existing table structure:
CREATE TABLE `0_locations` (
    `loc_code` VARCHAR(5) NOT NULL,
    `location_name` VARCHAR(60) NOT NULL,
    `delivery_address` TINYTEXT,
    `phone`, `phone2`, `fax`, `email`, `contact`,
    `fixed_asset` TINYINT(1) DEFAULT '0',
    `inactive` TINYINT(1) DEFAULT '0',
    PRIMARY KEY (`loc_code`)
);
```

### 1.5 Location-Based Access Control

Located in: `admin/db/approval_loc_settings_db.inc`

The `0_approval_loc_setup` table maps security roles to locations:

```sql
CREATE TABLE `0_approval_loc_setup` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `role_id` VARCHAR(20) NOT NULL,
    `loc_code` VARCHAR(20) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `role_loc` (`role_id`, `loc_code`)
);
```

Key functions:
- `get_approval_locations_with_role($role_id)` - Get locations for a role
- `get_users_for_location($loc_code)` - Get users who have access to a location

**This system is perfect for restricting branch users to their own petty cash.**

### 1.6 GL Integration System

#### 1.6.1 Journal Entry System
Located in: `gl/includes/db/gl_journal.inc`

```php
function write_journal_entries(&$cart) {
    // Handles the complete journal entry workflow:
    // 1. Begins transaction
    // 2. Voids existing entry if modifying
    // 3. Gets next transaction number
    // 4. Writes GL lines via $cart->write_gl()
    // 5. Adds journal header
    // 6. Saves reference
    // 7. Adds comments and audit trail
    // 8. Commits transaction
}
```

#### 1.6.2 GL Transaction Writing
Located in: `gl/includes/gl_db.inc`

The system uses a "cart" pattern for GL transactions:
- `items_cart` class holds transaction lines
- Each line has: GL account, amount, dimension, memo
- `write_gl()` method posts all lines to `0_gl_trans`

```sql
-- GL Transaction table:
CREATE TABLE `0_gl_trans` (
    `counter` INT(11) AUTO_INCREMENT,
    `type` SMALLINT(6) NOT NULL,
    `type_no` INT(11) NOT NULL,
    `tran_date` DATE NOT NULL,
    `account` VARCHAR(15) NOT NULL,
    `memo_` TINYTEXT,
    `amount` DOUBLE NOT NULL,
    `dimension_id` INT(11) DEFAULT '0',
    `dimension2_id` INT(11) DEFAULT '0',
    `person_type_id` INT(11),
    `person_id` TINYTEXT,
    PRIMARY KEY (`counter`)
);
```

### 1.7 Approval Workflow System

Located in: `includes/db/approval_db.inc`

The system supports multi-level approval:

```sql
-- Approval rules table:
CREATE TABLE `0_approval_rules` (
    `id` INT(11) AUTO_INCREMENT,
    `trans_type` INT(11) NOT NULL,
    `role_id` INT(11) NOT NULL,
    `approval_level` INT(11) NOT NULL,
    PRIMARY KEY (`id`)
);

-- Approval history (audit trail):
CREATE TABLE `0_approval_history` (
    `history_id` INT(11) AUTO_INCREMENT,
    `approval_trans_id` INT(11) NOT NULL,
    `user_id` INT(11) NOT NULL,
    `level` INT(11) DEFAULT '0',
    `comments` TEXT,
    `rejected` TINYINT(1) DEFAULT '0',
    `edited` TINYINT(1) DEFAULT '0',
    `stamp` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`history_id`)
);

-- Draft transactions awaiting approval:
CREATE TABLE `0_approval_trans` (
    `id` INT(11) AUTO_INCREMENT,
    `trans_type` INT(11) NOT NULL,
    `user_id` INT(11) NOT NULL,
    `created_date` DATE NOT NULL,
    `transaction` LONGTEXT NOT NULL,  -- Serialized transaction data
    `inactive` TINYINT(1) DEFAULT '0',
    PRIMARY KEY (`id`)
);
```

Key functions:
- `save_transaction()` - Save draft for approval
- `approve_transaction()` - Record approval
- `reject_transaction()` - Record rejection with reason
- `get_final_approval_level()` - Get required approval level
- `get_role_approval_level()` - Get user's approval level

### 1.8 Tax System

Located in: `taxes/tax_calc.inc`

```php
// Tax calculation functions:
function get_tax_free_price_for_item($stock_id, $price, $tax_group, $tax_included);
function get_full_price_for_item($stock_id, $price, $tax_group, $tax_included);
function get_taxes_for_item($stock_id, $tax_group_items_array);
function get_tax_for_items($items, $prices, $shipping, $tax_group, $tax_included);
```

Tax tables:
- `0_tax_types` - Tax type definitions (VAT 15%, etc.)
- `0_tax_groups` - Groups of tax types
- `0_item_tax_types` - Item-specific tax settings

**For petty cash expenses, we'll allow manual tax entry per expense line.**

### 1.9 Attachment System

Located in: `admin/db/attachments_db.inc`

```sql
CREATE TABLE `0_attachments` (
    `id` INT(11) AUTO_INCREMENT,
    `type_no` INT(11) NOT NULL,        -- Transaction type
    `trans_no` INT(11) NOT NULL,        -- Transaction number
    `draft_type` INT(11) DEFAULT '-1',
    `description` VARCHAR(60),
    `filename` VARCHAR(60) NOT NULL,
    `unique_name` VARCHAR(60) NOT NULL,
    `filesize` INT(11) NOT NULL,
    `filetype` VARCHAR(60) NOT NULL,
    `tran_date` DATE NOT NULL,
    PRIMARY KEY (`id`)
);
```

Attachments are stored in: `company/X/attachments/`

Key functions:
- `add_attachment()` - Add new attachment
- `get_attachment_string()` - Get attachment display HTML
- `has_attachment()` - Check if transaction has attachments

### 1.10 Notification System

Located in: `reporting/includes/class.smtp.inc`

The `SmtpMailer` class handles email notifications:

```php
$mailer = new SmtpMailer(true);
$mailer->add_to_address($email, $name);
$mailer->add_attachments($file_path, $filename);
$mailer->send($subject, $html_body);
```

Material Request module shows excellent implementation pattern in:
`purchasing/includes/material_request_notification.inc`

### 1.11 Reference Number System

Table: `0_reflines`

```sql
CREATE TABLE `0_reflines` (
    `id` INT(11) AUTO_INCREMENT,
    `trans_type` INT(11) NOT NULL,
    `prefix` VARCHAR(5),
    `pattern` VARCHAR(35) NOT NULL,
    `description` VARCHAR(60),
    `default` TINYINT(1) DEFAULT '0',
    PRIMARY KEY (`id`)
);
```

Functions in `includes/references.inc`:
- `$Refs->get_next($trans_type)` - Get next reference number

---

## Part 2: Implementation Plan

### 2.1 Module Overview

The Petty Cash Management module will consist of:

| Component | Description |
|-----------|-------------|
| **Branch Petty Cash Setup** | Configure GL accounts per branch |
| **Petty Cash Issuance** | Finance issues cash to branches (JV created) |
| **Expense Entry** | Branch users record expenses with tax & attachments |
| **Approval Workflow** | Finance approves expenses (GL posted on approval) |
| **Reports** | Branch balance, expense reports, audit trail |

### 2.2 Database Schema

#### 2.2.1 New Transaction Types

```php
// Add to includes/types.inc
define('ST_PETTYCASH_ISSUANCE', 107);
define('ST_PETTYCASH_EXPENSE', 108);
```

#### 2.2.2 New Tables

##### Table: `0_petty_cash_accounts`
Branch petty cash account configuration

```sql
CREATE TABLE IF NOT EXISTS `0_petty_cash_accounts` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `loc_code` VARCHAR(5) NOT NULL,              -- Branch/location
    `pc_gl_account` VARCHAR(15) NOT NULL,        -- Petty Cash GL Account for this branch
    `pc_name` VARCHAR(60) NOT NULL,              -- Display name (e.g., "Branch 1 Petty Cash")
    `max_limit` DECIMAL(14,2) DEFAULT '0',       -- Optional max balance limit
    `inactive` TINYINT(1) DEFAULT '0',
    `created_by` SMALLINT(6) NOT NULL,
    `created_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `loc_code` (`loc_code`),
    KEY `pc_gl_account` (`pc_gl_account`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

##### Table: `0_petty_cash_issuance`
Petty cash issuance from Finance to branches

```sql
CREATE TABLE IF NOT EXISTS `0_petty_cash_issuance` (
    `issuance_id` INT(11) NOT NULL AUTO_INCREMENT,
    `reference` VARCHAR(60) NOT NULL,
    `loc_code` VARCHAR(5) NOT NULL,              -- Destination branch
    `issuance_date` DATE NOT NULL,
    `amount` DECIMAL(14,2) NOT NULL,
    `source_bank_account` INT(11) NOT NULL,      -- Bank account ID (0_bank_accounts.id)
    `journal_trans_no` INT(11) DEFAULT NULL,     -- Link to journal entry created
    `memo_` TEXT DEFAULT NULL,
    `issued_by` SMALLINT(6) NOT NULL,
    `issued_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`issuance_id`),
    KEY `reference` (`reference`),
    KEY `loc_code` (`loc_code`),
    KEY `issuance_date` (`issuance_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

##### Table: `0_petty_cash_expense`
Expense entry header

```sql
CREATE TABLE IF NOT EXISTS `0_petty_cash_expense` (
    `expense_id` INT(11) NOT NULL AUTO_INCREMENT,
    `reference` VARCHAR(60) NOT NULL,
    `loc_code` VARCHAR(5) NOT NULL,              -- Branch
    `expense_date` DATE NOT NULL,
    `total_amount` DECIMAL(14,2) NOT NULL DEFAULT '0',
    `total_tax` DECIMAL(14,2) NOT NULL DEFAULT '0',
    `status` TINYINT(1) NOT NULL DEFAULT '0',    -- 0=Draft, 1=Submitted, 2=Approved, 3=Rejected
    `memo_` TEXT DEFAULT NULL,
    `entered_by` SMALLINT(6) NOT NULL,
    `submitted_date` DATETIME DEFAULT NULL,
    `approved_by` SMALLINT(6) DEFAULT NULL,
    `approved_date` DATETIME DEFAULT NULL,
    `rejected_by` SMALLINT(6) DEFAULT NULL,
    `rejected_date` DATETIME DEFAULT NULL,
    `rejection_reason` TEXT DEFAULT NULL,
    `journal_trans_no` INT(11) DEFAULT NULL,     -- Link to GL journal (created on approval)
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`expense_id`),
    KEY `reference` (`reference`),
    KEY `loc_code` (`loc_code`),
    KEY `expense_date` (`expense_date`),
    KEY `status` (`status`),
    KEY `entered_by` (`entered_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

##### Table: `0_petty_cash_expense_details`
Individual expense items

```sql
CREATE TABLE IF NOT EXISTS `0_petty_cash_expense_details` (
    `detail_id` INT(11) NOT NULL AUTO_INCREMENT,
    `expense_id` INT(11) NOT NULL,
    `expense_gl_account` VARCHAR(15) NOT NULL,   -- Expense GL Account
    `description` VARCHAR(200) NOT NULL,         -- Expense description
    `amount` DECIMAL(14,2) NOT NULL,             -- Net amount
    `tax_type_id` INT(11) DEFAULT NULL,          -- Tax type (from 0_tax_types)
    `tax_amount` DECIMAL(14,2) DEFAULT '0',      -- Tax amount
    `invoice_ref` VARCHAR(60) DEFAULT NULL,      -- Invoice/receipt reference
    `invoice_date` DATE DEFAULT NULL,
    `remarks` TEXT DEFAULT NULL,
    PRIMARY KEY (`detail_id`),
    KEY `expense_id` (`expense_id`),
    KEY `expense_gl_account` (`expense_gl_account`),
    CONSTRAINT `fk_pc_expense_detail` FOREIGN KEY (`expense_id`)
        REFERENCES `0_petty_cash_expense` (`expense_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

##### Table: `0_petty_cash_history`
Audit trail

```sql
CREATE TABLE IF NOT EXISTS `0_petty_cash_history` (
    `history_id` INT(11) NOT NULL AUTO_INCREMENT,
    `trans_type` TINYINT(1) NOT NULL,            -- 1=Issuance, 2=Expense
    `trans_id` INT(11) NOT NULL,                 -- issuance_id or expense_id
    `action` VARCHAR(50) NOT NULL,               -- created, submitted, approved, rejected, etc.
    `action_by` SMALLINT(6) NOT NULL,
    `action_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `comments` TEXT DEFAULT NULL,
    `details` TEXT DEFAULT NULL,                 -- JSON for additional info
    `ip_address` VARCHAR(45) DEFAULT NULL,
    PRIMARY KEY (`history_id`),
    KEY `trans_type_id` (`trans_type`, `trans_id`),
    KEY `action_date` (`action_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

#### 2.2.3 Reference Lines

```sql
-- Petty Cash Issuance reference (PCI-0001)
INSERT INTO `0_reflines` (`trans_type`, `prefix`, `pattern`, `description`, `default`)
VALUES (107, 'PCI', '{0001}', 'Petty Cash Issuance', 1);

-- Petty Cash Expense reference (PCE-0001)
INSERT INTO `0_reflines` (`trans_type`, `prefix`, `pattern`, `description`, `default`)
VALUES (108, 'PCE', '{0001}', 'Petty Cash Expense', 1);
```

### 2.3 Security Areas

Add to `includes/access_levels.inc`:

```php
// Petty Cash Section
define('SS_PETTYCASH', 81 << 8);

// Add to $security_sections array:
SS_PETTYCASH => _("Petty Cash Management"),

// Add to $security_areas array:
'SA_PETTYCASH_SETUP' => array(SS_PETTYCASH | 1, _("Petty Cash Setup")),
'SA_PETTYCASH_ISSUANCE' => array(SS_PETTYCASH | 2, _("Petty Cash Issuance")),
'SA_PETTYCASH_EXPENSE' => array(SS_PETTYCASH | 3, _("Petty Cash Expense Entry")),
'SA_PETTYCASH_VIEW' => array(SS_PETTYCASH | 4, _("Petty Cash Inquiry")),
'SA_PETTYCASH_APPROVE' => array(SS_PETTYCASH | 5, _("Petty Cash Approval")),
'SA_PETTYCASH_REPORT' => array(SS_PETTYCASH | 6, _("Petty Cash Reports")),
```

### 2.4 System Names

Add to `includes/sysnames.inc`:

```php
// In $systypes_array:
ST_PETTYCASH_ISSUANCE => _("Petty Cash Issuance"),
ST_PETTYCASH_EXPENSE => _("Petty Cash Expense"),

// In $type_shortcuts:
ST_PETTYCASH_ISSUANCE => _("PCI"),
ST_PETTYCASH_EXPENSE => _("PCE"),
```

### 2.5 File Structure

```
gl/
├── pettycash/
│   ├── index.php
│   ├── pc_setup.php                    # Branch PC account setup
│   ├── pc_issuance.php                 # Issue petty cash to branch
│   ├── pc_expense_entry.php            # Enter expenses
│   ├── includes/
│   │   ├── db/
│   │   │   └── pettycash_db.inc        # Database functions
│   │   ├── pettycash_class.inc         # Cart class for expenses
│   │   ├── pettycash_ui.inc            # UI helper functions
│   │   └── pettycash_notification.inc  # Email notifications
│   ├── inquiry/
│   │   ├── pc_balance_inquiry.php      # Branch balance inquiry
│   │   ├── pc_expense_inquiry.php      # Expense transactions list
│   │   └── pc_approval_inquiry.php     # Pending approvals
│   └── view/
│       ├── view_issuance.php           # View issuance details
│       └── view_expense.php            # View expense details

reporting/
├── rep901.php                          # Branch Petty Cash Balance Report
├── rep902.php                          # Expense Category Report
├── rep903.php                          # Tax Report (PC Expenses)
├── rep904.php                          # Issuance vs Utilization Report
└── rep905.php                          # Petty Cash Audit Trail Report

sql/
└── petty_cash_tables.sql               # Migration script
```

### 2.6 Accounting Entries

#### 2.6.1 Petty Cash Issuance

When Finance issues petty cash to a branch:

| Account | Debit | Credit |
|---------|-------|--------|
| Petty Cash - Branch X | 5,000 | |
| Cash/Bank Account | | 5,000 |

```php
// Journal entry created automatically:
// Dr: Branch Petty Cash GL Account
// Cr: Source Bank Account (selected by Finance)
```

#### 2.6.2 Expense Entry (On Approval)

When expense is approved, GL posting occurs:

Example: Uber expense 100 SAR + 15% VAT

| Account | Debit | Credit |
|---------|-------|--------|
| Transportation Expense | 100.00 | |
| VAT Input (Tax Payable) | 15.00 | |
| Petty Cash - Branch X | | 115.00 |

```php
// Journal entry created on approval:
// Dr: Expense GL Account(s)
// Dr: Tax Payable Account (if tax applied)
// Cr: Branch Petty Cash GL Account
```

### 2.7 Workflow Diagrams

#### 2.7.1 Petty Cash Issuance Flow

```
┌─────────────┐     ┌──────────────┐     ┌─────────────────┐
│   Finance   │────▶│  Enter       │────▶│  Auto-Generate  │
│   User      │     │  Issuance    │     │  Journal Entry  │
└─────────────┘     └──────────────┘     └────────┬────────┘
                                                  │
                                                  ▼
                    ┌──────────────────────────────────────┐
                    │  Branch Petty Cash Balance Increases │
                    └──────────────────────────────────────┘
```

#### 2.7.2 Expense Entry & Approval Flow

```
┌───────────────┐
│  Branch User  │
└───────┬───────┘
        │
        ▼
┌───────────────────────┐
│  Create Expense Entry │
│  - Add items          │
│  - Add tax per item   │
│  - Upload attachments │
└───────────┬───────────┘
        │
        ▼
┌──────────────────┐    ┌─────────────────┐
│  Save as Draft   │───▶│  Can edit/delete│
│     (Status 0)   │    └─────────────────┘
└────────┬─────────┘
         │ Submit
         ▼
┌──────────────────┐
│    Submitted     │──────────────────────────┐
│    (Status 1)    │                          │
└────────┬─────────┘                          │
         │                                    │
         ▼                                    │
┌──────────────────┐                          │
│ Finance Reviews  │                          │
│ (Sees attachments│                          │
│  and details)    │                          │
└────────┬─────────┘                          │
         │                                    │
    ┌────┴────┐                               │
    ▼         ▼                               │
┌────────┐  ┌──────────────┐                  │
│ Approve│  │    Reject    │                  │
└───┬────┘  │  (with reason)│                  │
    │       └──────┬───────┘                  │
    │              │                          │
    ▼              ▼                          │
┌──────────────────┐  ┌─────────────────┐    │
│ Auto-Create JV   │  │ Notify Requester│    │
│ Post to GL       │  │ (Status 3)      │    │
│ PC Balance ↓     │  └─────────────────┘    │
│ (Status 2)       │                         │
└────────┬─────────┘                         │
         │                                    │
         ▼                                    │
┌────────────────────┐                        │
│ Notify Requester   │                        │
│ via Email          │◀───────────────────────┘
└────────────────────┘
```

### 2.8 User Interface Mockups

#### 2.8.1 Branch Petty Cash Setup Screen

```
┌──────────────────────────────────────────────────────────────────────────┐
│ PETTY CASH ACCOUNT SETUP                                                 │
├──────────────────────────────────────────────────────────────────────────┤
│                                                                          │
│  Branch/Location:     [Select Branch ▼]                                  │
│                                                                          │
│  Petty Cash GL Acct:  [Select GL Account ▼]  (e.g., 1120 - Petty Cash)  │
│                                                                          │
│  Display Name:        [Branch 1 Petty Cash__________________________]   │
│                                                                          │
│  Maximum Limit:       [5,000.00_______] (Optional)                       │
│                                                                          │
│  [Save] [Cancel]                                                         │
│                                                                          │
├──────────────────────────────────────────────────────────────────────────┤
│ EXISTING BRANCH PETTY CASH ACCOUNTS                                      │
├──────────────────────────────────────────────────────────────────────────┤
│ Branch      │ GL Account  │ Name                    │ Limit    │ Action │
├─────────────┼─────────────┼─────────────────────────┼──────────┼────────┤
│ BRANCH01    │ 1120-001    │ Branch 1 Petty Cash     │ 5,000    │ [Edit] │
│ BRANCH02    │ 1120-002    │ Branch 2 Petty Cash     │ 3,000    │ [Edit] │
│ BRANCH03    │ 1120-003    │ Branch 3 Petty Cash     │ 5,000    │ [Edit] │
└─────────────┴─────────────┴─────────────────────────┴──────────┴────────┘
```

#### 2.8.2 Petty Cash Issuance Screen

```
┌──────────────────────────────────────────────────────────────────────────┐
│ PETTY CASH ISSUANCE                                                      │
├──────────────────────────────────────────────────────────────────────────┤
│                                                                          │
│  Reference:           PCI-0001 (Auto-generated)                          │
│                                                                          │
│  Date:                [11/04/2026  📅]                                    │
│                                                                          │
│  Branch:              [Select Branch ▼]                                  │
│                       Current Balance: SAR 1,250.00                      │
│                                                                          │
│  Amount to Issue:     [3,000.00_______]                                  │
│                                                                          │
│  From Bank Account:   [Main Cash Account ▼]                              │
│                                                                          │
│  Memo:                [Monthly petty cash replenishment____________]     │
│                                                                          │
│  [Issue Petty Cash]                                                      │
│                                                                          │
│  ⚠️ This will create a Journal Entry:                                    │
│     Dr: Branch X Petty Cash (1120-001)    3,000.00                       │
│     Cr: Main Cash Account (1100)                      3,000.00           │
│                                                                          │
└──────────────────────────────────────────────────────────────────────────┘
```

#### 2.8.3 Expense Entry Screen (Branch User)

```
┌──────────────────────────────────────────────────────────────────────────┐
│ PETTY CASH EXPENSE ENTRY                                      [Branch 1] │
├──────────────────────────────────────────────────────────────────────────┤
│                                                                          │
│  Reference:           PCE-0015                    Status: DRAFT          │
│  Date:                [11/04/2026  📅]                                    │
│  Branch Balance:      SAR 4,250.00                                       │
│                                                                          │
├──────────────────────────────────────────────────────────────────────────┤
│ EXPENSE ITEMS                                                            │
├──────────────────────────────────────────────────────────────────────────┤
│                                                                          │
│  GL Account:      [6100 - Transportation Expense ▼]                      │
│  Description:     [Uber ride to client meeting____________________]      │
│  Amount (Net):    [100.00_____]                                          │
│  Tax Type:        [VAT 15% ▼]     Tax Amount: [15.00] (auto-calc)        │
│  Invoice Ref:     [INV-12345____]                                        │
│  Invoice Date:    [10/04/2026 📅]                                         │
│  Remarks:         [Meeting with ABC Company_______________________]      │
│                                                                          │
│  [Add Item]                                                              │
│                                                                          │
├──────────────────────────────────────────────────────────────────────────┤
│ ITEMS LIST                                                               │
├──────┬────────────────────────┬──────────────┬────────┬────────┬─────────┤
│ #    │ Description            │ GL Account   │ Net    │ Tax    │ Action  │
├──────┼────────────────────────┼──────────────┼────────┼────────┼─────────┤
│ 1    │ Uber to client meet    │ 6100         │ 100.00 │ 15.00  │ [X]     │
│ 2    │ Office supplies        │ 6200         │ 250.00 │ 37.50  │ [X]     │
│ 3    │ Postage stamps         │ 6300         │ 50.00  │ 0.00   │ [X]     │
├──────┴────────────────────────┴──────────────┼────────┼────────┼─────────┤
│                                        TOTAL │ 400.00 │ 52.50  │ 452.50  │
└──────────────────────────────────────────────┴────────┴────────┴─────────┘
│                                                                          │
│  Memo:           [Weekly expenses for Branch 1_____________________]     │
│                                                                          │
│  Attachments:    [Choose File] (PDF, JPG, PNG supported)                │
│                  📎 receipt_uber.jpg (45 KB)                             │
│                  📎 invoice_supplies.pdf (120 KB)                        │
│                                                                          │
│  [Save Draft]  [Submit for Approval]                                     │
│                                                                          │
└──────────────────────────────────────────────────────────────────────────┘
```

#### 2.8.4 Approval Inquiry Screen (Finance)

```
┌──────────────────────────────────────────────────────────────────────────┐
│ PETTY CASH EXPENSES - PENDING APPROVAL                                   │
├──────────────────────────────────────────────────────────────────────────┤
│                                                                          │
│  From Date: [01/04/2026 📅]  To Date: [11/04/2026 📅]                     │
│  Branch: [All ▼]           Status: [Submitted ▼]          [Search]      │
│                                                                          │
├─────────┬────────────┬──────────┬────────────┬────────────┬──────────────┤
│ Ref     │ Branch     │ Date     │ Amount     │ Entered By │ Actions      │
├─────────┼────────────┼──────────┼────────────┼────────────┼──────────────┤
│ PCE-015 │ Branch 1   │ 11/04/26 │ SAR 452.50 │ John Doe   │[View][✓][✗]  │
│ PCE-014 │ Branch 3   │ 10/04/26 │ SAR 890.00 │ Jane Smith │[View][✓][✗]  │
│ PCE-013 │ Branch 2   │ 09/04/26 │ SAR 125.00 │ Bob Wilson │[View][✓][✗]  │
└─────────┴────────────┴──────────┴────────────┴────────────┴──────────────┘
```

### 2.9 Reports Specification

#### Report 901: Branch Petty Cash Balance Report

**Parameters:**
- As of Date
- Branch (All or specific)

**Output:**
| Branch | GL Account | Opening Balance | Issued | Expenses | Closing Balance |
|--------|------------|-----------------|--------|----------|-----------------|
| Branch 1 | 1120-001 | 1,250.00 | 3,000.00 | 1,500.00 | 2,750.00 |
| Branch 2 | 1120-002 | 800.00 | 2,000.00 | 1,200.00 | 1,600.00 |
| **Total** | | **2,050.00** | **5,000.00** | **2,700.00** | **4,350.00** |

#### Report 902: Expense Category Report

**Parameters:**
- Date Range
- Branch
- Expense GL Account Category

**Output:**
| Category | Branch 1 | Branch 2 | Branch 3 | Total |
|----------|----------|----------|----------|-------|
| Transportation | 500.00 | 300.00 | 450.00 | 1,250.00 |
| Office Supplies | 250.00 | 400.00 | 200.00 | 850.00 |
| Postage | 50.00 | 75.00 | 30.00 | 155.00 |
| **Total** | **800.00** | **775.00** | **680.00** | **2,255.00** |

#### Report 903: Tax Included Report

**Parameters:**
- Date Range
- Branch
- Tax Type

**Output:**
| Reference | Date | Branch | Net Amount | Tax Type | Tax Amount | Total |
|-----------|------|--------|------------|----------|------------|-------|
| PCE-015 | 11/04 | Branch 1 | 400.00 | VAT 15% | 52.50 | 452.50 |
| PCE-014 | 10/04 | Branch 3 | 773.91 | VAT 15% | 116.09 | 890.00 |

#### Report 904: Issuance vs Utilization Report

**Parameters:**
- Date Range
- Branch

**Output:**
| Branch | Total Issued | Total Utilized | Balance | Utilization % |
|--------|--------------|----------------|---------|---------------|
| Branch 1 | 10,000.00 | 7,250.00 | 2,750.00 | 72.5% |
| Branch 2 | 8,000.00 | 6,400.00 | 1,600.00 | 80.0% |

#### Report 905: Audit Trail Report

**Parameters:**
- Date Range
- Branch
- Transaction Type (Issuance/Expense)
- User

**Output:**
| Date/Time | User | Branch | Action | Reference | Details |
|-----------|------|--------|--------|-----------|---------|
| 11/04 10:30 | John | Branch 1 | Created | PCE-015 | Expense entry |
| 11/04 10:35 | John | Branch 1 | Submitted | PCE-015 | For approval |
| 11/04 11:00 | Admin | Branch 1 | Approved | PCE-015 | JV #1234 created |

---

## Part 3: Implementation Phases

### Phase 1: Core Infrastructure (Week 1)

- [ ] Create SQL migration script (`sql/petty_cash_tables.sql`)
- [ ] Add transaction types to `includes/types.inc`
- [ ] Add system names to `includes/sysnames.inc`
- [ ] Add security areas to `includes/access_levels.inc`
- [ ] Add reference lines for PCI and PCE
- [ ] Create directory structure under `gl/pettycash/`
- [ ] Create `pettycash_db.inc` with basic CRUD functions

### Phase 2: Branch Petty Cash Setup (Week 2)

- [ ] Create `pc_setup.php` - Branch PC account configuration
- [ ] Link branches to GL accounts
- [ ] Validation: prevent duplicate branch assignments
- [ ] Admin UI for managing branch PC accounts

### Phase 3: Petty Cash Issuance (Week 3)

- [ ] Create `pc_issuance.php` - Issuance entry form
- [ ] Automatic Journal Entry creation on issuance
- [ ] Update branch balance tracking
- [ ] View issuance history
- [ ] Notification to branch on issuance

### Phase 4: Expense Entry (Week 4)

- [ ] Create `pc_expense_entry.php` - Expense entry form
- [ ] Create `pettycash_class.inc` - Cart class for expense items
- [ ] Implement tax calculation per line item
- [ ] Attachment upload functionality
- [ ] Draft save/load functionality
- [ ] Branch-level access restriction (users see only their branch)

### Phase 5: Approval Workflow (Week 5)

- [ ] Create `pc_approval_inquiry.php` - Pending approvals list
- [ ] Implement approve/reject actions
- [ ] Rejection with reason
- [ ] Email notifications for all status changes
- [ ] Audit trail logging

### Phase 6: GL Posting & Tax Handling (Week 6)

- [ ] Auto-create Journal Entry on expense approval
- [ ] Handle tax posting to Tax Payable account
- [ ] Update branch petty cash balance
- [ ] Link expense to journal entry
- [ ] Transaction viewing from GL

### Phase 7: Reports (Week 7)

- [ ] Create `rep901.php` - Branch Balance Report
- [ ] Create `rep902.php` - Expense Category Report
- [ ] Create `rep903.php` - Tax Report
- [ ] Create `rep904.php` - Issuance vs Utilization Report
- [ ] Create `rep905.php` - Audit Trail Report
- [ ] Add reports to `reports_main.php`

### Phase 8: Testing & Documentation (Week 8)

- [ ] Unit testing all database functions
- [ ] Workflow testing (complete cycles)
- [ ] Security testing (access restrictions)
- [ ] GL posting verification
- [ ] Tax calculation verification
- [ ] Performance testing with multiple branches
- [ ] User documentation
- [ ] System documentation

---

## Part 4: Technical Considerations

### 4.1 Branch Balance Calculation

The branch petty cash balance can be calculated in real-time from:

```sql
SELECT
    pc.loc_code,
    COALESCE(SUM(CASE WHEN gt.amount > 0 THEN gt.amount ELSE 0 END), 0) as total_issued,
    COALESCE(SUM(CASE WHEN gt.amount < 0 THEN ABS(gt.amount) ELSE 0 END), 0) as total_expensed,
    COALESCE(SUM(gt.amount), 0) as current_balance
FROM 0_petty_cash_accounts pc
LEFT JOIN 0_gl_trans gt ON gt.account = pc.pc_gl_account
WHERE pc.loc_code = ?
GROUP BY pc.loc_code;
```

Alternatively, we can maintain a running balance in `0_petty_cash_accounts` and update it on each transaction.

### 4.2 Tax Handling

For petty cash expenses, tax is entered per line:

```php
// User selects tax type from dropdown
$tax_type = get_tax_type($_POST['tax_type_id']);
$net_amount = input_num('amount');
$tax_amount = round($net_amount * ($tax_type['rate'] / 100), user_price_dec());
$total = $net_amount + $tax_amount;

// On approval, journal entry includes:
// Dr: Expense Account (net_amount)
// Dr: Tax Payable Account (tax_amount)  -- from tax_type purchasing_gl_code
// Cr: Branch Petty Cash (total)
```

### 4.3 Access Control Implementation

```php
// In expense entry page:
function get_user_branch() {
    $user_id = $_SESSION['wa_current_user']->user;
    $result = get_user_locations_for_request($user_id);

    // If user has only one location, return it
    // If multiple, show dropdown
    // If none, show error

    $locations = array();
    while ($row = db_fetch($result)) {
        $locations[] = $row;
    }

    if (count($locations) == 0) {
        display_error(_("You don't have access to any branch petty cash."));
        return false;
    }

    return $locations;
}

// Finance/Admin can see all branches
function can_access_all_branches() {
    return $_SESSION['wa_current_user']->can_access('SA_PETTYCASH_APPROVE');
}
```

### 4.4 Notification Templates

```php
function send_petty_cash_notification($expense_id, $type) {
    $expense = get_petty_cash_expense($expense_id);

    switch ($type) {
        case 'submitted':
            // Notify all users with SA_PETTYCASH_APPROVE permission
            $subject = sprintf(_("Petty Cash Expense %s Submitted for Approval"),
                              $expense['reference']);
            $recipients = get_users_with_permission('SA_PETTYCASH_APPROVE');
            break;

        case 'approved':
            // Notify the submitter
            $subject = sprintf(_("Petty Cash Expense %s Approved"),
                              $expense['reference']);
            $recipients = array(get_user($expense['entered_by']));
            break;

        case 'rejected':
            // Notify the submitter with rejection reason
            $subject = sprintf(_("Petty Cash Expense %s Rejected"),
                              $expense['reference']);
            $recipients = array(get_user($expense['entered_by']));
            break;
    }

    // Send emails...
}
```

---

## Part 5: Summary

### New Database Objects

| Type | Count | Names |
|------|-------|-------|
| Tables | 5 | petty_cash_accounts, petty_cash_issuance, petty_cash_expense, petty_cash_expense_details, petty_cash_history |
| Transaction Types | 2 | ST_PETTYCASH_ISSUANCE (107), ST_PETTYCASH_EXPENSE (108) |
| Reference Lines | 2 | PCI-0001, PCE-0001 |

### New Files

| Type | Count |
|------|-------|
| PHP Files | ~15 |
| SQL Migration | 1 |
| **Total** | **~16** |

### Files to Modify

| Count | Files |
|-------|-------|
| 4 | types.inc, sysnames.inc, access_levels.inc, reports_main.php |

### Security Areas

| Count | Names |
|-------|-------|
| 6 | SA_PETTYCASH_SETUP, SA_PETTYCASH_ISSUANCE, SA_PETTYCASH_EXPENSE, SA_PETTYCASH_VIEW, SA_PETTYCASH_APPROVE, SA_PETTYCASH_REPORT |

### Status Codes (Expense)

| Code | Status |
|------|--------|
| 0 | Draft |
| 1 | Submitted |
| 2 | Approved |
| 3 | Rejected |

---

## Part 6: Approval Checklist

**Please confirm the following specifications before implementation begins:**

- [ ] Module name: Petty Cash Management
- [ ] Transaction types: ST_PETTYCASH_ISSUANCE (107), ST_PETTYCASH_EXPENSE (108)
- [ ] Reference formats: PCI-0001, PCE-0001
- [ ] Database schema (5 tables)
- [ ] Branch-based access control using existing location system
- [ ] Tax handling per expense line item
- [ ] Approval workflow (Draft → Submitted → Approved/Rejected)
- [ ] GL posting on approval only
- [ ] Accounting entries as specified
- [ ] Attachment support for expense entries
- [ ] Email notifications on status changes
- [ ] 5 reports as specified
- [ ] Audit trail logging
- [ ] 8-week implementation timeline

---

**Reply with "APPROVED" to begin Phase 1 implementation.**

---

*Document Version: 1.0*
*Last Updated: April 2026*
*Status: Awaiting Approval*
