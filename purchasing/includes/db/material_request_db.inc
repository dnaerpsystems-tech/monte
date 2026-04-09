<?php
/**********************************************************************
 * Material Request Module - Database Functions
 * Copyright (C) Monterose ERP System
 ***********************************************************************/

include_once($path_to_root . "/admin/db/approval_loc_settings_db.inc");

//------------------------------------------------------------------------------
// MATERIAL REQUEST HEADER FUNCTIONS
//------------------------------------------------------------------------------

/**
 * Add a new material request
 */
function add_material_request($from_loc, $to_loc, $request_date, $required_date, 
                               $priority, $memo, $reference = '')
{
    global $Refs;
    
    begin_transaction();
    
    if (empty($reference)) {
        $reference = $Refs->get_next(ST_MATERIALREQUEST, null, $request_date);
    }
    
    $sql = "INSERT INTO ".TB_PREF."material_request 
            (reference, from_loc, to_loc, request_date, required_date, 
             priority, status, requested_by, memo_)
            VALUES (".db_escape($reference).", "
                   .db_escape($from_loc).", "
                   .db_escape($to_loc).", "
                   ."'".date2sql($request_date)."', "
                   .(empty($required_date) ? "NULL" : "'".date2sql($required_date)."'").", "
                   .db_escape($priority).", "
                   ."0, "  // STATUS_DRAFT
                   .db_escape($_SESSION['wa_current_user']->user).", "
                   .db_escape($memo).")";
    
    db_query($sql, "Could not add material request");
    
    $request_id = db_insert_id();
    
    $Refs->save(ST_MATERIALREQUEST, $request_id, $reference);
    
    add_material_request_history($request_id, 'created', 
        json_encode(array('reference' => $reference)));
    
    commit_transaction();
    
    return $request_id;
}

/**
 * Update an existing material request
 */
function update_material_request($request_id, $from_loc, $to_loc, $request_date, 
                                  $required_date, $priority, $memo)
{
    begin_transaction();
    
    $sql = "UPDATE ".TB_PREF."material_request SET 
            from_loc = ".db_escape($from_loc).",
            to_loc = ".db_escape($to_loc).",
            request_date = '".date2sql($request_date)."',
            required_date = ".(empty($required_date) ? "NULL" : "'".date2sql($required_date)."'").",
            priority = ".db_escape($priority).",
            memo_ = ".db_escape($memo)."
            WHERE request_id = ".db_escape($request_id);
    
    db_query($sql, "Could not update material request");
    
    add_material_request_history($request_id, 'edited');
    
    commit_transaction();
    
    return true;
}

/**
 * Get a material request by ID
 */
function get_material_request($request_id)
{
    $sql = "SELECT mr.*, 
            lf.location_name as from_loc_name,
            lt.location_name as to_loc_name,
            u.real_name as requested_by_name,
            ua.real_name as approved_by_name,
            ur.real_name as rejected_by_name
            FROM ".TB_PREF."material_request mr
            LEFT JOIN ".TB_PREF."locations lf ON mr.from_loc = lf.loc_code
            LEFT JOIN ".TB_PREF."locations lt ON mr.to_loc = lt.loc_code
            LEFT JOIN ".TB_PREF."users u ON mr.requested_by = u.id
            LEFT JOIN ".TB_PREF."users ua ON mr.approved_by = ua.id
            LEFT JOIN ".TB_PREF."users ur ON mr.rejected_by = ur.id
            WHERE mr.request_id = ".db_escape($request_id);
    
    $result = db_query($sql, "Could not get material request");
    return db_fetch($result);
}

/**
 * Get material request by reference
 */
function get_material_request_by_reference($reference)
{
    $sql = "SELECT * FROM ".TB_PREF."material_request 
            WHERE reference = ".db_escape($reference);
    
    $result = db_query($sql, "Could not get material request by reference");
    return db_fetch($result);
}

/**
 * Delete a material request (only if draft)
 */
function delete_material_request($request_id)
{
    $request = get_material_request($request_id);
    
    if (!$request || $request['status'] != 0) {
        return false;
    }
    
    begin_transaction();
    
    // Delete details first (cascade should handle this, but be explicit)
    $sql = "DELETE FROM ".TB_PREF."material_request_details 
            WHERE request_id = ".db_escape($request_id);
    db_query($sql, "Could not delete material request details");
    
    // Delete history
    $sql = "DELETE FROM ".TB_PREF."material_request_history 
            WHERE request_id = ".db_escape($request_id);
    db_query($sql, "Could not delete material request history");
    
    // Delete main record
    $sql = "DELETE FROM ".TB_PREF."material_request 
            WHERE request_id = ".db_escape($request_id);
    db_query($sql, "Could not delete material request");
    
    commit_transaction();
    
    return true;
}

//------------------------------------------------------------------------------
// MATERIAL REQUEST DETAILS FUNCTIONS
//------------------------------------------------------------------------------

/**
 * Add a detail line to a material request
 */
function add_material_request_detail($request_id, $stock_id, $description, 
                                      $quantity, $unit, $remarks = '')
{
    $sql = "INSERT INTO ".TB_PREF."material_request_details 
            (request_id, stock_id, description, quantity_requested, unit, remarks)
            VALUES (".db_escape($request_id).", "
                   .db_escape($stock_id).", "
                   .db_escape($description).", "
                   .db_escape($quantity).", "
                   .db_escape($unit).", "
                   .db_escape($remarks).")";
    
    db_query($sql, "Could not add material request detail");
    
    return db_insert_id();
}

/**
 * Update a detail line
 */
function update_material_request_detail($detail_id, $quantity, $remarks = '')
{
    $sql = "UPDATE ".TB_PREF."material_request_details SET 
            quantity_requested = ".db_escape($quantity).",
            remarks = ".db_escape($remarks)."
            WHERE detail_id = ".db_escape($detail_id);
    
    db_query($sql, "Could not update material request detail");
    
    return true;
}

/**
 * Delete a detail line
 */
function delete_material_request_detail($detail_id)
{
    $sql = "DELETE FROM ".TB_PREF."material_request_details 
            WHERE detail_id = ".db_escape($detail_id);
    
    db_query($sql, "Could not delete material request detail");
    
    return true;
}

/**
 * Delete all details for a request
 */
function delete_material_request_details($request_id)
{
    $sql = "DELETE FROM ".TB_PREF."material_request_details 
            WHERE request_id = ".db_escape($request_id);
    
    db_query($sql, "Could not delete material request details");
    
    return true;
}

/**
 * Get all details for a material request
 */
function get_material_request_details($request_id)
{
    $sql = "SELECT mrd.*, 
            sm.description as item_description,
            sm.units as item_units,
            (mrd.quantity_requested - mrd.quantity_transferred - mrd.quantity_ordered) as quantity_remaining
            FROM ".TB_PREF."material_request_details mrd
            LEFT JOIN ".TB_PREF."stock_master sm ON mrd.stock_id = sm.stock_id
            WHERE mrd.request_id = ".db_escape($request_id)."
            ORDER BY mrd.detail_id";
    
    return db_query($sql, "Could not get material request details");
}

/**
 * Get a single detail line
 */
function get_material_request_detail($detail_id)
{
    $sql = "SELECT mrd.*, 
            (mrd.quantity_requested - mrd.quantity_transferred - mrd.quantity_ordered) as quantity_remaining
            FROM ".TB_PREF."material_request_details mrd
            WHERE mrd.detail_id = ".db_escape($detail_id);
    
    $result = db_query($sql, "Could not get material request detail");
    return db_fetch($result);
}

//------------------------------------------------------------------------------
// STATUS UPDATE FUNCTIONS
//------------------------------------------------------------------------------

/**
 * Submit a material request for approval
 */
function submit_material_request($request_id)
{
    begin_transaction();
    
    $sql = "UPDATE ".TB_PREF."material_request SET 
            status = 1
            WHERE request_id = ".db_escape($request_id)."
            AND status = 0";
    
    db_query($sql, "Could not submit material request");
    
    add_material_request_history($request_id, 'submitted');
    
    commit_transaction();
    
    return true;
}

/**
 * Approve a material request
 */
function approve_material_request($request_id, $comments = '')
{
    begin_transaction();
    
    $sql = "UPDATE ".TB_PREF."material_request SET 
            status = 3,
            approved_by = ".db_escape($_SESSION['wa_current_user']->user).",
            approved_date = NOW()
            WHERE request_id = ".db_escape($request_id)."
            AND status IN (1, 2)";
    
    db_query($sql, "Could not approve material request");
    
    add_material_request_history($request_id, 'approved', $comments);
    
    commit_transaction();
    
    return true;
}

/**
 * Reject a material request
 */
function reject_material_request($request_id, $reason)
{
    begin_transaction();
    
    $sql = "UPDATE ".TB_PREF."material_request SET 
            status = 6,
            rejected_by = ".db_escape($_SESSION['wa_current_user']->user).",
            rejected_date = NOW(),
            rejection_reason = ".db_escape($reason)."
            WHERE request_id = ".db_escape($request_id)."
            AND status IN (1, 2)";
    
    db_query($sql, "Could not reject material request");
    
    add_material_request_history($request_id, 'rejected', $reason);
    
    commit_transaction();
    
    return true;
}

/**
 * Resubmit a rejected material request
 */
function resubmit_material_request($request_id)
{
    begin_transaction();

    $sql = "UPDATE ".TB_PREF."material_request SET
            status = 1,
            rejected_by = NULL,
            rejected_date = NULL,
            rejection_reason = NULL
            WHERE request_id = ".db_escape($request_id)."
            AND status = 6";

    db_query($sql, "Could not resubmit material request");

    add_material_request_history($request_id, 'resubmitted');

    commit_transaction();

    return true;
}

/**
 * Update transferred quantity for a detail line
 */
function update_material_request_detail_transferred($detail_id, $quantity)
{
    $sql = "UPDATE ".TB_PREF."material_request_details SET 
            quantity_transferred = quantity_transferred + ".db_escape($quantity)."
            WHERE detail_id = ".db_escape($detail_id);
    
    db_query($sql, "Could not update transferred quantity");
    
    return true;
}

/**
 * Update ordered quantity for a detail line
 */
function update_material_request_detail_ordered($detail_id, $quantity)
{
    $sql = "UPDATE ".TB_PREF."material_request_details SET 
            quantity_ordered = quantity_ordered + ".db_escape($quantity)."
            WHERE detail_id = ".db_escape($detail_id);
    
    db_query($sql, "Could not update ordered quantity");
    
    return true;
}

/**
 * Update material request status based on fulfillment
 */
function update_material_request_status($request_id)
{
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
        add_material_request_history($request_id, 'completed');
    } elseif ($any_processed) {
        set_material_request_status($request_id, 4); // Partially Fulfilled
    }
    
    return true;
}

/**
 * Set material request status directly
 */
function set_material_request_status($request_id, $status)
{
    $sql = "UPDATE ".TB_PREF."material_request SET 
            status = ".db_escape($status)."
            WHERE request_id = ".db_escape($request_id);
    
    db_query($sql, "Could not update material request status");
    
    return true;
}

//------------------------------------------------------------------------------
// PROCESSING FUNCTIONS
//------------------------------------------------------------------------------

/**
 * Add a processing record
 */
function add_material_request_processing($request_id, $detail_id, $trans_type, 
                                          $trans_no, $from_loc, $supplier_id, $quantity)
{
    $sql = "INSERT INTO ".TB_PREF."material_request_processing 
            (request_id, detail_id, trans_type, trans_no, from_loc, supplier_id, 
             quantity, processed_by)
            VALUES (".db_escape($request_id).", "
                   .db_escape($detail_id).", "
                   .db_escape($trans_type).", "
                   .db_escape($trans_no).", "
                   .(empty($from_loc) ? "NULL" : db_escape($from_loc)).", "
                   .(empty($supplier_id) ? "NULL" : db_escape($supplier_id)).", "
                   .db_escape($quantity).", "
                   .db_escape($_SESSION['wa_current_user']->user).")";
    
    db_query($sql, "Could not add material request processing");
    
    return db_insert_id();
}

/**
 * Get processing records for a material request
 */
function get_material_request_processing($request_id)
{
    $sql = "SELECT mrp.*, 
            mrd.stock_id,
            mrd.description,
            u.real_name as processed_by_name,
            l.location_name as from_loc_name,
            s.supp_name as supplier_name
            FROM ".TB_PREF."material_request_processing mrp
            LEFT JOIN ".TB_PREF."material_request_details mrd ON mrp.detail_id = mrd.detail_id
            LEFT JOIN ".TB_PREF."users u ON mrp.processed_by = u.id
            LEFT JOIN ".TB_PREF."locations l ON mrp.from_loc = l.loc_code
            LEFT JOIN ".TB_PREF."suppliers s ON mrp.supplier_id = s.supplier_id
            WHERE mrp.request_id = ".db_escape($request_id)."
            ORDER BY mrp.processed_date DESC";
    
    return db_query($sql, "Could not get material request processing");
}

//------------------------------------------------------------------------------
// HISTORY FUNCTIONS
//------------------------------------------------------------------------------

/**
 * Add a history record
 */
function add_material_request_history($request_id, $action, $comments = '', $details = '')
{
    $sql = "INSERT INTO ".TB_PREF."material_request_history 
            (request_id, action, action_by, comments, details)
            VALUES (".db_escape($request_id).", "
                   .db_escape($action).", "
                   .db_escape($_SESSION['wa_current_user']->user).", "
                   .db_escape($comments).", "
                   .db_escape($details).")";
    
    db_query($sql, "Could not add material request history");
    
    return db_insert_id();
}

/**
 * Get history for a material request
 */
function get_material_request_history($request_id)
{
    $sql = "SELECT mrh.*, 
            u.real_name as action_by_name
            FROM ".TB_PREF."material_request_history mrh
            LEFT JOIN ".TB_PREF."users u ON mrh.action_by = u.id
            WHERE mrh.request_id = ".db_escape($request_id)."
            ORDER BY mrh.action_date DESC";
    
    return db_query($sql, "Could not get material request history");
}

//------------------------------------------------------------------------------
// INQUIRY / LIST FUNCTIONS
//------------------------------------------------------------------------------

/**
 * Get material requests with filters
 */
function get_material_requests($from_date = '', $to_date = '', $from_loc = '', 
                                $to_loc = '', $status = -1, $requested_by = 0,
                                $reference = '')
{
    $sql = "SELECT mr.*, 
            lf.location_name as from_loc_name,
            lt.location_name as to_loc_name,
            u.real_name as requested_by_name,
            (SELECT COUNT(*) FROM ".TB_PREF."material_request_details 
             WHERE request_id = mr.request_id) as item_count,
            (SELECT SUM(quantity_requested) FROM ".TB_PREF."material_request_details 
             WHERE request_id = mr.request_id) as total_qty
            FROM ".TB_PREF."material_request mr
            LEFT JOIN ".TB_PREF."locations lf ON mr.from_loc = lf.loc_code
            LEFT JOIN ".TB_PREF."locations lt ON mr.to_loc = lt.loc_code
            LEFT JOIN ".TB_PREF."users u ON mr.requested_by = u.id
            WHERE 1=1";
    
    if (!empty($from_date)) {
        $sql .= " AND mr.request_date >= '".date2sql($from_date)."'";
    }
    if (!empty($to_date)) {
        $sql .= " AND mr.request_date <= '".date2sql($to_date)."'";
    }
    if (!empty($from_loc)) {
        $sql .= " AND mr.from_loc = ".db_escape($from_loc);
    }
    if (!empty($to_loc)) {
        $sql .= " AND mr.to_loc = ".db_escape($to_loc);
    }
    if ($status >= 0) {
        $sql .= " AND mr.status = ".db_escape($status);
    }
    if ($requested_by > 0) {
        $sql .= " AND mr.requested_by = ".db_escape($requested_by);
    }
    if (!empty($reference)) {
        $sql .= " AND mr.reference LIKE ".db_escape('%'.$reference.'%');
    }
    
    $sql .= " ORDER BY mr.request_date DESC, mr.request_id DESC";
    
    return db_query($sql, "Could not get material requests");
}

//------------------------------------------------------------------------------
// LOCATION HELPER FUNCTIONS
//------------------------------------------------------------------------------

/**
 * Get all active locations (for From Location dropdown)
 */
function get_all_locations_for_request()
{
    $sql = "SELECT loc_code, location_name 
            FROM ".TB_PREF."locations 
            WHERE inactive = 0 
            ORDER BY location_name";
    
    return db_query($sql, "Could not get locations");
}

/**
 * Get user's accessible locations (for To Location dropdown)
 */
function get_user_locations_for_request($user_id = 0)
{
    if ($user_id == 0) {
        $user_id = $_SESSION['wa_current_user']->user;
    }
    
    // Get user's role
    $sql = "SELECT role_id FROM ".TB_PREF."users WHERE id = ".db_escape($user_id);
    $result = db_query($sql, "Could not get user role");
    $user = db_fetch($result);
    
    if (!$user) {
        return db_query("SELECT 1 WHERE 0", ""); // Empty result
    }
    
    $role_id = $user['role_id'];
    
    // Get locations from approval_loc_setup
    $sql = "SELECT DISTINCT l.loc_code, l.location_name
            FROM ".TB_PREF."approval_loc_setup als
            JOIN ".TB_PREF."locations l ON l.loc_code = als.loc_code
            WHERE als.role_id = ".db_escape($role_id)."
            AND l.inactive = 0
            ORDER BY l.location_name";
    
    return db_query($sql, "Could not get user locations");
}

/**
 * Check if user has access to a location
 */
function user_has_location_access($loc_code, $user_id = 0)
{
    if ($user_id == 0) {
        $user_id = $_SESSION['wa_current_user']->user;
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
 * Get users for a location (for notifications)
 */
function get_users_for_location($loc_code)
{
    $sql = "SELECT DISTINCT u.id, u.user_id, u.real_name, u.email
            FROM ".TB_PREF."approval_loc_setup als
            JOIN ".TB_PREF."users u ON u.role_id = als.role_id
            WHERE als.loc_code = ".db_escape($loc_code)."
            AND u.email IS NOT NULL 
            AND u.email != ''
            AND u.inactive = 0";
    
    return db_query($sql, "Could not get users for location");
}
