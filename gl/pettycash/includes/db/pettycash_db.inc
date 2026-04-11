<?php
/**********************************************************************
 * Petty Cash Management Module - Database Functions
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

//==============================================================================
// PETTY CASH ACCOUNT FUNCTIONS
//==============================================================================

/**
 * Add a new petty cash account for a branch
 */
function add_petty_cash_account($loc_code, $pc_gl_account, $pc_name, $max_limit = 0)
{
    $sql = "INSERT INTO ".TB_PREF."petty_cash_accounts 
            (loc_code, pc_gl_account, pc_name, max_limit, created_by)
            VALUES (".db_escape($loc_code).", "
                   .db_escape($pc_gl_account).", "
                   .db_escape($pc_name).", "
                   .db_escape($max_limit).", "
                   .db_escape($_SESSION['wa_current_user']->user).")";
    
    db_query($sql, "Could not add petty cash account");
    return db_insert_id();
}

/**
 * Update a petty cash account
 */
function update_petty_cash_account($id, $pc_gl_account, $pc_name, $max_limit = 0)
{
    $sql = "UPDATE ".TB_PREF."petty_cash_accounts SET 
            pc_gl_account = ".db_escape($pc_gl_account).",
            pc_name = ".db_escape($pc_name).",
            max_limit = ".db_escape($max_limit)."
            WHERE id = ".db_escape($id);
    
    db_query($sql, "Could not update petty cash account");
    return true;
}

/**
 * Get petty cash account by ID
 */
function get_petty_cash_account($id)
{
    $sql = "SELECT pca.*, l.location_name, ca.account_name as gl_account_name
            FROM ".TB_PREF."petty_cash_accounts pca
            LEFT JOIN ".TB_PREF."locations l ON pca.loc_code = l.loc_code
            LEFT JOIN ".TB_PREF."chart_master ca ON pca.pc_gl_account = ca.account_code
            WHERE pca.id = ".db_escape($id);
    
    $result = db_query($sql, "Could not get petty cash account");
    return db_fetch($result);
}

/**
 * Get petty cash account by location code
 */
function get_petty_cash_account_by_location($loc_code)
{
    $sql = "SELECT pca.*, l.location_name, ca.account_name as gl_account_name
            FROM ".TB_PREF."petty_cash_accounts pca
            LEFT JOIN ".TB_PREF."locations l ON pca.loc_code = l.loc_code
            LEFT JOIN ".TB_PREF."chart_master ca ON pca.pc_gl_account = ca.account_code
            WHERE pca.loc_code = ".db_escape($loc_code)."
            AND pca.inactive = 0";
    
    $result = db_query($sql, "Could not get petty cash account");
    return db_fetch($result);
}

/**
 * Get all petty cash accounts
 */
function get_all_petty_cash_accounts($show_inactive = false)
{
    $sql = "SELECT pca.*, l.location_name, ca.account_name as gl_account_name
            FROM ".TB_PREF."petty_cash_accounts pca
            LEFT JOIN ".TB_PREF."locations l ON pca.loc_code = l.loc_code
            LEFT JOIN ".TB_PREF."chart_master ca ON pca.pc_gl_account = ca.account_code";
    
    if (!$show_inactive) {
        $sql .= " WHERE pca.inactive = 0";
    }
    
    $sql .= " ORDER BY l.location_name";
    
    return db_query($sql, "Could not get petty cash accounts");
}

/**
 * Check if location already has a petty cash account
 */
function location_has_petty_cash_account($loc_code, $exclude_id = 0)
{
    $sql = "SELECT COUNT(*) as cnt FROM ".TB_PREF."petty_cash_accounts 
            WHERE loc_code = ".db_escape($loc_code);
    
    if ($exclude_id > 0) {
        $sql .= " AND id != ".db_escape($exclude_id);
    }
    
    $result = db_query($sql, "Could not check petty cash account");
    $row = db_fetch($result);
    return $row['cnt'] > 0;
}

/**
 * Set petty cash account inactive status
 */
function set_petty_cash_account_inactive($id, $inactive)
{
    $sql = "UPDATE ".TB_PREF."petty_cash_accounts SET 
            inactive = ".db_escape($inactive)."
            WHERE id = ".db_escape($id);
    
    db_query($sql, "Could not update petty cash account status");
    return true;
}

/**
 * Get petty cash balance for a location
 */
function get_petty_cash_balance($loc_code, $date = null)
{
    $pc_account = get_petty_cash_account_by_location($loc_code);
    if (!$pc_account) {
        return 0;
    }
    
    $sql = "SELECT COALESCE(SUM(amount), 0) as balance
            FROM ".TB_PREF."gl_trans
            WHERE account = ".db_escape($pc_account['pc_gl_account']);
    
    if ($date) {
        $sql .= " AND tran_date <= '".date2sql($date)."'";
    }
    
    $result = db_query($sql, "Could not get petty cash balance");
    $row = db_fetch($result);
    return $row['balance'];
}

//==============================================================================
// PETTY CASH ISSUANCE FUNCTIONS
//==============================================================================

/**
 * Add a new petty cash issuance
 */
function add_petty_cash_issuance($loc_code, $issuance_date, $amount, $source_bank_account, 
                                  $memo = '', $reference = '')
{
    global $Refs;
    
    begin_transaction();
    
    if (empty($reference)) {
        $reference = $Refs->get_next(ST_PETTYCASH_ISSUANCE, null, $issuance_date);
    }
    
    $sql = "INSERT INTO ".TB_PREF."petty_cash_issuance 
            (reference, loc_code, issuance_date, amount, source_bank_account, memo_, issued_by)
            VALUES (".db_escape($reference).", "
                   .db_escape($loc_code).", "
                   ."'".date2sql($issuance_date)."', "
                   .db_escape($amount).", "
                   .db_escape($source_bank_account).", "
                   .db_escape($memo).", "
                   .db_escape($_SESSION['wa_current_user']->user).")";
    
    db_query($sql, "Could not add petty cash issuance");
    $issuance_id = db_insert_id();
    
    $Refs->save(ST_PETTYCASH_ISSUANCE, $issuance_id, $reference);
    
    add_petty_cash_history(1, $issuance_id, 'created', 
        json_encode(array('reference' => $reference, 'amount' => $amount)));
    
    commit_transaction();
    
    return $issuance_id;
}

/**
 * Update petty cash issuance with GL transaction details
 */
function update_petty_cash_issuance_trans($issuance_id, $trans_type, $trans_no)
{
    $sql = "UPDATE ".TB_PREF."petty_cash_issuance SET 
            trans_type = ".db_escape($trans_type).",
            trans_no = ".db_escape($trans_no)."
            WHERE issuance_id = ".db_escape($issuance_id);
    
    db_query($sql, "Could not update petty cash issuance");
    return true;
}

/**
 * Get petty cash issuance by ID
 */
function get_petty_cash_issuance($issuance_id)
{
    $sql = "SELECT pci.*, 
            l.location_name,
            pca.pc_name, pca.pc_gl_account,
            ba.bank_account_name, ba.account_code as bank_gl_account,
            u.real_name as issued_by_name
            FROM ".TB_PREF."petty_cash_issuance pci
            LEFT JOIN ".TB_PREF."locations l ON pci.loc_code = l.loc_code
            LEFT JOIN ".TB_PREF."petty_cash_accounts pca ON pci.loc_code = pca.loc_code
            LEFT JOIN ".TB_PREF."bank_accounts ba ON pci.source_bank_account = ba.id
            LEFT JOIN ".TB_PREF."users u ON pci.issued_by = u.id
            WHERE pci.issuance_id = ".db_escape($issuance_id);
    
    $result = db_query($sql, "Could not get petty cash issuance");
    return db_fetch($result);
}

/**
 * Get petty cash issuances with filters
 */
function get_petty_cash_issuances($from_date = '', $to_date = '', $loc_code = '')
{
    $sql = "SELECT pci.*, 
            l.location_name,
            pca.pc_name,
            ba.bank_account_name,
            u.real_name as issued_by_name
            FROM ".TB_PREF."petty_cash_issuance pci
            LEFT JOIN ".TB_PREF."locations l ON pci.loc_code = l.loc_code
            LEFT JOIN ".TB_PREF."petty_cash_accounts pca ON pci.loc_code = pca.loc_code
            LEFT JOIN ".TB_PREF."bank_accounts ba ON pci.source_bank_account = ba.id
            LEFT JOIN ".TB_PREF."users u ON pci.issued_by = u.id
            WHERE 1=1";
    
    if (!empty($from_date)) {
        $sql .= " AND pci.issuance_date >= '".date2sql($from_date)."'";
    }
    if (!empty($to_date)) {
        $sql .= " AND pci.issuance_date <= '".date2sql($to_date)."'";
    }
    if (!empty($loc_code)) {
        $sql .= " AND pci.loc_code = ".db_escape($loc_code);
    }
    
    $sql .= " ORDER BY pci.issuance_date DESC, pci.issuance_id DESC";
    
    return db_query($sql, "Could not get petty cash issuances");
}

//==============================================================================
// PETTY CASH EXPENSE FUNCTIONS
//==============================================================================

/**
 * Add a new petty cash expense header
 */
function add_petty_cash_expense($loc_code, $expense_date, $memo = '', $reference = '')
{
    global $Refs;
    
    begin_transaction();
    
    if (empty($reference)) {
        $reference = $Refs->get_next(ST_PETTYCASH_EXPENSE, null, $expense_date);
    }
    
    $sql = "INSERT INTO ".TB_PREF."petty_cash_expense 
            (reference, loc_code, expense_date, memo_, entered_by, status)
            VALUES (".db_escape($reference).", "
                   .db_escape($loc_code).", "
                   ."'".date2sql($expense_date)."', "
                   .db_escape($memo).", "
                   .db_escape($_SESSION['wa_current_user']->user).", "
                   ."0)";
    
    db_query($sql, "Could not add petty cash expense");
    $expense_id = db_insert_id();
    
    $Refs->save(ST_PETTYCASH_EXPENSE, $expense_id, $reference);
    
    add_petty_cash_history(2, $expense_id, 'created', 
        json_encode(array('reference' => $reference)));
    
    commit_transaction();
    
    return $expense_id;
}

/**
 * Update petty cash expense header
 */
function update_petty_cash_expense($expense_id, $expense_date, $memo = '')
{
    $sql = "UPDATE ".TB_PREF."petty_cash_expense SET 
            expense_date = '".date2sql($expense_date)."',
            memo_ = ".db_escape($memo)."
            WHERE expense_id = ".db_escape($expense_id);
    
    db_query($sql, "Could not update petty cash expense");
    
    add_petty_cash_history(2, $expense_id, 'edited');
    
    return true;
}

/**
 * Update expense totals
 */
function update_petty_cash_expense_totals($expense_id)
{
    $sql = "UPDATE ".TB_PREF."petty_cash_expense e SET 
            total_amount = (SELECT COALESCE(SUM(amount), 0) FROM ".TB_PREF."petty_cash_expense_details WHERE expense_id = e.expense_id),
            total_tax = (SELECT COALESCE(SUM(tax_amount), 0) FROM ".TB_PREF."petty_cash_expense_details WHERE expense_id = e.expense_id)
            WHERE expense_id = ".db_escape($expense_id);
    
    db_query($sql, "Could not update expense totals");
    return true;
}

/**
 * Get petty cash expense by ID
 */
function get_petty_cash_expense($expense_id)
{
    $sql = "SELECT pce.*, 
            l.location_name,
            pca.pc_name, pca.pc_gl_account,
            u.real_name as entered_by_name,
            ua.real_name as approved_by_name,
            ur.real_name as rejected_by_name
            FROM ".TB_PREF."petty_cash_expense pce
            LEFT JOIN ".TB_PREF."locations l ON pce.loc_code = l.loc_code
            LEFT JOIN ".TB_PREF."petty_cash_accounts pca ON pce.loc_code = pca.loc_code
            LEFT JOIN ".TB_PREF."users u ON pce.entered_by = u.id
            LEFT JOIN ".TB_PREF."users ua ON pce.approved_by = ua.id
            LEFT JOIN ".TB_PREF."users ur ON pce.rejected_by = ur.id
            WHERE pce.expense_id = ".db_escape($expense_id);
    
    $result = db_query($sql, "Could not get petty cash expense");
    return db_fetch($result);
}

/**
 * Get petty cash expenses with filters
 */
function get_petty_cash_expenses($from_date = '', $to_date = '', $loc_code = '', 
                                  $status = -1, $entered_by = 0)
{
    $sql = "SELECT pce.*, 
            l.location_name,
            pca.pc_name,
            u.real_name as entered_by_name,
            (pce.total_amount + pce.total_tax) as grand_total
            FROM ".TB_PREF."petty_cash_expense pce
            LEFT JOIN ".TB_PREF."locations l ON pce.loc_code = l.loc_code
            LEFT JOIN ".TB_PREF."petty_cash_accounts pca ON pce.loc_code = pca.loc_code
            LEFT JOIN ".TB_PREF."users u ON pce.entered_by = u.id
            WHERE 1=1";
    
    if (!empty($from_date)) {
        $sql .= " AND pce.expense_date >= '".date2sql($from_date)."'";
    }
    if (!empty($to_date)) {
        $sql .= " AND pce.expense_date <= '".date2sql($to_date)."'";
    }
    if (!empty($loc_code)) {
        $sql .= " AND pce.loc_code = ".db_escape($loc_code);
    }
    if ($status >= 0) {
        $sql .= " AND pce.status = ".db_escape($status);
    }
    if ($entered_by > 0) {
        $sql .= " AND pce.entered_by = ".db_escape($entered_by);
    }
    
    $sql .= " ORDER BY pce.expense_date DESC, pce.expense_id DESC";
    
    return db_query($sql, "Could not get petty cash expenses");
}

/**
 * Delete petty cash expense (only draft)
 */
function delete_petty_cash_expense($expense_id)
{
    $expense = get_petty_cash_expense($expense_id);
    if (!$expense || $expense['status'] != 0) {
        return false;
    }
    
    begin_transaction();
    
    $sql = "DELETE FROM ".TB_PREF."petty_cash_expense_details 
            WHERE expense_id = ".db_escape($expense_id);
    db_query($sql, "Could not delete expense details");
    
    $sql = "DELETE FROM ".TB_PREF."petty_cash_history 
            WHERE trans_type = 2 AND trans_id = ".db_escape($expense_id);
    db_query($sql, "Could not delete expense history");
    
    $sql = "DELETE FROM ".TB_PREF."petty_cash_expense 
            WHERE expense_id = ".db_escape($expense_id);
    db_query($sql, "Could not delete expense");
    
    commit_transaction();
    
    return true;
}

//==============================================================================
// PETTY CASH EXPENSE DETAIL FUNCTIONS
//==============================================================================

/**
 * Add expense detail line
 */
function add_petty_cash_expense_detail($expense_id, $expense_gl_account, $description, 
                                        $amount, $tax_type_id = null, $tax_amount = 0,
                                        $invoice_ref = '', $invoice_date = null,
                                        $dimension_id = 0, $dimension2_id = 0, $remarks = '')
{
    $sql = "INSERT INTO ".TB_PREF."petty_cash_expense_details 
            (expense_id, expense_gl_account, description, amount, tax_type_id, tax_amount,
             invoice_ref, invoice_date, dimension_id, dimension2_id, remarks)
            VALUES (".db_escape($expense_id).", "
                   .db_escape($expense_gl_account).", "
                   .db_escape($description).", "
                   .db_escape($amount).", "
                   .($tax_type_id ? db_escape($tax_type_id) : "NULL").", "
                   .db_escape($tax_amount).", "
                   .db_escape($invoice_ref).", "
                   .($invoice_date ? "'".date2sql($invoice_date)."'" : "NULL").", "
                   .db_escape($dimension_id).", "
                   .db_escape($dimension2_id).", "
                   .db_escape($remarks).")";
    
    db_query($sql, "Could not add expense detail");
    $detail_id = db_insert_id();
    
    update_petty_cash_expense_totals($expense_id);
    
    return $detail_id;
}

/**
 * Update expense detail line
 */
function update_petty_cash_expense_detail($detail_id, $expense_gl_account, $description,
                                           $amount, $tax_type_id = null, $tax_amount = 0,
                                           $invoice_ref = '', $invoice_date = null,
                                           $dimension_id = 0, $dimension2_id = 0, $remarks = '')
{
    $detail = get_petty_cash_expense_detail($detail_id);
    if (!$detail) {
        return false;
    }
    
    $sql = "UPDATE ".TB_PREF."petty_cash_expense_details SET 
            expense_gl_account = ".db_escape($expense_gl_account).",
            description = ".db_escape($description).",
            amount = ".db_escape($amount).",
            tax_type_id = ".($tax_type_id ? db_escape($tax_type_id) : "NULL").",
            tax_amount = ".db_escape($tax_amount).",
            invoice_ref = ".db_escape($invoice_ref).",
            invoice_date = ".($invoice_date ? "'".date2sql($invoice_date)."'" : "NULL").",
            dimension_id = ".db_escape($dimension_id).",
            dimension2_id = ".db_escape($dimension2_id).",
            remarks = ".db_escape($remarks)."
            WHERE detail_id = ".db_escape($detail_id);
    
    db_query($sql, "Could not update expense detail");
    
    update_petty_cash_expense_totals($detail['expense_id']);
    
    return true;
}

/**
 * Delete expense detail line
 */
function delete_petty_cash_expense_detail($detail_id)
{
    $detail = get_petty_cash_expense_detail($detail_id);
    if (!$detail) {
        return false;
    }
    
    $sql = "DELETE FROM ".TB_PREF."petty_cash_expense_details 
            WHERE detail_id = ".db_escape($detail_id);
    
    db_query($sql, "Could not delete expense detail");
    
    update_petty_cash_expense_totals($detail['expense_id']);
    
    return true;
}

/**
 * Get expense detail by ID
 */
function get_petty_cash_expense_detail($detail_id)
{
    $sql = "SELECT pced.*, ca.account_name as gl_account_name, tt.name as tax_name, tt.rate as tax_rate
            FROM ".TB_PREF."petty_cash_expense_details pced
            LEFT JOIN ".TB_PREF."chart_master ca ON pced.expense_gl_account = ca.account_code
            LEFT JOIN ".TB_PREF."tax_types tt ON pced.tax_type_id = tt.id
            WHERE pced.detail_id = ".db_escape($detail_id);
    
    $result = db_query($sql, "Could not get expense detail");
    return db_fetch($result);
}

/**
 * Get all details for an expense
 */
function get_petty_cash_expense_details($expense_id)
{
    $sql = "SELECT pced.*, ca.account_name as gl_account_name, tt.name as tax_name, tt.rate as tax_rate
            FROM ".TB_PREF."petty_cash_expense_details pced
            LEFT JOIN ".TB_PREF."chart_master ca ON pced.expense_gl_account = ca.account_code
            LEFT JOIN ".TB_PREF."tax_types tt ON pced.tax_type_id = tt.id
            WHERE pced.expense_id = ".db_escape($expense_id)."
            ORDER BY pced.detail_id";
    
    return db_query($sql, "Could not get expense details");
}

/**
 * Delete all details for an expense
 */
function delete_petty_cash_expense_details($expense_id)
{
    $sql = "DELETE FROM ".TB_PREF."petty_cash_expense_details 
            WHERE expense_id = ".db_escape($expense_id);
    
    db_query($sql, "Could not delete expense details");
    
    update_petty_cash_expense_totals($expense_id);
    
    return true;
}

//==============================================================================
// EXPENSE STATUS FUNCTIONS
//==============================================================================

/**
 * Submit expense for approval
 */
function submit_petty_cash_expense($expense_id)
{
    $sql = "UPDATE ".TB_PREF."petty_cash_expense SET 
            status = 1,
            submitted_date = NOW()
            WHERE expense_id = ".db_escape($expense_id)."
            AND status = 0";
    
    db_query($sql, "Could not submit expense");
    
    if (db_affected_rows() > 0) {
        add_petty_cash_history(2, $expense_id, 'submitted');
        return true;
    }
    return false;
}

/**
 * Approve expense
 */
function approve_petty_cash_expense($expense_id, $comments = '')
{
    $sql = "UPDATE ".TB_PREF."petty_cash_expense SET 
            status = 2,
            approved_by = ".db_escape($_SESSION['wa_current_user']->user).",
            approved_date = NOW()
            WHERE expense_id = ".db_escape($expense_id)."
            AND status = 1";
    
    db_query($sql, "Could not approve expense");
    
    if (db_affected_rows() > 0) {
        add_petty_cash_history(2, $expense_id, 'approved', $comments);
        return true;
    }
    return false;
}

/**
 * Reject expense
 */
function reject_petty_cash_expense($expense_id, $reason)
{
    $sql = "UPDATE ".TB_PREF."petty_cash_expense SET 
            status = 3,
            rejected_by = ".db_escape($_SESSION['wa_current_user']->user).",
            rejected_date = NOW(),
            rejection_reason = ".db_escape($reason)."
            WHERE expense_id = ".db_escape($expense_id)."
            AND status = 1";
    
    db_query($sql, "Could not reject expense");
    
    if (db_affected_rows() > 0) {
        add_petty_cash_history(2, $expense_id, 'rejected', $reason);
        return true;
    }
    return false;
}

/**
 * Update expense with GL transaction details
 */
function update_petty_cash_expense_trans($expense_id, $trans_type, $trans_no)
{
    $sql = "UPDATE ".TB_PREF."petty_cash_expense SET 
            trans_type = ".db_escape($trans_type).",
            trans_no = ".db_escape($trans_no)."
            WHERE expense_id = ".db_escape($expense_id);
    
    db_query($sql, "Could not update expense transaction");
    return true;
}

/**
 * Get status label
 */
function get_petty_cash_expense_status_label($status)
{
    $statuses = array(
        0 => _("Draft"),
        1 => _("Submitted"),
        2 => _("Approved"),
        3 => _("Rejected")
    );
    return isset($statuses[$status]) ? $statuses[$status] : _("Unknown");
}

//==============================================================================
// HISTORY FUNCTIONS
//==============================================================================

/**
 * Add history record
 */
function add_petty_cash_history($trans_type, $trans_id, $action, $comments = '', $details = '')
{
    $ip_address = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    
    $sql = "INSERT INTO ".TB_PREF."petty_cash_history 
            (trans_type, trans_id, action, action_by, comments, details, ip_address)
            VALUES (".db_escape($trans_type).", "
                   .db_escape($trans_id).", "
                   .db_escape($action).", "
                   .db_escape($_SESSION['wa_current_user']->user).", "
                   .db_escape($comments).", "
                   .db_escape($details).", "
                   .db_escape($ip_address).")";
    
    db_query($sql, "Could not add petty cash history");
    return db_insert_id();
}

/**
 * Get history for a transaction
 */
function get_petty_cash_history($trans_type, $trans_id)
{
    $sql = "SELECT pch.*, u.real_name as action_by_name
            FROM ".TB_PREF."petty_cash_history pch
            LEFT JOIN ".TB_PREF."users u ON pch.action_by = u.id
            WHERE pch.trans_type = ".db_escape($trans_type)."
            AND pch.trans_id = ".db_escape($trans_id)."
            ORDER BY pch.action_date DESC";
    
    return db_query($sql, "Could not get petty cash history");
}

//==============================================================================
// LOCATION/ACCESS HELPER FUNCTIONS
//==============================================================================

/**
 * Get user's accessible locations for petty cash
 */
function get_user_petty_cash_locations($user_id = 0)
{
    if ($user_id == 0) {
        $user_id = $_SESSION['wa_current_user']->user;
    }
    
    $sql = "SELECT role_id FROM ".TB_PREF."users WHERE id = ".db_escape($user_id);
    $result = db_query($sql, "Could not get user role");
    $user = db_fetch($result);
    
    if (!$user) {
        return db_query("SELECT 1 WHERE 0", "");
    }
    
    $role_id = $user['role_id'];
    
    $sql = "SELECT DISTINCT l.loc_code, l.location_name, pca.pc_name, pca.pc_gl_account
            FROM ".TB_PREF."approval_loc_setup als
            JOIN ".TB_PREF."locations l ON l.loc_code = als.loc_code
            JOIN ".TB_PREF."petty_cash_accounts pca ON pca.loc_code = l.loc_code
            WHERE als.role_id = ".db_escape($role_id)."
            AND l.inactive = 0
            AND pca.inactive = 0
            ORDER BY l.location_name";
    
    return db_query($sql, "Could not get user petty cash locations");
}

/**
 * Check if user has access to a location's petty cash
 */
function user_has_petty_cash_access($loc_code, $user_id = 0)
{
    if ($user_id == 0) {
        $user_id = $_SESSION['wa_current_user']->user;
    }
    
    if ($_SESSION['wa_current_user']->can_access('SA_PETTYCASH_APPROVE')) {
        return true;
    }
    
    $sql = "SELECT role_id FROM ".TB_PREF."users WHERE id = ".db_escape($user_id);
    $result = db_query($sql, "Could not get user role");
    $user = db_fetch($result);
    
    if (!$user) return false;
    
    $sql = "SELECT COUNT(*) as cnt FROM ".TB_PREF."approval_loc_setup 
            WHERE role_id = ".db_escape($user['role_id'])."
            AND loc_code = ".db_escape($loc_code);
    $result = db_query($sql, "Could not check location access");
    $row = db_fetch($result);
    
    return $row['cnt'] > 0;
}

/**
 * Get locations that have petty cash accounts set up
 */
function get_locations_with_petty_cash()
{
    $sql = "SELECT l.loc_code, l.location_name, pca.pc_name, pca.pc_gl_account, pca.id as pc_account_id
            FROM ".TB_PREF."locations l
            JOIN ".TB_PREF."petty_cash_accounts pca ON pca.loc_code = l.loc_code
            WHERE l.inactive = 0
            AND pca.inactive = 0
            ORDER BY l.location_name";
    
    return db_query($sql, "Could not get locations with petty cash");
}

/**
 * Get locations without petty cash accounts
 */
function get_locations_without_petty_cash()
{
    $sql = "SELECT l.loc_code, l.location_name
            FROM ".TB_PREF."locations l
            LEFT JOIN ".TB_PREF."petty_cash_accounts pca ON pca.loc_code = l.loc_code
            WHERE l.inactive = 0
            AND l.fixed_asset = 0
            AND pca.id IS NULL
            ORDER BY l.location_name";
    
    return db_query($sql, "Could not get locations without petty cash");
}
