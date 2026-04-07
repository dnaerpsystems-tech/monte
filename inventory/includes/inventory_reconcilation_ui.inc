<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/ui/items_cart.inc");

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

function display_reconcile_order_header(&$order)
{
    global $Refs, $Ajax;

    start_outer_table(TABLESTYLE2); // outer table
    table_section(1);

    locations_list_row(_("Location:"), 'StockLocation', null, false, false, $order->fixed_asset);
    date_row(_("Date:"), 'AdjDate', '', null, 0, 0, 0, null, true);

    if (isset($_POST['_AdjDate_changed'])) {
        $Ajax->activate('items_table');
    }
    ref_row(_("Reference:"), 'ref', '', $Refs->get_next(ST_INVRECONCILE, null, array('location' => get_post('StockLocation'), 'date' => get_post('AdjDate'))),
        false, ST_INVRECONCILE);
    reconcile_drafts_list_row(_('Select Draft:'), 'draft_id', null, _('Save in New Draft'), true);

    end_outer_table(1); // outer table
}

//---------------------------------------------------------------------------------

function display_reconcile_items($title, &$order)
{
    global $path_to_root, $Ajax;

    display_heading($title);
    div_start('items_table');

    start_table(TABLESTYLE2);
    table_section_title(_("Total Count : " . count($order->line_items)));
    start_row();
    echo "<td>";
    if ($order->fixed_asset)
        echo custom_stock_disposable_fa_list('stock_id', null, false, true, $order->line_items);
    else
        echo stock_items_list('stock_id', null, _("Scan or type to search Item"), true, array('where' => array("mb_flag!='D'", "mb_flag!='S'"), 'search_box' => false, 'type' => 1), false, "stock_costable", $_POST['stock_id'] ?? '');
    echo "</td>";


    end_row();
    if (list_updated('stock_id')) {
        $Ajax->activate('lqoh');
        set_focus('qty');
    }
    $_POST['barcode_qty'] = 1;
    if (isset($_POST['stock_id_barcode'])) {
        $bar_info = get_barcode_item_info($_POST['stock_id_barcode']);
        if ($bar_info) {
            $_POST['barcode_qty'] = $bar_info["factor"];
            hidden('barcode_qty', $_POST['barcode_qty']);
        } else {
            hidden('barcode_qty', $_POST['barcode_qty']);
        }
        $Ajax->activate('barcode_qty');
    } else {
        hidden('barcode_qty', $_POST['barcode_qty']);
    }
    $item_info = get_item_edit_info(get_post('stock_id'));
    if ($item_info) {
        $dec = $item_info['decimals'];
        $_POST['std_cost'] = price_decimal_format($item_info["material_cost"], $dec2);
        $_POST['units'] = $item_info["units"];
    } else
        $dec = get_qty_dec();

    start_row();
    label_cell(_('Reconcile Quantity: '), "nowrap align=center");
    end_row();
    start_row();
    amount_cells_ex(null, 'qty', 7, 15, null, null, null, $dec);
    end_row();
    start_row();
    $qoh_date = add_days($_POST['AdjDate'], -1);
    $qoh = get_qoh_on_date($_POST['stock_id'], $_POST['StockLocation'], $qoh_date);
    label_cell(_('Quantity on Hand: ') . $qoh, "align=center", 'lqoh');
    end_row();
    start_row();
    label_cell(_('Shelf Number: ') . text_input('shelf_no', null, 7, 15), "nowrap align=center");
    end_row();
    start_row();
    label_cell(_('Reconcile Reason: ') . reconciliation_reason_list('reason'), "nowrap align=center");
    hidden('std_cost');
    end_row();
    submit_row('AddItem', _("Add Item"), false, "colspan=2 align=center", _('Add new item to document'), true);

    end_table(1);

    start_table(TABLESTYLE, "", '2', '0', "id='scroll-table'");

    if ($order->fixed_asset) {
        $th = array(_("Item"), _("Reconcile"), _("Variance"),
            _("Unit"), _("Shelf Number"), _("Reason"), _("Unit Cost"), _("Initial Value"));
    } else {
        $th = array(_("Item"), _("Description"), _("QOH"), _("Reconcile"), _("Variance"),
            _("Unit"), _("Shelf Number"), _("Reason"), _("Unit Cost"), _("Total"), '');

    }

    table_header($th);
    $total = 0;
    $k = 0;  //row colour counter

    $low_stock = $order->check_qoh($_POST['StockLocation'], $_POST['AdjDate']);
    $id = get_post('selected_id', find_submit('Edit'));
    foreach ($order->line_items as $line_no => $stock_item) {

        $total += ($stock_item->standard_cost * $stock_item->quantity);

        if ($id != $line_no) {
            if (in_array($stock_item->stock_id, $low_stock))
                start_row("class='stockmankobg'");    // notice low stock status
            else
                alt_table_row_color($k);

            // if ($order->fixed_asset)
            //     label_cell($stock_item->stock_id);
            // else
            //     view_stock_status_cell($stock_item->stock_id);
            view_stock_status_cell($stock_item->stock_id);

            label_cell($stock_item->item_description);
            $dec = get_qty_dec($stock_item->stock_id);
            if (!$order->fixed_asset) {
                $qoh_date = add_days($_POST['AdjDate'], -1);
                $qoh = get_qoh_on_date($stock_item->stock_id, $_POST['StockLocation'], $qoh_date);
                qty_cell($qoh, false, $dec);
            }

            $varience = $qoh - $stock_item->quantity;
            qty_cell($stock_item->quantity, false, $dec);
            amount_cell($varience);
            label_cell($stock_item->units);
            label_cell($stock_item->shelf_no);
            $reconcile_code = get_reconciliation_reason($_POST['reason']);
            label_cell(isset($reconcile_code['name']) ? $reconcile_code['name'] : '');
            amount_decimal_cell($stock_item->standard_cost);
            if ($order->fixed_asset) {
                $price = get_purchase_value($stock_item->stock_id);
                amount_cell($price);
            } else
                amount_cell($stock_item->standard_cost * $stock_item->quantity);

            if (!$order->fixed_asset) {
                if ($id == -1)
                    edit_button_cell("Edit$line_no", _("Edit"), _('Edit document line'));
                else
                    label_cell('');
            }
            if ($id == -1)
                delete_button_cell("Delete$line_no", _("Delete"), _('Remove line from document'));
            else
                label_cell('');

            end_row();
        } else {
            reconcile_edit_item_controls($order, $line_no);
        }
    }

    $row = !$order->fixed_asset ? 9 : 9;
    label_row(_("Total"), number_format2($total, user_price_dec()), "align=right colspan=$row", "align=right", 1);

    end_table();

    if ($id != -1)
        hidden('selected_id', $id);
    if ($low_stock)
        display_note(_("Marked items have insufficient quantities in stock as on day of adjustment."), 0, 1, "class='stockmankofg'");
    div_end();
}

//---------------------------------------------------------------------------------

function reconcile_edit_item_controls(&$order, $line_no = -1)
{
    global $Ajax;
    start_row();

    $dec2 = 0;

    if ($line_no != -1) {
        if (find_submit('Edit') != -1) {
            $_POST['stock_id'] = $order->line_items[$line_no]->stock_id;
            $_POST['shelf_no'] = $order->line_items[$line_no]->shelf_no;
            $_POST['reason'] = $order->line_items[$line_no]->reconcile_code;
            $_POST['qty'] = qty_format($order->line_items[$line_no]->quantity,
                $order->line_items[$line_no]->stock_id, $dec);
            //$_POST['std_cost'] = price_format($order->line_items[$line_no]->standard_cost);
            $_POST['std_cost'] = price_decimal_format($order->line_items[$line_no]->standard_cost, $dec2);
        }
        $_POST['units'] = $order->line_items[$line_no]->units;
        hidden('stock_id', $_POST['stock_id']);
        label_cell($_POST['stock_id']);
        label_cell($order->line_items[$line_no]->item_description, 'nowrap');
        $Ajax->activate('items_table');
        $Ajax->activate('varience');
    } else {

        label_cell('');

        if (list_updated('stock_id')) {
            $Ajax->activate('items_table');
            $Ajax->activate('varience');
        }
    }

    $item_info = get_item_edit_info(get_post('stock_id'));
    if ($item_info) {
        $dec = $item_info['decimals'];
        $_POST['std_cost'] = price_decimal_format($item_info["material_cost"], $dec2);
        $_POST['units'] = $item_info["units"];
    } else
        $dec = 0;
    if ($order->fixed_asset) {
        hidden('qty', -1);
        qty_cell(1, false, 0);
    } else {
        $qoh = get_qoh_on_date(get_post('stock_id'), $_POST['StockLocation'], $_POST['AdjDate']);

        qty_cell($qoh, false, $dec);
        label_cell(text_input_amt('qty', get_post('qty', '0'), 7, 15, '', 'class="amount active" dec=' . $dec), "nowrap align=right");
    }

    $varience = $qoh - input_num('qty');

    qty_cell($varience, false, '', 'varience');
    label_cell(get_post('units'), '', 'units');
    text_cells(null, 'shelf_no');
    reconciliation_reason_list_cells(null, 'reason', null);


    //label_cells(null, $_POST['std_cost'], "nowrap align=right ", 'std_cost_view');
    if (get_post('_qty_changed')) {
        $Ajax->activate('items_table');
        set_focus(input_num('qty') >= 0 ? 'std_cost' : 'AddItem');
    }

//        if (input_num('qty') >= 0)
//            amount_cells(null, 'std_cost', null, null, null, $dec2);
//        else {
    hidden('std_cost');
    label_cell($_POST['std_cost'], "nowrap align=right");
    label_cell($_POST['std_cost'] * $_POST['qty'], "nowrap align=right");
//        }

    if ($line_no != -1) {
        button_cell('UpdateItem', _("Update"),
            _('Confirm changes'), ICON_UPDATE);
        button_cell('CancelItemChanges', _("Cancel"),
            _('Cancel changes'), ICON_CANCEL);
        hidden('LineNo', $line_no);
        set_focus('qty');
    } else {

    }

    end_row();
}


//---------------------------------------------------------------------------------

function reconcile_options_controls()
{
    echo "<br>";
    start_table();

    textarea_row(_("Memo"), 'memo_', null, 40, 4);

    end_table(1);
}


//---------------------------------------------------------------------------------

function reconcile_drafts_list_row($label, $name, $selected_id = null, $all_option = false, $submit_on_change = false, $processed = false)
{
    $sql = "SELECT draft_id, CONCAT('#', draft_id, ' - ', created_date) FROM " . TB_PREF . "stock_reconciliation_draft WHERE !inactive";

    if (empty($processed))
        $sql .= " AND !approved_to_trans_id";

    $res = combo_input($name, $selected_id, $sql, 'draft_id', 'draft_id',
        array(
            'spec_option' => $all_option === true ? _("All Drafts") : $all_option,
            'spec_id' => ALL_TEXT,
            'select_submit' => $submit_on_change,
            'async' => false,
        ));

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

    echo stock_items_list($name, $selected_id, $all_option, $submit_on_change,
        array('fixed_asset' => true, 'where' => $where_opts));
}
