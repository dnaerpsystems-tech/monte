# Material Request Module - Final Implementation Plan

## Document Information

| Item | Value |
|------|-------|
| **Document Version** | 2.0 |
| **Date** | April 2026 |
| **Status** | Awaiting Final Approval |
| **Project** | Monterose ERP System |

---

## Confirmed Specifications

| Item | Decision |
|------|----------|
| **Transaction Name** | Material Request |
| **Transaction Type** | `ST_MATERIALREQUEST` |
| **Reference Format** | `MR-0001` (using existing reflines with prefix) |
| **Approval System** | Use existing `0_approval_rules` system |
| **From Location** | **Free dropdown** showing ALL active locations |
| **To Location** | Locked from `0_approval_loc_setup`, dropdown if multiple |
| **Stock Validation** | Flexible on entry, strict on processing |
| **PO Supplier Selection** | Manual selection by processor |
| **Multi-Company** | Not required |
| **Attachments** | Use existing `0_attachments` table |
| **Reports** | Current system format |
| **Email System** | Use `class.smtp` |

---

## 1. Entry Form Specification

### 1.1 Form Fields

| Field | Type | Behavior | Required |
|-------|------|----------|----------|
| **Reference** | Auto-generated | `MR-0001` format, read-only | Yes |
| **From Location** | **Free Dropdown** | Shows ALL active locations from `0_locations` table. User can select any location. | Yes |
| **To Location** | Dropdown/Locked | Fetched from `approval_loc_setup`. If user has 1 location = locked. If multiple = dropdown. | Yes |
| **Request Date** | Date | Defaults to today | Yes |
| **Required Date** | Date | Expected delivery date | No |
| **Priority** | Dropdown | Normal / Urgent / Critical | Yes |
| **Memo/Remarks** | Textarea | Free text | No |
| **Attachments** | File Upload | PDF, Image, Excel supported | No |

### 1.2 Location Field Logic

```php
// FROM LOCATION - Free dropdown with ALL locations
function get_all_locations() {
    $sql = "SELECT loc_code, location_name
            FROM ".TB_PREF."locations
            WHERE inactive = 0
            ORDER BY location_name";
    return db_query($sql);
}

// TO LOCATION - Based on user's approval_loc_setup access
function get_user_locations($user_id) {
    // Get user's role
    $role_id = get_user_role($user_id);

    // Get locations from approval_loc_setup
    $sql = "SELECT DISTINCT l.loc_code, l.location_name
            FROM ".TB_PREF."approval_loc_setup als
            JOIN ".TB_PREF."locations l ON l.loc_code = als.loc_code
            WHERE als.role_id = ".db_escape($role_id)."
            AND l.inactive = 0";
    return db_query($sql);
}

// FROM LOCATION: Always show dropdown with ALL locations
// TO LOCATION: If count = 1: Lock field to that location
//              If count > 1: Show dropdown with accessible locations only
```

### 1.3 Item Entry

| Field | Type | Description |
|-------|------|-------------|
| **Stock ID** | Searchable Dropdown | Select from stock_master |
| **Description** | Auto-filled | From stock_master |
| **Quantity** | Number | Quantity requested (no stock check on entry) |
| **Unit** | Auto-filled | From stock_master |
| **Line Remarks** | Text | Optional remarks per line |

### 1.4 Validations

- From Location ≠ To Location (must be different)
- At least one item required
- Quantity must be > 0
- **From Location**: Any active location can be selected (no restriction)
- **To Location**: User must have access via `approval_loc_setup`

---

## 2. Database Schema

### 2.1 Transaction Type Constant

```php
// Add to includes/types.inc
define('ST_MATERIALREQUEST', 106);
```

### 2.2 New Tables

#### Table: `0_material_request`

```sql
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
```

#### Table: `0_material_request_details`

```sql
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
```

**Calculated Field:**
```
quantity_remaining = quantity_requested - quantity_transferred - quantity_ordered
```

#### Table: `0_material_request_processing`

```sql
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
```

#### Table: `0_material_request_history`

```sql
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
```

### 2.3 Reference Line Entry

```sql
INSERT INTO `0_reflines` (`trans_type`, `prefix`, `pattern`, `description`, `default`)
VALUES (106, 'MR', '{0001}', 'Material Request', 1);
```

---

## 3. Status Flow

### 3.1 Status Codes

| Code | Status | Description |
|------|--------|-------------|
| 0 | Draft | Can be edited/deleted by requester |
| 1 | Submitted | Sent for approval, notifications triggered |
| 2 | Pending Approval | Awaiting approver action |
| 3 | Approved | Ready for processing (transfers/POs) |
| 4 | Partially Fulfilled | Some items transferred/ordered, some remaining |
| 5 | Completed | All items fulfilled (remaining = 0 for all) |
| 6 | Rejected | Rejected by approver with reason |

### 3.2 Status Flow Diagram

```
                                    ┌──────────────┐
                                    │   REJECTED   │
                                    │    (6)       │
                                    └──────────────┘
                                          ▲
                                          │ Reject
                                          │
┌────────┐      ┌───────────┐      ┌──────────────┐      ┌───────────┐
│ DRAFT  │─────▶│ SUBMITTED │─────▶│   PENDING    │─────▶│  APPROVED │
│  (0)   │      │    (1)    │      │   APPROVAL   │      │    (3)    │
└────────┘      └───────────┘      │     (2)      │      └─────┬─────┘
    │                              └──────────────┘            │
    │                                                          │
    ▼                                                          ▼
 [Delete]                                              ┌───────────────┐
 (Draft Only)                                          │   PARTIALLY   │
                                                       │   FULFILLED   │◀─┐
                                                       │      (4)      │  │
                                                       └───────┬───────┘  │
                                                               │          │
                                                               │ Process  │
                                                               │ More     │
                                                               ▼          │
                                                       ┌───────────────┐  │
                                                       │   COMPLETED   │──┘
                                                       │      (5)      │
                                                       └───────────────┘
```

### 3.3 Status Transitions

| From | To | Action | Who Can Do |
|------|-----|--------|------------|
| Draft | Submitted | Submit | Requester |
| Draft | (Deleted) | Delete | Requester |
| Submitted | Pending Approval | Auto | System |
| Pending Approval | Approved | Approve | User with approval permission |
| Pending Approval | Rejected | Reject | User with approval permission |
| Approved | Partially Fulfilled | Process (Transfer/PO) | User with process permission |
| Approved | Completed | Process All | User with process permission |
| Partially Fulfilled | Partially Fulfilled | Process More | User with process permission |
| Partially Fulfilled | Completed | Process Remaining | User with process permission |

---

## 4. Security & Permissions

### 4.1 New Security Areas

Add to `includes/access_levels.inc`:

```php
// Material Request permissions
'SA_MATERIALREQUEST' => array(SS_ITEMS | 11, _("Material Request Entry")),
'SA_MATERIALREQUEST_VIEW' => array(SS_ITEMS | 12, _("Material Request Inquiry")),
'SA_MATERIALREQUEST_APPROVE' => array(SS_ITEMS | 13, _("Material Request Approval")),
'SA_MATERIALREQUEST_PROCESS' => array(SS_ITEMS | 14, _("Material Request Processing")),
'SA_MATERIALREQUEST_DELETE' => array(SS_ITEMS | 15, _("Material Request Delete")),
```

### 4.2 Permission Matrix

| Action | Required Permission |
|--------|---------------------|
| Create Material Request | `SA_MATERIALREQUEST` |
| View Material Requests | `SA_MATERIALREQUEST_VIEW` |
| Approve/Reject | `SA_MATERIALREQUEST_APPROVE` |
| Process (Create Transfer/PO) | `SA_MATERIALREQUEST_PROCESS` |
| Delete Draft | `SA_MATERIALREQUEST_DELETE` |

---

## 5. Notification System

### 5.1 Notification Events

| Event | Recipients | Method |
|-------|------------|--------|
| Submitted | All users of **destination (To) location** | Email via SMTP |
| Approved | Requester | Email via SMTP |
| Rejected | Requester | Email via SMTP |
| Transfer Created | Requester | Email via SMTP |
| PO Created | Requester | Email via SMTP |
| Completed | Requester | Email via SMTP |

### 5.2 Get Destination Location Users

```php
function get_users_for_location($loc_code) {
    $sql = "SELECT DISTINCT u.id, u.user_id, u.real_name, u.email
            FROM ".TB_PREF."approval_loc_setup als
            JOIN ".TB_PREF."users u ON u.role_id = als.role_id
            WHERE als.loc_code = ".db_escape($loc_code)."
            AND u.email IS NOT NULL
            AND u.email != ''";
    return db_query($sql, "Could not get users for location");
}
```

### 5.3 Email Function

```php
function send_material_request_notification($request_id, $notification_type) {
    global $path_to_root;
    require_once($path_to_root . "/reporting/includes/class.smtp.inc");

    $company = get_company_prefs();
    $request = get_material_request($request_id);

    switch($notification_type) {
        case 'submitted':
            // Notify all users at destination location
            $recipients = get_users_for_location($request['to_loc']);
            $subject = sprintf(_("New Material Request %s Submitted"), $request['reference']);
            break;

        case 'approved':
            $recipients = get_user_by_id($request['requested_by']);
            $subject = sprintf(_("Material Request %s Approved"), $request['reference']);
            break;

        case 'rejected':
            $recipients = get_user_by_id($request['requested_by']);
            $subject = sprintf(_("Material Request %s Rejected"), $request['reference']);
            break;

        case 'transfer_created':
            $recipients = get_user_by_id($request['requested_by']);
            $subject = sprintf(_("Transfer Created for Material Request %s"), $request['reference']);
            break;

        case 'po_created':
            $recipients = get_user_by_id($request['requested_by']);
            $subject = sprintf(_("Purchase Order Created for Material Request %s"), $request['reference']);
            break;

        case 'completed':
            $recipients = get_user_by_id($request['requested_by']);
            $subject = sprintf(_("Material Request %s Completed"), $request['reference']);
            break;
    }

    // Build email body
    $body = build_material_request_email($request, $notification_type);

    // Send via SMTP
    $smtp = new smtp();
    $smtp->host = $company['smtp_host'];
    $smtp->port = $company['smtp_port'];
    $smtp->username = $company['smtp_username'];
    $smtp->password = $company['smtp_password'];

    while($recipient = db_fetch($recipients)) {
        if (!empty($recipient['email'])) {
            $smtp->from($company['email'], $company['coy_name']);
            $smtp->to($recipient['email']);
            $smtp->subject($subject);
            $smtp->body($body);
            $smtp->send();
        }
    }
}
```

---

## 6. Processing Screen Specification

### 6.1 Screen Layout

```
┌─────────────────────────────────────────────────────────────────────────────────────┐
│ MATERIAL REQUEST: MR-0001                                          Status: APPROVED │
├─────────────────────────────────────────────────────────────────────────────────────┤
│ Requested By: John Doe                    Request Date: 2026-04-06                  │
│ From Location: Central Warehouse          Required Date: 2026-04-10                 │
│ To Location: Branch A                     Priority: Urgent                          │
│ Memo: Monthly stock replenishment                                                   │
├─────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                      │
│ ITEMS                                                                                │
│ ┌────────┬─────────────┬───────────┬─────────────┬─────────┬───────────┬──────────┐│
│ │ Item   │ Description │ Requested │ Transferred │ Ordered │ Remaining │ Action   ││
│ ├────────┼─────────────┼───────────┼─────────────┼─────────┼───────────┼──────────┤│
│ │ITM-001 │ Widget A    │    100    │     50      │   30    │    20     │[Process] ││
│ │ITM-002 │ Widget B    │     50    │      0      │   50    │     0     │ Done     ││
│ │ITM-003 │ Widget C    │     25    │     25      │    0    │     0     │ Done     ││
│ └────────┴─────────────┴───────────┴─────────────┴─────────┴───────────┴──────────┘│
│                                                                                      │
├─────────────────────────────────────────────────────────────────────────────────────┤
│ PROCESS ITEM: ITM-001 - Widget A                              Remaining Qty: 20     │
├─────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                      │
│ OPTION 1: CREATE INVENTORY TRANSFER                                                  │
│ ┌─────────────────────────────────────────────────────────────────────────────────┐ │
│ │ Available Stock (Locations you have access to):                                 │ │
│ │ ┌─────────────────┬───────────────┬──────────────┬────────────────────────────┐ │ │
│ │ │ Location        │ Available Qty │ Transfer Qty │ Action                     │ │ │
│ │ ├─────────────────┼───────────────┼──────────────┼────────────────────────────┤ │ │
│ │ │ Warehouse A     │      30       │ [____15____] │ [Create Transfer]          │ │ │
│ │ │ Warehouse B     │      10       │ [____5_____] │ [Create Transfer]          │ │ │
│ │ │ Warehouse C     │       0       │     N/A      │ No Stock                   │ │ │
│ │ └─────────────────┴───────────────┴──────────────┴────────────────────────────┘ │ │
│ └─────────────────────────────────────────────────────────────────────────────────┘ │
│                                                                                      │
│ OPTION 2: CREATE PURCHASE ORDER                                                      │
│ ┌─────────────────────────────────────────────────────────────────────────────────┐ │
│ │ Supplier: [Select Supplier ▼]     Quantity: [____20____]    [Create PO]         │ │
│ └─────────────────────────────────────────────────────────────────────────────────┘ │
│                                                                                      │
├─────────────────────────────────────────────────────────────────────────────────────┤
│ PROCESSING HISTORY                                                                   │
│ ┌─────────────────────────────────────────────────────────────────────────────────┐ │
│ │ • Transfer #TR-0045: 30 units of ITM-001 from Warehouse A      2026-04-05 10:30 │ │
│ │ • Transfer #TR-0046: 20 units of ITM-001 from Warehouse B      2026-04-05 11:15 │ │
│ │ • PO #PO-0123: 30 units of ITM-001 from Supplier ABC           2026-04-06 09:00 │ │
│ │ • Transfer #TR-0047: 25 units of ITM-003 from Warehouse A      2026-04-06 09:30 │ │
│ │ • PO #PO-0124: 50 units of ITM-002 from Supplier XYZ           2026-04-06 10:00 │ │
│ └─────────────────────────────────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────────────────────────────────┘
```

### 6.2 Processing Rules

| Rule | Description |
|------|-------------|
| **Location Access** | Processor only sees locations they have access to via `approval_loc_setup` |
| **Quantity Limit** | Cannot transfer/order more than `quantity_remaining` |
| **Stock Check** | Cannot create transfer if source location has insufficient stock |
| **Multiple Transfers** | Can create multiple transfers from different locations for same item |
| **Multiple POs** | Can create multiple POs from different suppliers for same item |
| **Inline Processing** | Transfers and POs created without leaving the screen |
| **Auto Status Update** | Status changes to "Partially Fulfilled" or "Completed" automatically |

### 6.3 Create Transfer Function

```php
function create_transfer_from_material_request($request_id, $detail_id, $from_loc, $quantity) {
    global $Refs;

    $request = get_material_request($request_id);
    $detail = get_material_request_detail($detail_id);

    // Validate quantity
    $remaining = $detail['quantity_requested'] - $detail['quantity_transferred'] - $detail['quantity_ordered'];
    if ($quantity > $remaining) {
        display_error(_("Cannot transfer more than remaining quantity."));
        return false;
    }

    // Check stock availability
    $available = get_qoh_on_date($detail['stock_id'], $from_loc);
    if ($quantity > $available) {
        display_error(_("Insufficient stock at source location."));
        return false;
    }

    // Create transfer
    $items = array();
    $items[0] = new line_item($detail['stock_id'], $quantity,
                              get_standard_cost($detail['stock_id']),
                              $detail['description']);

    $ref = $Refs->get_next(ST_LOCTRANSFER, null, Today());
    $memo = sprintf(_("From Material Request %s"), $request['reference']);

    $transfer_no = add_stock_transfer($items, $from_loc, $request['to_loc'],
                                       Today(), $ref, $memo);

    if ($transfer_no) {
        // Log processing
        add_material_request_processing($request_id, $detail_id, ST_LOCTRANSFER,
                                        $transfer_no, $from_loc, null, $quantity);

        // Update detail quantities
        update_material_request_detail_transferred($detail_id, $quantity);

        // Update status
        update_material_request_status($request_id);

        // Add history
        add_material_request_history($request_id, 'transferred',
            json_encode(array(
                'transfer_no' => $transfer_no,
                'from_loc' => $from_loc,
                'stock_id' => $detail['stock_id'],
                'quantity' => $quantity
            )));

        // Send notification
        send_material_request_notification($request_id, 'transfer_created');

        return $transfer_no;
    }

    return false;
}
```

### 6.4 Create PO Function

```php
function create_po_from_material_request($request_id, $detail_id, $supplier_id, $quantity) {
    global $Refs;

    $request = get_material_request($request_id);
    $detail = get_material_request_detail($detail_id);

    // Validate quantity
    $remaining = $detail['quantity_requested'] - $detail['quantity_transferred'] - $detail['quantity_ordered'];
    if ($quantity > $remaining) {
        display_error(_("Cannot order more than remaining quantity."));
        return false;
    }

    // Create PO
    // ... (integrate with existing PO creation)

    if ($po_no) {
        // Log processing
        add_material_request_processing($request_id, $detail_id, ST_PURCHORDER,
                                        $po_no, null, $supplier_id, $quantity);

        // Update detail quantities
        update_material_request_detail_ordered($detail_id, $quantity);

        // Update status
        update_material_request_status($request_id);

        // Add history
        add_material_request_history($request_id, 'ordered',
            json_encode(array(
                'po_no' => $po_no,
                'supplier_id' => $supplier_id,
                'stock_id' => $detail['stock_id'],
                'quantity' => $quantity
            )));

        // Send notification
        send_material_request_notification($request_id, 'po_created');

        return $po_no;
    }

    return false;
}
```

### 6.5 Auto Status Update Logic

```php
function update_material_request_status($request_id) {
    $details = get_material_request_details($request_id);

    $all_complete = true;
    $any_processed = false;

    while ($detail = db_fetch($details)) {
        $remaining = $detail['quantity_requested'] - $detail['quantity_transferred'] - $detail['quantity_ordered'];

        if ($remaining > 0) {
            $all_complete = false;
        }

        if ($detail['quantity_transferred'] > 0 || $detail['quantity_ordered'] > 0) {
            $any_processed = true;
        }
    }

    if ($all_complete) {
        set_material_request_status($request_id, 5); // Completed
        send_material_request_notification($request_id, 'completed');
    } elseif ($any_processed) {
        set_material_request_status($request_id, 4); // Partially Fulfilled
    }
}
```

---

## 7. Approval Workflow

### 7.1 Integration with Existing System

Add `ST_MATERIALREQUEST` (106) to existing approval rules:

```php
// Admin can configure in approval settings:
// - Which roles can approve Material Requests
// - Approval levels (if multi-level approval needed)
```

### 7.2 Approval Functions

```php
function approve_material_request($request_id, $user_id, $comments = '') {
    begin_transaction();

    // Update status
    $sql = "UPDATE ".TB_PREF."material_request SET
            status = 3,
            approved_by = ".db_escape($user_id).",
            approved_date = NOW()
            WHERE request_id = ".db_escape($request_id);
    db_query($sql);

    // Add history
    add_material_request_history($request_id, 'approved', $comments);

    // Send notification to requester
    send_material_request_notification($request_id, 'approved');

    commit_transaction();
}

function reject_material_request($request_id, $user_id, $reason) {
    begin_transaction();

    // Update status
    $sql = "UPDATE ".TB_PREF."material_request SET
            status = 6,
            rejected_by = ".db_escape($user_id).",
            rejected_date = NOW(),
            rejection_reason = ".db_escape($reason)."
            WHERE request_id = ".db_escape($request_id);
    db_query($sql);

    // Add history
    add_material_request_history($request_id, 'rejected', $reason);

    // Send notification to requester
    send_material_request_notification($request_id, 'rejected');

    commit_transaction();
}
```

---

## 8. File Structure

### 8.1 New Files to Create

```
inventory/
├── material_request.php                    # Entry form
├── material_request_process.php            # Processing page
├── includes/
│   ├── db/
│   │   └── material_request_db.inc        # Database functions
│   ├── material_request_ui.inc            # UI helper functions
│   └── material_request_class.inc         # Request class
├── inquiry/
│   └── material_request_inquiry.php       # Inquiry/search page
└── view/
    └── view_material_request.php          # View page

reporting/
└── rep801.php                             # Material Request report
└── rep802.php                             # Pending Requests report

sql/
└── material_request_tables.sql            # Migration script
```

### 8.2 Files to Modify

| File | Changes |
|------|---------|
| `includes/types.inc` | Add `ST_MATERIALREQUEST` constant (106) |
| `includes/sysnames.inc` | Add "Material Request" to `$systypes_array` |
| `includes/access_levels.inc` | Add security areas |
| `applications/inventory.php` | Add menu entries |
| `sql/en_US-new.sql` | Add table definitions and refline |
| `admin/db/maintenance_db.inc` | Add backup support for new tables |

---

## 9. Menu Integration

### 9.1 Add to applications/inventory.php

```php
// Under Transactions section
$this->add_lapp_function(2, _("Material Request Entry"),
    "inventory/material_request.php?NewRequest=1", 'SA_MATERIALREQUEST');

// Under Inquiries section
$this->add_rapp_function(2, _("Material Request Inquiry"),
    "inventory/inquiry/material_request_inquiry.php", 'SA_MATERIALREQUEST_VIEW');

// Under Inquiries section (for processing)
$this->add_rapp_function(2, _("Process Material Requests"),
    "inventory/inquiry/material_request_inquiry.php?ProcessMode=1", 'SA_MATERIALREQUEST_PROCESS');
```

---

## 10. Reports

### 10.1 Report: rep801.php - Material Requests Report

**Parameters:**
- Date Range (From/To)
- From Location
- To Location
- Status
- Requested By

**Columns:**
- Reference
- Request Date
- From Location
- To Location
- Requested By
- Status
- Priority
- Total Items
- Total Qty Requested
- Total Qty Fulfilled
- Total Qty Remaining

### 10.2 Report: rep802.php - Pending Material Requests

**Parameters:**
- As of Date
- Location (To)
- Priority

**Columns:**
- Reference
- Request Date
- Required Date
- From Location
- To Location
- Requested By
- Priority
- Days Pending
- Items Pending
- Qty Pending

---

## 11. Implementation Phases

### Phase 1: Core Infrastructure (Week 1)
- [ ] Create SQL migration script (`sql/material_request_tables.sql`)
- [ ] Add `ST_MATERIALREQUEST` (106) to `includes/types.inc`
- [ ] Add "Material Request" to `includes/sysnames.inc`
- [ ] Add security areas to `includes/access_levels.inc`
- [ ] Add refline entry for `MR-0001` format
- [ ] Create `inventory/includes/material_request_class.inc`
- [ ] Create `inventory/includes/db/material_request_db.inc`

### Phase 2: Entry Form (Week 2)
- [ ] Create `inventory/material_request.php`
- [ ] Create `inventory/includes/material_request_ui.inc`
- [ ] Implement location field logic (locked/dropdown based on access)
- [ ] Implement item entry with searchable dropdown
- [ ] Implement draft save/load functionality
- [ ] Implement submission with status change
- [ ] Integrate attachment support

### Phase 3: Inquiry & View (Week 3)
- [ ] Create `inventory/inquiry/material_request_inquiry.php`
- [ ] Create `inventory/view/view_material_request.php`
- [ ] Add search/filter functionality
- [ ] Implement status display with color coding
- [ ] Add action buttons based on permissions and status
- [ ] Show processing history in view page

### Phase 4: Approval System (Week 4)
- [ ] Implement approval workflow integration
- [ ] Add approve/reject buttons in inquiry
- [ ] Implement rejection with reason
- [ ] Implement SMTP notification system
- [ ] Test email delivery for all notification types

### Phase 5: Processing (Week 5)
- [ ] Create `inventory/material_request_process.php`
- [ ] Implement stock availability display
- [ ] Implement inline transfer creation
- [ ] Implement inline PO creation (manual supplier)
- [ ] Implement quantity tracking and validation
- [ ] Implement auto status update
- [ ] Test multiple transfers/POs per request

### Phase 6: Reports & Integration (Week 6)
- [ ] Create `reporting/rep801.php` (Material Requests Report)
- [ ] Create `reporting/rep802.php` (Pending Requests Report)
- [ ] Add menu entries to `applications/inventory.php`
- [ ] Add backup support for new tables
- [ ] Comprehensive testing
- [ ] Bug fixes
- [ ] Documentation

---

## 12. Testing Checklist

### 12.1 Entry Form Tests
- [ ] **From Location** shows ALL active locations as free dropdown
- [ ] **To Location** shows correctly based on user's `approval_loc_setup` access
- [ ] To Location: Single location = locked field
- [ ] To Location: Multiple locations = dropdown
- [ ] From Location ≠ To Location validation works
- [ ] Items can be added regardless of stock availability
- [ ] Draft can be saved and reloaded
- [ ] Draft can be deleted by requester
- [ ] Attachments can be uploaded
- [ ] Submission changes status and sends notification

### 12.2 Approval Tests
- [ ] Only users with approval permission can approve/reject
- [ ] Approval changes status to "Approved"
- [ ] Rejection changes status to "Rejected" with reason
- [ ] Notifications sent correctly

### 12.3 Processing Tests
- [ ] Processor sees only locations they have access to
- [ ] Stock availability displayed correctly
- [ ] Cannot transfer more than remaining quantity
- [ ] Cannot transfer more than available stock
- [ ] Transfer created successfully without leaving screen
- [ ] PO created with manual supplier selection
- [ ] Multiple transfers from different locations work
- [ ] Multiple POs from different suppliers work
- [ ] Quantity tracking updates correctly
- [ ] Status changes to "Partially Fulfilled" when some items processed
- [ ] Status changes to "Completed" when all items fulfilled
- [ ] Processing history displays correctly

### 12.4 Notification Tests
- [ ] SMTP connection works
- [ ] Submission notification sent to destination location users
- [ ] Approval notification sent to requester
- [ ] Rejection notification sent to requester
- [ ] Transfer notification sent to requester
- [ ] PO notification sent to requester
- [ ] Completion notification sent to requester

### 12.5 Report Tests
- [ ] Material Requests Report generates correctly
- [ ] Pending Requests Report generates correctly
- [ ] Filters work correctly
- [ ] PDF and Excel export work

---

## 13. Summary

### New Database Objects
| Type | Count | Names |
|------|-------|-------|
| Tables | 4 | material_request, material_request_details, material_request_processing, material_request_history |
| Transaction Type | 1 | ST_MATERIALREQUEST (106) |
| Reference Line | 1 | MR-0001 format |

### New Files
| Type | Count |
|------|-------|
| PHP Files | 9 |
| SQL Migration | 1 |
| **Total** | **10** |

### Modified Files
| Count | Files |
|-------|-------|
| 6 | types.inc, sysnames.inc, access_levels.inc, inventory.php, en_US-new.sql, maintenance_db.inc |

### Security Areas
| Count | Names |
|-------|-------|
| 5 | SA_MATERIALREQUEST, SA_MATERIALREQUEST_VIEW, SA_MATERIALREQUEST_APPROVE, SA_MATERIALREQUEST_PROCESS, SA_MATERIALREQUEST_DELETE |

### Status Codes
| Count | Values |
|-------|--------|
| 7 | Draft, Submitted, Pending Approval, Approved, Partially Fulfilled, Completed, Rejected |

---

## 14. Approval Checklist

**Please confirm the following to begin implementation:**

- [ ] Transaction name: Material Request
- [ ] Reference format: MR-0001
- [ ] Database schema (4 tables)
- [ ] **From Location**: Free dropdown with ALL locations
- [ ] **To Location**: Locked/dropdown based on `approval_loc_setup`
- [ ] Entry form fields and behavior
- [ ] Status flow (7 statuses)
- [ ] Processing screen layout and functionality
- [ ] Security areas (5 permissions)
- [ ] Notification events and recipients
- [ ] Reports (2 reports)
- [ ] 6-week implementation timeline

---

**Reply with "APPROVED" to begin Phase 1 implementation.**

---

*Document Version: 2.0*
*Last Updated: April 2026*
*Status: Awaiting Final Approval*
