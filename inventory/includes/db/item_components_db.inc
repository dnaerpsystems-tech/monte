<?php
/**********************************************************************
 * Copyright (C) SolutionERP.
 ***********************************************************************/
function add_item_components($stock_id, $component_id, $qty,$units)
{

    $sql = "INSERT INTO " . TB_PREF . "item_components (stock_id, component_id, qty,units) 
		VALUES (" . db_escape($stock_id) . "," . db_escape($component_id)
        . ", " . db_escape($qty) . "," . db_escape($units) . ")";

    db_query($sql, "an barcode could not be added");
}


function update_item_components($id, $stock_id, $component_id, $qty,$units)
{

    $sql = "UPDATE " . TB_PREF . "item_components SET stock_id=" . db_escape($stock_id) . ", 
		component_id=" . db_escape($component_id) . ", 
		qty=" . db_escape($qty) . " ,
		units=" . db_escape($units) . " 
		WHERE id=" . db_escape($id);

    db_query($sql, "an barcode could not be updated");
}


function delete_item_component($id)
{
    $sql = "DELETE FROM " . TB_PREF . "item_components WHERE id= " . db_escape($id);
    db_query($sql, "an barcode could not be deleted");
}

function update_sales_kit_cost($stock_id)
{
    $unit_cost = 0;
    $components = get_item_components($stock_id);
    while ($component = db_fetch($components)) {
        $cost = get_unit_cost($component['component_id']) * $component['qty'];
        $unit_cost += $cost;
    }
    $sql = "UPDATE " . TB_PREF . "stock_master SET material_cost=" . db_escape($unit_cost) . "
		            WHERE stock_id=" . db_escape($stock_id);
    db_query($sql, "The cost details for the inventory item could not be updated");
}

function get_item_components($stock_id)
{
    $sql = "SELECT * 
		FROM " . TB_PREF . "item_components  WHERE  stock_id=" . db_escape($stock_id);
    return db_query($sql, "item barcodes could not be retreived");
}

function get_item_component($id)
{
    $sql = "SELECT * FROM " . TB_PREF . "item_components WHERE id=" . db_escape($id);

    $result = db_query($sql, "barcode could not be retreived");

    return db_fetch($result);
}

function check_component_exists($stock_id, $component_id)
{
    $sql = "SELECT count(*) FROM " . TB_PREF . "item_components WHERE stock_id=" . db_escape($stock_id) . " AND component_id=" . db_escape($component_id);

    return check_empty_result($sql);
}

function check_kit_have_components($stock_id)
{
    return check_empty_result("SELECT COUNT(*) FROM " . TB_PREF . "item_components WHERE stock_id=" . db_escape($stock_id));
}

function is_kit_component_of($component_id, $kit_id, $visited = [])
{
    // Prevent infinite loop
    if (in_array($component_id, $visited)) return false;

    $visited[] = $component_id;
    $result = get_item_components($component_id);

    while ($row = db_fetch($result)) {
        if ($row['component_id'] == $kit_id) {
            return true; // Cycle detected
        }
        // Recursively check sub-components
        if (is_kit_component_of($row['component_id'], $kit_id, $visited)) {
            return true;
        }
    }

    return false;
}


function get_kits_for_a_component($component_id)
{
    $sql = "SELECT stock_id FROM " . TB_PREF . "item_components WHERE component_id=" . db_escape($component_id);
    $res = db_query($sql, "components could not be retreived");
    $rows = array();
    if (db_num_rows($res) > 0) {
        while ($items = db_fetch($res)) {
            $rows[] = $items['stock_id'];
        }
    }
    return $rows;
}
