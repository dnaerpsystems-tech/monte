# Inventory Requisition Module - Detailed Implementation Plan

## Executive Summary

This document provides a comprehensive implementation plan for the Inventory Requisition Module in the Monterose FrontAccounting ERP system. The module will allow users to formally request items from one location to another, acting as a non-transactional draft before conversion to actual transactions.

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
| `0_locations` | Store locations (source/destination) - has `email` field for notifications |
| `0_stock_moves` | All stock movements |
| `0_stock_master` | Item master data |
| `0_loc_stock` | Stock per location with reorder levels |
| `0_approval_trans` | Draft transactions pending approval |
| `0_approval_rules` | Approval workflow rules |
| `0_approval_history` | Approval audit trail |
| `0_approval_loc_setup` | Role-based location access |
| `0_attachments` | Document attachments |
| `0_audit_trail` | Transaction audit log |
| `0_users` | User data with email |
| `0_security_roles` | User roles and permissions |
| `0_comments` | Transaction comments/memo |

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

### 1.5 Existing Approval System

The system has a robust approval workflow:
- `approval_class.inc` - Approval level checking
- `approval_db.inc` - Database operations for approvals
- `approval_trans.inc` - Transaction execution after approval
- Supports multi-level approvals with role-based rules

### 1.6 Existing Email System

Located in `reporting/includes/class.mail.inc` with usage pattern:
```php
require_once($path_to_root . "/reporting/includes/class.mail.inc");
$mail = new email($company['coy_name'], $company['email']);
$mail->to($to);
$mail->subject($subject);
$mail->text($msg);
$mail->send();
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

#### Table: `0_stock_requisition_notifications`
```sql
CREATE TABLE IF NOT EXISTS `0_stock_requisition_notifications` (
    `notification_id` INT(11) NOT NULL AUTO_INCREMENT,
    `requisition_id` INT(11) NOT NULL,
    `user_id` SMALLINT(6) NOT NULL,
    `notification_type` VARCHAR(50) NOT NULL COMMENT 'submitted, approved, rejected, processed',
    `sent_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `email_sent` TINYINT(1) NOT NULL DEFAULT '0',
    PRIMARY KEY (`notification_id`),
    KEY `requisition_id` (`requisition_id`),
    CONSTRAINT `fk_requisition_notification` FOREIGN KEY (`requisition_id`)
        REFERENCES `0_stock_requisition` (`requisition_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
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

### 3.2 Location-Based Permissions

Leverage existing `0_approval_loc_setup` table to control which users/roles can:
- Request FROM specific locations
- Request TO specific locations
- Approve requests for specific locations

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
├── view/
│   └── view_requisition.php                # View requisition details
└── manage/
    └── requisition_settings.php            # Admin settings (optional)

reporting/
└── rep_requisition.php                     # Requisition reports

applications/
└── inventory.php                           # Update menu entries
```

### 4.2 Files to Modify

| File | Modification |
|------|-------------|
| `includes/types.inc` | Add ST_STOCKREQUISITION constant |
| `includes/sysnames.inc` | Add requisition type name |
| `includes/access_levels.inc` | Add new security areas |
| `applications/inventory.php` | Add menu entries |
| `sql/en_US-new.sql` | Add table creation scripts |
| `admin/db/maintenance_db.inc` | Add backup support |

---

## 5. Module Components

### 5.1 Requisition Entry Form (`inventory/requisition.php`)

**Features:**
- Select source location (From)
- Select destination location (To)
- Add multiple items with quantities
- Set priority level (Normal/Urgent/Critical)
- Set expected delivery date
- Add remarks/memo
- Attach supporting documents
- Save as Draft or Submit

**Validation:**
- From and To locations must be different
- User must have permission for both locations
- Items must exist in source location
- Quantities must be positive

### 5.2 Requisition Inquiry (`inventory/inquiry/requisition_inquiry.php`)

**Filters:**
- Date range
- Source location
- Destination location
- Status (Draft/Submitted/Approved/Processed/Rejected/Cancelled)
- Requested by user
- Search by item or reference

**Columns:**
- Requisition #
- Reference
- Date
- From Location
- To Location
- Requested By
- Status
- Priority
- Actions (View/Edit/Delete/Approve/Process)

### 5.3 Requisition Processing (`inventory/requisition_process.php`)

**Features:**
- View requisition details
- Check stock availability
- Select conversion type:
  - Stock Transfer (if stock available)
  - Purchase Order (if stock needs purchasing)
  - Inventory Adjustment (for quantity corrections)
- Partial fulfillment support
- Track remaining quantities
- Send notification to requester

### 5.4 Requisition View (`inventory/view/view_requisition.php`)

**Sections:**
- Header information
- Line items with quantities
- Processing history
- Approval history
- Attachments
- Comments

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
| 1 | Submitted | Pending approval, notifications sent |
| 2 | Approved | Ready for processing |
| 3 | Partially Processed | Some items fulfilled |
| 4 | Completed | All items fulfilled |
| 5 | Rejected | Rejected by approver |
| 6 | Cancelled | Cancelled by requester |

---

## 7. Notification System

### 7.1 Notification Events

| Event | Recipients | Content |
|-------|------------|---------|
| Submission | Users at destination location | Requisition details, items, requester info |
| Approval | Requester | Approval confirmation |
| Rejection | Requester | Rejection with comments |
| Processing | Requester | Processed quantities, conversion type |
| Partial Fulfillment | Requester | Fulfilled vs pending quantities |

### 7.2 Email Template Fields

- Requisition Reference
- From Location / To Location
- Requested By (Name, Email)
- Request Date / Required Date
- Priority Level
- Item List (Stock ID, Description, Qty)
- Total Items / Total Quantity
- Link to View Requisition
- Comments/Remarks

---

## 8. Approval Workflow

### 8.1 Approval Configuration

Option to use existing `0_approval_rules` table or create requisition-specific rules:
- By location
- By amount/value threshold
- By role hierarchy

### 8.2 Approval Levels

| Level | Role Example | Authority |
|-------|--------------|-----------|
| 1 | Store Keeper | Basic requests |
| 2 | Supervisor | Medium value requests |
| 3 | Manager | High value requests |
| 4 | Director | Critical requests |

---

## 9. Integration Points

### 9.1 Convert to Stock Transfer

```php
function convert_requisition_to_transfer($requisition_id, $items) {
    // 1. Create stock transfer using add_stock_transfer()
    // 2. Update requisition status
    // 3. Log in processing table
    // 4. Send notification
    // 5. Add to audit trail
}
```

### 9.2 Convert to Purchase Order

```php
function convert_requisition_to_po($requisition_id, $items, $supplier_id) {
    // 1. Create PO using add_direct_supp_trans()
    // 2. Update requisition status
    // 3. Log in processing table
    // 4. Send notification
}
```

### 9.3 Convert to Inventory Adjustment

```php
function convert_requisition_to_adjustment($requisition_id, $items) {
    // 1. Create adjustment using add_stock_adjustment()
    // 2. Update requisition status
    // 3. Log in processing table
    // 4. Send notification
}
```

---

## 10. Reporting

### 10.1 Standard Reports

1. **Requisitions by Date/Location/Status**
   - Summary and detail views
   - Export to PDF/Excel

2. **Pending Approvals Report**
   - Grouped by approver
   - Aging information

3. **Fulfilled vs Pending Items**
   - Item-wise breakdown
   - Location-wise summary

4. **Item-wise Requisition History**
   - All requisitions for specific items
   - Trend analysis

### 10.2 Dashboard Widgets (Optional)

- Pending requisitions count
- Recent requisitions
- Approval queue
- Processing queue

---

## 11. Audit Trail

### 11.1 Logged Actions

| Action | Data Captured |
|--------|--------------|
| Create | All initial values |
| Edit | Old and new values |
| Submit | Timestamp, user |
| Approve | Approver, comments, level |
| Reject | Rejector, reason |
| Process | Conversion type, transaction #, quantities |
| Cancel | Reason, user |
| Delete | Full requisition data |

### 11.2 Integration with Existing Audit

Use existing `add_audit_trail()` function and `0_audit_trail` table.

---

## 12. Implementation Phases

### Phase 1: Core Infrastructure (Week 1)
- [ ] Create database tables
- [ ] Add transaction type constant
- [ ] Add security areas
- [ ] Create requisition_class.inc
- [ ] Create items_requisition_db.inc

### Phase 2: Entry Form (Week 2)
- [ ] Create requisition.php entry form
- [ ] Create requisition_ui.inc
- [ ] Implement draft save/load
- [ ] Implement submission logic
- [ ] Add attachment support

### Phase 3: Inquiry & View (Week 3)
- [ ] Create requisition_inquiry.php
- [ ] Create view_requisition.php
- [ ] Add search/filter functionality
- [ ] Implement status display

### Phase 4: Approval System (Week 4)
- [ ] Implement approval workflow
- [ ] Create approval interface
- [ ] Add rejection with comments
- [ ] Implement notification system

### Phase 5: Processing (Week 5)
- [ ] Create requisition_process.php
- [ ] Implement conversion to Transfer
- [ ] Implement conversion to PO
- [ ] Implement conversion to Adjustment
- [ ] Partial fulfillment support

### Phase 6: Reports & Polish (Week 6)
- [ ] Create standard reports
- [ ] Add menu integration
- [ ] Testing and bug fixes
- [ ] Documentation

---

## 13. Dependencies & Prerequisites

### 13.1 Required Existing Modules
- Inventory Management (locations, items)
- User Management (roles, permissions)
- Email System (PHPMailer)

### 13.2 Required PHP Extensions
- mysqli
- json
- mbstring

### 13.3 Required Permissions
- Database ALTER/CREATE privileges (for setup)
- File system write access (for attachments)

---

## 14. Testing Checklist

### 14.1 Functional Tests
- [ ] Create requisition with multiple items
- [ ] Save as draft and reload
- [ ] Submit requisition
- [ ] Verify email notification
- [ ] Approve requisition
- [ ] Reject requisition with comments
- [ ] Process to Stock Transfer
- [ ] Process to Purchase Order
- [ ] Process to Adjustment
- [ ] Partial fulfillment
- [ ] Cancel requisition
- [ ] Delete draft

### 14.2 Permission Tests
- [ ] Location-based access control
- [ ] Role-based approval levels
- [ ] View vs Edit permissions
- [ ] Admin override

### 14.3 Edge Cases
- [ ] Empty requisition submission
- [ ] Duplicate reference handling
- [ ] Insufficient stock handling
- [ ] Same location selection
- [ ] Concurrent editing

---

## 15. Questions for Clarification

Before proceeding with implementation, please confirm:

1. **Approval Levels**: Should we use the existing `0_approval_rules` system or create a separate requisition-specific approval configuration?

2. **Reference Numbering**: Should requisitions have their own reference sequence (like "REQ-0001") or follow the existing pattern?

3. **Location Users**: How should we determine which users are "associated" with a location for notifications? Options:
   - Use `0_approval_loc_setup` table
   - Add a new user-location mapping table
   - Use the location's email field

4. **Stock Check**: When converting to transfer, should we:
   - Require full quantity available
   - Allow partial based on availability
   - Just warn but allow anyway

5. **PO Conversion**: When creating a PO from requisition:
   - Should supplier be pre-selected based on item purchasing data?
   - Allow manual supplier selection?

6. **Multi-Company**: Should requisitions work across companies (if enabled)?

7. **Attachments**: Use existing `0_attachments` table with `type_no = ST_STOCKREQUISITION` or create separate table?

8. **Reports**: Any specific report formats required beyond the standard ones listed?

---

## 16. Next Steps

Upon approval of this plan:

1. **Confirm questions** in Section 15
2. **Create SQL migration script** for new tables
3. **Begin Phase 1** implementation
4. **Regular code reviews** at each phase completion
5. **User acceptance testing** after Phase 5

---

*Document Version: 1.0*
*Created: $(date)*
*Author: Same AI Assistant*
