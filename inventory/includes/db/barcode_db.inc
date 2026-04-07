<?php
/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/
function add_barcode($barcode, $barcode_type, $units, $stock_id, $factor = 1, $conv_direction = 'conv_to_base')
{
    begin_transaction();
    $sql = "INSERT INTO " . TB_PREF . "barcode (stock_id, barcode, barcode_type,units,factor,conv_direction) 
		VALUES ('" . $stock_id . "', " . db_escape($barcode) . "," . db_escape($barcode_type)
        . ", " . db_escape($units) . ", " . db_escape($factor) . ", " . db_escape($conv_direction) . ")";

    db_query($sql, "an barcode could not be added");
    delete_item_kit($barcode);
    $item = get_item_for_bc($stock_id);
    add_item_code_for_bc($barcode, $stock_id, $item['description'], $item['category_id'], $factor, 0);
    commit_transaction();
}

function get_item_for_bc($stock_id)
{
    $sql = "SELECT item.description, item.category_id
		FROM " . TB_PREF . "stock_master item
		WHERE stock_id='" . $stock_id . "'";
    $result = db_query($sql, "an item could not be retreived");

    return db_fetch_assoc($result);
}

function add_item_code_for_bc($item_code, $stock_id, $description, $category, $qty, $foreign = 0)
{
    $sql = "INSERT INTO " . TB_PREF . "item_codes
			(item_code, stock_id, description, category_id, quantity, is_foreign) 
			VALUES( '" . $item_code . "','" . $stock_id . "',
	  		" . db_escape($description) . "," . db_escape($category)
        . "," . db_escape($qty) . "," . db_escape($foreign) . ")";

    db_query($sql, "an item code could not be added");
}


//INSERT INTO 0_item_codes (item_code, stock_id, description, category_id, quantity, is_foreign)
//SELECT barcode, br.stock_id, sm.description,sm.category_id, factor,0
//  FROM 0_barcode br,0_stock_master sm
// WHERE br.stock_id = sm.stock_id

function update_barcode($id, $barcode, $barcode_type, $units, $factor = 1, $stock_id = "", $conv_direction = 'conv_to_base')
{
    begin_transaction();
    $sql = "UPDATE " . TB_PREF . "barcode SET barcode=" . db_escape($barcode) . ", 
		barcode_type=" . db_escape($barcode_type) . ", 
		factor=" . db_escape($factor) . ", 
		units=" . db_escape($units) . ", 
		conv_direction=" . db_escape($conv_direction) . " 
		WHERE id=" . db_escape($id);

    db_query($sql, "an barcode could not be updated");
    delete_item_kit($barcode);
    $item = get_item_for_bc($stock_id);
    add_item_code_for_bc($barcode, $stock_id, $item['description'], $item['category_id'], $factor, 0);
    commit_transaction();
}

function update_barcode_by_bc($stock_id, $barcode, $barcode_type, $units, $factor = 1)
{
    begin_transaction();
    $sql = "UPDATE " . TB_PREF . "barcode SET
		barcode_type=" . db_escape($barcode_type) . ", 
		factor=" . db_escape($factor) . ", 
		units=" . db_escape($units) . " WHERE stock_id='" . $stock_id . "' AND  barcode=" . db_escape($barcode);

    db_query($sql, "an barcode could not be updated");
    delete_item_kit($barcode);
    $item = get_item_for_bc($stock_id);
    add_item_code_for_bc($barcode, $stock_id, $item['description'], $item['category_id'], $factor, 0);
    commit_transaction();
}

function delete_barcode($id)
{
    begin_transaction();
    $bar = get_stock_barcode($id);
    delete_item_kit($bar['barcode']);
    $sql = "DELETE FROM " . TB_PREF . "barcode WHERE id= " . db_escape($id);
    db_query($sql, "an barcode could not be deleted");
    commit_transaction();
}

function get_barcodes($stock_id)
{
    $sql = "SELECT u.name, barcode.id, barcode.stock_id, barcode.barcode, 
            barcode.barcode_type, barcode.units, barcode.factor, 
            barcode.conv_direction
		FROM " . TB_PREF . "barcode barcode 
        LEFT JOIN " . TB_PREF . "item_units u ON barcode.units = u.abbr
		WHERE barcode.stock_id=" . db_escape($stock_id);

    return db_query($sql, "item barcodes could not be retrieved");
}

function get_stock_barcode($id)
{
    $sql = "SELECT * FROM " . TB_PREF . "barcode WHERE id=" . db_escape($id);

    $result = db_query($sql, "barcode could not be retreived");

    return db_fetch($result);
}

function check_stock_uom_exists($stock_id, $uom)
{
    $sql = "SELECT count(*) FROM " . TB_PREF . "barcode WHERE stock_id=" . db_escape($stock_id) . " AND units=" . db_escape($uom);

    return check_empty_result($sql);
}

function check_stock_barcode_exists($stock_id, $barcode)
{
    $sql = "SELECT count(*) FROM " . TB_PREF . "barcode WHERE stock_id=" . db_escape($stock_id) . " AND barcode=" . db_escape($barcode);

    return check_empty_result($sql);
}

function check_stock_uom_is_basic($stock_id, $uom)
{
    $sql = "SELECT count(*) FROM " . TB_PREF . "stock_master WHERE stock_id=" . db_escape($stock_id) . " AND units=" . db_escape($uom);

    return check_empty_result($sql);
}

function get_conversion_factor($stock_id, $uom)
{
    $sql = "SELECT factor FROM " . TB_PREF . "barcode WHERE stock_id=" . db_escape($stock_id) . " AND units=" . db_escape($uom);
    $result = db_query($sql, "barcode could not be retreived");
    if (db_num_rows($result)) {
        return db_fetch($result)[0];
    } else {
        return 1;
    }
}

function get_barcode_units($stock_id)
{
    $sql = "SELECT abbr,name FROM " . TB_PREF . "barcode b LEFT JOIN " . TB_PREF . "item_units iu ON b.units= iu.abbr WHERE stock_id=" . db_escape($stock_id) . " GROUP BY units";
    return db_query($sql, "barcode could not be retreived");
}


function get_barcode_item_info($barcode)
{
    $sql = "SELECT factor,units,stock_id FROM " . TB_PREF . "barcode WHERE barcode=" . db_escape($barcode);
    $result = db_query($sql, "barcode could not be retreived");
    if (db_num_rows($result)) {
        return db_fetch($result);
    } else {
        return '';
    }
}

function get_barcode_details_by_uom($stock_id, $uom)
{
    $sql = "SELECT * FROM " . TB_PREF . "barcode WHERE stock_id=" . db_escape($stock_id) . " AND units=" . db_escape($uom)." LIMIT 1";
    $result = db_query($sql, "barcode could not be retreived");
    if (db_num_rows($result)) {
        return db_fetch($result);
    } else {
        return null;
    }
}

