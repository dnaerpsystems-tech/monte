# Inventory Requisition Module - Detailed Implementation Plan

## Executive Summary

This document provides a comprehensive implementation plan for the Inventory Requisition Module in the Monterose FrontAccounting ERP system. The module will allow users to formally request items from one location to another, acting as a non-transactional draft before conversion to actual transactions.

---

## Confirmed Specifications

| Item | Decision |
|------|----------|
| **Approval System** | Use existing `0_approval_rules` and `0_approval_trans` system |
| **Reference Format** | REQ-0001 style using existing reflines pattern with prefix |
| **Location Users** | Users attached to destination location via `0_approval_loc_setup` |
| **Stock Validation** | Flexible - allow requests even if stock not fully available |
| **PO Supplier Selection** | Manual selection by user |
| **Multi-Company** | Not required |
| **Attachments** | Use existing `0_attachments` table with `type_no = ST_STOCKREQUISITION` |
| **Reports** | Follow current system report format |
| **Email System** | Use `class.smtp` from `reporting/includes/class.smtp.inc` |

---

## 1. Current System Analysis

### 1.1 Existing Related Modules

| Module | Description | Files |
|--------|-------------|-------|
| **Stock Transfer** | Moves inventory between locations | `inventory/transfers.php`, `inventory/includes/db/items_transfer_db.inc` |
| **Inventory Adjustment** | Adjusts stock quantities | `inventory/adjustments.php`, `inventory/includes/db/items_adjust_db.inc` |
| **Inventory Reconciliation** | Draft-based reconciliation with approval | `inventory/inventory_reconciliation.php`, `inventory/includes/db/inventory_reconcilation_db.inc` |
| **Purchase Orders** | Orders from suppliers | `purchasing/po_entry_items.php`, `purchasing/includes/db/po_db.inc` |

### 1.2 Existing Database Tables (Relevant)

| Table | Purpose |
|-------|---------|
| `0_locations` | Store locations (source/destination) - has `email` field |
| `0_stock_moves` | All stock movements |
| `0_stock_master` | Item master data |
| `0_loc_stock` | Stock per location with reorder levels |
| `0_approval_trans` | Draft transactions pending approval |
| `0_approval_rules` | Approval workflow rules by role and transaction type |
| `0_approval_history` | Approval audit trail |
| `0_approval_loc_setup` | **Role-based location access - used to determine destination location users** |
| `0_attachments` | Document attachments (will use with `type_no = ST_STOCKREQUISITION`) |
| `0_audit_trail` | Transaction audit log |
| `0_users` | User data with email |
| `0_security_roles` | User roles and permissions |
| `0_reflines` | Reference number sequences with prefixes |
| `0_refs` | Generated references |

### 1.3 Existing Transaction Types

```php
define('ST_LOCTRANSFER', 16);     // Location Transfer
define('ST_INVADJUST', 17);       // Inventory Adjustment
define('ST_INVRECONCILE', 105);   // Inventory Reconciliation
define('ST_PURCHORDER', 18);      // Purchase Order
define('ST_DRAFT', 93);           // Draft transactions
```

### 1.4 Existing Security Sections

```php
define('SS_ITEMS_C', 31 << 8);    // Inventory configuration
define('SS_ITEMS', 32 << 8);      // Inventory operations
define('SS_ITEMS_A', 33 << 8);    // Inventory analytics
define('SS_APPROVAL', 71 << 8);   // Transaction Approvals
```

### 1.5 Existing Approval System (Will Reuse)

The system has a robust approval workflow that we will leverage:
- `approval_class.inc` - Approval level checking
- `approval_db.inc` - Database operations for approvals
- `approval_trans.inc` - Transaction execution after approval
- `0_approval_loc_setup` - Maps roles to locations (used to find destination users)

### 1.6 Email System (class.smtp)

Located in `reporting/includes/class.smtp.inc`. Usage pattern:
```php
require_once($path_to_root . "/reporting/includes/class.smtp.inc");

$smtp = new smtp();
$smtp->host = $company_prefs['smtp_host'];
$smtp->port = $company_prefs['smtp_port'];
$smtp->username = $company_prefs['smtp_username'];
$smtp->password = $company_prefs['smtp_password'];

$smtp->from($from_email, $from_name);
$smtp->to($to_email);
$smtp->subject($subject);
$smtp->body($message);
$smtp->send();
```

### 1.7 Reference Number System (reflines)

Will use existing reflines system with new prefix:
```php
// Add to 0_reflines table
// trans_type: ST_STOCKREQUISITION (106)
// prefix: 'REQ'
// pattern: '{001}'  // Auto-increment
// Example output: REQ-0001, REQ-0002, etc.
```

---

## 2. Database Schema Design

### 2.1 New Transaction Type

```php
// Add to includes/types.inc
define('ST_STOCKREQUISITION', 106);  // Stock Requisition
```

### 2.2 New Tables

#### Table: `0_stock_requisition`
```sql
CREATE TABLE IF NOT EXISTS `0_stock_requisition` (
    `requisition_id` INT(11) NOT NULL AUTO_INCREMENT,
    `reference` VARCHAR(60) NOT NULL DEFAULT '',
    `from_loc` VARCHAR(5) NOT NULL DEFAULT '',
    `to_loc` VARCHAR(5) NOT NULL DEFAULT '',
    `requisition_date` DATE NOT NULL,
    `required_date` DATE DEFAULT NULL,
    `priority` TINYINT(1) NOT NULL DEFAULT '1' COMMENT '1=Normal, 2=Urgent, 3=Critical',
    `status` TINYINT(1) NOT NULL DEFAULT '0' COMMENT '0=Draft, 1=Submitted, 2=Approved, 3=Partially Processed, 4=Completed, 5=Rejected, 6=Cancelled',
    `requested_by` SMALLINT(6) NOT NULL,
    `approved_by` SMALLINT(6) DEFAULT NULL,
    `approved_date` DATETIME DEFAULT NULL,
    `processed_by` SMALLINT(6) DEFAULT NULL,
    `processed_date` DATETIME DEFAULT NULL,
    `memo_` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`requisition_id`),
    KEY `reference` (`reference`),
    KEY `from_loc` (`from_loc`),
    KEY `to_loc` (`to_loc`),
    KEY `status` (`status`),
    KEY `requisition_date` (`requisition_date`),
    KEY `requested_by` (`requested_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

#### Table: `0_stock_requisition_details`
```sql
CREATE TABLE IF NOT EXISTS `0_stock_requisition_details` (
    `detail_id` INT(11) NOT NULL AUTO_INCREMENT,
    `requisition_id` INT(11) NOT NULL,
    `stock_id` VARCHAR(20) NOT NULL DEFAULT '',
    `description` VARCHAR(200) DEFAULT NULL,
    `quantity_requested` DOUBLE NOT NULL DEFAULT '0',
    `quantity_approved` DOUBLE DEFAULT NULL,
    `quantity_processed` DOUBLE NOT NULL DEFAULT '0',
    `unit` VARCHAR(20) DEFAULT NULL,
    `remarks` VARCHAR(255) DEFAULT NULL,
    `line_status` TINYINT(1) NOT NULL DEFAULT '0' COMMENT '0=Pending, 1=Approved, 2=Partially Fulfilled, 3=Fulfilled, 4=Rejected',
    PRIMARY KEY (`detail_id`),
    KEY `requisition_id` (`requisition_id`),
    KEY `stock_id` (`stock_id`),
    CONSTRAINT `fk_requisition_detail` FOREIGN KEY (`requisition_id`)
        REFERENCES `0_stock_requisition` (`requisition_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

#### Table: `0_stock_requisition_history`
```sql
CREATE TABLE IF NOT EXISTS `0_stock_requisition_history` (
    `history_id` INT(11) NOT NULL AUTO_INCREMENT,
    `requisition_id` INT(11) NOT NULL,
    `action` VARCHAR(50) NOT NULL COMMENT 'created, submitted, approved, rejected, processed, cancelled, edited',
    `action_by` SMALLINT(6) NOT NULL,
    `action_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `comments` TEXT DEFAULT NULL,
    `old_values` TEXT DEFAULT NULL COMMENT 'JSON of changed fields',
    `new_values` TEXT DEFAULT NULL COMMENT 'JSON of new values',
    PRIMARY KEY (`history_id`),
    KEY `requisition_id` (`requisition_id`),
    KEY `action_date` (`action_date`),
    CONSTRAINT `fk_requisition_history` FOREIGN KEY (`requisition_id`)
        REFERENCES `0_stock_requisition` (`requisition_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

#### Table: `0_stock_requisition_processing`
```sql
CREATE TABLE IF NOT EXISTS `0_stock_requisition_processing` (
    `processing_id` INT(11) NOT NULL AUTO_INCREMENT,
    `requisition_id` INT(11) NOT NULL,
    `detail_id` INT(11) NOT NULL,
    `trans_type` INT(11) NOT NULL COMMENT '16=Transfer, 17=Adjustment, 18=PO',
    `trans_no` INT(11) NOT NULL,
    `quantity` DOUBLE NOT NULL,
    `processed_by` SMALLINT(6) NOT NULL,
    `processed_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`processing_id`),
    KEY `requisition_id` (`requisition_id`),
    KEY `trans_type_no` (`trans_type`, `trans_no`),
    CONSTRAINT `fk_requisition_processing` FOREIGN KEY (`requisition_id`)
        REFERENCES `0_stock_requisition` (`requisition_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

### 2.3 Reference Line Entry
```sql
-- Add reference line for requisitions
INSERT INTO `0_reflines` (`trans_type`, `prefix`, `pattern`, `description`, `default`)
VALUES (106, 'REQ', '{001}', 'Stock Requisition', 1);
```

---

## 3. Security & Permissions Design

### 3.1 New Security Areas

Add to `includes/access_levels.inc`:

```php
// Stock Requisition permissions
'SA_STOCKREQUISITION' => array(SS_ITEMS | 11, _("Stock Requisition Entry")),
'SA_STOCKREQUISITION_VIEW' => array(SS_ITEMS | 12, _("Stock Requisition Inquiry")),
'SA_STOCKREQUISITION_APPROVE' => array(SS_ITEMS | 13, _("Stock Requisition Approval")),
'SA_STOCKREQUISITION_PROCESS' => array(SS_ITEMS | 14, _("Stock Requisition Processing")),
'SA_STOCKREQUISITION_DELETE' => array(SS_ITEMS | 15, _("Stock Requisition Delete")),
'SA_STOCKREQUISITION_ADMIN' => array(SS_ITEMS_C | 8, _("Stock Requisition Administration")),
```

### 3.2 Location-Based User Detection

Using existing `0_approval_loc_setup` table to find users attached to destination location:

```php
function get_users_for_location($loc_code) {
    // Get roles associated with location
    $sql = "SELECT DISTINCT u.id, u.user_id, u.real_name, u.email
            FROM ".TB_PREF."approval_loc_setup als
            JOIN ".TB_PREF."users u ON u.role_id = als.role_id
            WHERE als.loc_code = ".db_escape($loc_code)."
            AND u.email IS NOT NULL AND u.email != ''";
    return db_query($sql, "Could not get users for location");
}
```

---

## 4. File Structure

### 4.1 New Files to Create

```
inventory/
├── requisition.php                         # Main entry form
├── requisition_process.php                 # Processing page
├── includes/
│   ├── db/
│   │   └── items_requisition_db.inc       # Database functions
│   ├── requisition_ui.inc                  # UI helper functions
│   └── requisition_class.inc               # Requisition cart class
├── inquiry/
│   └── requisition_inquiry.php             # Inquiry/search page
└── view/
    └── view_requisition.php                # View requisition details

reporting/
└── rep801.php                              # Requisition report (following existing pattern)
```

### 4.2 Files to Modify

| File | Modification |
|------|-------------|
| `includes/types.inc` | Add `ST_STOCKREQUISITION` constant (106) |
| `includes/sysnames.inc` | Add requisition type name to `$systypes_array` |
| `includes/access_levels.inc` | Add new security areas |
| `applications/inventory.php` | Add menu entries for requisition module |
| `sql/en_US-new.sql` | Add table creation scripts and refline entry |
| `admin/db/maintenance_db.inc` | Add backup support for new tables |

---

## 5. Module Components

### 5.1 Requisition Entry Form (`inventory/requisition.php`)

**Features:**
- Select source location (From) - validated against user permissions
- Select destination location (To) - validated against user permissions
- Add multiple items with quantities (flexible - no stock check on entry)
- Set priority level (Normal/Urgent/Critical)
- Set expected delivery date
- Add remarks/memo
- Attach supporting documents (using existing `0_attachments`)
- Save as Draft or Submit

**Validation:**
- From and To locations must be different
- User must have permission for both locations (via `approval_loc_setup`)
- Items must exist in system
- Quantities must be positive

### 5.2 Requisition Inquiry (`inventory/inquiry/requisition_inquiry.php`)

**Filters:**
- Date range (From/To)
- Source location
- Destination location
- Status (Draft/Submitted/Approved/Processed/Rejected/Cancelled)
- Requested by user
- Search by item or reference

**Columns:**
- Requisition # (Reference)
- Date
- From Location
- To Location
- Requested By
- Status
- Priority
- Actions (View/Edit/Delete/Approve/Process)

### 5.3 Requisition Processing (`inventory/requisition_process.php`)

**Features:**
- View requisition details with item list
- Check stock availability (informational, not blocking)
- Select conversion type:
  - **Stock Transfer** - Creates ST_LOCTRANSFER
  - **Purchase Order** - Creates ST_PURCHORDER (manual supplier selection)
  - **Inventory Adjustment** - Creates ST_INVADJUST
- Partial fulfillment support
- Track remaining quantities
- Send notification to requester via SMTP

### 5.4 Requisition View (`inventory/view/view_requisition.php`)

**Sections:**
- Header information (reference, dates, locations, status, priority)
- Line items with quantities (requested/approved/processed)
- Processing history (linked transactions)
- Approval history
- Attachments
- Comments/Memo

---

## 6. Workflow States

### 6.1 Status Flow

```
[DRAFT] ──Submit──> [SUBMITTED] ──Approve──> [APPROVED] ──Process──> [COMPLETED]
   │                    │                        │
   │                    └──Reject──> [REJECTED]  │
   │                                             │
   └──Delete                        [PARTIALLY PROCESSED]
                                         │
                                         └──Process More──> [COMPLETED]
```

### 6.2 Status Codes

| Code | Status | Description |
|------|--------|-------------|
| 0 | Draft | Can be edited, not yet submitted |
| 1 | Submitted | Pending approval, notifications sent to destination users |
| 2 | Approved | Ready for processing |
| 3 | Partially Processed | Some items fulfilled |
| 4 | Completed | All items fulfilled |
| 5 | Rejected | Rejected by approver |
| 6 | Cancelled | Cancelled by requester |

---

## 7. Notification System (Using class.smtp)

### 7.1 Email Function

```php
function send_requisition_notification($requisition_id, $notification_type) {
    global $path_to_root;
    require_once($path_to_root . "/reporting/includes/class.smtp.inc");

    $company = get_company_prefs();
    $requisition = get_stock_requisition($requisition_id);

    // Get recipients based on notification type
    switch($notification_type) {
        case 'submitted':
            // Get users attached to destination location
            $recipients = get_users_for_location($requisition['to_loc']);
            break;
        case 'approved':
        case 'rejected':
        case 'processed':
            // Notify requester
            $recipients = get_user_by_id($requisition['requested_by']);
            break;
    }

    // Build email
    $smtp = new smtp();
    $smtp->host = $company['smtp_host'];
    $smtp->port = $company['smtp_port'];
    $smtp->username = $company['smtp_username'];
    $smtp->password = $company['smtp_password'];

    // Send to each recipient
    while($recipient = db_fetch($recipients)) {
        $smtp->from($company['email'], $company['coy_name']);
        $smtp->to($recipient['email']);
        $smtp->subject(build_requisition_subject($requisition, $notification_type));
        $smtp->body(build_requisition_email_body($requisition, $notification_type));
        $smtp->send();
    }
}
```

### 7.2 Notification Events

| Event | Recipients | Content |
|-------|------------|---------|
| Submission | Users at destination location (via `approval_loc_setup`) | Requisition details, items, requester info, link to view |
| Approval | Requester | Approval confirmation with approver details |
| Rejection | Requester | Rejection with comments/reason |
| Processing | Requester | Processed quantities, conversion type, transaction reference |
| Partial Fulfillment | Requester | Fulfilled vs pending quantities |

### 7.3 Email Template Fields

- Requisition Reference (REQ-0001)
- From Location / To Location
- Requested By (Name, Email)
- Request Date / Required Date
- Priority Level
- Item List (Stock ID, Description, Qty Requested, Unit)
- Total Items / Total Quantity
- Link to View Requisition
- Comments/Remarks
- Action Required (for approval notifications)

---

## 8. Approval Workflow (Using Existing System)

### 8.1 Integration with Existing Approval System

Will add `ST_STOCKREQUISITION` (106) to the existing approval rules configuration:

```php
// In approval settings, admin can configure:
// - Which roles can approve requisitions
// - Approval levels for requisitions
// - Uses existing 0_approval_rules table
```

### 8.2 Approval Process

```php
function approve_requisition($requisition_id, $user_id, $comments = '') {
    // 1. Validate user has approval permission for destination location
    // 2. Update requisition status to 'Approved'
    // 3. Set approved_by and approved_date
    // 4. Log to requisition_history
    // 5. Send notification to requester via SMTP
}

function reject_requisition($requisition_id, $user_id, $comments) {
    // 1. Validate user has approval permission
    // 2. Update requisition status to 'Rejected'
    // 3. Log to requisition_history with rejection reason
    // 4. Send notification to requester via SMTP
}
```

---

## 9. Integration Points

### 9.1 Convert to Stock Transfer

```php
function convert_requisition_to_transfer($requisition_id, $items) {
    global $Refs;

    // 1. Get requisition details
    $requisition = get_stock_requisition($requisition_id);

    // 2. Generate transfer reference
    $ref = $Refs->get_next(ST_LOCTRANSFER, null, Today());

    // 3. Create stock transfer using existing function
    $transfer_id = add_stock_transfer(
        $items,                      // Line items
        $requisition['from_loc'],    // From location
        $requisition['to_loc'],      // To location
        Today(),                     // Date
        $ref,                        // Reference
        $requisition['memo_']        // Memo
    );

    // 4. Log processing record
    add_requisition_processing($requisition_id, $items, ST_LOCTRANSFER, $transfer_id);

    // 5. Update requisition status
    update_requisition_status($requisition_id);

    // 6. Send notification to requester
    send_requisition_notification($requisition_id, 'processed');

    // 7. Add to audit trail
    add_audit_trail(ST_STOCKREQUISITION, $requisition_id, Today());

    return $transfer_id;
}
```

### 9.2 Convert to Purchase Order (Manual Supplier Selection)

```php
function convert_requisition_to_po($requisition_id, $items, $supplier_id) {
    // 1. User manually selects supplier
    // 2. Create PO cart with items
    // 3. Redirect to PO entry page with pre-filled data
    // OR
    // 4. Create PO directly using add_direct_supp_trans()

    // Log processing and notify requester
}
```

### 9.3 Convert to Inventory Adjustment

```php
function convert_requisition_to_adjustment($requisition_id, $items) {
    global $Refs;

    // 1. Generate adjustment reference
    $ref = $Refs->get_next(ST_INVADJUST, null, Today());

    // 2. Create adjustment
    $adj_id = add_stock_adjustment(
        $items,
        $requisition['to_loc'],  // Adjust at destination
        Today(),
        $ref,
        $requisition['memo_']
    );

    // 3. Log and notify
    add_requisition_processing($requisition_id, $items, ST_INVADJUST, $adj_id);
    send_requisition_notification($requisition_id, 'processed');

    return $adj_id;
}
```

---

## 10. Reporting (Following Current System Format)

### 10.1 Report: rep801.php - Stock Requisition Report

Following existing report pattern (rep701.php, rep702.php, etc.):

```php
// Report parameters:
// - Date range (From/To)
// - Source location
// - Destination location
// - Status
// - Requested by

// Output format:
// - PDF using existing pdf_report.inc
// - Excel using existing excel_report.inc
```

### 10.2 Standard Reports

1. **Requisitions by Date/Location/Status**
   - Summary and detail views
   - Export to PDF/Excel

2. **Pending Approvals Report**
   - Grouped by destination location
   - Aging information (days pending)

3. **Fulfilled vs Pending Items**
   - Item-wise breakdown
   - Location-wise summary

4. **Item-wise Requisition History**
   - All requisitions for specific items
   - Trend analysis

---

## 11. Audit Trail

### 11.1 Logged Actions in `0_stock_requisition_history`

| Action | Data Captured |
|--------|--------------|
| created | All initial values (JSON) |
| edited | Old and new values (JSON diff) |
| submitted | Timestamp, user |
| approved | Approver ID, comments, timestamp |
| rejected | Rejector ID, reason/comments, timestamp |
| processed | Conversion type, transaction #, quantities |
| cancelled | Reason, user, timestamp |

### 11.2 Integration with System Audit Trail

Also log to existing `0_audit_trail` using:
```php
add_audit_trail(ST_STOCKREQUISITION, $requisition_id, $date);
```

---

## 12. Implementation Phases

### Phase 1: Core Infrastructure (Week 1)
- [ ] Create SQL migration script for new tables
- [ ] Add `ST_STOCKREQUISITION` to `includes/types.inc`
- [ ] Add type name to `includes/sysnames.inc`
- [ ] Add security areas to `includes/access_levels.inc`
- [ ] Add refline entry for REQ-0001 format
- [ ] Create `inventory/includes/requisition_class.inc`
- [ ] Create `inventory/includes/db/items_requisition_db.inc`

### Phase 2: Entry Form (Week 2)
- [ ] Create `inventory/requisition.php` entry form
- [ ] Create `inventory/includes/requisition_ui.inc`
- [ ] Implement draft save/load functionality
- [ ] Implement submission logic with status change
- [ ] Integrate with existing attachment system

### Phase 3: Inquiry & View (Week 3)
- [ ] Create `inventory/inquiry/requisition_inquiry.php`
- [ ] Create `inventory/view/view_requisition.php`
- [ ] Add search/filter functionality
- [ ] Implement status display with icons
- [ ] Add action buttons based on permissions

### Phase 4: Approval System (Week 4)
- [ ] Implement approval workflow using existing system
- [ ] Create approval interface in inquiry page
- [ ] Add rejection with comments
- [ ] Implement SMTP notification system
- [ ] Test email delivery

### Phase 5: Processing (Week 5)
- [ ] Create `inventory/requisition_process.php`
- [ ] Implement conversion to Stock Transfer
- [ ] Implement conversion to Purchase Order (manual supplier)
- [ ] Implement conversion to Inventory Adjustment
- [ ] Partial fulfillment support
- [ ] Processing notifications

### Phase 6: Reports & Integration (Week 6)
- [ ] Create `reporting/rep801.php` requisition report
- [ ] Add menu entries to `applications/inventory.php`
- [ ] Add backup support for new tables
- [ ] Testing and bug fixes
- [ ] User documentation

---

## 13. Testing Checklist

### 13.1 Functional Tests
- [ ] Create requisition with multiple items
- [ ] Save as draft and reload
- [ ] Edit draft requisition
- [ ] Submit requisition
- [ ] Verify email notification sent to destination users
- [ ] Approve requisition
- [ ] Reject requisition with comments
- [ ] Process to Stock Transfer
- [ ] Process to Purchase Order (with manual supplier selection)
- [ ] Process to Inventory Adjustment
- [ ] Partial fulfillment
- [ ] Complete remaining items
- [ ] Cancel draft requisition
- [ ] Delete draft requisition
- [ ] View requisition details
- [ ] View processing history

### 13.2 Permission Tests
- [ ] Location-based access control via `approval_loc_setup`
- [ ] View permission without edit
- [ ] Approval permission validation
- [ ] Process permission validation
- [ ] Delete permission (draft only)

### 13.3 Reference Number Tests
- [ ] REQ-0001 generated correctly
- [ ] Sequential numbering
- [ ] No duplicates

### 13.4 Email Tests
- [ ] SMTP connection
- [ ] Email delivery to destination users
- [ ] Email content formatting
- [ ] Links in email work correctly

---

## 14. Files Summary

### New Files (11 files)
| File | Description |
|------|-------------|
| `inventory/requisition.php` | Entry form |
| `inventory/requisition_process.php` | Processing page |
| `inventory/includes/requisition_class.inc` | Cart class |
| `inventory/includes/requisition_ui.inc` | UI helpers |
| `inventory/includes/db/items_requisition_db.inc` | Database functions |
| `inventory/inquiry/requisition_inquiry.php` | Inquiry page |
| `inventory/view/view_requisition.php` | View page |
| `reporting/rep801.php` | Report |
| `sql/stock_requisition_tables.sql` | Migration script |

### Modified Files (6 files)
| File | Changes |
|------|---------|
| `includes/types.inc` | Add ST_STOCKREQUISITION constant |
| `includes/sysnames.inc` | Add type name |
| `includes/access_levels.inc` | Add security areas |
| `applications/inventory.php` | Add menu entries |
| `sql/en_US-new.sql` | Add table definitions |
| `admin/db/maintenance_db.inc` | Add backup support |

---

## 15. Approval Checklist

Please confirm the following before I proceed with implementation:

- [ ] Database schema design is approved
- [ ] Security areas are correctly defined
- [ ] File structure is acceptable
- [ ] Workflow states are correct
- [ ] Email notification approach is acceptable
- [ ] Reference format (REQ-0001) is confirmed
- [ ] Report number (rep801.php) is acceptable
- [ ] Implementation phases timeline is realistic

---

**Document Version:** 1.1
**Last Updated:** April 2026
**Status:** Awaiting Final Approval
