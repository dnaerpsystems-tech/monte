<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/

function add_stock_reconcile($items, $location, $date_, $reference, $memo_)
{
    global $SysPrefs, $path_to_root, $Refs;

    begin_transaction();
    $args = func_get_args();
    $args = (object)array_combine(array('items', 'location', 'date_', 'reference', 'memo_'), $args);
    $args->trans_no = 0;
    hook_db_prewrite($args, ST_INVRECONCILE);

    $adj_id = get_next_trans_no(ST_INVRECONCILE);

    if ($SysPrefs->loc_notification() == 1) {
        include_once($path_to_root . "/inventory/includes/inventory_db.inc");
        $st_ids = array();
        $st_names = array();
        $st_num = array();
        $st_reorder = array();
    }

    foreach ($items as $line_item) {
        if ($SysPrefs->loc_notification() == 1 && $line_item->quantity < 0) {
            $tmp = $line_item->quantity;
            $line_item->quantity = -$line_item->quantity;    // calculate_reorder_level expect positive qty
            $loc = calculate_reorder_level($location, $line_item, $st_ids, $st_names, $st_num, $st_reorder);
            $line_item->quantity = $tmp;
        }
        $qoh = get_qoh_on_date($line_item->stock_id,$location,$date_);
        $varience=$qoh-$line_item->quantity;
        $qty=$varience*-1;
        add_stock_reconcile_item($adj_id, $line_item->stock_id, $location, $date_, $reference,
            $qty, $line_item->standard_cost,$memo_,$line_item->quantity,$line_item->reconcile_code,$line_item->shelf_no);
    }

    add_comments(ST_INVRECONCILE, $adj_id, $date_, $memo_);

    $Refs->save(ST_INVRECONCILE, $adj_id, $reference);
    add_audit_trail(ST_INVRECONCILE, $adj_id, $date_);

    $args->trans_no = $adj_id;
    hook_db_postwrite($args, ST_INVRECONCILE);
    commit_transaction();
    if ($SysPrefs->loc_notification() == 1 && count($st_ids) > 0)
        send_reorder_email($loc, $st_ids, $st_names, $st_num, $st_reorder);

    return $adj_id;
}

//-------------------------------------------------------------------------------------------------------------

function void_stock_reconcile($type_no)
{
    hook_db_prevoid(ST_INVRECONCILE, $type_no);
    void_gl_trans(ST_INVRECONCILE, $type_no);
    void_stock_move(ST_INVRECONCILE, $type_no);
}

//-------------------------------------------------------------------------------------------------------------

function get_stock_reconcile_items($trans_no)
{
    $result = get_stock_moves(ST_INVRECONCILE, $trans_no);

    if (db_num_rows($result) == 0) {
        return null;
    }

    return $result;
}

//--------------------------------------------------------------------------------------------------

function add_stock_reconcile_item($adj_id, $stock_id, $location, $date_, $reference,
                                  $quantity, $standard_cost, $memo_,$variants=0,$reconciliation_code='',$shelf_no='')
{
    $mb_flag = get_mb_flag($stock_id);

    if (is_service($mb_flag)) {
        display_db_error("Cannot do inventory adjustment for Service item : $stock_id", "");
    }

    update_average_material_cost(null, $stock_id, $standard_cost, $quantity, $date_);

    if (is_fixed_asset($mb_flag)) {
        $sql = "UPDATE " . TB_PREF . "stock_master SET inactive=1
			WHERE stock_id=" . db_escape($stock_id);
        db_query($sql, "The inactive flag for the fixed asset could not be updated");
    }

    add_stock_move_reco(ST_INVRECONCILE, $stock_id, $adj_id, $location,
        $date_, $reference, $quantity, $standard_cost,
         0,'','','',$reconciliation_code,$shelf_no,$variants);

    $inv_value = $standard_cost * $quantity;
    $adj_value = $standard_cost * -($quantity);

    if (is_fixed_asset($mb_flag)) {
        // get the initial value of the fixed assset.
        $row = get_fixed_asset_move($stock_id, ST_SUPPRECEIVE);
        $inv_value = $row['price'] * $quantity;
        $adj_value = (-($row['price']) + $standard_cost) * $quantity;
    }

    if ($standard_cost > 0 || is_fixed_asset($mb_flag)) {
        $stock_gl_codes = get_stock_gl_code($stock_id);

        // Check if reconciliation account is empty
        if (empty($stock_gl_codes['reconciliation_account'])) {
            $stock_gl_codes['reconciliation_account'] = get_company_pref('default_recon_act');
        }

        add_gl_trans_std_cost(
            ST_INVRECONCILE,
            $adj_id,
            $date_,
            $stock_gl_codes['reconciliation_account'],
            $stock_gl_codes['dimension_id'],
            $stock_gl_codes['dimension2_id'],
            $memo_,
            $adj_value
        );
        add_gl_trans_std_cost(
            ST_INVRECONCILE,
            $adj_id,
            $date_,
            $stock_gl_codes['inventory_account'],
            $stock_gl_codes['dimension_id'],
            $stock_gl_codes['dimension2_id'],
            $memo_,
            $inv_value
        );
    }

    if (is_fixed_asset($mb_flag)) {
        // Additional gl entry for fixed asset.
        $grn_act = get_company_pref('default_loss_on_asset_disposal_act');
        add_gl_trans_std_cost(ST_INVRECONCILE, $adj_id, $date_, $grn_act, $stock_gl_codes['dimension_id'], $stock_gl_codes['dimension2_id'], $memo_, ($standard_cost * -($quantity)));
    }
}


function add_stock_move_reco($type, $stock_id, $trans_no, $location,
                        $date_, $reference, $quantity, $std_cost,
                             $price = 0, $units = '', $kit_item = '', $kit_uid = '',$reconciliation_code='',$shelf_no='',$variants=0)
{
    $date = date2sql($date_);


    $sql = "INSERT INTO " . TB_PREF . "stock_moves (stock_id, trans_no, type, loc_code,
		tran_date, reference, qty, standard_cost, price,p_units,kit_item,kit_uid,reconciliation_code,shelf_no,variants) VALUES ("
        . db_escape($stock_id) . ", " . db_escape($trans_no) . ", "
        . db_escape($type) . ", " . db_escape($location) . ", '$date', "
        . db_escape($reference) . ", "
        . db_escape($quantity) . ", " . db_escape($std_cost) . ","
        . db_escape($price) . "," . db_escape($units) . "," . db_escape($kit_item) . "," . db_escape($kit_uid) . ","
        . db_escape($reconciliation_code) . "," . db_escape($shelf_no) . "," . db_escape($variants) . ")";
    db_query($sql, "The stock movement record cannot be inserted");

    return db_insert_id();
}
function get_reconciliation_reason($id)
{
    $sql = "SELECT * FROM " . TB_PREF . "reconciliation_reason WHERE code=" . db_escape($id);

    $result = db_query($sql, "an unit of measure could not be retrieved");

    return db_fetch($result);
}

function get_ir_transaction($id) {
    $sql = "SELECT trans_type, user_id, created_date, loc_code, transaction, inactive, is_fixed_assets FROM ".TB_PREF."stock_reconciliation_draft WHERE draft_id = ".db_escape($id);

    $result = db_query($sql, 'could not get approval data');
    return db_fetch($result);
}

function save_ir_transaction($trans_type, $user, $date, $loc, $order, $fixed_assets=false) {
    $sql = "INSERT INTO ".TB_PREF."stock_reconciliation_draft(trans_type, user_id, created_date, loc_code, transaction";

    if(!empty($fixed_assets))
        $sql .= ", is_fixed_assets";

    $sql .= ") VALUES (".db_escape($trans_type). "," .db_escape($user). ",'".date2sql($date)."',".db_escape($loc).",'".serialize($order)."'";

    if(!empty($fixed_assets))
        $sql .= ", '1'";

    $sql .= ")";

    db_query($sql, 'could not save stock_reconciliation_draft data');
}

function update_ir_transaction($draft_id, $trans) {
    $sql = "UPDATE ".TB_PREF."stock_reconciliation_draft SET transaction = '".serialize($trans)."' WHERE draft_id = ".db_escape($draft_id);
    db_query($sql, 'could not update stock_reconciliation_draft record');
}

function approve_ir_transaction($draft_id, $approved_to) {
    $sql = "UPDATE ".TB_PREF."stock_reconciliation_draft SET approved_to_trans_id = ".db_escape($approved_to)." WHERE draft_id = ".db_escape($draft_id);

    db_query($sql, 'could not update stock_reconciliation_draft record');
}

function delete_ir_transaction($id) {
    $sql = "DELETE FROM ".TB_PREF."stock_reconciliation_draft WHERE draft_id = ".db_escape($id);
    db_query($sql, 'could not delete stock_reconciliation_draft data');
}

function get_reconcilation_sql($from_date, $to_date, $loc_code=false, $user=false, $show_processed=false) {
    $sql = "SELECT draft_id, created_date, user_id, loc_code, approved_to_trans_id FROM ".TB_PREF."stock_reconciliation_draft WHERE (created_date BETWEEN '".date2sql($from_date)."' AND '".date2sql($to_date)."')";

    if(!empty($loc_code))
        $sql .= " AND loc_code = ".db_escape($loc_code);
    if(!empty($user))
        $sql .= " AND user_id = ".db_escape($user);
    if(empty($show_processed))
        $sql .= " AND approved_to_trans_id = 0";

    return $sql;
}

function get_draft_items($draftid)
{

    $sql = "SELECT draft_id, created_date FROM " . TB_PREF . "stock_reconciliation_draft WHERE !inactive AND !approved_to_trans_id AND draft_id!=".db_escape($draftid);
    $sql .= " ORDER by draft_id";
    return db_query($sql, "could not get stock categories");
}
