<?php
/**********************************************************************
 * Copyright (C) SolutionERP, LLC.
 ***********************************************************************/
$page_security = 'SA_INVENTORYRECONCILATION';
$path_to_root = "..";
include_once($path_to_root . "/includes/ui/items_cart.inc");

include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/fixed_assets/includes/fixed_assets_db.inc");
include_once($path_to_root . "/inventory/includes/inventory_reconcilation_ui.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/db/inventory_reconcilation_db.inc");
include_once($path_to_root . "/includes/db/approval_db.inc");
$js = "";
if ($SysPrefs->use_popup_windows)
    $js .= get_js_open_window(800, 500);
if (user_use_date_picker())
    $js .= get_js_date_picker();
add_js_ufile($path_to_root . '/inventory/js/jquery_check.js');
add_js_ufile($path_to_root . '/inventory/js/inventory_reconcilation.js');

if (isset($_GET['NewReconciliation'])) {
    if (isset($_GET['FixedAsset'])) {
        $page_security = 'SA_ASSETDISPOSAL';
        $_SESSION['page_title'] = _($help_context = "Fixed Assets Disposal");
    } else {
        $_SESSION['page_title'] = _($help_context = "Inventory Reconciliation");
    }
} elseif (isset($_GET['approvalTrans'])) {
    $trans = get_ir_transaction($_GET['approvalTrans']);
    $help_context = 'Modifying Draft';
    $_SESSION['page_title'] = sprintf(_("Modifying Draft # %d"), $_GET['approvalTrans']);

    // handle_new_credit(0);
    // copy_trans_to_cart($_GET['approvalTrans'], $trans['transaction']);
}

page(@$_SESSION['page_title'], false, false, "", $js);

//-----------------------------------------------------------------------------------------------

if (isset($_GET['AddedID'])) {
    $trans_no = $_GET['AddedID'];
    $trans_type = ST_INVRECONCILE;

    $result = get_stock_reconcile_items($trans_no);
    $row = db_fetch($result);

    if (is_fixed_asset($row['mb_flag'])) {
        display_notification_centered(_("Fixed Assets disposal has been processed"));
        display_note(get_trans_view_str($trans_type, $trans_no, _("&View this disposal")));

        display_note(get_gl_view_str($trans_type, $trans_no, _("View the GL &Postings for this Disposal")), 1, 0);
        hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Disposal"), "NewReconciliation=1&FixedAsset=1");
    } else {
        display_notification_centered(_("Items Reconciliation has been processed"));
        display_note(get_trans_view_str($trans_type, $trans_no, _("&View this Reconciliation")));

        display_note(get_gl_view_str($trans_type, $trans_no, _("View the GL &Postings for this Reconciliation")), 1, 0);

        hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Reconciliation"), "NewReconciliation=1");
    }

    hyperlink_params("$path_to_root/admin/attachments.php", _("Add an Attachment"), "filterType=$trans_type&trans_no=$trans_no");

    display_footer_exit();
} elseif (isset($_GET['AddedDraft']) && isset($_GET['Type'])) {
    $draft = $_GET['AddedDraft'];
    $type = $_GET['Type'];

    display_notification(_('Transaction has been saved to approval list'));

    display_note(viewer_link(_('View this Reconciliation'), "/modules/import_inventory_reconciliation/inquiry/view_reconciliation.php?Type=" . $type . "&ID=" . $draft, 'viewlink'), 0, 1);

    display_footer_exit();
}
//--------------------------------------------------------------------------------------------------

function line_start_focus()
{
    global $Ajax;

    $Ajax->activate('_page_body');
    set_focus('_stock_id_edit');
}

//-----------------------------------------------------------------------------------------------

function handle_new_order()
{
    if (isset($_SESSION['adj_items'])) {
        $_SESSION['adj_items']->clear_items();
        unset ($_SESSION['adj_items']);
    }

    $_SESSION['adj_items'] = new items_cart(ST_INVRECONCILE);
    $_SESSION['adj_items']->fixed_asset = isset($_GET['FixedAsset']);
    $_POST['AdjDate'] = new_doc_date();
    if (!is_date_in_fiscalyear($_POST['AdjDate']))
        $_POST['AdjDate'] = end_fiscalyear();
    $_SESSION['adj_items']->tran_date = $_POST['AdjDate'];
}

//-----------------------------------------------------------------------------------------------

function can_process()
{
    global $SysPrefs, $Refs;

    $adj = &$_SESSION['adj_items'];
    $_POST['ref'] = $Refs->get_next(ST_INVRECONCILE, null, array('location' => get_post('StockLocation'), 'date' => get_post('AdjDate')));

    if (count($adj->line_items) == 0) {
        display_error(_("You must enter at least one non empty item line."));
        set_focus('stock_id');
        return false;
    }

    if (!check_reference($_POST['ref'], ST_INVRECONCILE)) {
        set_focus('ref');
        return false;
    }

    if (!is_date($_POST['AdjDate'])) {
        display_error(_("The entered date for the reconciliation is invalid."));
        set_focus('AdjDate');
        return false;
    } elseif (!is_date_in_fiscalyear($_POST['AdjDate'])) {
        display_error(_("The entered date is out of fiscal year or is closed for further data entry."));
        set_focus('AdjDate');
        return false;
    } elseif (!$SysPrefs->allow_negative_stock()) {
        $low_stock = $adj->check_qoh($_POST['StockLocation'], $_POST['AdjDate']);

        if ($low_stock) {
            display_error(_("The reconciliation cannot be processed because it would cause negative inventory balance for marked items as of document date or later."));
            unset($_POST['Process']);
            return false;
        }
    }
    return true;
}

//-------------------------------------------------------------------------------

if (isset($_POST['Process']) && can_process()) {

    $fixed_asset = $_SESSION['adj_items']->fixed_asset;

    $trans_no = add_stock_reconcile($_SESSION['adj_items']->line_items,
        $_POST['StockLocation'], $_POST['AdjDate'], $_POST['ref'], $_POST['memo_']);
    new_doc_date($_POST['AdjDate']);
    $_SESSION['adj_items']->clear_items();
    unset($_SESSION['adj_items']);

    if ($fixed_asset)
        meta_forward($_SERVER['PHP_SELF'], "AddedID=$trans_no&FixedAsset=1");
    else
        meta_forward($_SERVER['PHP_SELF'], "AddedID=$trans_no");
}

if (isset($_POST['update_draft_order']) && can_process()) {
    $draft_id = $_SESSION['adj_items']->approve_trans_id;
    update_ir_transaction($draft_id, $_SESSION['adj_items']);
    approve_ir_transaction($draft_id, $_SESSION["wa_current_user"]->user, 0, $_POST['CreditText']);
    meta_forward($_SERVER['PHP_SELF'], "UpdatedDraft=" . $draft_id . "&Type=" . $_SESSION['Items']->trans_type);
}

if (isset($_POST['draft_order']) && can_process()) {

    if (empty($_POST['draft_id'])) {
        save_ir_transaction($_SESSION['adj_items']->trans_type, $_SESSION["wa_current_user"]->user, Today(), get_post('StockLocation'), $_SESSION['adj_items']);
        $draft_id = db_insert_id();

        display_notification(_('A new Reconciliation Draft has been added') . ': #' . $draft_id);
        $_SESSION['adj_items']->clear_items();
        $Ajax->activate('_page_body');
    } else {
        $draft_id = $_POST['draft_id'];
        update_ir_transaction($draft_id, $_SESSION['adj_items']);
        display_notification(_('Selected Reconciliation Draft has been updated') . ': #' . $draft_id);
        // $_SESSION['adj_items']->clear_items();
        $Ajax->activate('_page_body');
    }


    // approve_transaction($draft_id, $_SESSION["wa_current_user"]->user, 0, $_POST['CreditText']);
    // meta_forward($_SERVER['PHP_SELF'], "AddedDraft=".$draft_id."&Type=".$_SESSION['adj_items']->trans_type);
}

//-----------------------------------------------------------------------------------------------

function check_item_data()
{
    if (input_num('qty') < 0) {
        display_error(_("The quantity entered is invalid."));
        set_focus('qty');
        return false;
    }

    return true;
}

//-----------------------------------------------------------------------------------------------

function handle_update_item()
{
    global $Ajax;
    $id = $_POST['LineNo'];
    $_SESSION['adj_items']->update_cart_item($id, input_num('qty'),
        input_num('std_cost'), get_post('reason'), get_post('shelf_no'));
    if (empty($_POST['draft_id'])) {
        save_ir_transaction($_SESSION['adj_items']->trans_type, $_SESSION["wa_current_user"]->user, Today(), get_post('StockLocation'), $_SESSION['adj_items']);
        $_POST['draft_id'] = db_insert_id();
        $Ajax->activate('_page_body');
    } else {
        $draft_id = $_POST['draft_id'];
        update_ir_transaction($draft_id, $_SESSION['adj_items']);
        $Ajax->activate('_page_body');
    }
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------

function handle_delete_item($id)
{
    global $Ajax;
    $_SESSION['adj_items']->remove_from_cart($id);
    if (empty($_POST['draft_id'])) {
        save_ir_transaction($_SESSION['adj_items']->trans_type, $_SESSION["wa_current_user"]->user, Today(), get_post('StockLocation'), $_SESSION['adj_items']);
        $_POST['draft_id'] = db_insert_id();
        $Ajax->activate('_page_body');
    } else {
        $draft_id = $_POST['draft_id'];
        update_ir_transaction($draft_id, $_SESSION['adj_items']);
        $Ajax->activate('_page_body');
    }
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------
function handle_new_item()
{
    global $Ajax;
    $item_info = get_item_edit_info(get_post('stock_id'));
    $std_cost = $item_info ? $item_info["material_cost"] : input_num('std_cost');
    add_to_reconcile_order($_SESSION['adj_items'], $_POST['stock_id'], input_num('qty') * input_num('barcode_qty'), $item_info["material_cost"], get_post('reason'), get_post('shelf_no'));
    if (empty($_POST['draft_id'])) {
        save_ir_transaction($_SESSION['adj_items']->trans_type, $_SESSION["wa_current_user"]->user, Today(), get_post('StockLocation'), $_SESSION['adj_items']);
        $_POST['draft_id'] = db_insert_id();
        $Ajax->activate('_page_body');
    } else {
        $draft_id = $_POST['draft_id'];
        update_ir_transaction($draft_id, $_SESSION['adj_items']);
        $Ajax->activate('_page_body');
    }
    line_start_focus();
}

//-----------------------------------------------------------------------------------------------
$id = find_submit('Delete');
if ($id != -1)
    handle_delete_item($id);

if (isset($_POST['AddItem']) && check_item_data()) {
    handle_new_item();

    $_POST['qty'] = '';
    $_POST['reason'] = '';
    $_POST['stock_id'] = '';
    $_POST['shelf_no'] = '';
    line_start_focus();
    unset($_POST['selected_id']);
}
if (isset($_POST['UpdateItem']) && check_item_data()) {
    handle_update_item();
    $_POST['qty'] = '';
    $_POST['reason'] = '';
    $_POST['stock_id'] = '';
    $_POST['shelf_no'] = '';
    line_start_focus();
    unset($_POST['selected_id']);
}
if (isset($_POST['CancelItemChanges'])) {
    unset($_POST['selected_id']);
    $_POST['qty'] = '';
    $_POST['reason'] = '';
    $_POST['stock_id'] = '';
    $_POST['shelf_no'] = '';
    line_start_focus();
}
//-----------------------------------------------------------------------------------------------

if (isset($_GET['NewReconciliation']) || !isset($_SESSION['adj_items'])) {

    if (isset($_GET['FixedAsset']))
        check_db_has_disposable_fixed_assets(_("There are no fixed assets defined in the system."));
    else
        check_db_has_costable_items(_("There are no inventory items defined in the system which can be reconciled (Purchased or Manufactured)."));

    handle_new_order();
}

if (isset($_GET['draft_id'])) {
    $_POST['draft_id'] = $_GET['draft_id'];
    if (!empty($_POST['draft_id'])) {
        $selected_draft = get_ir_transaction($_POST['draft_id']);
        $_POST['StockLocation'] = $selected_draft['loc_code'];
        $_POST['AdjDate'] = sql2date($selected_draft['created_date']);
        $_SESSION['adj_items'] = mb_unserialize($selected_draft['transaction']);
        $_SESSION['adj_items']->sort_items();
        set_focus('_stock_id_edit');
        $Ajax->activate('_page_body');
    }
}

//-----------------------------------------------------------------------------------------------

if (list_updated('draft_id')) {

    if (!empty($_POST['draft_id'])) {
        $selected_draft = get_ir_transaction($_POST['draft_id']);
        $_POST['StockLocation'] = $selected_draft['loc_code'];
        $_POST['AdjDate'] = sql2date($selected_draft['created_date']);
        $_SESSION['adj_items'] = mb_unserialize($selected_draft['transaction']);
        $_SESSION['adj_items']->sort_items();
        set_focus('_stock_id_edit');
        $Ajax->activate('_page_body');
    }
}
start_form();

if ($_SESSION['adj_items']->fixed_asset) {
    $items_title = _("Disposal Items");
    $button_title = _("Process Disposal");
} else {
    $items_title = _("Reconciliation Items");
    $button_title = _("Process Reconciliation");
}

display_reconcile_order_header($_SESSION['adj_items']);

start_outer_table(TABLESTYLE_NOBORDER, "", 10);

display_reconcile_items($items_title, $_SESSION['adj_items']);
reconcile_options_controls();

end_outer_table(1, false);

submit_center_first('draft_order', _('Save in Draft'), _('Check entered data and save document as draft'), 'default');
// submit('Update', _("Update"), true, _('Check entered data and save document'), 'default');
// submit_center_first('Update', _("Update"), '', null);
if ($_SESSION['wa_current_user']->can_access('SA_DIRECTRECONCILATION'))
    submit_center_last('Process', $button_title, '', 'default');
else
    echo "</center>";
// var_dump($_SESSION['adj_items']);
end_form();
end_page();

