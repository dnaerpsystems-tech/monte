<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_GRN';
$path_to_root = "..";
include_once($path_to_root . "/purchasing/includes/po_class.inc");
include_once($path_to_root . "/includes/approval_class.inc");

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/purchasing/includes/purchasing_db.inc");
include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");

include_once($path_to_root . "/includes/db/approval_db.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(900, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();
page(_($help_context = "Receive Purchase Order Items"), false, false, "", $js);

//---------------------------------------------------------------------------------------------------

if (!isset($_SESSION['approval']))
    $_SESSION['approval'] = new Approval($_SESSION['wa_current_user']->access);

if (isset($_GET['AddedID'])) {
    $grn = $_GET['AddedID'];
    $trans_type = ST_SUPPRECEIVE;

    display_notification_centered(_("Purchase Order Delivery has been processed"));

    display_note(get_trans_view_str($trans_type, $grn, _("&View this Delivery")));

    $clearing_act = get_company_pref('grn_clearing_act');
    if ($clearing_act)
        display_note(get_gl_view_str($trans_type, $grn, _("View the GL Journal Entries for this Delivery")), 1);

    hyperlink_params("$path_to_root/purchasing/supplier_invoice.php", _("Entry purchase &invoice for this receival"), "New=1");

    hyperlink_no_params("$path_to_root/purchasing/inquiry/po_search.php", _("Select a different &purchase order for receiving items against"));

    display_footer_exit();
} elseif (isset($_GET['AddedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['AddedDraft'];
    $type = $_GET['Type'];
    $link = _('View this Invoice');
    if ($type == ST_SUPPRECEIVE)
        $link = _('View this GRN');

    display_notification(_('Transaction has been saved to approval list'));

    display_note(viewer_link($link, "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
} elseif (isset($_GET['UpdatedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['UpdatedDraft'];
    $type = $_GET['Type'];
    $link = _('View this Invoice');
    if ($type == ST_SUPPRECEIVE)
        $link = _('View this GRN');
    display_notification(_('The draft has been updated'));

    display_note(viewer_link($link, "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
}

//--------------------------------------------------------------------------------------------------

if ((!isset($_GET['PONumber']) || $_GET['PONumber'] == 0) && !isset($_SESSION['PO'])) {
    die (_("This page can only be opened if a purchase order has been selected. Please select a purchase order first."));
}

//--------------------------------------------------------------------------------------------------

function display_po_receive_items()
{
    div_start('grn_items');
    start_table(TABLESTYLE, "colspan=7 width='90%'");
    $th = array(_("Item Code"), _("Description"), _("Ordered"), _("Units"), _("Received"),
        _("Outstanding"), _("This Delivery"), _("Price"), _("Total"));
    table_header($th);

    /*show the line items on the order with the quantity being received for modification */

    $total = 0;
    $k = 0; //row colour counter

    if (count($_SESSION['PO']->line_items) > 0) {
        foreach ($_SESSION['PO']->line_items as $ln_itm) {

            alt_table_row_color($k);

            $qty_outstanding = $ln_itm->quantity - $ln_itm->qty_received;

            if (!isset($_POST['Update']) && !isset($_POST['ProcessGoodsReceived']) && $ln_itm->receive_qty == 0) {   //If no quantites yet input default the balance to be received
                $ln_itm->receive_qty = $qty_outstanding;
            }

            $line_total = ($ln_itm->receive_qty * $ln_itm->price);
            $total += $line_total;

            label_cell($ln_itm->stock_id);
            if ($qty_outstanding > 0)
                text_cells(null, $ln_itm->stock_id . "Desc", $ln_itm->item_description, 30, 50);
            else
                label_cell($ln_itm->item_description);
            $dec = get_qty_dec($ln_itm->stock_id);
            qty_cell($ln_itm->quantity, false, $dec);
            label_cell($ln_itm->units);
            qty_cell($ln_itm->qty_received, false, $dec);
            qty_cell($qty_outstanding, false, $dec);

            if ($qty_outstanding > 0)
                qty_cells(null, $ln_itm->line_no, number_format2($ln_itm->receive_qty, $dec), "align=right", null, $dec);
            else
                label_cell(number_format2($ln_itm->receive_qty, $dec), "align=right");

            amount_decimal_cell($ln_itm->price);
            amount_cell($line_total);
            end_row();
        }
    }

    $colspan = count($th) - 1;

    $display_sub_total = price_format($total/* + input_num('freight_cost')*/);

    label_row(_("Sub-total"), $display_sub_total, "colspan=$colspan align=right", "align=right");
    $taxes = $_SESSION['PO']->get_taxes(input_num('freight_cost'), true);

    $tax_total = display_edit_tax_items($taxes, $colspan, $_SESSION['PO']->tax_included);

    $display_total = price_format(($total + input_num('freight_cost') + $tax_total));

    start_row();
    label_cells(_("Amount Total"), $display_total, "colspan=$colspan align='right'", "align='right'");
    end_row();
    end_table();
    div_end();
}

//--------------------------------------------------------------------------------------------------

function check_po_changed()
{
    /*Now need to check that the order details are the same as they were when they were read
    into the Items array. If they've changed then someone else must have altered them */
    // Compare against COMPLETED items only !!
    // Otherwise if you try to fullfill item quantities separately will give error.
    $result = get_po_items($_SESSION['PO']->order_no);

    $line_no = 0;
    while ($myrow = db_fetch($result)) {
        $ln_item = $_SESSION['PO']->line_items[$line_no];
        // only compare against items that are outstanding
        $qty_outstanding = $ln_item->quantity - $ln_item->qty_received;
        if ($qty_outstanding > 0) {
            $factor = get_conversion_factor($ln_item->stock_id, $ln_item->units);
            if ($ln_item->qty_inv != ($myrow["qty_invoiced"] / $factor) ||
                $ln_item->stock_id != $myrow["item_code"] ||
                $ln_item->quantity != ($myrow["quantity_ordered"] / $factor) ||
                $ln_item->qty_received != ($myrow["quantity_received"] / $factor)) {
                return true;
            }
        }
        $line_no++;
    } /*loop through all line items of the order to ensure none have been invoiced */

    return false;
}

//--------------------------------------------------------------------------------------------------

function can_process()
{
    global $SysPrefs;

    if (count($_SESSION['PO']->line_items) <= 0) {
        display_error(_("There is nothing to process. Please enter valid quantities greater than zero."));
        return false;
    }

    if (!is_date($_POST['DefaultReceivedDate'])) {
        display_error(_("The entered date is invalid."));
        set_focus('DefaultReceivedDate');
        return false;
    }
    if (!is_date_in_fiscalyear($_POST['DefaultReceivedDate'])) {
        display_error(_("The entered date is out of fiscal year or is closed for further data entry."));
        set_focus('DefaultReceivedDate');
        return false;
    }

    if (!check_reference($_POST['ref'], ST_SUPPRECEIVE)) {
        set_focus('ref');
        return false;
    }

    $something_received = 0;
    foreach ($_SESSION['PO']->line_items as $order_line) {
        if ($order_line->receive_qty > 0) {
            $something_received = 1;
            break;
        }
    }

    // Check whether trying to deliver more items than are recorded on the actual purchase order (+ overreceive allowance)
    $delivery_qty_too_large = 0;
    foreach ($_SESSION['PO']->line_items as $order_line) {
        if ($order_line->receive_qty + $order_line->qty_received >
            $order_line->quantity * (1 + ($SysPrefs->over_receive_allowance() / 100))) {
            $delivery_qty_too_large = 1;
            break;
        }
    }

    if ($something_received == 0) {    /*Then dont bother proceeding cos nothing to do ! */
        display_error(_("There is nothing to process. Please enter valid quantities greater than zero."));
        return false;
    } elseif ($delivery_qty_too_large == 1) {
        display_error(_("Entered quantities cannot be greater than the quantity entered on the purchase order including the allowed over-receive percentage") . " (" . $SysPrefs->over_receive_allowance() . "%)."
            . "<br>" .
            _("Modify the ordered items on the purchase order if you wish to increase the quantities."));
        return false;
    }

    return true;
}

//--------------------------------------------------------------------------------------------------

function process_receive_po()
{
    global $path_to_root, $Ajax;

    if (!can_process())
        return;

    if (check_po_changed()) {
        display_error(_("This order has been changed or invoiced since this delivery was started to be actioned. Processing halted. To enter a delivery against this purchase order, it must be re-selected and re-read again to update the changes made by the other user."));

        hyperlink_no_params("$path_to_root/purchasing/inquiry/po_search.php",
            _("Select a different purchase order for receiving goods against"));

        hyperlink_params("$path_to_root/purchasing/po_receive_items.php",
            _("Re-Read the updated purchase order for receiving goods against"),
            "PONumber=" . $_SESSION['PO']->order_no);

        unset($_SESSION['PO']->line_items);
        unset($_SESSION['PO']);
        unset($_POST['ProcessGoodsReceived']);
        $Ajax->activate('_page_body');
        display_footer_exit();
    }

    $grn = &$_SESSION['PO'];
    $grn->orig_order_date = $_POST['DefaultReceivedDate'];
    $grn->reference = $_POST['ref'];
    $grn->Location = $_POST['Location'];
    $grn->ex_rate = input_num('_ex_rate', null);


    foreach ($grn->line_items as $key => $line) {
        if ($line->conversion_factor != 1) {
            $actual_quantity = $line->quantity * $line->conversion_factor;
            $actual_rquantity = $line->receive_qty * $line->conversion_factor;
            if ($actual_quantity)
                $grn->line_items[$key]->price = ($line->receive_qty * $line->price) / $actual_rquantity;
            $grn->line_items[$key]->quantity = $actual_quantity;
            $grn->line_items[$key]->receive_qty = $actual_rquantity;
        }

    }

    $grn_no = add_grn($grn);
    add_attachment_to_trans($_SESSION['PO']->trans_type, $grn_no, $_SESSION['PO']->trans_type,get_supplier_name($_SESSION['PO']->supplier_id));
    new_doc_date($_POST['DefaultReceivedDate']);
    unset($_SESSION['PO']->line_items);
    unset($_SESSION['PO']);

    meta_forward($_SERVER['PHP_SELF'], "AddedID=$grn_no");
}

//--------------------------------------------------------------------------------------------------

function copy_trans_to_cart($trans_id, $trans_obj)
{
    global $Refs;

    $trans_obj = (array)mb_unserialize(html_entity_decode($trans_obj));
    if ($_SESSION['PO']->supplier_id != $trans_obj['supplier_id'])
        get_supplier_details_to_order($_SESSION['PO'], $trans_obj['supplier_id']);

    $cart = &$_SESSION['PO'];
    $cart->approve_trans_id = $trans_id;
    $cart->supplier_id = $trans_obj['supplier_id'];
    $cart->orig_order_date = $trans_obj['orig_order_date'];
    if ($cart->trans_type == ST_SUPPINVOICE) {
        $cart->due_date = $trans_obj['due_date'];
        $cart->cash_account = $trans_obj['cash_account'];
    }
    $cart->reference = $Refs->get_next($cart->trans_type, null, array('supplier_id' => $cart->supplier_id, 'date' => Today()));
    $cart->supp_ref = $trans_obj['supp_ref'];
    $cart->Location = $trans_obj['Location'];
    $cart->delivery_address = $trans_obj['delivery_address'];
    $cart->dimension = @$trans_obj['dimension'];
    $cart->dimension2 = @$trans_obj['dimension2'];
    $cart->prep_amount = $trans_obj['prep_amount'];
    $cart->ex_rate = $trans_obj['ex_rate'] ? $trans_obj['ex_rate'] : null;

    $cart->tax_overrides = $trans_obj['tax_overrides'];
    $cart->line_items = $trans_obj['line_items'];
    copy_from_cart();
}

if (isset($_GET['PONumber']) && $_GET['PONumber'] > 0 && !isset($_POST['Update'])) {
    create_new_po(ST_PURCHORDER, $_GET['PONumber']);
    $_SESSION['PO']->trans_type = ST_SUPPRECEIVE;
    $_SESSION['PO']->reference = $Refs->get_next(ST_SUPPRECEIVE, null,
        array('date' => Today(), 'supplier' => $_SESSION['PO']->supplier_id));
    copy_from_cart();
} elseif (isset($_GET['approvalTrans'])) {
    $trans = get_transaction($_GET['approvalTrans']);
    $trans_obj = (array)mb_unserialize(html_entity_decode($trans['transaction']));
    $help_context = 'Modifying Draft';
    $_SESSION['page_title'] = sprintf(_("Modifying Draft # %d"), $_GET['approvalTrans']);

    create_new_po(ST_PURCHORDER, $trans_obj['order_no']);
    $_SESSION['PO']->trans_type = ST_SUPPRECEIVE;
    copy_trans_to_cart($_GET['approvalTrans'], $trans['transaction']);
}

//--------------------------------------------------------------------------------------------------

if (isset($_POST['Update']) || isset($_POST['ProcessGoodsReceived'])) {

    /* if update quantities button is hit page has been called and ${$line->line_no} would have be
     set from the post to the quantity to be received in this receival*/
    foreach ($_SESSION['PO']->line_items as $line) {
        if (($line->quantity - $line->qty_received) > 0) {
            $_POST[$line->line_no] = max($_POST[$line->line_no], 0);
            if (!check_num($line->line_no))
                $_POST[$line->line_no] = number_format2(0, get_qty_dec($line->stock_id));

            if (!isset($_POST['DefaultReceivedDate']) || $_POST['DefaultReceivedDate'] == "")
                $_POST['DefaultReceivedDate'] = new_doc_date();

            $_SESSION['PO']->line_items[$line->line_no]->receive_qty = input_num($line->line_no);

            if (isset($_POST[$line->stock_id . "Desc"]) && strlen($_POST[$line->stock_id . "Desc"]) > 0) {
                $_SESSION['PO']->line_items[$line->line_no]->item_description = $_POST[$line->stock_id . "Desc"];
            }
        }
    }
    $Ajax->activate('grn_items');
}

//--------------------------------------------------------------------------------------------------

if (isset($_POST['update_draft_order']) && can_process()) {
    // copy_to_cart();
    $draft_id = $_SESSION['PO']->approve_trans_id;
    update_transaction($draft_id, $_SESSION['PO']);
    $user_level = $_SESSION['approval']->getLevel($_SESSION['PO']->trans_type);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, '', true);
    add_attachment_to_trans(ST_DRAFT, $draft_id, $_SESSION['PO']->trans_type,get_supplier_name($_SESSION['PO']->supplier_id));
    meta_forward($_SERVER['PHP_SELF'], "UpdatedDraft=" . $draft_id . "&Type=" . $_SESSION['PO']->trans_type);
}

if (isset($_POST['draft_order']) && can_process()) {
    // copy_to_cart();
    save_transaction($_SESSION['PO']->trans_type, $_SESSION["wa_current_user"]->user, Today(), $_SESSION['PO'], PT_SUPPLIER, $_SESSION['PO']->supplier_id, $_SESSION['PO']->fixed_asset);
    $draft_id = db_insert_id();
    $user_level = $_SESSION['approval']->getLevel($_SESSION['PO']->trans_type);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, $user_level > 0 ? $user_level - 1 : 0, '');
    add_attachment_to_trans(ST_DRAFT, $draft_id, $_SESSION['PO']->trans_type,get_supplier_name($_SESSION['PO']->supplier_id));
    meta_forward($_SERVER['PHP_SELF'], "AddedDraft=" . $draft_id . "&Type=" . $_SESSION['PO']->trans_type);
}
if (isset($_POST['ProcessGoodsReceived'])) {
    process_receive_po();
}

//--------------------------------------------------------------------------------------------------

start_form(true);

edit_grn_summary($_SESSION['PO'], true);
display_heading(_("Items to Receive"));
display_po_receive_items();

start_table(TABLESTYLE2);

file_row(_("Attach File") . ":", 'filename', 'filename');
if (isset($_SESSION['PO']->approve_trans_id))
    show_attachments(ST_DRAFT, $_SESSION['PO']->approve_trans_id);
else
    show_attachments($_SESSION['PO']->trans_type, $_SESSION['PO']->order_no);

end_table(1);

if (approval_required($_SESSION['PO']->trans_type)) {
    if (isset($_SESSION['PO']->approve_trans_id))
        submit_center_first('update_draft_order', _('Update Draft'), _('Check entered data and save document as draft'), 'default');
    else
        submit_center_first('draft_order', _('Save as Draft'), _('Check entered data and save document as draft'), 'default');
    if ($_SESSION['approval']->direct_post === true && !isset($_SESSION['PO']->approve_trans_id))
        submit('ProcessGoodsReceived', _("Process Receive Items"), true, _("Clear all GL entry fields"), 'default');

    submit_center_last('Update', _("Update"), '', true);
} else {
    echo '<br>';
    submit_center_first('Update', _("Update"), '', true);
    submit_center_last('ProcessGoodsReceived', _("Process Receive Items"), _("Clear all GL entry fields"), 'default');
}

if (isset($_SESSION['PO']->approve_trans_id))
    show_approval_history($_SESSION['PO']->approve_trans_id);

end_form();

//--------------------------------------------------------------------------------------------------
end_page();
