<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_SUPPLIERCREDIT';
$path_to_root = "..";

include_once($path_to_root . "/purchasing/includes/supp_trans_class.inc");
include_once($path_to_root . "/includes/approval_class.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/purchasing/includes/purchasing_db.inc");
include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");

include_once($path_to_root . "/includes/db/approval_db.inc");

$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(900, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();

//----------------------------------------------------------------------------------------

if (!isset($_SESSION['approval']))
    $_SESSION['approval'] = new Approval($_SESSION['wa_current_user']->access);

if (isset($_GET['ModifyCredit'])) {
    check_is_editable(ST_SUPPCREDIT, $_GET['ModifyCredit']);
    $_SESSION['page_title'] = sprintf(_("Modifying Supplier Credit # %d"), $_GET['ModifyCredit']);
    $_SESSION['supp_trans'] = new supp_trans(ST_SUPPCREDIT, $_GET['ModifyCredit']);
}

//---------------------------------------------------------------------------------------------------

if (isset($_GET['New'])) {
    if (isset($_SESSION['supp_trans'])) {
        unset ($_SESSION['supp_trans']->grn_items);
        unset ($_SESSION['supp_trans']->gl_codes);
        unset ($_SESSION['supp_trans']);
    }

    if (isset($_GET['invoice_no'])) {
        $_SESSION['supp_trans'] = new supp_trans(ST_SUPPINVOICE, $_GET['invoice_no']);
        $_SESSION['supp_trans']->src_docs = array($_GET['invoice_no'] => $_SESSION['supp_trans']->supp_reference);

        foreach ( $_SESSION['supp_trans']->grn_items as $key=>$entered_grn) {
            $factor = get_conversion_factor($entered_grn->item_code, $entered_grn->units);
            if ($factor != 1) {
                $mqqty = $entered_grn->this_quantity_inv / $factor;
                $mqqtyp = $entered_grn->prev_quantity_inv / $factor;
                $mqqtyr = $entered_grn->qty_recd / $factor;
                $mprice = ($entered_grn->this_quantity_inv * $entered_grn->chg_price) / $mqqty;
                $_SESSION['supp_trans']->grn_items[$key]->qty_recd = $mqqtyr;
                $_SESSION['supp_trans']->grn_items[$key]->prev_quantity_inv = $mqqtyp;
                $_SESSION['supp_trans']->grn_items[$key]->this_quantity_inv = $mqqty;
                $_SESSION['supp_trans']->grn_items[$key]->chg_price = $mprice;
            }
        }
        $_SESSION['supp_trans']->trans_type = ST_SUPPCREDIT;
        $_SESSION['supp_trans']->trans_no = 0;
        $_SESSION['supp_trans']->supp_reference = '';
        $_SESSION['supp_trans']->reference = '';
        $help_context = "Supplier Credit Note";
        $_SESSION['page_title'] = _("Supplier Credit Note");

    } else {
        $help_context = "Supplier Credit Note";
        $_SESSION['page_title'] = _("Supplier Credit Note");
        $_SESSION['supp_trans'] = new supp_trans(ST_SUPPCREDIT);
    }
}

if (isset($_GET['approvalTrans'])) {
    $trans = get_transaction($_GET['approvalTrans']);
    $help_context = 'Modifying Draft';
    $_SESSION['page_title'] = sprintf(_("Modifying Draft # %d"), $_GET['approvalTrans']);

    $_SESSION['supp_trans'] = new supp_trans(ST_SUPPCREDIT);
    copy_trans_to_cart($_GET['approvalTrans'], $trans['transaction']);
}

page($_SESSION['page_title'], false, false, "", $js);

if (isset($_GET['approvalTrans']) && $trans['inactive'] == 1) {
    display_note(_('The selected transaction has been settled.'));
    display_footer_exit();
}

check_db_has_suppliers(_("There are no suppliers defined in the system."));

//---------------------------------------------------------------------------------------------------------------

if (isset($_GET['AddedID'])) {
    $invoice_no = $_GET['AddedID'];
    $trans_type = ST_SUPPCREDIT;


    echo "<center>";
    display_notification_centered(_("Supplier credit note has been processed."));
    display_note(get_trans_view_str($trans_type, $invoice_no, _("View this Credit Note")));

    display_note(get_gl_view_str($trans_type, $invoice_no, _("View the GL Journal Entries for this Credit Note")), 1);

    hyperlink_params($_SERVER['PHP_SELF'], _("Enter Another Credit Note"), "New=1");
    hyperlink_params("$path_to_root/admin/attachments.php", _("Add an Attachment"), "filterType=$trans_type&trans_no=$invoice_no");

    display_footer_exit();
}elseif (isset($_GET['AddedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['AddedDraft'];
    $type = $_GET['Type'];
    $link = _('View this Credit');

    display_notification(_('Transaction has been saved to approval list'));

    display_note(viewer_link($link, "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
} elseif (isset($_GET['UpdatedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['UpdatedDraft'];
    $type = $_GET['Type'];
    $link = _('View this Credit');

    display_notification(_('The draft has been updated'));

    display_note(viewer_link($link, "includes/transaction_view.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
}


function copy_trans_to_cart($trans_id, $trans_obj)
{
    global $Refs;

    $trans_obj = (array)mb_unserialize(html_entity_decode($trans_obj));

    $_SESSION['supp_trans']->approve_trans_id = $trans_id;

    if ($_SESSION['supp_trans']->supplier_id != $trans_obj['supplier_id'])
        read_supplier_details_to_trans($_SESSION['supp_trans'], $trans_obj['supplier_id']);

    $_SESSION['supp_trans']->reference = $Refs->get_next($_SESSION['supp_trans']->trans_type, null, array('supplier_id' => $_SESSION['supp_trans']->supplier_id, 'date' => Today()));
    $_SESSION['supp_trans']->terms = $trans_obj['terms'];
    $_SESSION['supp_trans']->Comments = $trans_obj['Comments'];
    $_SESSION['supp_trans']->tran_date = $trans_obj['tran_date'];
    $_SESSION['supp_trans']->due_date = $trans_obj['due_date'];
    $_SESSION['supp_trans']->supp_reference = $trans_obj['supp_reference'];
    $_SESSION['supp_trans']->dimension = @$trans_obj['dimension'];
    $_SESSION['supp_trans']->dimension2 = @$trans_obj['dimension2'];

    $_SESSION['supp_trans']->ex_rate = $trans_obj['ex_rate'];
    $_SESSION['supp_trans']->ov_amount = $trans_obj['ov_amount'];
    $_SESSION['supp_trans']->tax_overrides = $trans_obj['tax_overrides'];


    $_SESSION['supp_trans']->grn_items = $trans_obj['grn_items'];

    $_SESSION['supp_trans']->gl_codes = $trans_obj['gl_codes'];
// var_dump($_SESSION['supp_trans']);
    copy_from_trans($_SESSION['supp_trans']);
}

function clear_fields()
{
    global $Ajax;

    unset($_POST['gl_code']);
    unset($_POST['dimension_id']);
    unset($_POST['dimension2_id']);
    unset($_POST['amount']);
    unset($_POST['memo_']);
    unset($_POST['AddGLCodeToTrans']);
    $Ajax->activate('gl_items');
    set_focus('gl_code');
}

function unset_form_variables()
{
    unset($_POST['stock_id']);
    unset($_POST['qty']);
    unset($_POST['price']);
    unset($_POST['req_del_date']);
}

function reset_tax_input()
{
    global $Ajax;

    unset($_POST['mantax']);
    $Ajax->activate('inv_tot');
}

//------------------------------------------------------------------------------------------------
//	GL postings are often entered in the same form to two accounts
//  so fileds are cleared only on user demand.
//
if (isset($_POST['ClearFields'])) {
    clear_fields();
}

if (isset($_POST['AddGLCodeToTrans'])) {

    $Ajax->activate('gl_items');
    $input_error = false;

    $result = get_gl_account_info($_POST['gl_code']);
    if (db_num_rows($result) == 0) {
        display_error(_("The account code entered is not a valid code, this line cannot be added to the transaction."));
        set_focus('gl_code');
        $input_error = true;
    } else {
        $myrow = db_fetch_row($result);
        $gl_act_name = $myrow[1];
        if (!check_num('amount')) {
            display_error(_("The amount entered is not numeric. This line cannot be added to the transaction."));
            set_focus('amount');
            $input_error = true;
        }
    }

    if (!is_tax_gl_unique(get_post('gl_code'))) {
        display_error(_("Cannot post to GL account used by more than one tax type."));
        set_focus('gl_code');
        $input_error = true;
    }

    if ($input_error == false) {
        $_SESSION['supp_trans']->add_gl_codes_to_trans($_POST['gl_code'], $gl_act_name,
            $_POST['dimension_id'], $_POST['dimension2_id'],
            input_num('amount'), $_POST['memo_']);
        reset_tax_input();
        set_focus('gl_code');
    }

}


//---------------------------------------------------------------------------------------------------

function check_data()
{
    global $SysPrefs;

    if (!get_post('supplier_id')) {
        display_error(_("There is no supplier selected."));
        set_focus('supplier_id');
        return false;
    }

    if (!$_SESSION['supp_trans']->is_valid_trans_to_post()) {
        display_error(_("The credit note cannot be processed because the there are no items or values on the invoice.  Credit notes are expected to have a charge."));
        set_focus('');
        return false;
    }

    if (!check_reference($_SESSION['supp_trans']->reference, ST_SUPPCREDIT, $_SESSION['supp_trans']->trans_no)) {
        set_focus('reference');
        return false;
    }

    if (!is_date($_SESSION['supp_trans']->tran_date)) {
        display_error(_("The credit note as entered cannot be processed because the date entered is not valid."));
        set_focus('tran_date');
        return false;
    } elseif (!is_date_in_fiscalyear($_SESSION['supp_trans']->tran_date)) {
        display_error(_("The entered date is out of fiscal year or is closed for further data entry."));
        set_focus('tran_date');
        return false;
    }
    if (!is_date($_SESSION['supp_trans']->due_date)) {
        display_error(_("The invoice as entered cannot be processed because the due date is in an incorrect format."));
        set_focus('due_date');
        return false;
    }

    if (trim(get_post('supp_reference')) == false) {
        display_error(_("You must enter a supplier's invoice reference."));
        set_focus('supp_reference');
        return false;
    }

    if (is_reference_already_there($_SESSION['supp_trans']->supplier_id, $_POST['supp_reference'], $_SESSION['supp_trans']->trans_no)) {    /*Transaction reference already entered */
        display_error(_("This invoice number has already been entered. It cannot be entered again.") . " (" . $_POST['supp_reference'] . ")");
        set_focus('supp_reference');
        return false;
    }

    if (!$SysPrefs->allow_negative_stock()) {
        foreach ($_SESSION['supp_trans']->grn_items as $n => $item) {
            if (is_inventory_item($item->item_code)) {
                if (check_negative_stock($item->item_code, -$item->this_quantity_inv, null, $_SESSION['supp_trans']->tran_date)) {
                    $stock = get_item($item->item_code);
                    display_error(_("The return cannot be processed because there is an insufficient quantity for item:") .
                        " " . $stock['stock_id'] . " - " . $stock['description'] . " - " .
                        _("Quantity On Hand") . " = " . number_format2(get_qoh_on_date($stock['stock_id'], null,
                            $_SESSION['supp_trans']->tran_date), get_qty_dec($stock['stock_id'])));
                    return false;
                }
            }
        }
    }
//    if (get_company_pref('mandatory_dime_1')==1 && empty(get_post('dimension_id'))) {
//        display_error("You have to select a Dimension 1");
//        set_focus('dimension_id');
//        return false;
//    }
//    if (get_company_pref('mandatory_dime_2')==1 && empty(get_post('dimension2_id'))) {
//        display_error("You have to select a Dimension 2");
//        set_focus('dimension2_id');
//        return false;
//    }
    return true;
}

//---------------------------------------------------------------------------------------------------

function handle_commit_credit_note()
{
    copy_to_trans($_SESSION['supp_trans']);

    if (!check_data())
        return;
    foreach ($_SESSION['supp_trans']->grn_items as $key => $line){
        $factor = get_conversion_factor($line->item_code,$line->units);
        if($factor !=1){
            $actual_quantity = $line->this_quantity_inv*$factor;
            $actual_rquantity = $line->qty_recd*$factor;
            $actual_prquantity = $line->prev_quantity_inv*$factor;
            $_SESSION['supp_trans']->grn_items[$key]->order_price = ($line->qty_recd*$line->order_price) / $actual_rquantity ;
            $_SESSION['supp_trans']->grn_items[$key]->chg_price = ($line->this_quantity_inv*$line->chg_price) / $actual_quantity ;
            $_SESSION['supp_trans']->grn_items[$key]->qty_recd = $actual_rquantity;
            $_SESSION['supp_trans']->grn_items[$key]->prev_quantity_inv = $actual_prquantity;
            $_SESSION['supp_trans']->grn_items[$key]->this_quantity_inv = $actual_quantity;
        }

    }

    $invoice_no = add_supp_invoice($_SESSION['supp_trans']);
    add_attachment_to_trans($_SESSION['supp_trans']->trans_type, $invoice_no, $_SESSION['supp_trans']->trans_type,get_supplier_name($_POST['supplier_id']));

    $_SESSION['supp_trans']->clear_items();
    unset($_SESSION['supp_trans']);

    meta_forward($_SERVER['PHP_SELF'], "AddedID=$invoice_no");
}

//--------------------------------------------------------------------------------------------------

if (isset($_POST['update_draft_order']) && check_data()) {
    copy_to_trans($_SESSION['supp_trans']);
    $draft_id = $_SESSION['supp_trans']->approve_trans_id;
    update_transaction($draft_id, $_SESSION['supp_trans']);
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, 0, $_POST['Comments']);
    add_attachment_to_trans(ST_DRAFT, $draft_id, $_SESSION['supp_trans']->trans_type,get_supplier_name($_POST['supplier_id']));
    meta_forward($_SERVER['PHP_SELF'], "UpdatedDraft=" . $draft_id . "&Type=" . $_SESSION['supp_trans']->trans_type);
}

if (isset($_POST['draft_order']) && check_data()) {
    copy_to_trans($_SESSION['supp_trans']);
    save_transaction($_SESSION['supp_trans']->trans_type, $_SESSION["wa_current_user"]->user, Today(), $_SESSION['supp_trans'], PT_SUPPLIER, $_POST['supplier_id']);
    $draft_id = db_insert_id();
    approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, 0, $_POST['Comments']);
    add_attachment_to_trans(ST_DRAFT, $draft_id, $_SESSION['supp_trans']->trans_type,get_supplier_name($_POST['supplier_id']));
    meta_forward($_SERVER['PHP_SELF'], "AddedDraft=" . $draft_id . "&Type=" . $_SESSION['supp_trans']->trans_type);
}

if (isset($_POST['PostCreditNote'])) {
    handle_commit_credit_note();
}

function check_item_data($n)
{

    if (!check_num('This_QuantityCredited' . $n, 0)) {
        display_error(_("The quantity to credit must be numeric and greater than zero."));
        set_focus('This_QuantityCredited' . $n);
        return false;
    }

    if (!check_num('ChgPrice' . $n, 0)) {
        display_error(_("The price is either not numeric or negative."));
        set_focus('ChgPrice' . $n);
        return false;
    }

    return true;
}

function commit_item_data($n)
{
    if (check_item_data($n)) {
        $_SESSION['supp_trans']->add_grn_to_trans($n,
            $_POST['po_detail_item' . $n], $_POST['item_code' . $n],
            $_POST['item_description' . $n], $_POST['qty_recd' . $n],
            $_POST['prev_quantity_inv' . $n], input_num('This_QuantityCredited' . $n),
            $_POST['order_price' . $n], input_num('ChgPrice' . $n),null,'', $_POST['punits' . $n]);
        reset_tax_input();
    }
}

//-----------------------------------------------------------------------------------------

$id = find_submit('grn_item_id');
if ($id != -1) {
    commit_item_data($id);
}

if (isset($_POST['InvGRNAll'])) {
    foreach ($_POST as $postkey => $postval) {
        if (strpos($postkey, "qty_recd") === 0) {
            $id = substr($postkey, strlen("qty_recd"));
            $id = (int)$id;
            commit_item_data($id);
        }
    }
}


//--------------------------------------------------------------------------------------------------
$id3 = find_submit('Delete');
if ($id3 != -1) {
    $_SESSION['supp_trans']->remove_grn_from_trans($id3);
    $Ajax->activate('grn_items');
    reset_tax_input();
}

$id4 = find_submit('Delete2');
if ($id4 != -1) {
    $_SESSION['supp_trans']->remove_gl_codes_from_trans($id4);
    clear_fields();
    reset_tax_input();
    $Ajax->activate('gl_items');
}
if (isset($_POST['RefreshInquiry'])) {
    $Ajax->activate('grn_items');
    reset_tax_input();
}

if (isset($_POST['go'])) {
    $Ajax->activate('gl_items');
    display_quick_entries($_SESSION['supp_trans'], $_POST['qid'], input_num('totamount'), QE_SUPPINV);
    $_POST['totamount'] = price_format(0);
    $Ajax->activate('totamount');
    reset_tax_input();
}


//--------------------------------------------------------------------------------------------------

start_form(true);

invoice_header($_SESSION['supp_trans']);
if ($_POST['supplier_id'] == '')
    display_error('No supplier found for entered search text');
else {
    display_grn_items($_SESSION['supp_trans'], 1);

    display_gl_items($_SESSION['supp_trans'], 1);

    div_start('inv_tot');
    invoice_totals($_SESSION['supp_trans']);
    div_end();
}

if ($id != -1) {
    $Ajax->activate('grn_items');
    $Ajax->activate('inv_tot');
}

if (get_post('AddGLCodeToTrans'))
    $Ajax->activate('inv_tot');

br();

start_table(TABLESTYLE2);

file_row(_("Attach File") . ":", 'filename', 'filename');
if (isset($_SESSION['supp_trans']->approve_trans_id))
    show_attachments(ST_DRAFT, $_SESSION['supp_trans']->approve_trans_id);
else
    show_attachments($_SESSION['supp_trans']->trans_type, $_SESSION['supp_trans']->trans_no);

end_table(1);

if (approval_required(ST_SUPPCREDIT)) {
    if (isset($_SESSION['supp_trans']->approve_trans_id))
        submit_center_first('update_draft_order', _('Update Draft'), _('Check entered data and save document as draft'), 'default');
    else
        submit_center_first('draft_order', _('Save as Draft'), _('Check entered data and save document as draft'), 'default');
    if ($_SESSION['approval']->direct_post === true && !isset($_SESSION['supp_trans']->approve_trans_id))
        submit_center_last('PostCreditNote', _("Enter Credit Note"), false, 'default');
    else
        echo "</center>";
} else
    submit_center('PostCreditNote', _("Enter Credit Note"), true, '', 'default');

br();
if (isset($_SESSION['supp_trans']->approve_trans_id))
    show_approval_history($_SESSION['supp_trans']->approve_trans_id);
// var_dump($_SESSION['supp_trans']);
end_form();
end_page();
