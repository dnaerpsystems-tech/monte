<?php
/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/
//-------------------------------------------------------------------------------------------------------------


function add_production_plan($Items, $location, $date_, $req_date_, $type, $reference, $memo_)
{
    global $Refs;

    begin_transaction();
    $sql = "INSERT INTO " . TB_PREF . "production_plan (loc, tran_date,req_date,type, reference, memo_) VALUES ("
        . db_escape($location) . ", "
        . db_escape(date2sql($date_)) . ", "
        . db_escape(date2sql($req_date_)) . ", "
        . db_escape($type) . ", "
        . db_escape($reference) . ", "
        . db_escape($memo_) . ")";
    db_query($sql, "Production Cannot be Added");
    $pr_id = db_insert_id();

    foreach ($Items as $line_item) {
        $sql = "INSERT INTO " . TB_PREF . "production_plan_details (plan_id, sales_order_id, stock_id, qty,memo_) VALUES ("
            . db_escape($pr_id) . ", "
            . db_escape($line_item->sales_order_id) . ", "
            . db_escape($line_item->stock_id) . ", "
            . db_escape($line_item->quantity) . ", "
            . db_escape($line_item->line_memo) . ")";
        db_query($sql, "Production Details Cannot be Added");
    }

    add_comments(ST_PRODUCTION_PLAN, $pr_id, $date_, $memo_);
    $Refs->save(ST_PRODUCTION_PLAN, $pr_id, $reference);
    commit_transaction();

    return $pr_id;
}

//-------------------------------------------------------------------------------------------------------------


function update_production_plan($id, $Items, $location, $date_, $req_date, $type, $reference, $memo_)
{
    global $SysPrefs, $path_to_root, $Refs;

    begin_transaction();
    $args = func_get_args();
    $args = (object)array_combine(array('id', 'Items', 'location',
        'date_', 'req_date', 'type', 'reference', 'memo_'), $args);
    $args->trans_no = 0;

    $sql = "UPDATE " . TB_PREF . "production_plan SET 
        loc =" . db_escape($location) . " ,
		tran_date = " . db_escape(date2sql($date_)) . ",
		req_date = " . db_escape(date2sql($req_date)) . ",
		type = " . db_escape($type) . ",
		reference = " . db_escape($reference) . ",
		memo_ = " . db_escape($memo_) . "
		
	   WHERE  trans_id=" . $id;

    db_query($sql, "order Cannot be Added");
    $sql = "DELETE FROM " . TB_PREF . "production_plan_details WHERE plan_id =" . db_escape($id);
    db_query($sql, "order Cannot be Added");
    foreach ($Items as $line_item) {

        $sql = "INSERT INTO " . TB_PREF . "production_plan_details (plan_id, sales_order_id, stock_id, qty,memo_) VALUES (";
        $sql .= $id . ", " . db_escape($line_item->sales_order_id) . ", " . db_escape($line_item->stock_id) . ", " . $line_item->quantity . "," . db_escape($line_item->line_memo) . ")";

        db_query($sql, "Production Details Cannot be Added");
    }


    $Refs->save(ST_PRODUCTION_PLAN, $id, $reference);


    commit_transaction();
    return $id;
}


function get_production_plan_header($trans_no)
{
    // retrieve common data from any two from/to move records
    $sql = "SELECT *  FROM " . TB_PREF . "production_plan tr
			WHERE   trans_id=" . db_escape($trans_no);
    $result = db_query($sql, "Could not get transfer common data");

    $data = db_fetch($result);

    return $data;
}

function get_production_plan_items($trans_no)
{
    $sql = "SELECT prd.*, item.description, item.units  FROM
        " . TB_PREF . "production_plan_details prd,
         " . TB_PREF . "stock_master item
			WHERE prd.stock_id = item.stock_id AND prd.plan_id=" . db_escape($trans_no);
    return db_query($sql, "Could not get data");
}


//-------------------------------------------------------------------------------------------------------------


function get_sql_for_production_plan_inquiry($from, $to, $location, $ref = '',
                                             $show_all = false, $stock_id = ALL_TEXT, $production_id = '')
{

    $sql = "SELECT
		tr.tran_date,
		tr.trans_id as trans_no,location.location_name,
		tr.reference,tr.status";
    $sql .= " FROM " . TB_PREF . "production_plan as tr 
            LEFT JOIN " . TB_PREF . "production_plan_details as pl ON tr.trans_id = pl.plan_id,"
        . TB_PREF . "locations as location WHERE tr.loc=location.loc_code
                 AND tr.tran_date >= '" . date2sql($from) . "'
		AND tr.tran_date <= '" . date2sql($to) . "'";

    if ($ref) {
        $sql .= " AND tr.reference LIKE " . db_escape("%$ref%");
    }


    if ($location != ALL_TEXT) {
        $sql .= " AND tr.loc=" . db_escape($location);
    }
    if (!$show_all)
        $sql .= " AND tr.trans_id NOT IN(SELECT production_id from  " . TB_PREF . "workorders)";

    if ($production_id != '') {
        $sql .= " AND tr.trans_id LIKE " . db_escape('%' . $production_id . '%');
    }


    if ($stock_id != ALL_TEXT) {
        $sql .= " AND pl.stock_id=" . db_escape($stock_id);
    }
    $sql .= " GROUP BY tr.tran_date, tr.trans_id";

    return $sql;
}


function add_work_order_pr($wo_ref, $loc_code, $units_reqd, $stock_id,
                           $type, $date_, $required_by, $memo_, $costs, $cr_acc, $labour, $cr_lab_acc, $production_id)
{
    global $Refs;

    begin_transaction();
    $args = func_get_args();
    $args = (object)array_combine(array('wo_ref', 'loc_code', 'units_reqd', 'stock_id',
        'type', 'date_', 'required_by', 'memo_', 'costs', 'cr_acc', 'labour', 'cr_lab_acc', 'production_id'), $args);

    $args->woid = 0;
    hook_db_prewrite($args, ST_WORKORDER);

    if ($type != WO_ADVANCED)
        $required_by = $date_;

    $date = date2sql($date_);
    $required = date2sql($required_by);
    $sql = "INSERT INTO " . TB_PREF . "workorders (wo_ref, loc_code, units_reqd, stock_id,
		type, date_, required_by,production_id)
    	VALUES (" . db_escape($wo_ref) . ", " . db_escape($loc_code) . ", "
        . db_escape($units_reqd) . ", " . db_escape($stock_id) . ",
		" . db_escape($type) . ", '$date', " . db_escape($required) . "," . db_escape($production_id) . ")";
    db_query($sql, "could not add work order");

    $woid = db_insert_id();

    add_comments(ST_WORKORDER, $woid, $required_by, $memo_);

    $Refs->save(ST_WORKORDER, $woid, $wo_ref);
    add_audit_trail(ST_WORKORDER, $woid, $date_);

    $args->woid = $woid;
    hook_db_postwrite($args, ST_WORKORDER);

    if ($type != WO_ADVANCED) {
        $stockitem = get_item($stock_id);
        release_work_order($woid, $date_, '');
        if ($costs != 0)
            add_wo_costs_journal($woid, $costs, WO_OVERHEAD, $cr_acc, $date_, $stockitem["dimension_id"], $stockitem["dimension2_id"]);

        if ($labour != 0)
            add_wo_costs_journal($woid, $labour, WO_LABOUR, $cr_lab_acc, $date_, $stockitem["dimension_id"], $stockitem["dimension2_id"]);

        if ($type == WO_UNASSEMBLY)
            $units_reqd = -$units_reqd;

        $ref = $Refs->get_next(ST_MANURECEIVE, null, $date_);
        work_order_produce($woid, $ref, $units_reqd, $date_, '', true);
    }

    commit_transaction();

    return $woid;
}

function get_all_production_plan_details($id)
{
    $sql = "SELECT *,pd.memo_ as wmemo  FROM " . TB_PREF . "production_plan_details pd 
           LEFT JOIN " . TB_PREF . "production_plan pl ON  pd.plan_id=pl.trans_id 
           where trans_id =" . db_escape($id);
    return db_query($sql, "Could not get data");
}

function delete_production_details($id)
{

    $sql = "DELETE FROM " . TB_PREF . "production_plan_details WHERE plan_id 
            IN (SELECT trans_id FROM " . TB_PREF . "production_plan WHERE trans_id = "
        . db_escape($id) . ")";
    db_query($sql, "order Detail Delete");
    $sql = "DELETE FROM " . TB_PREF . "production_plan WHERE trans_id = "
        . db_escape($id);
    db_query($sql, "order Header Delete");

}

function update_production_status($trans_no, $status)
{

    $sql = "UPDATE " . TB_PREF . "production_plan SET
			status=" . db_escape($status);
    $sql .= "WHERE trans_id=" . db_escape($trans_no);
    db_query($sql, "Attachment could not be updated");
}

