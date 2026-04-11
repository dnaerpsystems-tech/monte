# Monterose Project - TODOs

## Development Rules
- ✅ Git initialized and enabled
- ⚠️ **NEVER push to remote without user approval**
- ⚠️ **NEVER delete local files**
- 📝 Create complete file changes (not partial)
- 📝 Commit after each phase completion

## Completed
- [x] Clone repository from GitHub
- [x] Analyze existing system structure
- [x] Review database schema
- [x] Review approval workflow system
- [x] Review email notification system
- [x] Create detailed implementation plan for Inventory Requisition Module
- [x] Renamed module to "Material Request"
- [x] Updated From Location to be FREE dropdown (all locations)
- [x] Git initialized with initial commit (1707 files)

## Completed Phases
- [x] **Phase 1: Core Infrastructure** - COMPLETED
- [x] **Phase 2: Entry Form** - COMPLETED
- [x] **Phase 3: Inquiry Page** - COMPLETED
- [x] **Phase 4: Notification System** - COMPLETED
- [x] **Phase 5: Processing Page** - COMPLETED
- [x] **Phase 6: Reports & Integration** - COMPLETED

## Phase 1 Completed Items
- [x] SQL migration script (`sql/material_request_tables.sql`)
- [x] Transaction type constant `ST_MATERIALREQUEST` (106)
- [x] Added to `systypes_array` in sysnames.inc
- [x] Security areas (5 permissions) in access_levels.inc
- [x] Cart class (`inventory/includes/material_request_class.inc`)
- [x] Database functions (`inventory/includes/db/material_request_db.inc`)

## Phase 2 Completed Items
- [x] Created `inventory/material_request.php` - Main entry form
- [x] Created `inventory/includes/material_request_ui.inc` - UI helper functions
- [x] Created `inventory/view/view_material_request.php` - View page
- [x] Implemented location field logic (From: free dropdown, To: locked/dropdown)
- [x] Implemented item entry with searchable dropdown
- [x] Implemented draft save/load functionality
- [x] Implemented submission with status change
- [x] Added menu entries to `applications/inventory.php`

## Phase 3 Completed Items
- [x] Created `inventory/inquiry/material_request_inquiry.php`
- [x] Added search/filter functionality (date, location, status, reference)
- [x] Implemented status display with color coding
- [x] Implemented priority display with color coding
- [x] Added action buttons (View, Edit, Approve, Reject, Process, Delete)
- [x] Added reject dialog with reason input
- [x] Pagination using db_pager

## Phase 4 Completed Items
- [x] Created `inventory/includes/material_request_notification.inc`
- [x] Implemented SMTP email notifications using SmtpMailer class
- [x] Send notifications on submit (to all users at destination location)
- [x] Send notifications on approve (to requester)
- [x] Send notifications on reject (to requester with reason)
- [x] Send notifications on transfer created (to requester)
- [x] Send notifications on PO created (to requester)
- [x] Send notifications on completed (to requester)
- [x] HTML formatted email templates with company branding

## Phase 5 Completed Items
- [x] Created `inventory/material_request_process.php`
- [x] Show stock availability by location
- [x] Implement inline transfer creation
- [x] Implement inline PO creation with supplier selection
- [x] Implement quantity tracking and auto-status update
- [x] Processing history display
- [x] Link to view transfers and POs

## Phase 6 Completed Items
- [x] Created `reporting/rep801.php` - Material Requests Report
- [x] Created `reporting/rep802.php` - Pending Material Requests Report
- [x] Added report entries to `reporting/reports_main.php`
- [x] Added MR_STATUS and MR_PRIORITY parameter types to reports_classes.inc
- [x] Backup support automatic (all tables backed up by default)

## Module Complete! 🎉

All phases of the Material Request Module have been implemented:

### Files Created
| File | Purpose |
|------|---------|
| `sql/material_request_tables.sql` | Database migration script |
| `inventory/includes/material_request_class.inc` | Cart class |
| `inventory/includes/db/material_request_db.inc` | Database functions |
| `inventory/includes/material_request_ui.inc` | UI helper functions |
| `inventory/includes/material_request_notification.inc` | Email notifications |
| `inventory/material_request.php` | Entry form |
| `inventory/view/view_material_request.php` | View page |
| `inventory/inquiry/material_request_inquiry.php` | Inquiry/search page |
| `inventory/material_request_process.php` | Processing page |
| `reporting/rep801.php` | Material Requests Report |
| `reporting/rep802.php` | Pending Material Requests Report |

### Files Modified
| File | Changes |
|------|---------|
| `includes/types.inc` | Added ST_MATERIALREQUEST constant (106) |
| `includes/sysnames.inc` | Added "Material Request" to systypes_array |
| `includes/access_levels.inc` | Added 5 security areas |
| `applications/inventory.php` | Added menu entries |
| `reporting/reports_main.php` | Added report entries |
| `reporting/includes/reports_classes.inc` | Added MR_STATUS and MR_PRIORITY params |

## Confirmed Specifications
- **Module Name**: Material Request
- **Reference Format**: MR-0001 using reflines
- **From Location**: FREE dropdown (ALL locations)
- **To Location**: Locked/dropdown via 0_approval_loc_setup
- Approval System: Use existing 0_approval_rules
- Location Users: Via 0_approval_loc_setup
- Stock Validation: Flexible on entry, strict on processing
- PO Supplier: Manual selection
- Multi-Company: Not required
- Attachments: Use existing 0_attachments
- Reports: Current system format
- Email: class.smtp

## Notes
- This is a PHP-based ERP system (not a Node.js project)
- Includes modules: Sales, Purchasing, Inventory, Manufacturing, GL
- Has ZATCA (Saudi e-invoicing) integration
- Multi-language support (English/Arabic)
- Themed UI system with Bootstrap

## Project Structure
- `/access` - Login and authentication
- `/admin` - Administrative functions
- `/applications` - Application modules
- `/company` - Company-specific files
- `/dimensions` - Dimension management
- `/fixed_assets` - Fixed asset management
- `/gl` - General Ledger
- `/inventory` - Inventory management
- `/manufacturing` - Manufacturing module
- `/purchasing` - Purchasing module
- `/reporting` - Reports and PDF generation
- `/sales` - Sales module
- `/taxes` - Tax management
- `/themes` - UI themes
- `/zatca` - ZATCA e-invoicing integration

## Next Project: Petty Cash Management Module

### Status: **Phase 1 COMPLETED - Starting Phase 2**

### Petty Cash Completed Phases
- [x] **Phase 1: Core Infrastructure & Database** - COMPLETED

### Phase 1 Completed Items (Petty Cash)
- [x] SQL migration script (`sql/petty_cash_tables.sql`)
- [x] Transaction type constants `ST_PETTYCASH_ISSUANCE` (107) and `ST_PETTYCASH_EXPENSE` (108)
- [x] Added to `systypes_array` in sysnames.inc
- [x] Security section `SS_PETTYCASH` and 6 security areas in access_levels.inc
- [x] Reference lines for PCI-0001 and PCE-0001 formats
- [x] Directory structure under `gl/pettycash/`
- [x] Database functions (`gl/pettycash/includes/db/pettycash_db.inc`)

### Pending Phases (Petty Cash)
- [ ] Phase 2: Branch Petty Cash Account Setup
- [ ] Phase 3: Petty Cash Issuance (Finance)
- [ ] Phase 4: Expense Entry (Branch Level)
- [ ] Phase 5: Approval Workflow
- [ ] Phase 6: GL Posting & Tax Handling
- [ ] Phase 7: Reports & Inquiries
- [ ] Phase 8: Testing & Documentation
