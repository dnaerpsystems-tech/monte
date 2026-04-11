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
            rejected_by = NULL,
            rejected_date = NULL,
            rejection_reason = NULL,
            submitted_date = NOW()
            WHERE expense_id = ".db_escape($expense_id)."
            AND (status = 0 OR status = 3)";
    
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
        3 => _("Rejected"),
        4 => _("Voided")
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

//==============================================================================
// APPROVAL WORKFLOW WITH GL POSTING (Phase 5 & 6)
//==============================================================================

/**
 * Approve petty cash expense and create GL entries
 * This is the main function for Phase 6 - GL Posting
 * 
 * Creates journal entry:
 * - Dr: Expense GL Account(s) (net amounts)
 * - Dr: Tax Payable Account (tax amounts if applicable)
 * - Cr: Branch Petty Cash GL Account (total)
 */
function approve_petty_cash_expense_with_gl($expense_id, $approval_comments = '')
{
    global $Refs;
    
    $expense = get_petty_cash_expense($expense_id);
    if (!$expense) {
        return array('success' => false, 'error' => _("Expense not found."));
    }
    
    if ($expense['status'] != 1) {
        return array('success' => false, 'error' => _("Only submitted expenses can be approved."));
    }
    
    // Get petty cash account for the branch
    $pc_account = get_petty_cash_account_by_location($expense['loc_code']);
    if (!$pc_account) {
        return array('success' => false, 'error' => _("Petty cash account not found for this branch."));
    }
    
    // Calculate total
    $total = $expense['total_amount'] + $expense['total_tax'];
    
    // Check balance
    $balance = get_petty_cash_balance($expense['loc_code']);
    if ($total > $balance) {
        return array('success' => false, 'error' => sprintf(
            _("Insufficient petty cash balance. Required: %s, Available: %s"),
            price_format($total),
            price_format($balance)
        ));
    }
    
    begin_transaction();
    
    // Get next journal entry number
    $trans_no = get_next_trans_no(ST_JOURNAL);
    $trans_date = sql2date($expense['expense_date']);
    $reference = $expense['reference'];
    
    // Get expense details
    $details = get_petty_cash_expense_details($expense_id);
    
    // Create GL entries for each expense line
    while ($detail = db_fetch($details)) {
        // Debit: Expense Account (net amount)
        add_gl_trans(
            ST_JOURNAL, 
            $trans_no, 
            $trans_date, 
            $detail['expense_gl_account'],
            $detail['dimension_id'] ? $detail['dimension_id'] : 0, 
            $detail['dimension2_id'] ? $detail['dimension2_id'] : 0, 
            $detail['description'], 
            $detail['amount'], 
            null
        );
        
        // Debit: Tax Account (tax amount) if applicable
        if ($detail['tax_amount'] > 0 && $detail['tax_type_id']) {
            $tax_type = get_tax_type($detail['tax_type_id']);
            if ($tax_type && $tax_type['purchasing_gl_code']) {
                add_gl_trans(
                    ST_JOURNAL, 
                    $trans_no, 
                    $trans_date, 
                    $tax_type['purchasing_gl_code'],
                    0, 
                    0, 
                    _("VAT Input") . " - " . $detail['description'], 
                    $detail['tax_amount'], 
                    null
                );
            }
        }
    }
    
    // Credit: Petty Cash Account (total amount)
    add_gl_trans(
        ST_JOURNAL, 
        $trans_no, 
        $trans_date, 
        $pc_account['pc_gl_account'],
        0, 
        0, 
        sprintf(_("Petty Cash Expense: %s"), $reference), 
        -$total, 
        null
    );
    
    
    // Add journal header
    add_journal(
        ST_JOURNAL, 
        $trans_no, 
        $total, 
        $trans_date, 
        get_company_pref('curr_default'), 
        $reference, 
        '', 
        1, 
        $trans_date, 
        $trans_date
    );
    
    // Save reference for the GL Journal entry (so it shows in GL transaction view)
    $Refs->save(ST_JOURNAL, $trans_no, $reference);
    // Add comments
    $comment = sprintf(_("Petty Cash Expense from %s"), $pc_account['pc_name']);
    if (!empty($approval_comments)) {
        $comment .= " - " . $approval_comments;
    }
    add_comments(ST_JOURNAL, $trans_no, $trans_date, $comment);
    
    // Update expense status
    $sql = "UPDATE ".TB_PREF."petty_cash_expense SET 
            status = 2, 
            approved_by = ".db_escape($_SESSION['wa_current_user']->user).", 
            approved_date = NOW(), 
            trans_type = ".ST_JOURNAL.", 
            trans_no = ".db_escape($trans_no)." 
            WHERE expense_id = ".db_escape($expense_id);
    db_query($sql, "Could not update expense status");
    
    // Add audit history
    add_petty_cash_history(
        2, 
        $expense_id, 
        'approved', 
        $approval_comments,
        json_encode(array(
            'journal_type' => ST_JOURNAL,
            'journal_no' => $trans_no,
            'amount' => $total,
            'balance_before' => $balance,
            'balance_after' => $balance - $total
        ))
    );
    
    commit_transaction();
    
    return array(
        'success' => true, 
        'trans_no' => $trans_no,
        'reference' => $reference,
        'amount' => $total
    );
}

/**
 * Void an approved petty cash expense
 * Reverses the GL entries
 */
function void_petty_cash_expense($expense_id, $void_reason = '')
{
    global $Refs;
    
    $expense = get_petty_cash_expense($expense_id);
    if (!$expense) {
        return array('success' => false, 'error' => _("Expense not found."));
    }
    
    if ($expense['status'] != 2) {
        return array('success' => false, 'error' => _("Only approved expenses can be voided."));
    }
    
    if (empty($expense['trans_no'])) {
        return array('success' => false, 'error' => _("No GL transaction found for this expense."));
    }
    
    begin_transaction();
    
    // Void the journal entry
    void_journal_trans(ST_JOURNAL, $expense['trans_no'], true);
    
    // Update expense status to voided (status 4)
    $sql = "UPDATE ".TB_PREF."petty_cash_expense SET 
            status = 4, 
            rejected_by = ".db_escape($_SESSION['wa_current_user']->user).", 
            rejected_date = NOW(),
            rejection_reason = ".db_escape($void_reason)."
            WHERE expense_id = ".db_escape($expense_id);
    db_query($sql, "Could not void expense");
    
    // Add audit history
    add_petty_cash_history(
        2, 
        $expense_id, 
        'voided', 
        $void_reason,
        json_encode(array(
            'journal_no' => $expense['trans_no'],
            'voided_by' => $_SESSION['wa_current_user']->user
        ))
    );
    
    commit_transaction();
    
    return array('success' => true);
}

/**
 * Get users with petty cash approval permission
 */
function get_petty_cash_approvers()
{
    $sql = "SELECT u.id, u.user_id, u.real_name, u.email
            FROM ".TB_PREF."users u
            WHERE u.inactive = 0
            ORDER BY u.real_name";
    return db_query($sql, "Could not get approvers");
}

/**
 * Get pending approval count for dashboard
 */
function get_pending_petty_cash_approvals_count($loc_code = '')
{
    $sql = "SELECT COUNT(*) as cnt FROM ".TB_PREF."petty_cash_expense WHERE status = 1";
    if (!empty($loc_code)) {
        $sql .= " AND loc_code = ".db_escape($loc_code);
    }
    $result = db_query($sql, "Could not count pending approvals");
    $row = db_fetch($result);
    return $row['cnt'];
}

/**
 * Get expense summary for a date range
 */
function get_petty_cash_expense_summary($from_date, $to_date, $loc_code = '', $status = -1)
{
    $sql = "SELECT 
                pce.loc_code,
                l.location_name,
                COUNT(*) as expense_count,
                SUM(pce.total_amount) as total_net,
                SUM(pce.total_tax) as total_tax,
                SUM(pce.total_amount + pce.total_tax) as total_gross
            FROM ".TB_PREF."petty_cash_expense pce
            LEFT JOIN ".TB_PREF."locations l ON pce.loc_code = l.loc_code
            WHERE pce.expense_date >= '".date2sql($from_date)."'
            AND pce.expense_date <= '".date2sql($to_date)."'";
    
    if (!empty($loc_code)) {
        $sql .= " AND pce.loc_code = ".db_escape($loc_code);
    }
    if ($status >= 0) {
        $sql .= " AND pce.status = ".db_escape($status);
    }
    
    $sql .= " GROUP BY pce.loc_code, l.location_name
              ORDER BY l.location_name";
    
    return db_query($sql, "Could not get expense summary");
}

/**
 * Get expense by GL account for reporting
 */
function get_petty_cash_expenses_by_gl_account($from_date, $to_date, $loc_code = '')
{
    $sql = "SELECT 
                d.expense_gl_account,
                ca.account_name,
                SUM(d.amount) as total_amount,
                SUM(d.tax_amount) as total_tax,
                COUNT(DISTINCT e.expense_id) as expense_count
            FROM ".TB_PREF."petty_cash_expense_details d
            JOIN ".TB_PREF."petty_cash_expense e ON d.expense_id = e.expense_id
            LEFT JOIN ".TB_PREF."chart_master ca ON d.expense_gl_account = ca.account_code
            WHERE e.status = 2
            AND e.expense_date >= '".date2sql($from_date)."'
            AND e.expense_date <= '".date2sql($to_date)."'";
    
    if (!empty($loc_code)) {
        $sql .= " AND e.loc_code = ".db_escape($loc_code);
    }
    
    $sql .= " GROUP BY d.expense_gl_account, ca.account_name
              ORDER BY ca.account_name";
    
    return db_query($sql, "Could not get expenses by GL account");
}

/**
 * Get issuance vs utilization report data
 */
function get_petty_cash_issuance_utilization($from_date, $to_date, $loc_code = '')
{
    $from_sql = date2sql($from_date);
    $to_sql = date2sql($to_date);
    
    $sql = "SELECT 
                l.loc_code,
                l.location_name,
                pca.pc_name,
                COALESCE(iss.total_issued, 0) as total_issued,
                COALESCE(exp.total_utilized, 0) as total_utilized,
                COALESCE(iss.total_issued, 0) - COALESCE(exp.total_utilized, 0) as net_change
            FROM ".TB_PREF."locations l
            JOIN ".TB_PREF."petty_cash_accounts pca ON l.loc_code = pca.loc_code
            LEFT JOIN (
                SELECT loc_code, SUM(amount) as total_issued
                FROM ".TB_PREF."petty_cash_issuance
                WHERE issuance_date >= '$from_sql' AND issuance_date <= '$to_sql'
                GROUP BY loc_code
            ) iss ON l.loc_code = iss.loc_code
            LEFT JOIN (
                SELECT loc_code, SUM(total_amount + total_tax) as total_utilized
                FROM ".TB_PREF."petty_cash_expense
                WHERE status = 2
                AND expense_date >= '$from_sql' AND expense_date <= '$to_sql'
                GROUP BY loc_code
            ) exp ON l.loc_code = exp.loc_code
            WHERE l.inactive = 0 AND pca.inactive = 0";
    
    if (!empty($loc_code)) {
        $sql .= " AND l.loc_code = ".db_escape($loc_code);
    }
    
    $sql .= " ORDER BY l.location_name";
    
    return db_query($sql, "Could not get issuance utilization data");
}

/**
 * Get petty cash audit trail
 */
function get_petty_cash_audit_trail($from_date, $to_date, $trans_type = 0, $loc_code = '', $user_id = 0)
{
    $from_sql = date2sql($from_date);
    $to_sql = date2sql($to_date);
    
    $sql = "SELECT 
                h.history_id,
                h.trans_type,
                h.trans_id,
                h.action,
                h.action_date,
                h.comments,
                h.details,
                h.ip_address,
                u.real_name as action_by_name,
                CASE h.trans_type 
                    WHEN 1 THEN i.reference 
                    WHEN 2 THEN e.reference 
                END as reference,
                CASE h.trans_type 
                    WHEN 1 THEN i.loc_code 
                    WHEN 2 THEN e.loc_code 
                END as loc_code,
                l.location_name
            FROM ".TB_PREF."petty_cash_history h
            LEFT JOIN ".TB_PREF."users u ON h.action_by = u.id
            LEFT JOIN ".TB_PREF."petty_cash_issuance i ON h.trans_type = 1 AND h.trans_id = i.issuance_id
            LEFT JOIN ".TB_PREF."petty_cash_expense e ON h.trans_type = 2 AND h.trans_id = e.expense_id
            LEFT JOIN ".TB_PREF."locations l ON l.loc_code = COALESCE(i.loc_code, e.loc_code)
            WHERE DATE(h.action_date) >= '$from_sql'
            AND DATE(h.action_date) <= '$to_sql'";
    
    if ($trans_type > 0) {
        $sql .= " AND h.trans_type = ".db_escape($trans_type);
    }
    if (!empty($loc_code)) {
        $sql .= " AND (i.loc_code = ".db_escape($loc_code)." OR e.loc_code = ".db_escape($loc_code).")";
    }
    if ($user_id > 0) {
        $sql .= " AND h.action_by = ".db_escape($user_id);
    }
    
    $sql .= " ORDER BY h.action_date DESC, h.history_id DESC";
    
    return db_query($sql, "Could not get audit trail");
}
