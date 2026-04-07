<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
global $path_to_root;
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/ui/items_cart.inc");
// define('ST_INVRECONCILE', 105);
//--------------------------------------------------------------------------------

function add_to_reconcile_order(&$order, $new_item, $new_item_qty, $standard_cost, $reconcile_code, $shelf_no = '')
{
    if ($order->find_cart_item($new_item))
        $order->update_qty($new_item, $new_item_qty);
    else {
        $order->add_to_cart(count($order->line_items), $new_item, $new_item_qty, $standard_cost, null, $reconcile_code, $shelf_no);
    }
}

//--------------------------------------------------------------------------------

function display_reconcile_order_header_merge(&$order)
{
    global $Refs;

    start_table(TABLESTYLE2, "width='40%'"); // outer table

    reconcile_drafts_list_row(_('Select a Draft to Merge:'), 'draft_id', null, _('Select a Draft'), true);

    end_table(1); // outer table
}

//---------------------------------------------------------------------------------
function display_reconcile_items_merge($title, &$order)
{
    global $path_to_root, $Ajax;

    display_heading($title);
    div_start('items_table');
    $draftid = $_POST['draft_id'];
    $result = get_draft_items($draftid);

    start_table(TABLESTYLE, "width=100%", '2', '0', "id='scroll-table'");

    if ($order->fixed_asset) {
        $th = array("#", _("Draft ID"), _("Date"));
    } else {
        $th = array("#", _("Draft ID"), _("Date"));
    }

    table_header($th);
    $total = 0;
    $k = 0;  //row colour counter

    //$low_stock = $order->check_qoh($_POST['StockLocation'], $_POST['AdjDate']);
    //$id = get_post('selected_id', find_submit('Edit'));
    $i = 1;
    while ($myrow = db_fetch($result)) {

        $draftid = $myrow["draft_id"];
        alt_table_row_color($k);
        check_cells("", "select$draftid", $draftid, true, false, 'align=center');

        label_cell($myrow["draft_id"], 'align=center');
        label_cell(sql2date($myrow["created_date"]), 'align=center');

        end_row();
    }


    end_table();

    div_end();
}


function reconcile_drafts_list_row($label, $name, $selected_id = null, $all_option = false, $submit_on_change = false, $processed = false)
{

    $sql = "SELECT draft_id, CONCAT('#', draft_id, ' - ', created_date) FROM " . TB_PREF . "stock_reconciliation_draft WHERE !inactive";

    if (empty($processed)) $sql .= " AND !approved_to_trans_id";
    $res = combo_input($name, $selected_id, $sql, 'draft_id', 'draft_id', array('spec_option' => $all_option === true ? _("All Drafts") : $all_option, 'spec_id' => ALL_TEXT, 'select_submit' => $submit_on_change, 'async' => false,));


    echo "<tr><td class='label'>" . $label . "</td><td>";
    echo $res;
    echo "</td></tr>\n";
}

function custom_stock_disposable_fa_list($name, $selected_id = null, $all_option = false, $submit_on_change = false, $exclude_items = array())
{
    // Check if a fixed asset has been bought....
    $where_opts[] = "stock_id IN
        ( SELECT stock_id FROM " . TB_PREF . "stock_moves WHERE type=" . ST_SUPPRECEIVE . " AND qty!=0 )";
    // ...but has not been disposed or sold already.
    $where_opts[] = "stock_id NOT IN
        ( SELECT stock_id FROM " . TB_PREF . "stock_moves WHERE (type=" . ST_CUSTDELIVERY . " OR type=" . ST_INVADJUST . ") AND qty!=0 )";

    $where_opts[] = "mb_flag='F'";

    foreach ($exclude_items as $item) {
        $where_opts[] = "stock_id != " . db_escape($item->stock_id);
    }

    echo stock_items_list($name, $selected_id, $all_option, $submit_on_change, array('fixed_asset' => true, 'where' => $where_opts));
}
