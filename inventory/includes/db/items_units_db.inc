<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
function write_item_unit($selected, $abbr, $description, $decimals, $zatca_unit = 'PCE')
{
    if ($selected != '')
        $sql = "UPDATE " . TB_PREF . "item_units SET
	 	abbr = " . db_escape($abbr) . ",
	 	name = " . db_escape($description) . ",
	 	zatca_unit = " . db_escape($zatca_unit) . ",
	 	decimals = " . db_escape($decimals) . "
        	WHERE abbr = " . db_escape($selected);
    else
        $sql = "INSERT INTO " . TB_PREF . "item_units
			(abbr, name, decimals,zatca_unit) VALUES( " . db_escape($abbr) . ",
	  		" . db_escape($description) . ", " . db_escape($decimals) . ", " . db_escape($zatca_unit) . ")";

    db_query($sql, "an item unit could not be updated");
}


function delete_item_unit($unit)
{
    $sql = "DELETE FROM " . TB_PREF . "item_units WHERE abbr=" . db_escape($unit);

    db_query($sql, "an unit of measure could not be deleted");
}

function get_item_unit($unit)
{
    $sql = "SELECT * FROM " . TB_PREF . "item_units WHERE abbr=" . db_escape($unit);

    $result = db_query($sql, "an unit of measure could not be retrieved");

    return db_fetch($result);
}

function get_unit_descr($unit)
{
    $sql = "SELECT name FROM " . TB_PREF . "item_units WHERE abbr=" . db_escape($unit);

    $result = db_query($sql, "could not retrieve unit description");

    $row = db_fetch_row($result);
    return is_array($row) ? $row[0] : false;
}

function get_zatca_unit($unit)
{
    $sql = "SELECT zatca_unit FROM " . TB_PREF . "item_units WHERE abbr=" . db_escape($unit);

    $result = db_query($sql, "could not retrieve unit description");

    $row = db_fetch_row($result);
    return is_array($row) ? $row[0] : 'PCE';
}

function item_unit_used($unit)
{
    $sqls = array(
        "SELECT COUNT(*) FROM " . TB_PREF . "stock_master WHERE units=" . db_escape($unit) => _('Cannot delete this unit because there are some items refer to this unit.'),
        "SELECT COUNT(*) FROM " . TB_PREF . "item_codes WHERE units=" . db_escape($unit) => _('Cannot delete this unit because there are some kits refer to this unit.'),
        "SELECT COUNT(*) FROM " . TB_PREF . "barcode WHERE units=" . db_escape($unit) => _('Cannot delete this unit because there are some barcodes refer to this unit.'),
        "SELECT COUNT(*) FROM " . TB_PREF . "stock_moves WHERE p_units=" . db_escape($unit) => _('Cannot delete this unit because there are some transactions refer to this unit.'),
        "SELECT COUNT(*) FROM " . TB_PREF . "purch_order_details WHERE p_units=" . db_escape($unit) => _('Cannot delete this unit because there are some transactions refer to this unit.'),
        "SELECT COUNT(*) FROM " . TB_PREF . "supp_invoice_items WHERE p_units=" . db_escape($unit) => _('Cannot delete this unit because there are some transactions refer to this unit.'),
    );

    $msg = false;
    $used = false;

    foreach ($sqls as $sql => $err) {
        $result = db_query($sql, "could not query stock usage");
        $myrow = db_fetch_row($result);
        if ($myrow[0] > 0) {
            $msg = $err;
            $used = true;
            break;
        }
    }
    return [$used, $msg];
}

function get_all_item_units($all = false)
{
    $sql = "SELECT * FROM " . TB_PREF . "item_units";
    if (!$all) $sql .= " WHERE !inactive";
    $sql .= " ORDER BY name";
    return db_query($sql, "could not get stock categories");
}

// 2008-06-15. Added to get a measure of unit by given stock_id
function get_unit_dec($stock_id)
{
    $sql = "SELECT decimals FROM " . TB_PREF . "item_units,	" . TB_PREF . "stock_master
		WHERE abbr=units AND stock_id=" . db_escape($stock_id) . " LIMIT 1";
    $result = db_query($sql, "could not get unit decimals");

    $row = db_fetch_row($result);
    return is_array($row) ? $row[0] : false;
}

