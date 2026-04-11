# Monterose Project - TODOs

## Development Rules
- ✅ Git initialized and enabled
- ⚠️ **NEVER push to remote without user approval**
- ⚠️ **NEVER delete local files**
- 📝 Create complete file changes (not partial)
- 📝 Commit after each phase completion

## Completed - Material Request Module
- [x] All 6 Phases completed
- [x] Module fully functional

## Petty Cash Management Module

### Status: **Phase 3 COMPLETED - Starting Phase 4**

### Petty Cash Completed Phases
- [x] **Phase 1: Core Infrastructure & Database** - COMPLETED
- [x] **Phase 2: Branch Petty Cash Account Setup** - COMPLETED
- [x] **Phase 3: Petty Cash Issuance (Finance)** - COMPLETED

### Phase 1 Completed Items (Petty Cash)
- [x] SQL migration script (`sql/petty_cash_tables.sql`)
- [x] Transaction type constants `ST_PETTYCASH_ISSUANCE` (107) and `ST_PETTYCASH_EXPENSE` (108)
- [x] Added to `systypes_array` in sysnames.inc
- [x] Security section `SS_PETTYCASH` and 6 security areas in access_levels.inc
- [x] Reference lines for PCI-0001 and PCE-0001 formats
- [x] Directory structure under `gl/pettycash/`
- [x] Database functions (`gl/pettycash/includes/db/pettycash_db.inc`)

### Phase 2 Completed Items (Petty Cash)
- [x] Created `gl/pettycash/pc_setup.php` - Branch PC account configuration
- [x] Created `gl/pettycash/includes/pettycash_ui.inc` - UI helper functions
- [x] Link branches to GL accounts
- [x] Validation: prevent duplicate branch assignments
- [x] Display current balance for each branch
- [x] Edit/Delete functionality with dependency checks
- [x] Added menu entries to `applications/generalledger.php`

### Phase 3 Completed Items (Petty Cash)
- [x] Created `gl/pettycash/pc_issuance.php` - Issuance entry form
- [x] Automatic Journal Entry creation (Dr: PC Account, Cr: Bank)
- [x] Bank transaction recording
- [x] Max limit validation before issuance
- [x] Journal entry preview before processing
- [x] Created `gl/pettycash/view/view_issuance.php` - View issuance details
- [x] Created `gl/pettycash/inquiry/pc_balance_inquiry.php` - Balance inquiry
- [x] Email notification to branch users on issuance
- [x] History tracking for issuances

### Pending Phases (Petty Cash)
- [ ] Phase 4: Expense Entry (Branch Level)
- [ ] Phase 5: Approval Workflow
- [ ] Phase 6: GL Posting & Tax Handling
- [ ] Phase 7: Reports & Inquiries
- [ ] Phase 8: Testing & Documentation
